<?php
/**
 * Refund through the WayForPay REFUND API (spec §7.2, SR-WFP-23 … SR-WFP-27) [S42].
 *
 * @package Dextora\WayForPay
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Payments;

use Dextora\WayForPay\Support\Config;
use Dextora\WayForPay\Support\Keys;
use Dextora\WayForPay\Support\Log;
use Dextora\WayForPay\Support\OrderLock;

defined( 'ABSPATH' ) || exit;

/**
 * WooCommerce saves the refund object before it calls the gateway, and deletes it when the gateway
 * returns WP_Error. So the stored refunded total already holds this refund.
 *
 * No automatic retry: REFUND has no documented idempotency key (RR-WFP-3). A network error, a
 * timeout or an answer without a valid signature blocks new refunds until a CHECK_STATUS result
 * is stored. The answer signature (merchantAccount;orderReference;transactionStatus;reasonCode)
 * is present in the sandbox answer of 2026-12-15, so the module requires it.
 *
 * "RefundInProcessing" counts as done (owner default of open question 5) with a warning note.
 */
class RefundService {

	/**
	 * Config.
	 *
	 * @var Config
	 */
	private Config $config;

	/**
	 * HTTP client.
	 *
	 * @var Http
	 */
	private Http $http;

	/**
	 * Lock.
	 *
	 * @var OrderLock
	 */
	private OrderLock $lock;

	/**
	 * Constructor.
	 *
	 * @param Config    $config Config.
	 * @param Http      $http   HTTP client.
	 * @param OrderLock $lock   Lock.
	 */
	public function __construct( Config $config, Http $http, OrderLock $lock ) {
		$this->config = $config;
		$this->http   = $http;
		$this->lock   = $lock;
	}

	/**
	 * Refunds an amount.
	 *
	 * @param int    $order_id Order id.
	 * @param mixed  $amount   Amount from WooCommerce (decimal text or float).
	 * @param string $reason   Refund reason.
	 * @return true|\WP_Error
	 */
	public function refund( int $order_id, $amount, string $reason ) {
		if ( ! current_user_can( $this->config->refund_capability() ) ) {
			return new \WP_Error( 'dextora_wayforpay_refund', __( 'You do not have permission to refund this order.', 'dextora-wayforpay' ) );
		}

		$order = OrderState::fresh( $order_id );
		if ( null === $order || Keys::GATEWAY_ID !== $order->get_payment_method() ) {
			return $this->error( __( 'This order was not paid with WayForPay.', 'dextora-wayforpay' ) );
		}

		$minor    = Amount::from_store( is_string( $amount ) || is_float( $amount ) || is_int( $amount ) ? $amount : '' );
		$total    = Amount::from_store( $order->get_total( 'edit' ) );
		$refunded = Amount::from_store( $order->get_total_refunded() );
		$mode     = OrderState::mode( $order );
		$ref      = '' !== $order->get_transaction_id() ? $order->get_transaction_id() : OrderState::reference( $order );

		if ( null === $minor || $minor <= 0 || null === $total || null === $refunded || $refunded > $total || ( ! $order->is_paid() && ! $order->has_status( 'refunded' ) ) ) {
			return $this->error( __( 'The refund amount is not valid for this order.', 'dextora-wayforpay' ) );
		}
		if ( '' === $mode || ! Reference::is_valid( $ref ) || ! in_array( $ref, OrderState::references( $order ), true ) ) {
			return $this->error( __( 'The WayForPay payment reference of this order is missing.', 'dextora-wayforpay' ) );
		}
		if ( '' !== OrderState::meta( $order, Keys::META_REFUND_UNKNOWN ) ) {
			return $this->error( __( 'The result of an earlier refund is unknown. Click "Check status" in the WayForPay box before you try again.', 'dextora-wayforpay' ) );
		}

		$key     = $this->config->secret( $mode );
		$account = $this->config->account( $mode );
		if ( null === $key || '' === $account ) {
			return $this->error( __( 'WayForPay credentials are missing.', 'dextora-wayforpay' ) );
		}

		if ( ! $this->lock->acquire( $order_id, 0 ) ) {
			return $this->error( __( 'Another payment action for this order is running. Try again in one minute.', 'dextora-wayforpay' ) );
		}

		try {
			return $this->send( $order, $ref, $mode, $key, $account, $minor, $reason );
		} finally {
			$this->lock->release( $order_id );
		}
	}

