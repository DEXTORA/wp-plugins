<?php
/**
 * Applies a verified status event to its order (spec §6, SR-WFP-11, SR-WFP-13 … SR-WFP-17, SR-WFP-27).
 *
 * @package Dextora\WayForPay
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Payments;

use Dextora\WayForPay\Support\Keys;
use Dextora\WayForPay\Support\Log;
use Dextora\WayForPay\Support\Notify;
use Dextora\WayForPay\Support\OrderLock;

defined( 'ABSPATH' ) || exit;

/**
 * Rules:
 * - one state change per event, under the order lock, on a fresh copy of the order;
 * - the event changes only an order of the same mode (live or test) that owns the reference;
 * - the same status for the same reference again is a duplicate: no change, no note;
 * - a final status (processing, completed, refunded) never moves back;
 * - "Approved" completes the payment only with the same amount (minor units) and currency;
 * - an earlier attempt never completes the payment by itself: it adds a note and an admin e-mail,
 *   and puts a pending or failed order "On hold" so that WooCommerce does not cancel it.
 */
class StatusApplier {

	public const CHANGED   = 'changed';
	public const NOTED     = 'noted';
	public const DUPLICATE = 'duplicate';
	public const IGNORED   = 'ignored';
	public const LOCKED    = 'locked';

	/**
	 * Lock.
	 *
	 * @var OrderLock
	 */
	private OrderLock $lock;

	/**
	 * Schedules a status check for an order in N seconds (refund reported by a callback).
	 *
	 * @var callable(int, int): void
	 */
	private $schedule_check;

	/**
	 * Constructor.
	 *
	 * @param OrderLock                $lock           Lock.
	 * @param callable(int, int): void $schedule_check Check scheduler.
	 */
	public function __construct( OrderLock $lock, callable $schedule_check ) {
		$this->lock           = $lock;
		$this->schedule_check = $schedule_check;
	}

	/**
	 * Applies the event.
	 *
	 * @param int          $order_id Order id from the reference.
	 * @param PaymentEvent $event    Verified event.
	 * @return string One of the result constants.
	 */
	public function apply( int $order_id, PaymentEvent $event ): string {
		if ( ! $this->lock->acquire( $order_id ) ) {
			return self::LOCKED;
		}

		try {
			return $this->apply_locked( $order_id, $event );
		} finally {
			$this->lock->release( $order_id );
		}
	}

	/**
	 * Applies the event while the lock is held.
	 *
	 * @param int          $order_id Order id.
	 * @param PaymentEvent $event    Event.
	 */
	private function apply_locked( int $order_id, PaymentEvent $event ): string {
		$order = OrderState::fresh( $order_id );
		if ( null === $order || Keys::GATEWAY_ID !== $order->get_payment_method() ) {
			return self::IGNORED;
		}

		if ( ! in_array( $event->reference, OrderState::references( $order ), true ) ) {
			Log::warning( 'wayforpay.event.reference', 'Status event for a reference that the order does not own.', array( 'order_id' => $order_id ) );
			return self::IGNORED;
		}

		if ( OrderState::mode( $order ) !== $event->mode ) {
			Log::warning(
				'wayforpay.event.mode',
				'Status event verified with the key of another mode. Order not changed.',
				array(
					'order_id' => $order_id,
					'mode'     => $event->mode,
				)
			);
			return self::IGNORED;
		}

		if ( PaymentEvent::SOURCE_CHECK === $event->source ) {
			$order->delete_meta_data( Keys::META_REFUND_UNKNOWN );
		}

		if ( OrderState::last_status_of( $order, $event->reference ) === $event->status ) {
			$order->save();
			return self::DUPLICATE;
		}

		OrderState::add_history(
			$order,
			array(
				'source'      => $event->source,
				'status'      => $event->status,
				'reason_code' => $event->reason_code,
				'reference'   => $event->reference,
			)
		);
		OrderState::store_event( $order, $event );

		$current = OrderState::reference( $order ) === $event->reference;
		$action  = StatusMap::action( $event->status );

		switch ( $action ) {
			case StatusMap::PAID:
				$result = $this->approved( $order, $event, $current );
				break;
			case StatusMap::ON_HOLD:
				$result = $this->to_status( $order, $event, $current, 'on-hold', array( 'pending', 'failed' ) );
				if ( 'WaitingAuthComplete' === $event->status ) {
					Log::warning( 'wayforpay.event.auth', 'WaitingAuthComplete is not expected: the module sends no AUTH payments.', array( 'order_id' => $order_id ) );
				}
				break;
			case StatusMap::FAILED:
				$result = $this->to_status( $order, $event, $current, 'failed', array( 'pending', 'on-hold' ) );
				break;
			case StatusMap::REFUNDED:
				$result = $this->refunded( $order, $event );
				break;
			case StatusMap::UNKNOWN:
				Log::warning( 'wayforpay.event.unknown', 'Unknown WayForPay status. Order not changed.', array( 'order_id' => $order_id ) );
				$result = $this->note( $order, $event, '' );
				break;
			default:
				$result = $this->note( $order, $event, '' );
		}

		$order->save();

		return $result;
	}

