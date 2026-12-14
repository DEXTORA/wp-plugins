<?php
/**
 * Redaction of log data before the write (ARCHITECTURE.md §10, SR-CORE-09, SR-CORE-20).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Log;

defined( 'ABSPATH' ) || exit;

/**
 * Removes secrets and personal data from log messages and context.
 *
 * @security-critical
 */
final class Redactor {

	/**
	 * Context keys whose values are always replaced (MODULE-API.md §8 default list).
	 * A key matches when it contains one of these words (case-insensitive).
	 */
	public const DEFAULT_KEYS = array(
		'secret',
		'signature',
		'merchantsignature',
		'password',
		'passwd',
		'token',
		'card',
		'pan',
		'phone',
		'email',
		'iban',
		'authorization',
		'cookie',
		'api_key',
		'apikey',
	);

	/**
	 * Replacement for a redacted value.
	 */
	public const MASK = '[redacted]';

	/**
	 * Max length of a message in characters.
	 */
	public const MAX_MESSAGE = 1000;

	/**
	 * Max length of the JSON context in bytes.
	 */
	public const MAX_CONTEXT_BYTES = 16384;

	/**
	 * Max depth of the context array.
	 */
	public const MAX_DEPTH = 8;

	/**
	 * Lower-case words of keys to redact.
	 *
	 * @var list<string>
	 */
	private array $keys;

	/**
	 * Constructor.
	 *
	 * @param array<int, string> $extra_keys Extra key words (lower case is not required).
	 */
	public function __construct( array $extra_keys = array() ) {
		$keys = self::DEFAULT_KEYS;

		foreach ( $extra_keys as $key ) {
			$keys[] = strtolower( $key );
		}

		$this->keys = array_values( array_unique( $keys ) );
	}

	/**
	 * Cleans a log message: no control characters, no line breaks, values redacted, max length.
	 *
	 * @param string $message Message.
	 */
	public function message( string $message ): string {
		$message = $this->strip_controls( $message, true );
		$message = $this->redact_text( $message );

		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $message, 0, self::MAX_MESSAGE, 'UTF-8' );
		}

		return (string) substr( $message, 0, self::MAX_MESSAGE );
	}

	/**
	 * Cleans a context array: keys redacted, values redacted, depth and size limited.
	 *
	 * @param array<mixed> $context Context.
	 * @return array<mixed>
	 */
	public function context( array $context ): array {
		return $this->walk( $context, 1 );
	}

	/**
	 * Redacts values that look like personal data or card numbers in free text.
	 *
	 * @param string $text Text.
	 */
	public function redact_text( string $text ): string {
		// E-mail addresses.
		$text = (string) preg_replace( '/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/u', '[email]', $text );

		// IBAN: country code, check digits, 11-30 characters (spaces allowed in groups of 4).
		$text = (string) preg_replace( '/\b[A-Z]{2}\d{2}(?:[ ]?[A-Z0-9]){11,30}\b/', '[iban]', $text );

		// Card numbers (13-19 digits with optional spaces or dashes) that pass the Luhn check.
		$text = (string) preg_replace_callback(
			'/(?<![\d])\d(?:[ \-]?\d){12,18}(?![\d])/',
			static function ( array $found ): string {
				$digits = (string) preg_replace( '/\D/', '', $found[0] );
				return self::luhn( $digits ) ? '[card]' : $found[0];
			},
			$text
		);

		// Phone numbers: optional +, 10-15 digits with separators.
		return (string) preg_replace_callback(
			'/(?<![\w])\+?\d[\d \-().]{8,20}\d(?![\w])/',
			static function ( array $found ): string {
				$digits = strlen( (string) preg_replace( '/\D/', '', $found[0] ) );
				return ( $digits >= 10 && $digits <= 15 ) ? '[phone]' : $found[0];
			},
			$text
		);
	}

	/**
	 * Tells whether a context key must be redacted.
	 *
	 * @param string $key Key.
	 */
	public function is_sensitive_key( string $key ): bool {
		$key = strtolower( $key );

		foreach ( $this->keys as $word ) {
			if ( '' !== $word && false !== strpos( $key, $word ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Encodes a cleaned context as JSON within the size limit.
	 *
	 * @param array<mixed> $context Cleaned context.
	 */
	public function encode( array $context ): string {
		if ( array() === $context ) {
			return '';
		}

		$json = wp_json_encode( $context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR, self::MAX_DEPTH + 1 );

		if ( ! is_string( $json ) ) {
			return '{"_invalid":true}';
		}

		if ( strlen( $json ) > self::MAX_CONTEXT_BYTES ) {
			return '{"_truncated":true}';
		}

		return $json;
	}

	/**
	 * Luhn check for card numbers.
	 *
	 * @param string $digits Digits only.
	 */
	public static function luhn( string $digits ): bool {
		$length = strlen( $digits );

		if ( $length < 13 || $length > 19 ) {
			return false;
		}

		$sum    = 0;
		$double = false;

		for ( $i = $length - 1; $i >= 0; $i-- ) {
			$digit = (int) $digits[ $i ];

			if ( $double ) {
				$digit *= 2;
				if ( $digit > 9 ) {
					$digit -= 9;
				}
			}

			$sum   += $digit;
			$double = ! $double;
		}

		return 0 === $sum % 10;
	}

	/**
	 * Walks the context recursively.
	 *
	 * @param array<mixed> $data  Data.
	 * @param int          $depth Current depth.
	 * @return array<mixed>
	 */
	private function walk( array $data, int $depth ): array {
		$out = array();

		foreach ( $data as $key => $value ) {
			$clean_key = $this->strip_controls( (string) $key, true );

			if ( $this->is_sensitive_key( $clean_key ) ) {
				$out[ $clean_key ] = self::MASK;
				continue;
			}

			if ( is_array( $value ) ) {
				$out[ $clean_key ] = $depth >= self::MAX_DEPTH ? '[depth]' : $this->walk( $value, $depth + 1 );
			} elseif ( is_string( $value ) ) {
				$out[ $clean_key ] = $this->redact_text( $this->strip_controls( $value, false ) );
			} elseif ( is_int( $value ) || is_float( $value ) || is_bool( $value ) || null === $value ) {
				$out[ $clean_key ] = $value;
			} else {
				// Objects and resources never go to the log.
				$out[ $clean_key ] = '[' . gettype( $value ) . ']';
			}
		}

		return $out;
	}

	/**
	 * Removes control characters. Line breaks become spaces when $single_line is true.
	 *
	 * @param string $text        Text.
	 * @param bool   $single_line Replace CR and LF too.
	 */
	private function strip_controls( string $text, bool $single_line ): string {
		if ( $single_line ) {
			$text = str_replace( array( "\r\n", "\r", "\n", "\t" ), ' ', $text );
		}

		return (string) preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text );
	}
}
