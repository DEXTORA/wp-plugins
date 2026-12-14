<?php
/**
 * Check digit algorithms of Ukrainian codes and of the IBAN.
 *
 * @package Dextora\Core
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\Core\Lib\Validate;

defined( 'ABSPATH' ) || exit;

/**
 * Pure check digit functions. They take digits only; Validators does the input checks.
 *
 * Source ids [Sx] point to docs/SOURCES.md.
 */
final class Checksum {

	/**
	 * Base weights of the EDRPOU check digit.
	 */
	private const EDRPOU_WEIGHTS = array( 1, 2, 3, 4, 5, 6, 7 );

	/**
	 * EDRPOU weights when the first digit is 3, 4 or 5 (codes 30000000–59999999).
	 */
	private const EDRPOU_WEIGHTS_345 = array( 7, 1, 2, 3, 4, 5, 6 );

	/**
	 * Weights of the RNOKPP check digit on digits 1–9.
	 */
	private const RNOKPP_WEIGHTS = array( -1, 5, 7, 9, 4, 6, 10, 5, 7 );

	/**
	 * EDRPOU check digit (8th digit) of the first 7 digits.
	 *
	 * Algorithm (python-stdnum `ua/edrpou` [S21]; no official text of the tax
	 * service was found, docs/modules/ua-b2b.md §7.1):
	 * 1. Weights 1..7; when the first digit is 3, 4 or 5, weights 7,1,2,3,4,5,6.
	 * 2. S = Σ d·w. When S mod 11 < 10, the check digit is S mod 11.
	 * 3. Else add 2 to each weight (second pass), S2 = Σ d·(w+2); check digit = (S2 mod 11) mod 10.
	 *
	 * @param string $first7 Exactly 7 ASCII digits.
	 * @throws \InvalidArgumentException When the input is not 7 digits.
	 */
	public static function edrpou_check_digit( string $first7 ): int {
		$digits = self::digits( $first7, 7 );
		$base   = in_array( $digits[0], array( 3, 4, 5 ), true ) ? self::EDRPOU_WEIGHTS_345 : self::EDRPOU_WEIGHTS;

		$sum = self::weighted_sum( $digits, $base );
		if ( $sum % 11 < 10 ) {
			return $sum % 11;
		}

		$second = array_map(
			static function ( int $weight ): int {
				return $weight + 2;
			},
			$base
		);

		return ( self::weighted_sum( $digits, $second ) % 11 ) % 10;
	}

	/**
	 * RNOKPP check digit (10th digit) of the first 9 digits.
	 *
	 * Algorithm (python-stdnum `ua/rntrc` [S22], docs/modules/ua-b2b.md §7.2):
	 * weights -1,5,7,9,4,6,10,5,7; check digit = (Σ mod 11) mod 10.
	 * The sum can be negative (first weight -1), so the modulo is taken as the
	 * mathematical (non-negative) remainder, like Python's `%` in the reference.
	 *
	 * @param string $first9 Exactly 9 ASCII digits.
	 * @throws \InvalidArgumentException When the input is not 9 digits.
	 */
	public static function rnokpp_check_digit( string $first9 ): int {
		$sum = self::weighted_sum( self::digits( $first9, 9 ), self::RNOKPP_WEIGHTS );

		return ( ( ( $sum % 11 ) + 11 ) % 11 ) % 10;
	}

	/**
	 * ISO 7064 MOD 97-10 remainder of an IBAN (ISO 13616, [S31]).
	 *
	 * Steps: move the first 4 characters to the end, replace each letter by
	 * two digits (A = 10 … Z = 35), take the number modulo 97. A valid IBAN
	 * gives 1. The number is processed in chunks, so no big-integer extension
	 * is needed.
	 *
	 * @param string $iban Upper-case IBAN, A–Z and 0–9 only, at least 5 characters.
	 * @throws \InvalidArgumentException When the input has other characters.
	 */
	public static function iban_mod97( string $iban ): int {
		if ( 1 !== preg_match( '/^[A-Z0-9]{5,}$/', $iban ) ) {
			throw new \InvalidArgumentException( 'IBAN must contain A-Z and 0-9 only.' );
		}

		// substr() can return false on PHP 7.4; the length check above makes both parts non-empty.
		$rearranged = (string) substr( $iban, 4 ) . (string) substr( $iban, 0, 4 );
		$numeric    = '';
		foreach ( str_split( $rearranged ) as $char ) {
			$numeric .= ctype_digit( $char ) ? $char : (string) ( ord( $char ) - 55 );
		}

		$remainder = 0;
		foreach ( str_split( $numeric, 7 ) as $chunk ) {
			$remainder = (int) ( ( (string) $remainder ) . $chunk ) % 97;
		}

		return $remainder;
	}

	/**
	 * Two check digits of an IBAN for a country code and a BBAN.
	 *
	 * @param string $country Two upper-case letters.
	 * @param string $bban    Upper-case BBAN, A–Z and 0–9 only.
	 * @throws \InvalidArgumentException When the input has other characters.
	 */
	public static function iban_check_digits( string $country, string $bban ): string {
		$remainder = self::iban_mod97( $country . '00' . $bban );

		return str_pad( (string) ( 98 - $remainder ), 2, '0', STR_PAD_LEFT );
	}

	/**
	 * Splits a digit string into integers.
	 *
	 * @param string $value  ASCII digits.
	 * @param int    $length Required length.
	 * @return array<int, int>
	 * @throws \InvalidArgumentException When the value is not $length digits.
	 */
	private static function digits( string $value, int $length ): array {
		if ( strlen( $value ) !== $length || ! ctype_digit( $value ) ) {
			throw new \InvalidArgumentException( 'Wrong number of digits.' );
		}

		return array_map( 'intval', str_split( $value ) );
	}

	/**
	 * Sum of digit × weight.
	 *
	 * @param array<int, int> $digits  Digits.
	 * @param array<int, int> $weights Weights, at least as many as digits.
	 */
	private static function weighted_sum( array $digits, array $weights ): int {
		$sum = 0;
		foreach ( $digits as $i => $digit ) {
			$sum += $digit * $weights[ $i ];
		}

		return $sum;
	}
}
