<?php
/**
 * Character rules of the NBU QR data elements.
 *
 * @package Dextora\Core
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\Core\Lib\Qr;

defined( 'ABSPATH' ) || exit;

/**
 * NBU Resolution No. 97 [S20], Annex 1, item 4: a data element may contain the
 * characters 32 (20 hex) to 255 (FF hex), except 127 (7F), 152 (98) and 160 (A0),
 * of the Windows-1251 code page, or the same characters in UTF-8 when the
 * "Encoding" field is 1. Thus the allowed set is the same for both encodings:
 * printable ASCII plus the printable upper half of Windows-1251.
 *
 * The class keeps its own Windows-1251 table, so the result does not depend on
 * the mbstring or iconv tables of the host.
 */
final class Charset {

	/**
	 * Windows-1251 bytes 0x80–0xBF → Unicode code points. 0x98 is not defined in
	 * Windows-1251 and 0xA0 (no-break space) is forbidden by Annex 1, item 4, so
	 * both are missing here. 0xC0–0xFF map to U+0410–U+044F (А–я) by formula.
	 */
	private const CP1251_HIGH = array(
		0x80 => 0x0402,
		0x81 => 0x0403,
		0x82 => 0x201A,
		0x83 => 0x0453,
		0x84 => 0x201E,
		0x85 => 0x2026,
		0x86 => 0x2020,
		0x87 => 0x2021,
		0x88 => 0x20AC,
		0x89 => 0x2030,
		0x8A => 0x0409,
		0x8B => 0x2039,
		0x8C => 0x040A,
		0x8D => 0x040C,
		0x8E => 0x040B,
		0x8F => 0x040F,
		0x90 => 0x0452,
		0x91 => 0x2018,
		0x92 => 0x2019,
		0x93 => 0x201C,
		0x94 => 0x201D,
		0x95 => 0x2022,
		0x96 => 0x2013,
		0x97 => 0x2014,
		0x99 => 0x2122,
		0x9A => 0x0459,
		0x9B => 0x203A,
		0x9C => 0x045A,
		0x9D => 0x045C,
		0x9E => 0x045B,
		0x9F => 0x045F,
		0xA1 => 0x040E,
		0xA2 => 0x045E,
		0xA3 => 0x0408,
		0xA4 => 0x00A4,
		0xA5 => 0x0490,
		0xA6 => 0x00A6,
		0xA7 => 0x00A7,
		0xA8 => 0x0401,
		0xA9 => 0x00A9,
		0xAA => 0x0404,
		0xAB => 0x00AB,
		0xAC => 0x00AC,
		0xAD => 0x00AD,
		0xAE => 0x00AE,
		0xAF => 0x0407,
		0xB0 => 0x00B0,
		0xB1 => 0x00B1,
		0xB2 => 0x0406,
		0xB3 => 0x0456,
		0xB4 => 0x0491,
		0xB5 => 0x00B5,
		0xB6 => 0x00B6,
		0xB7 => 0x00B7,
		0xB8 => 0x0451,
		0xB9 => 0x2116,
		0xBA => 0x0454,
		0xBB => 0x00BB,
		0xBC => 0x0458,
		0xBD => 0x0405,
		0xBE => 0x0455,
		0xBF => 0x0457,
	);

	/**
	 * Unicode code point → Windows-1251 byte, for the allowed non-ASCII set.
	 *
	 * @var array<int, int>|null
	 */
	private static ?array $reverse = null;

	/**
	 * Cleans a text value for a QR data element (threat model ua-b2b 5-T, AC-B2B-07).
	 *
	 * - Unicode NFC when ext-intl is present (a decomposed "й" becomes one character).
	 * - Line breaks, tabs and other white-space controls, U+0085, U+2028, U+2029
	 *   and the no-break spaces become a normal space; so an LF or CR can never
	 *   shift the fields of the payload.
	 * - Other control characters (C0, DEL, C1) and the soft hyphen are removed.
	 * - Runs of spaces become one space; the value is trimmed.
	 *
	 * The result can still contain characters outside the allowed set; check
	 * them with first_unsupported().
	 *
	 * @param string $value UTF-8 text.
	 * @return string|null Clean text, or null when the value is not valid UTF-8.
	 */
	public static function clean( string $value ): ?string {
		if ( ! mb_check_encoding( $value, 'UTF-8' ) ) {
			return null;
		}

		if ( class_exists( \Normalizer::class ) ) {
			$normalized = \Normalizer::normalize( $value, \Normalizer::FORM_C );
			if ( is_string( $normalized ) ) {
				$value = $normalized;
			}
		}

		$steps = array(
			'/[\t\n\v\f\r\x{0085}\x{00A0}\x{2028}\x{2029}\x{202F}\x{2007}]/u' => ' ',
			'/[\x{0000}-\x{001F}\x{007F}-\x{009F}\x{00AD}]/u' => '',
			'/ {2,}/' => ' ',
		);
		foreach ( $steps as $pattern => $replacement ) {
			$value = (string) preg_replace( $pattern, $replacement, $value );
		}

		return trim( $value, ' ' );
	}

	/**
	 * Returns the position (0-based, in characters) of the first character that
	 * is not allowed in a QR data element, or null when all are allowed.
	 *
	 * @param string $value Valid UTF-8 text.
	 */
	public static function first_unsupported( string $value ): ?int {
		$reverse = self::reverse();
		foreach ( self::code_points( $value ) as $position => $code_point ) {
			$ascii = $code_point >= 0x20 && $code_point <= 0x7E;
			if ( ! $ascii && ! isset( $reverse[ $code_point ] ) ) {
				return $position;
			}
		}

		return null;
	}

