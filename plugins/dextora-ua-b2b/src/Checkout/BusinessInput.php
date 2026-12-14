<?php
/**
 * Server-side checks of the business fields (spec §2, §7.1–§7.3; SR-B2B-01, SR-B2B-02, SR-B2B-03).
 *
 * @package Dextora\B2B
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Checkout;

use Dextora\Core\Lib\Validate\Validators;

defined( 'ABSPATH' ) || exit;

/**
 * Same rules for the classic and the block checkout. Error codes only; texts come from Messages.
 */
final class BusinessInput {

	public const ERR_TAX_REQUIRED     = 'tax_code_required';
	public const ERR_TAX_INVALID      = 'tax_code_invalid';
	public const ERR_VAT_INVALID      = 'vat_number_invalid';
	public const ERR_COMPANY_REQUIRED = 'company_required';
	public const ERR_COMPANY_LONG     = 'company_too_long';
	public const ERR_PHONE_INVALID    = 'phone_invalid';

	/**
	 * Max length of the buyer company name (threat model 1-D proposal).
	 */
	public const MAX_COMPANY = 255;

	/**
	 * Max raw input length of a code field before any check.
	 */
	private const MAX_RAW = 64;

	/**
	 * Core validators.
	 *
	 * @var Validators
	 */
	private Validators $validators;

	/**
	 * Constructor.
	 *
	 * @param Validators $validators Core validators.
	 */
	public function __construct( Validators $validators ) {
		$this->validators = $validators;
	}

	/**
	 * Tax code: 8 digits → EDRPOU check, 10 digits → RNOKPP check; spaces and dashes removed.
	 *
	 * @param mixed $raw Raw value.
	 * @return string|null The digits, or null when not valid.
	 */
	public function tax_code( $raw ): ?string {
		$digits = self::strip( $raw );
		if ( null === $digits ) {
			return null;
		}

		if ( 8 === strlen( $digits ) ) {
			return $this->validators->edrpou( $digits );
		}
		if ( 10 === strlen( $digits ) ) {
			return $this->validators->rnokpp( $digits );
		}

		return null;
	}

	/**
	 * VAT payer number: 12 digits; for a legal entity (8-digit tax code) digits 1–7 equal the
	 * EDRPOU digits 1–7 [S24]. The control digit algorithm is not public, so it is not checked.
	 *
	 * @param mixed  $raw      Raw value.
	 * @param string $tax_code Valid tax code ("" when unknown).
	 * @return string|null The digits, or null when not valid.
	 */
	public function vat_number( $raw, string $tax_code ): ?string {
		$digits = self::strip( $raw );
		if ( null === $digits || 12 !== strlen( $digits ) ) {
			return null;
		}

		if ( 8 === strlen( $tax_code ) && substr( $digits, 0, 7 ) !== substr( $tax_code, 0, 7 ) ) {
			return null;
		}

		return $digits;
	}

	/**
	 * Ukrainian phone: +380 and 9 digits [S30].
	 *
	 * @param mixed $raw Raw value.
	 * @return string|null "+380XXXXXXXXX", or null when not valid.
	 */
	public function phone( $raw ): ?string {
		return $this->validators->phone_ua( $raw );
	}

	/**
	 * Checks the business values of one checkout.
	 *
	 * @param array<string, mixed> $input       Keys: is_business (bool), company, tax_code, vat_number.
	 * @param bool                 $vat_enabled The VAT field is on.
	 * @return array{values: array{is_business: bool, company: string, tax_code: string, vat_number: string}, errors: array<string, string>}
	 *         Values to store (empty when the switch is off) and errors by field (tax_code, vat_number, company).
	 */
	public function check( array $input, bool $vat_enabled ): array {
		$values = array(
			'is_business' => false,
			'company'     => '',
			'tax_code'    => '',
			'vat_number'  => '',
		);
		$errors = array();

		$is_business = isset( $input['is_business'] ) && self::truthy( $input['is_business'] );

		// SR-B2B-02: with the switch off, the business values are ignored and not stored.
		if ( ! $is_business ) {
			return array(
				'values' => $values,
				'errors' => $errors,
			);
		}

		$values['is_business'] = true;

		$company = isset( $input['company'] ) && is_string( $input['company'] ) ? trim( $input['company'] ) : '';
		if ( '' === $company ) {
			$errors['company'] = self::ERR_COMPANY_REQUIRED;
		} elseif ( mb_strlen( $company, 'UTF-8' ) > self::MAX_COMPANY ) {
			$errors['company'] = self::ERR_COMPANY_LONG;
		} else {
			$values['company'] = $company;
		}

		$raw_code = $input['tax_code'] ?? '';
		if ( null === self::strip( $raw_code ) || '' === self::strip( $raw_code ) ) {
			$errors['tax_code'] = '' === self::strip( $raw_code ) ? self::ERR_TAX_REQUIRED : self::ERR_TAX_INVALID;
		} else {
			$code = $this->tax_code( $raw_code );
			if ( null === $code ) {
				$errors['tax_code'] = self::ERR_TAX_INVALID;
			} else {
				$values['tax_code'] = $code;
			}
		}

		if ( $vat_enabled ) {
			$raw_vat = $input['vat_number'] ?? '';
			if ( '' !== self::strip( $raw_vat ) ) {
				$vat = $this->vat_number( $raw_vat, $values['tax_code'] );
				if ( null === $vat ) {
					$errors['vat_number'] = self::ERR_VAT_INVALID;
				} else {
					$values['vat_number'] = $vat;
				}
			}
		}

		return array(
			'values' => $values,
			'errors' => $errors,
		);
	}

	/**
	 * Removes spaces and dashes. Returns null for non-digit input or an over-long value.
	 *
	 * @param mixed $raw Raw value.
	 */
	public static function strip( $raw ): ?string {
		if ( is_int( $raw ) ) {
			$raw = (string) $raw;
		}
		if ( ! is_string( $raw ) || strlen( $raw ) > self::MAX_RAW ) {
			return null;
		}

		$value = (string) preg_replace( '/[\s\x{00A0}\x{202F}\-]+/u', '', $raw );

		return 1 === preg_match( '/^\d*$/D', $value ) ? $value : null;
	}

	/**
	 * Checkbox value: true, 1, "1", "yes", "on", "true".
	 *
	 * @param mixed $value Value.
	 */
	public static function truthy( $value ): bool {
		if ( is_bool( $value ) ) {
			return $value;
		}
		if ( is_int( $value ) ) {
			return 1 === $value;
		}

		return is_string( $value ) && in_array( strtolower( $value ), array( '1', 'yes', 'on', 'true' ), true );
	}
}
