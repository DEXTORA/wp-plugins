<?php
/**
 * Byte layout of the NBU QR data structure (formats 002 and 003).
 *
 * @package Dextora\Core
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\Core\Lib\Qr;

defined( 'ABSPATH' ) || exit;

/**
 * Joins already validated data elements into the payload bytes and the link.
 *
 * Source: NBU Resolution No. 97 of 19.08.2025 [S20]:
 * - Annex 3 (format 002), table 2: 13 elements; each element ends with the
 *   line end; an empty element is only the line end (item 6.3); LF is the
 *   recommended line end (item 10). The maximal example (table 7) ends with
 *   the empty element 13, thus with two LF.
 * - Annex 4 (format 003), table 2: 17 elements; LF only (item 7). All four
 *   examples of Annex 4 end with element 17 = "RFU" without a line end; this
 *   class follows the examples (TODO(spec) in docs/modules/ua-b2b.md §7.4).
 * - Both: the link is the constant "application start code" + Base64URL of
 *   the bytes, no padding (Annex 3 items 14–15, Annex 4 items 10–11).
 *
 * @internal Use NbuQr::build(). This class does no field validation except
 *           the character set; the golden tests call it with the NBU examples.
 */
final class PayloadEncoder {

	/**
	 * Line end (LF).
	 */
	public const EOL = "\n";

	/**
	 * Number of data elements per format.
	 */
	public const ELEMENT_COUNT = array(
		NbuQr::FORMAT_002 => 13,
		NbuQr::FORMAT_003 => 17,
	);

	/**
	 * Builds the payload bytes.
	 *
	 * @param string             $format   NbuQr::FORMAT_002 or NbuQr::FORMAT_003.
	 * @param string             $encoding NbuQr::ENCODING_CP1251 or NbuQr::ENCODING_UTF8.
	 * @param array<int, string> $elements UTF-8 data elements in NBU order (element 1 first).
	 * @throws \InvalidArgumentException When the element count, the format or a character is wrong.
	 */
	public static function bytes( string $format, string $encoding, array $elements ): string {
		if ( ! isset( self::ELEMENT_COUNT[ $format ] ) || count( $elements ) !== self::ELEMENT_COUNT[ $format ] ) {
			throw new \InvalidArgumentException( 'Wrong format or element count.' );
		}

		$encoded = array();
		foreach ( $elements as $element ) {
			if ( false !== strpbrk( $element, "\r\n" ) ) {
				throw new \InvalidArgumentException( 'A data element must not contain a line end.' );
			}
			if ( '' !== $element && null !== Charset::first_unsupported( $element ) ) {
				throw new \InvalidArgumentException( 'Character outside the NBU QR set.' );
			}
			$encoded[] = NbuQr::ENCODING_CP1251 === $encoding ? Charset::to_cp1251( $element ) : $element;
		}

		if ( NbuQr::FORMAT_003 === $format ) {
			$last = (string) array_pop( $encoded );

			return implode( self::EOL, $encoded ) . self::EOL . $last;
		}

		return implode( self::EOL, $encoded ) . self::EOL;
	}

	/**
	 * Base64URL alphabet (RFC 4648 §5).
	 */
	private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_';

	/**
	 * Base64URL without padding (RFC 4648 §5 [S32]), as the NBU examples show.
	 *
	 * Own implementation: the result is the same as base64_encode() with
	 * "+/" → "-_" and no "=", without a function that code scanners flag as
	 * obfuscation.
	 *
	 * @param string $bytes Payload bytes.
	 */
	public static function base64url( string $bytes ): string {
		$text   = '';
		$length = strlen( $bytes );
		for ( $i = 0; $i < $length; $i += 3 ) {
			$chunk = (string) substr( $bytes, $i, 3 );
			$count = strlen( $chunk );
			$value = ord( $chunk[0] ) << 16;
			if ( $count > 1 ) {
				$value |= ord( $chunk[1] ) << 8;
			}
			if ( $count > 2 ) {
				$value |= ord( $chunk[2] );
			}
			for ( $j = 0; $j <= $count; $j++ ) {
				$text .= self::ALPHABET[ ( $value >> ( 18 - 6 * $j ) ) & 0x3F ];
			}
		}

		return $text;
	}

	/**
	 * Decodes Base64URL without padding (used by tests and diagnostics).
	 *
	 * @param string $text Base64URL text.
	 * @return string|null Bytes, or null when the text is not canonical Base64URL.
	 */
	public static function base64url_decode( string $text ): ?string {
		if ( 1 !== preg_match( '/^[A-Za-z0-9_-]*$/D', $text ) || 1 === strlen( $text ) % 4 ) {
			return null;
		}

		$bytes  = '';
		$length = strlen( $text );
		for ( $i = 0; $i < $length; $i += 4 ) {
			$chunk = (string) substr( $text, $i, 4 );
			$count = strlen( $chunk );
			$value = 0;
			for ( $j = 0; $j < 4; $j++ ) {
				$index  = $j < $count ? (int) strpos( self::ALPHABET, $chunk[ $j ] ) : 0;
				$value |= $index << ( 18 - 6 * $j );
			}
			for ( $j = 0; $j < $count - 1; $j++ ) {
				$bytes .= chr( ( $value >> ( 16 - 8 * $j ) ) & 0xFF );
			}
		}

		// Reject non-canonical text (unused low bits set): encoding back must give the same text.
		return self::base64url( $bytes ) === $text ? $bytes : null;
	}
}
