<?php
/**
 * Checksum validators used by the settings field types (MODULE-API.md §6).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Settings;

use Dextora\Core\Lib\Validate\Checksum;

defined( 'ABSPATH' ) || exit;

/**
 * IBAN (ISO 13616 mod-97) and EDRPOU (python-stdnum ua/edrpou [S21]) checks.
 * The check digit algorithms live in the shared library
 * (Dextora\Core\Lib\Validate\Checksum); this class adds the strict input
 * form of the settings field types and the per-country IBAN length.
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

		return 1 === Checksum::iban_mod97( $iban );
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

		return Checksum::edrpou_check_digit( (string) substr( $code, 0, 7 ) ) === (int) $code[7];
	}
}
