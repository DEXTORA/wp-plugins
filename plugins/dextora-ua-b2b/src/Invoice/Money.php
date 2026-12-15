<?php
/**
 * Integer money helpers (SECURITY.md §9 rule 6): no float math on amounts.
 *
 * @package Dextora\B2B
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Invoice;

defined( 'ABSPATH' ) || exit;

/**
 * Parses decimal strings into minor units and formats minor units for the invoice.
 */
final class Money {

	/**
	 * Converts a decimal amount ("1547.36", "12", "-3.5") to minor units (kopiyky).
	 * Values with more than 2 decimals are rounded half up on the third digit.
	 *
	 * @param mixed $value Amount as WooCommerce returns it (string, int or float).
	 * @return int|null Minor units, or null when the value is not a number.
	 */
	public static function to_minor( $value ): ?int {
		if ( is_int( $value ) ) {
			return $value * 100;
		}

		if ( is_float( $value ) ) {
			if ( ! is_finite( $value ) ) {
				return null;
			}
			// Fixed 6-decimal text avoids the binary error of float math.
			$value = number_format( $value, 6, '.', '' );
		}

		if ( ! is_string( $value ) ) {
			return null;
		}

		$value = trim( $value );
		if ( 1 !== preg_match( '/^(-?)(\d{1,15})(?:\.(\d+))?$/D', $value, $m ) ) {
			return null;
		}

		$negative = '-' === $m[1];
		$whole    = (int) $m[2];
		$fraction = isset( $m[3] ) ? $m[3] : '';
		$cents    = (int) substr( str_pad( $fraction, 2, '0' ), 0, 2 );
		$round_up = strlen( $fraction ) > 2 && (int) $fraction[2] >= 5;
		$minor    = $whole * 100 + $cents + ( $round_up ? 1 : 0 );

		return $negative ? -$minor : $minor;
	}

	/**
	 * Formats minor units as Ukrainian text: "1 547,36" (plain spaces: the QR charset has no NBSP).
	 *
	 * @param int $minor Minor units.
	 */
	public static function format( int $minor ): string {
		$sign  = $minor < 0 ? '-' : '';
		$minor = abs( $minor );
		$whole = intdiv( $minor, 100 );
		$cents = $minor % 100;

		return $sign . number_format( (float) $whole, 0, ',', ' ' ) . ',' . str_pad( (string) $cents, 2, '0', STR_PAD_LEFT );
	}
}
