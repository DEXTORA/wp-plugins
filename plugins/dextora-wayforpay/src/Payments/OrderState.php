<?php
/**
 * Payment data of one order in the order meta (spec §9). WC_Order CRUD only (HPOS-safe).
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Payments;

use Automattic\WooCommerce\Caches\OrderCache;
use Automattic\WooCommerce\Utilities\OrderUtil;
use Dextora\WayForPay\Support\Keys;

defined( 'ABSPATH' ) || exit;

/**
 * Static helpers. No method saves the order: the caller saves once.
 */
final class OrderState {

	public const MAX_HISTORY = 20;

	/**
	 * Fresh copy of an order from the database (after the lock, SR-WFP-16).
	 *
	 * @param int $order_id Order id.
	 */
	public static function fresh( int $order_id ): ?\WC_Order {
		if ( class_exists( OrderUtil::class ) && class_exists( OrderCache::class ) && function_exists( 'wc_get_container' ) && OrderUtil::orders_cache_usage_is_enabled() ) {
			wc_get_container()->get( OrderCache::class )->remove( $order_id );
		}

		$order = wc_get_order( $order_id );

		return $order instanceof \WC_Order ? $order : null;
	}

	/**
	 * Order meta as text ("" for a missing or non-scalar value).
	 *
	 * @param \WC_Order $order Order.
	 * @param string    $key   Meta key.
	 */
	public static function meta( \WC_Order $order, string $key ): string {
		$value = $order->get_meta( $key, true );

		return is_string( $value ) || is_int( $value ) || is_float( $value ) ? (string) $value : '';
	}

	/**
	 * Current reference.
	 *
	 * @param \WC_Order $order Order.
	 */
	public static function reference( \WC_Order $order ): string {
		$value = $order->get_meta( Keys::META_REFERENCE, true );

		return is_string( $value ) ? $value : '';
	}

	/**
	 * All references of the order (current and earlier attempts).
	 *
	 * @param \WC_Order $order Order.
	 * @return list<string>
	 */
	public static function references( \WC_Order $order ): array {
		$value = $order->get_meta( Keys::META_REFERENCES, true );
		$out   = array();
		foreach ( is_array( $value ) ? $value : array() as $ref ) {
			if ( is_string( $ref ) && Reference::is_valid( $ref ) ) {
				$out[] = $ref;
			}
		}

		return $out;
	}

	/**
	 * Starts a new attempt: new reference, attempt number, mode (SR-WFP-05, SR-WFP-11).
	 *
	 * @param \WC_Order $order Order.
	 * @param string    $mode  Mode.
	 * @param int       $now   Unix time.
	 * @return string New reference.
	 */
	public static function new_attempt( \WC_Order $order, string $mode, int $now ): string {
		$previous  = (int) self::meta( $order, Keys::META_ATTEMPT );
		$attempt   = Reference::next_attempt( $previous, $now );
		$reference = Reference::build( $order->get_id(), $attempt );

		$list   = self::references( $order );
		$list[] = $reference;
		$list   = array_slice( $list, -Reference::MAX_KEPT );

		$order->update_meta_data( Keys::META_ATTEMPT, (string) $attempt );
		$order->update_meta_data( Keys::META_REFERENCE, $reference );
		$order->update_meta_data( Keys::META_REFERENCES, $list );
		$order->update_meta_data( Keys::META_MODE, $mode );

		return $reference;
	}

	/**
	 * Mode of the order (live or test); "" when the module never started a payment for it.
	 *
	 * @param \WC_Order $order Order.
	 */
	public static function mode( \WC_Order $order ): string {
		$value = $order->get_meta( Keys::META_MODE, true );

		return in_array( $value, array( Keys::MODE_LIVE, Keys::MODE_TEST ), true ) ? (string) $value : '';
	}

	/**
	 * History entries (newest last).
	 *
	 * @param \WC_Order $order Order.
	 * @return list<array<string, mixed>>
	 */
	public static function history( \WC_Order $order ): array {
		$value = $order->get_meta( Keys::META_HISTORY, true );
		$out   = array();
		foreach ( is_array( $value ) ? $value : array() as $entry ) {
			if ( is_array( $entry ) ) {
				$row = array();
				foreach ( $entry as $k => $v ) {
					$row[ (string) $k ] = $v;
				}
				$out[] = $row;
			}
		}

		return $out;
	}

	/**
	 * Adds a history entry (SR-WFP-27). Max 20 entries.
	 *
	 * @param \WC_Order            $order Order.
	 * @param array<string, mixed> $entry Entry: source, status, reason_code, reference, user.
	 */
	public static function add_history( \WC_Order $order, array $entry ): void {
		$entry['time']    = time();
		$entry['request'] = self::request_id();
		$list             = self::history( $order );
		$list[]           = $entry;
		$order->update_meta_data( Keys::META_HISTORY, array_slice( $list, -self::MAX_HISTORY ) );
	}

	/**
	 * Last stored status of a reference (from the history), or "".
	 *
	 * @param \WC_Order $order     Order.
	 * @param string    $reference Reference.
	 */
	public static function last_status_of( \WC_Order $order, string $reference ): string {
		$last = '';
		foreach ( self::history( $order ) as $entry ) {
			if ( ( $entry['reference'] ?? '' ) === $reference && isset( $entry['status'] ) && is_string( $entry['status'] ) && 'refund' !== ( $entry['source'] ?? '' ) ) {
				$last = $entry['status'];
			}
		}

		return $last;
	}

	/**
	 * Stores the last status and the display fields of an event (sanitised, SR-WFP-14).
	 *
	 * @param \WC_Order    $order Order.
	 * @param PaymentEvent $event Event.
	 */
	public static function store_event( \WC_Order $order, PaymentEvent $event ): void {
		$order->update_meta_data( Keys::META_STATUS, $event->status );
		$order->update_meta_data( Keys::META_REASON_CODE, $event->reason_code );
		if ( '' !== $event->card_mask ) {
			$order->update_meta_data( Keys::META_CARD_MASK, $event->card_mask );
		}
		if ( '' !== $event->payment_system ) {
			$order->update_meta_data( Keys::META_PAYMENT_SYSTEM, $event->payment_system );
		}
		if ( '' !== $event->fee ) {
			$order->update_meta_data( Keys::META_FEE, $event->fee );
		}
	}

	/**
	 * Request id of the core log (correlation in notes and history).
	 */
	public static function request_id(): string {
		if ( class_exists( \Dextora\Core\Support\RequestId::class ) ) {
			try {
				return \Dextora\Core\Support\RequestId::get();
			} catch ( \Throwable $e ) {
				unset( $e );
			}
		}

		return '';
	}
}