	/**
	 * True when every character is printable ISO 646 (ASCII 0x20–0x7E), the
	 * coding "A" of the NBU tables [S20].
	 *
	 * @param string $value Text.
	 */
	public static function is_iso646( string $value ): bool {
		return 1 === preg_match( '/^[\x20-\x7E]*$/D', $value );
	}

	/**
	 * Converts allowed UTF-8 text to Windows-1251 bytes.
	 *
	 * @param string $value Valid UTF-8 text that passed first_unsupported().
	 * @throws \InvalidArgumentException When a character is not in the allowed set.
	 */
	public static function to_cp1251( string $value ): string {
		$reverse = self::reverse();
		$bytes   = '';
		foreach ( self::code_points( $value ) as $code_point ) {
			if ( $code_point >= 0x20 && $code_point <= 0x7E ) {
				$bytes .= chr( $code_point );
			} elseif ( isset( $reverse[ $code_point ] ) ) {
				$bytes .= chr( $reverse[ $code_point ] );
			} else {
				throw new \InvalidArgumentException( 'Character outside the NBU QR set.' );
			}
		}

		return $bytes;
	}

	/**
	 * Converts Windows-1251 bytes to UTF-8 (used to read a payload back).
	 *
	 * @param string $bytes Windows-1251 bytes.
	 * @throws \InvalidArgumentException When a byte is not in the allowed set.
	 */
	public static function from_cp1251( string $bytes ): string {
		$text = '';
		foreach ( str_split( $bytes ) as $char ) {
			$byte = ord( $char );
			if ( $byte >= 0x20 && $byte <= 0x7E ) {
				$text .= $char;
				continue;
			}

			$code_point = self::cp1251_to_unicode( $byte );
			if ( null === $code_point ) {
				throw new \InvalidArgumentException( 'Byte outside the NBU QR set.' );
			}

			$text .= self::utf8_char( $code_point );
		}

		return $text;
	}

	/**
	 * Unicode code point of an allowed upper-half Windows-1251 byte.
	 *
	 * @param int $byte Byte 0x80–0xFF.
	 */
	public static function cp1251_to_unicode( int $byte ): ?int {
		if ( $byte >= 0xC0 && $byte <= 0xFF ) {
			return 0x0410 + ( $byte - 0xC0 );
		}

		return self::CP1251_HIGH[ $byte ] ?? null;
	}

	/**
	 * Lazily built reverse table.
	 *
	 * @return array<int, int>
	 */
	private static function reverse(): array {
		if ( null === self::$reverse ) {
			$reverse = array();
			for ( $byte = 0x80; $byte <= 0xFF; $byte++ ) {
				$code_point = self::cp1251_to_unicode( $byte );
				if ( null !== $code_point ) {
					$reverse[ $code_point ] = $byte;
				}
			}
			self::$reverse = $reverse;
		}

		return self::$reverse;
	}

	/**
	 * Unicode code points of a valid UTF-8 string.
	 *
	 * @param string $value Valid UTF-8 text.
	 * @return list<int>
	 * @throws \InvalidArgumentException When mbstring cannot split the text.
	 */
	private static function code_points( string $value ): array {
		$chars = mb_str_split( $value, 1, 'UTF-8' );
		if ( ! is_array( $chars ) ) {
			throw new \InvalidArgumentException( 'Text is not valid UTF-8.' );
		}

		$points = array();
		foreach ( $chars as $char ) {
			$points[] = self::utf8_ord( $char );
		}

		return $points;
	}

	/**
	 * UTF-8 character of a code point. mb_chr() is not used: Plugin Check counts it as a
	 * WordPress 7.1 polyfill and the plugin supports older WordPress versions.
	 *
	 * @param int $code_point Unicode code point.
	 * @throws \InvalidArgumentException When mbstring cannot convert the code point.
	 */
	private static function utf8_char( int $code_point ): string {
		$utf32 = chr( ( $code_point >> 24 ) & 0xFF ) . chr( ( $code_point >> 16 ) & 0xFF ) . chr( ( $code_point >> 8 ) & 0xFF ) . chr( $code_point & 0xFF );
		$char  = mb_convert_encoding( $utf32, 'UTF-8', 'UTF-32BE' );
		if ( ! is_string( $char ) || '' === $char ) {
			throw new \InvalidArgumentException( 'Byte outside the NBU QR set.' );
		}

		return $char;
	}

	/**
	 * Code point of one UTF-8 character (mb_ord() is not used, see utf8_char()).
	 *
	 * @param string $char One UTF-8 character.
	 * @throws \InvalidArgumentException When mbstring cannot convert the character.
	 */
	private static function utf8_ord( string $char ): int {
		$bytes = mb_convert_encoding( $char, 'UTF-32BE', 'UTF-8' );
		$parts = is_string( $bytes ) && 4 === strlen( $bytes ) ? unpack( 'N', $bytes ) : false;
		if ( ! is_array( $parts ) || ! isset( $parts[1] ) || ! is_int( $parts[1] ) ) {
			throw new \InvalidArgumentException( 'Text is not valid UTF-8.' );
		}

		return $parts[1];
	}
}
