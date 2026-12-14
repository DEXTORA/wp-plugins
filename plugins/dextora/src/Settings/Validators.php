<?php
/**
 * Checksum validators used by the settings field types (MODULE-API.md §6).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * IBAN (ISO 13616 mod-97) and EDRPOU (python-stdnum ua/edrpou [S21]) checks.
 *
 * @security-critical
 */
final class Validators {

	/**
	 * IBAN length per country for the countries that DEXTORA markets use.
	 */
	public const IBAN_LENGTHS = array(
		'UA' => 29,
		'PL' => 28,
		'BG' => 22,
		'DE' => 22,
	);

	/**
	 * Normalises an IBAN: upper case, no spaces.
	 *
	 * @param string $iban IBAN.
	 */
	public static function normalise_iban( string $iban ): string {
		return strtoupper( (string) preg_replace( '/\s+/', '', $iban ) );
	}

	/**
	 * Checks an IBAN by format, known country length and mod-97.
	 *
	 * @param string $iban    Normalised IBAN.
	 * @param string $country Required country code, or '' for any.
	 */
	public static function iban( string $iban, string $country = '' ): bool {
		if ( 1 !== preg_match( '/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/D', $iban ) ) {
			return false;
		}

		$code = substr( $iban, 0, 2 );

		if ( '' !== $country && strtoupper( $country ) !== $code ) {
			return false;
		}

		if ( isset( self::IBAN_LENGTHS[ $code ] ) && strlen( $iban ) !== self::IBAN_LENGTHS[ $code ] ) {
			return false;
		}

		$moved   = (string) substr( $iban, 4 ) . (string) substr( $iban, 0, 4 );
		$numeric = '';
		$length  = strlen( $moved );

		for ( $i = 0; $i < $length; $i++ ) {
			$char     = $moved[ $i ];
			$numeric .= ctype_alpha( $char ) ? (string) ( ord( $char ) - 55 ) : $char;
		}

		$remainder = 0;
		$length    = strlen( $numeric );

		for ( $i = 0; $i < $length; $i++ ) {
			$remainder = ( $remainder * 10 + (int) $numeric[ $i ] ) % 97;
		}

		return 1 === $remainder;
	}

	/**
	 * Checks an EDRPOU code: 8 digits and the check digit (ua-b2b.md §7.1).
	 *
	 * @param string $code Code as a string (leading zeros stay).
	 */
	public static function edrpou( string $code ): bool {
		if ( 1 !== preg_match( '/^\d{8}$/D', $code ) ) {
			return false;
		}

		$digits  = array_map( 'intval', str_split( $code ) );
		$weights = in_array( $digits[0], array( 3, 4, 5 ), true ) ? array( 7, 1, 2, 3, 4, 5, 6 ) : array( 1, 2, 3, 4, 5, 6, 7 );

		$sum = 0;
		for ( $i = 0; $i < 7; $i++ ) {
			$sum += $digits[ $i ] * $weights[ $i ];
		}

		$check = $sum % 11;

		if ( 10 === $check ) {
			$sum = 0;
			for ( $i = 0; $i < 7; $i++ ) {
				$sum += $digits[ $i ] * ( $weights[ $i ] + 2 );
			}
			$check = ( $sum % 11 ) % 10;
		}

		return $check === $digits[7];
	}
}
