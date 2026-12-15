<?php
/**
 * Money as integer minor units (SECURITY.md §9 rule 6, SR-WFP-13, SR-WFP-24).
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Payments;

defined( 'ABSPATH' ) || exit;

/**
 * Strict parse and format. No float arithmetic on amounts.
 */
final class Amount {

	/**
	 * Decimal places of the supported currencies (UAH, USD, EUR).
	 */
	public const DECIMALS = 2;

	/**
	 * Largest accepted amount in major units (10 digits).
	 */
	private const PATTERN = '/^(0|[1-9][0-9]{0,9})(\.([0-9]{1,2}))?$/D';

	/**
	 * Parses a decimal amount ("1547.36", "100", 100, 1547.36) into minor units.
	 *
	 * A float goes through its PHP text form; a float that does not give a plain decimal
	 * with at most 2 decimals (for example 1.234) is rejected.
	 *
	 * @param mixed $value Amount.
	 * @return int|null Minor units, or null when the value does not match the strict pattern.
	 */
	public static function to_minor( $value ): ?int {
		if ( is_int( $value ) ) {
			$value = (string) $value;
		} elseif ( is_float( $value ) && is_finite( $value ) ) {
			$value = (string) $value;
		}

		if ( ! is_string( $value ) || 1 !== preg_match( self::PATTERN, $value, $m ) ) {
			return null;
		}

		$fraction = isset( $m[3] ) ? str_pad( $m[3], self::DECIMALS, '0' ) : '00';

		return (int) $m[1] * 100 + (int) $fraction;
	}

	/**
	 * Provider format of an amount: "1547.36", always 2 decimals, "." separator.
	 *
	 * @param int $minor Minor units (>= 0).
	 */
	public static function format( int $minor ): string {
		$minor = max( 0, $minor );

		return (string) sprintf( '%d.%02d', intdiv( $minor, 100 ), $minor % 100 );
	}

	/**
	 * Minor units of a WooCommerce stored amount (string with the shop decimals, or a float).
	 * Rounds half up to 2 decimals on the text, not on a float product.
	 *
	 * @param mixed $value Stored amount.
	 * @return int|null
	 */
	public static function from_store( $value ): ?int {
		if ( is_int( $value ) ) {
			return $value * 100;
		}
		if ( is_float( $value ) && is_finite( $value ) ) {
			$value = number_format( $value, 6, '.', '' );
		}
		if ( ! is_string( $value ) || 1 !== preg_match( '/^(-?)([0-9]{1,12})(?:\.([0-9]+))?$/D', trim( $value ), $m ) ) {
			return null;
		}

		$fraction = isset( $m[3] ) ? $m[3] : '';
		$minor    = (int) $m[2] * 100 + (int) str_pad( (string) substr( $fraction, 0, 2 ), 2, '0' );
		if ( strlen( $fraction ) > 2 && (int) $fraction[2] >= 5 ) {
			++$minor;
		}

		return '-' === $m[1] ? -$minor : $minor;
	}
}
