<?php
/**
 * Format of orderReference: "<order id>-<attempt number>" (SR-WFP-05, spec §7.1).
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Payments;

defined( 'ABSPATH' ) || exit;

/**
 * The attempt number is the Unix time of the attempt, and always higher than the previous one.
 * Reason: WayForPay refuses a reference that it saw before ("Duplicate Order ID", reason code 1112,
 * sandbox 2026-12-15). A plain counter repeats on a staging copy of the shop, after a database
 * reset, and on the shared public test merchant. The order id (not the order number) keeps the
 * reference free of characters from custom order number plugins (threat model 2-T2 proposal).
 */
final class Reference {

	public const PATTERN = '/^([1-9][0-9]{0,19})-([1-9][0-9]{0,19})$/D';

	/**
	 * Max references kept per order (current + earlier attempts).
	 */
	public const MAX_KEPT = 20;

	/**
	 * Tells whether a value has the reference format.
	 *
	 * @param mixed $value Value.
	 */
	public static function is_valid( $value ): bool {
		return is_string( $value ) && 1 === preg_match( self::PATTERN, $value );
	}

	/**
	 * Order id in a reference, or 0.
	 *
	 * @param mixed $value Reference.
	 */
	public static function order_id( $value ): int {
		if ( ! is_string( $value ) || 1 !== preg_match( self::PATTERN, $value, $m ) ) {
			return 0;
		}

		return (int) $m[1];
	}

	/**
	 * Next attempt number: the current time, or the previous number + 1 when that is higher.
	 *
	 * @param int $previous Previous attempt number (0 for none).
	 * @param int $now      Current Unix time.
	 */
	public static function next_attempt( int $previous, int $now ): int {
		return max( $now, $previous + 1 );
	}

	/**
	 * Builds a reference.
	 *
	 * @param int $order_id Order id.
	 * @param int $attempt  Attempt number.
	 */
	public static function build( int $order_id, int $attempt ): string {
		return $order_id . '-' . $attempt;
	}
}
