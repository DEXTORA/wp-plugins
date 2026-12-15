<?php
/**
 * Payment purpose template (spec §3, §7.4).
 *
 * @package Dextora\B2B
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Invoice;

defined( 'ABSPATH' ) || exit;

/**
 * Expands only {number}, {date} and {vat} from server values. No buyer input reaches the purpose (5-T).
 */
final class Purpose {

	/**
	 * Highest amount of the NBU QR code: 999 999 999,99 [S20].
	 */
	public const MAX_AMOUNT_MINOR = 99999999999;

	/**
	 * Placeholders.
	 */
	public const PLACEHOLDERS = array( '{number}', '{date}', '{vat}' );

	/**
	 * True when the template has no braces except the known placeholders.
	 *
	 * @param string $template Template.
	 */
	public static function is_valid_template( string $template ): bool {
		$rest = str_replace( self::PLACEHOLDERS, '', $template );

		return false === strpos( $rest, '{' ) && false === strpos( $rest, '}' );
	}

	/**
	 * Expands the template. Control characters and line breaks become spaces (AC-B2B-07).
	 *
	 * @param string $template Template.
	 * @param string $number   Invoice number.
	 * @param string $date     Invoice date (dd.mm.yyyy).
	 * @param string $vat      VAT text.
	 */
	public static function expand( string $template, string $number, string $date, string $vat ): string {
		$text = str_replace( self::PLACEHOLDERS, array( $number, $date, $vat ), $template );
		$text = (string) preg_replace( '/[\x00-\x1F\x7F]+/', ' ', $text );

		return trim( (string) preg_replace( '/ {2,}/', ' ', $text ) );
	}

	/**
	 * VAT text of the invoice and the purpose. Fixed Ukrainian text (I18N.md §2).
	 *
	 * @param bool $vat_payer Supplier is a VAT payer.
	 * @param int  $vat_minor VAT amount in kopiyky.
	 */
	public static function vat_text( bool $vat_payer, int $vat_minor ): string {
		if ( ! $vat_payer ) {
			return 'без ПДВ';
		}

		return 'у т.ч. ПДВ ' . Money::format( $vat_minor ) . ' грн';
	}
}