	/**
	 * "Approved".
	 *
	 * @param \WC_Order    $order   Order.
	 * @param PaymentEvent $event   Event.
	 * @param bool         $current Event of the current attempt.
	 */
	private function approved( \WC_Order $order, PaymentEvent $event, bool $current ): string {
		$total = Amount::from_store( $order->get_total( 'edit' ) );

		if ( null === $event->amount || $event->amount !== $total || strtoupper( $order->get_currency() ) !== $event->currency ) {
			$text = __( 'WayForPay: amount mismatch. The paid amount or currency differs from the order. The payment is not confirmed. Check the payment in the WayForPay merchant cabinet.', 'dextora-wayforpay' );
			Log::error( 'wayforpay.event.amount', 'Approved payment with another amount or currency. Order put on hold.', array( 'order_id' => $order->get_id() ) );
			Notify::admin( $order, $text );
			return $this->hold_or_note( $order, $event, $text );
		}

		if ( $order->is_paid() || $order->has_status( 'refunded' ) ) {
			$text = __( 'WayForPay: duplicate payment. The order is already paid. Refund the extra payment manually in the WayForPay merchant cabinet.', 'dextora-wayforpay' );
			Notify::admin( $order, $text );
			return $this->note( $order, $event, $text );
		}

		if ( ! $current ) {
			$text = __( 'WayForPay: payment for an earlier payment attempt of this order. Check the payment in the WayForPay merchant cabinet, then complete the order manually.', 'dextora-wayforpay' );
			Notify::admin( $order, $text );
			return $this->hold_or_note( $order, $event, $text );
		}

		$late = $order->has_status( array( 'failed', 'cancelled' ) );
		$this->note( $order, $event, $late ? __( 'WayForPay: late payment. The order was failed or cancelled before; check the stock.', 'dextora-wayforpay' ) : __( 'WayForPay: payment approved.', 'dextora-wayforpay' ) );
		$order->payment_complete( $event->reference );

		do_action(
			'dextora_wayforpay_payment_approved',
			$order,
			array(
				'reference'      => $event->reference,
				'status'         => $event->status,
				'payment_system' => $event->payment_system,
				'mode'           => $event->mode,
			)
		);

		return self::CHANGED;
	}

