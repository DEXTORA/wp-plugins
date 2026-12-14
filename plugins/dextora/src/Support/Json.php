<?php
/**
 * JSON helper with a depth limit (SECURITY.md §9 rule 4, SR-CORE-32).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Decodes and encodes JSON. Never unserialize().
 *
 * @security-critical
 */
final class Json {

	/**
	 * Default depth limit.
	 */
	public const DEPTH = 16;

	/**
	 * Decodes a JSON object or array into a PHP array.
	 *
	 * @param string $json  JSON text.
	 * @param int    $depth Depth limit.
	 * @return array<mixed>|null Null when the text is not a valid JSON array or object.
	 */
	public static function decode_array( string $json, int $depth = self::DEPTH ): ?array {
		if ( '' === $json || $depth < 1 ) {
			return null;
		}

		$data = json_decode( $json, true, min( $depth, 512 ) );

		return is_array( $data ) ? $data : null;
	}

	/**
	 * Encodes a value as JSON. Returns null on failure.
	 *
	 * @param mixed $value Value.
	 * @param int   $flags Extra json_encode() flags.
	 */
	public static function encode( $value, int $flags = 0 ): ?string {
		$json = wp_json_encode( $value, $flags | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE, self::DEPTH );

		return is_string( $json ) ? $json : null;
	}
}