	/**
	 * Sends REFUND and handles the answer.
	 *
	 * @param \WC_Order $order   Order.
	 * @param string    $ref     Reference.
	 * @param string    $mode    Mode.
	 * @param string    $key     Key.
	 * @param string    $account Account.
	 * @param int       $minor   Amount.
	 * @param string    $reason  Reason.
	 * @return true|\WP_Error
	 */
	private function send( \WC_Order $order, string $ref, string $mode, string $key, string $account, int $minor, string $reason ) {
		$comment = Text::comment( $reason );
		if ( '' === $comment ) {
			/* translators: %s: order number. */
			$comment = Text::comment( (string) sprintf( __( 'Refund for order #%s', 'dextora-wayforpay' ), $order->get_order_number() ) );
		}

		$request                      = array(
			'transactionType' => 'REFUND',
			'merchantAccount' => $account,
			'orderReference'  => $ref,
			'amount'          => Amount::format( $minor ),
			'currency'        => strtoupper( $order->get_currency() ),
			'comment'         => $comment,
			'apiVersion'      => 1,
		);
		$request['merchantSignature'] = Signature::sign( $request, Signature::REFUND, $key );

		$response = $this->http->post_json( Keys::URL_API, $request );
		$answer   = $response['json'];
		$user     = get_current_user_id();

		$valid = null !== $answer
			&& ( $answer['orderReference'] ?? null ) === $ref
			&& Signature::equals( Signature::sign( $answer, Signature::REFUND_ANSWER, $key ), $answer['merchantSignature'] ?? null );

		if ( ! $valid || null === $answer ) {
			$order->update_meta_data( Keys::META_REFUND_UNKNOWN, (string) time() );
			$this->record( $order, $ref, 'unknown', '', $user, $minor );
			$order->save();
			Log::error( 'wayforpay.refund.unknown', 'REFUND result is unknown (network error or answer without a valid signature).', array( 'order_id' => $order->get_id() ) );
			StatusChecker::schedule( $order->get_id(), 5 * MINUTE_IN_SECONDS );
			return $this->error( __( 'Unknown result, check status before retry.', 'dextora-wayforpay' ) );
		}

		$status = StatusMap::canonical( $answer['transactionStatus'] ?? null );
		$code   = Text::cut( Text::display( $answer['reasonCode'] ?? '' ), 10 );
		$this->record( $order, $ref, '' === $status ? 'unknown' : $status, $code, $user, $minor );

		if ( in_array( $status, array( 'Refunded', 'Voided', 'RefundInProcessing' ), true ) ) {
			$text = 'RefundInProcessing' === $status
				/* translators: 1: amount, 2: currency, 3: user id, 4: request id. */
				? __( 'WayForPay accepted the refund of %1$s %2$s, but it is in processing: the shop balance at WayForPay is too low. Check the refund in the merchant cabinet. User #%3$s, request %4$s.', 'dextora-wayforpay' )
				/* translators: 1: amount, 2: currency, 3: user id, 4: request id. */
				: __( 'Refunded %1$s %2$s via WayForPay. User #%3$s, request %4$s.', 'dextora-wayforpay' );
			$order->add_order_note( sprintf( $text, Amount::format( $minor ), strtoupper( $order->get_currency() ), (string) $user, OrderState::request_id() ) );
			$order->save();
			Log::info(
				'wayforpay.refund',
				'Refund accepted by WayForPay.',
				array(
					'order_id' => $order->get_id(),
					'status'   => $status,
					'user'     => $user,
				)
			);
			if ( 'RefundInProcessing' === $status ) {
				Log::warning( 'wayforpay.refund.processing', 'Refund in processing: shop balance too low.', array( 'order_id' => $order->get_id() ) );
			}
			return true;
		}

		$order->save();
		Log::warning(
			'wayforpay.refund.declined',
			'WayForPay declined the refund.',
			array(
				'order_id'    => $order->get_id(),
				'reason_code' => $code,
			)
		);

		/* translators: 1: reason code, 2: reason text. */
		return $this->error( (string) sprintf( __( 'WayForPay declined the refund: code %1$s %2$s', 'dextora-wayforpay' ), $code, Text::display( $answer['reason'] ?? '' ) ) );
	}

	/**
	 * History entry of a refund (SR-WFP-27).
	 *
	 * @param \WC_Order $order  Order.
	 * @param string    $ref    Reference.
	 * @param string    $status Status.
	 * @param string    $code   Reason code.
	 * @param int       $user   User id.
	 * @param int       $minor  Amount.
	 */
	private function record( \WC_Order $order, string $ref, string $status, string $code, int $user, int $minor ): void {
		OrderState::add_history(
			$order,
			array(
				'source'      => 'refund',
				'status'      => $status,
				'reason_code' => $code,
				'reference'   => $ref,
				'user'        => $user,
				'amount'      => $minor,
			)
		);
	}

	/**
	 * Error for WooCommerce (it shows the text and deletes its refund object).
	 *
	 * @param string $text Text.
	 */
	private function error( string $text ): \WP_Error {
		return new \WP_Error( 'dextora_wayforpay_refund', $text );
	}
}