	/**
	 * "Refunded", "Voided". A refund created in WooCommerce is never duplicated: the order moves to
	 * "Refunded" only when a CHECK_STATUS answer shows the full amount as refunded.
	 *
	 * @param \WC_Order    $order Order.
	 * @param PaymentEvent $event Event.
	 */
	private function refunded( \WC_Order $order, PaymentEvent $event ): string {
		$total    = Amount::from_store( $order->get_total( 'edit' ) );
		$refunded = Amount::from_store( $order->get_total_refunded() );

		if ( null !== $total && null !== $refunded && $refunded >= $total ) {
			return $this->note( $order, $event, '' );
		}

		if ( PaymentEvent::SOURCE_CHECK === $event->source && null !== $total && null !== $event->refund_amount && $event->refund_amount >= $total && $order->is_paid() ) {
			$order->update_status( 'refunded', $this->text( $order, $event, __( 'WayForPay: the full amount is refunded.', 'dextora-wayforpay' ) ) );
			return self::CHANGED;
		}

		if ( PaymentEvent::SOURCE_CALLBACK === $event->source ) {
			( $this->schedule_check )( $order->get_id(), MINUTE_IN_SECONDS );
		}

		return $this->note( $order, $event, __( 'WayForPay reports a refund. The order status does not change; the module checks the refunded amount.', 'dextora-wayforpay' ) );
	}

	/**
	 * Moves the order to a status when the event is of the current attempt and the order is in one
	 * of the allowed statuses; else adds a note only (no move back from a final status).
	 *
	 * @param \WC_Order          $order   Order.
	 * @param PaymentEvent       $event   Event.
	 * @param bool               $current Current attempt.
	 * @param string             $status  Target status.
	 * @param array<int, string> $from    Allowed current statuses.
	 */
	private function to_status( \WC_Order $order, PaymentEvent $event, bool $current, string $status, array $from ): string {
		$extra = 'Pending' === $event->status ? __( 'Anti-fraud check of WayForPay.', 'dextora-wayforpay' ) : '';

		if ( $current && $order->has_status( $from ) ) {
			$order->update_status( $status, $this->text( $order, $event, $extra ) );
			return self::CHANGED;
		}

		return $this->note( $order, $event, $extra );
	}

	/**
	 * Puts a pending or failed order on hold with the text; else adds a note.
	 *
	 * @param \WC_Order    $order Order.
	 * @param PaymentEvent $event Event.
	 * @param string       $text  Text.
	 */
	private function hold_or_note( \WC_Order $order, PaymentEvent $event, string $text ): string {
		if ( $order->has_status( array( 'pending', 'failed' ) ) ) {
			$order->update_status( 'on-hold', $this->text( $order, $event, $text ) );
			return self::CHANGED;
		}

		return $this->note( $order, $event, $text );
	}

	/**
	 * Adds a private order note.
	 *
	 * @param \WC_Order    $order Order.
	 * @param PaymentEvent $event Event.
	 * @param string       $extra Extra text.
	 */
	private function note( \WC_Order $order, PaymentEvent $event, string $extra ): string {
		$order->add_order_note( $this->text( $order, $event, $extra ) );

		return self::NOTED;
	}

	/**
	 * Note text: status, reason code, reference, source and request id. Plain text only.
	 *
	 * @param \WC_Order    $order Order.
	 * @param PaymentEvent $event Event.
	 * @param string       $extra Extra text.
	 */
	private function text( \WC_Order $order, PaymentEvent $event, string $extra ): string {
		$text = (string) sprintf(
			/* translators: 1: WayForPay status, 2: reason code, 3: reason text, 4: payment reference, 5: source (callback or status check), 6: request id. */
			__( 'WayForPay status: %1$s (code %2$s %3$s). Reference %4$s, source: %5$s, request %6$s.', 'dextora-wayforpay' ),
			$event->status,
			$event->reason_code,
			$event->reason,
			$event->reference,
			PaymentEvent::SOURCE_CHECK === $event->source ? __( 'status check', 'dextora-wayforpay' ) : __( 'callback', 'dextora-wayforpay' ),
			OrderState::request_id()
		);
		if ( '' !== $extra ) {
			$text = $extra . ' ' . $text;
		}
		if ( Keys::MODE_TEST === OrderState::mode( $order ) ) {
			$text = __( 'TEST', 'dextora-wayforpay' ) . ': ' . $text;
		}

		return $text;
	}
}
