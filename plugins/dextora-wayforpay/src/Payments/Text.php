<?php
/**
 * Text cleaning for signed fields and for provider text that the module shows (SR-WFP-04, SR-WFP-14).
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Payments;

defined( 'ABSPATH' ) || exit;

/**
 * Pure functions.
 */
final class Text {

	/**
	 * Max length of a product name: "Each elements from productName must have length from 1 to 255 chars"
	 * (sandbox answer, reason code 1109, checked 2026-12-15; W-5).
	 */
	public const MAX_PRODUCT_NAME = 255;

	/**
	 * Max length of the refund comment (W-5 open: the provider limit is not documented; safe value).
	 */
	public const MAX_COMMENT = 255;

	/**
	 * Max length of a display field from the provider (reason, bank name, payment system).
	 */
	public const MAX_DISPLAY = 255;

	/**
	 * Product name for the signed Purchase fields: no tags, no ";", no control characters, max 255 characters.
	 *
	 * @param string $name     Raw name.
	 * @param string $fallback Name when nothing is left.
	 */
	public static function product_name( string $name, string $fallback ): string {
		$name = self::plain( $name );
		$name = self::cut( $name, self::MAX_PRODUCT_NAME );

		return '' === $name ? self::cut( self::plain( $fallback ), self::MAX_PRODUCT_NAME ) : $name;
	}

	/**
	 * Refund comment: same rules as a product name, own limit.
	 *
	 * @param string $comment Raw comment.
	 */
	public static function comment( string $comment ): string {
		return self::cut( self::plain( $comment ), self::MAX_COMMENT );
	}

	/**
	 * Display text from an unsigned provider field: plain text, max 255 characters.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function display( $value ): string {
		if ( is_int( $value ) || is_float( $value ) ) {
			$value = (string) $value;
		}
		if ( ! is_string( $value ) ) {
			return '';
		}

		return self::cut( self::plain( $value ), self::MAX_DISPLAY );
	}

	/**
	 * Masked card number: only digits, "*" and at most 4 + 4 visible digits (SR-WFP-31).
	 *
	 * @param mixed $value Raw cardPan.
	 */
	public static function card_mask( $value ): string {
		if ( ! is_string( $value ) || 1 !== preg_match( '/^([0-9]{0,6})[*xX]{2,}([0-9]{0,4})$/D', $value, $m ) ) {
			return '';
		}

		$head = (string) substr( $m[1], 0, 4 );

		return $head . '******' . $m[2];
	}

	/**
	 * Plain text: tags removed, entities decoded, ";" and control characters replaced by spaces.
	 *
	 * @param string $text Text.
	 */
	public static function plain( string $text ): string {
		$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$text = (string) preg_replace( '/<[^>]*>/', '', $text );
		$text = (string) preg_replace( '/[;\x00-\x1F\x7F]+/u', ' ', $text );
		$text = (string) preg_replace( '/\s{2,}/u', ' ', $text );

		return trim( $text );
	}

	/**
	 * Cuts to a length in characters.
	 *
	 * @param string $text Text.
	 * @param int    $max  Max characters.
	 */
	public static function cut( string $text, int $max ): string {
		if ( 1 !== preg_match( '//u', $text ) ) {
			$text = (string) preg_replace( '/[^\x20-\x7E]/', '', $text );
		}

		return function_exists( 'mb_substr' ) ? trim( mb_substr( $text, 0, $max, 'UTF-8' ) ) : trim( (string) substr( $text, 0, $max ) );
	}
}
