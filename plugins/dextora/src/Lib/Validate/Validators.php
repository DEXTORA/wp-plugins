<?php
/**
 * Validators of the shared PHP library: dextora()->validate() (MODULE-API.md §8).
 *
 * @package Dextora\Core
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\Core\Lib\Validate;

defined( 'ABSPATH' ) || exit;

/**
 * Checks and normalises codes, IBANs and phone numbers (threat model core SR-CORE-46).
 *
 * Every method takes an untrusted value of any type and returns the normalised
 * value as a string, or null when the value is not valid. A method never throws
 * on bad input. Codes stay strings, so leading zeros are kept.
 *
 * Example: `null !== dextora()->validate()->edrpou( $code )`.
 *
 * Source ids [Sx] point to docs/SOURCES.md.
 */
final class Validators {

	/**
	 * Inputs longer than this (in bytes) are rejected before any processing.
	 */
	public const MAX_INPUT_BYTES = 64;

	/**
	 * Separators that people type inside codes and phone numbers:
	 * space, tab, no-break space (U+00A0), narrow no-break space (U+202F), hyphen.
	 */
	private const CODE_SEPARATORS = '/[ \t\x{00A0}\x{202F}\-]/u';

	/**
	 * Extra separators of phone numbers: brackets and dots.
	 */
	private const PHONE_SEPARATORS = '/[ \t\x{00A0}\x{202F}\-().]/u';

	/**
	 * White space inside an IBAN (paper format groups of 4).
	 */
	private const IBAN_SEPARATORS = '/[\s\x{00A0}\x{202F}]/u';

	/**
	 * EDRPOU: 8 digits with the check digit of Checksum::edrpou_check_digit() [S21].
	 *
	 * Spaces and hyphens are removed first (ua-b2b SR-B2B-01).
	 *
	 * @param mixed $code Untrusted value.
	 * @return string|null The 8 digits, or null when not valid.
	 */
	public function edrpou( $code ): ?string {
		$digits = $this->strip( $code, self::CODE_SEPARATORS );
		if ( null === $digits || 1 !== preg_match( '/^[0-9]{8}$/D', $digits ) ) {
			return null;
		}

		return Checksum::edrpou_check_digit( (string) substr( $digits, 0, 7 ) ) === (int) $digits[7] ? $digits : null;
	}

	/**
	 * RNOKPP (individual tax number): 10 digits with the check digit of
	 * Checksum::rnokpp_check_digit() [S22].
	 *
	 * Digits 1–5 relate to the birth date [S23]; the library does not decode
	 * them, because no module needs it (ua-b2b.md §7.2).
	 *
	 * @param mixed $code Untrusted value.
	 * @return string|null The 10 digits, or null when not valid.
	 */
	public function rnokpp( $code ): ?string {
		$digits = $this->strip( $code, self::CODE_SEPARATORS );
		if ( null === $digits || 1 !== preg_match( '/^[0-9]{10}$/D', $digits ) ) {
			return null;
		}

		return Checksum::rnokpp_check_digit( (string) substr( $digits, 0, 9 ) ) === (int) $digits[9] ? $digits : null;
	}

	/**
	 * Any IBAN (field type `iban`, MODULE-API.md §6): upper case, no spaces,
	 * ISO 13616 structure (2 letters, 2 check digits, 11–30 letters or digits,
	 * 15–34 characters in total) and the ISO 7064 MOD 97-10 check [S31].
	 *
	 * The country-specific length is not checked here; use iban_ua() for Ukraine.
	 *
	 * @param mixed $iban Untrusted value.
	 * @return string|null The IBAN in electronic format, or null when not valid.
	 */
	public function iban( $iban ): ?string {
		$value = $this->strip( $iban, self::IBAN_SEPARATORS );
		if ( null === $value ) {
			return null;
		}

		$value = strtoupper( $value );
		if ( 1 !== preg_match( '/^[A-Z]{2}[0-9]{2}[A-Z0-9]{11,30}$/D', $value ) ) {
			return null;
		}

		// Check digits 00, 01 and 99 are never issued (MOD 97-10 gives 02–98).
		if ( in_array( substr( $value, 2, 2 ), array( '00', '01', '99' ), true ) ) {
			return null;
		}

		return 1 === Checksum::iban_mod97( $value ) ? $value : null;
	}

	/**
	 * Ukrainian IBAN: `UA`, 2 check digits, 6-digit NBU bank id, 19-character
	 * account number, 29 characters in total, MOD 97-10 check [S31].
	 *
	 * @param mixed $iban Untrusted value.
	 * @return string|null The IBAN in electronic format, or null when not valid.
	 */
	public function iban_ua( $iban ): ?string {
		$value = $this->iban( $iban );
		if ( null === $value || 1 !== preg_match( '/^UA[0-9]{8}[A-Z0-9]{19}$/D', $value ) ) {
			return null;
		}

		return $value;
	}

	/**
	 * Ukrainian phone number, normalised to E.164: `+380` and 9 digits [S30].
	 *
	 * Accepted input forms (after removing spaces, hyphens, brackets and dots):
	 * `+380XXXXXXXXX`, `00380XXXXXXXXX`, `380XXXXXXXXX`, `0XXXXXXXXX`.
	 * The national number must not start with 0.
	 *
	 * @param mixed $phone Untrusted value.
	 * @return string|null `+380XXXXXXXXX`, or null when not valid.
	 */
	public function phone_ua( $phone ): ?string {
		$value = $this->strip( $phone, self::PHONE_SEPARATORS );
		if ( null === $value ) {
			return null;
		}

		if ( 1 !== preg_match( '/^(?:\+380|00380|380|0)([1-9][0-9]{8})$/D', $value, $match ) ) {
			return null;
		}

		return '+380' . $match[1];
	}

	/**
	 * Removes separators from a string value.
	 *
	 * @param mixed            $value   Untrusted value.
	 * @param non-empty-string $pattern PCRE pattern (with the u modifier) of the characters to remove.
	 * @return string|null The value without separators, or null for a non-string,
	 *                     over-long or invalid UTF-8 value.
	 */
	private function strip( $value, string $pattern ): ?string {
		if ( ! is_string( $value ) || strlen( $value ) > self::MAX_INPUT_BYTES ) {
			return null;
		}

		// With the u modifier, preg_replace() returns null for invalid UTF-8.
		$stripped = preg_replace( $pattern, '', $value );

		return is_string( $stripped ) ? $stripped : null;
	}
}
