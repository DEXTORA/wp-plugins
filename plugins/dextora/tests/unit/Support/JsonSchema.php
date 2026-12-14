<?php
/**
 * Small JSON Schema validator for tests (the keywords that telemetry.schema.json uses).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Support;

/**
 * Validates decoded JSON (objects as stdClass) against a decoded schema.
 *
 * Keywords: type, const, enum, pattern, minimum, properties, required,
 * additionalProperties (false only), patternProperties, items.
 */
final class JsonSchema {

	/**
	 * Returns the list of errors; empty when the value is valid.
	 *
	 * @param mixed  $value  Decoded JSON value.
	 * @param object $schema Decoded schema.
	 * @param string $path   JSON path for messages.
	 * @return array<int, string>
	 */
	public static function errors( $value, object $schema, string $path = '$' ): array {
		$errors = array();
		$rules  = get_object_vars( $schema );

		if ( isset( $rules['type'] ) ) {
			$types = is_array( $rules['type'] ) ? $rules['type'] : array( $rules['type'] );
			$ok    = false;
			foreach ( $types as $type ) {
				if ( self::is_type( $value, (string) $type ) ) {
					$ok = true;
				}
			}
			if ( ! $ok ) {
				return array( $path . ': type' );
			}
		}

		if ( array_key_exists( 'const', $rules ) && $value !== $rules['const'] ) {
			$errors[] = $path . ': const';
		}

		if ( isset( $rules['enum'] ) && is_array( $rules['enum'] ) && ! in_array( $value, $rules['enum'], true ) ) {
			$errors[] = $path . ': enum';
		}

		if ( isset( $rules['pattern'] ) && is_string( $value ) && 1 !== preg_match( '~' . $rules['pattern'] . '~u', $value ) ) {
			$errors[] = $path . ': pattern';
		}

		if ( isset( $rules['minimum'] ) && ( is_int( $value ) || is_float( $value ) ) && $value < $rules['minimum'] ) {
			$errors[] = $path . ': minimum';
		}

		if ( is_object( $value ) ) {
			$props    = isset( $rules['properties'] ) ? get_object_vars( $rules['properties'] ) : array();
			$patterns = isset( $rules['patternProperties'] ) ? get_object_vars( $rules['patternProperties'] ) : array();
			$data     = get_object_vars( $value );

			foreach ( (array) ( $rules['required'] ?? array() ) as $required ) {
				if ( ! array_key_exists( (string) $required, $data ) ) {
					$errors[] = $path . '.' . $required . ': required';
				}
			}

			foreach ( $data as $key => $item ) {
				$matched = false;
				if ( isset( $props[ $key ] ) ) {
					$matched = true;
					$errors  = array_merge( $errors, self::errors( $item, $props[ $key ], $path . '.' . $key ) );
				}
				foreach ( $patterns as $pattern => $sub ) {
					if ( 1 === preg_match( '~' . $pattern . '~u', (string) $key ) ) {
						$matched = true;
						$errors  = array_merge( $errors, self::errors( $item, $sub, $path . '.' . $key ) );
					}
				}
				if ( ! $matched && isset( $rules['additionalProperties'] ) && false === $rules['additionalProperties'] ) {
					$errors[] = $path . '.' . $key . ': additionalProperties';
				}
			}
		}

		if ( is_array( $value ) && isset( $rules['items'] ) && is_object( $rules['items'] ) ) {
			foreach ( $value as $i => $item ) {
				$errors = array_merge( $errors, self::errors( $item, $rules['items'], $path . '[' . $i . ']' ) );
			}
		}

		return $errors;
	}

	/**
	 * Loads the telemetry schema of packages/test-utils.
	 *
	 * @throws \RuntimeException When the schema is not a JSON object.
	 */
	public static function telemetry(): object {
		$file   = dirname( __DIR__, 5 ) . '/packages/test-utils/telemetry.schema.json';
		$schema = json_decode( (string) file_get_contents( $file ), false, 64, JSON_THROW_ON_ERROR );

		if ( ! is_object( $schema ) ) {
			throw new \RuntimeException( 'Schema is not an object.' );
		}

		return $schema;
	}

	/**
	 * JSON type check.
	 *
	 * @param mixed  $value Value.
	 * @param string $type  JSON type.
	 */
	private static function is_type( $value, string $type ): bool {
		switch ( $type ) {
			case 'object':
				return is_object( $value );
			case 'array':
				return is_array( $value );
			case 'string':
				return is_string( $value );
			case 'integer':
				return is_int( $value );
			case 'number':
				return is_int( $value ) || is_float( $value );
			case 'boolean':
				return is_bool( $value );
			case 'null':
				return null === $value;
		}

		return false;
	}
}
