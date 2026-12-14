<?php
/**
 * Typed sanitisers and validators per field type (MODULE-API.md §6, SR-CORE-05).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Turns a raw REST value into a stored value, or a WP_Error.
 *
 * A value of the wrong PHP type is an error; it is never cast silently.
 *
 * @security-critical
 */
final class FieldSanitizer {

	/**
	 * Image types allowed for the "media" field (SECURITY.md §9 rule 9: no SVG).
	 */
	public const MEDIA_MIMES = array( 'image/png', 'image/jpeg' );

	/**
	 * Sanitises and checks one value.
	 *
	 * @param array<string, mixed> $field Normalised field (Schema).
	 * @param mixed                $raw   Raw value. Null resets the field to its default.
	 * @return mixed|\WP_Error The stored value, or an error with the code "dextora_invalid_field".
	 */
	public function sanitize( array $field, $raw ) {
		$type = is_string( $field['type'] ?? null ) ? $field['type'] : '';

		if ( null === $raw ) {
			return $field['default'] ?? null;
		}

		switch ( $type ) {
			case 'text':
				return $this->text( $field, $raw, false );
			case 'textarea':
				return $this->text( $field, $raw, true );
			case 'email':
				return $this->email( $raw );
			case 'url':
				return $this->url( $field, $raw );
			case 'number':
			case 'money':
				return $this->integer( $field, $raw );
			case 'toggle':
				return is_bool( $raw ) ? $raw : $this->error( 'type' );
			case 'select':
			case 'radio':
				return $this->choice( $field, $raw );
			case 'multiselect':
				return $this->choices( $field, $raw );
			case 'secret':
				return $this->secret( $raw );
			case 'iban':
				return $this->iban( $field, $raw );
			case 'edrpou':
				return $this->edrpou( $raw );
			case 'media':
				return $this->media( $raw );
			case 'order_status':
				return $this->order_status( $raw );
			default:
				// "readonly" and unknown types cannot be written.
				return $this->error( 'readonly' );
		}
	}

	/**
	 * Tells whether a stored value counts as empty for the "required" rule.
	 *
	 * @param mixed $value Value.
	 */
	public static function is_empty( $value ): bool {
		return null === $value || '' === $value || array() === $value;
	}

	/**
	 * Text and textarea.
	 *
	 * @param array<string, mixed> $field     Field.
	 * @param mixed                $raw       Raw value.
	 * @param bool                 $multiline Textarea.
	 * @return string|\WP_Error
	 */
	private function text( array $field, $raw, bool $multiline ) {
		if ( ! is_string( $raw ) ) {
			return $this->error( 'type' );
		}

		$value = $multiline ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );
		$max   = is_int( $field['max_length'] ?? null ) ? $field['max_length'] : 1000;

		if ( $this->length( $value ) > $max ) {
			return $this->error( 'max_length' );
		}

		$pattern = is_string( $field['pattern'] ?? null ) ? $field['pattern'] : '';
		if ( '' !== $pattern && '' !== $value && 1 !== preg_match( Schema::regex( $pattern ), $value ) ) {
			return $this->error( 'pattern' );
		}

		return $value;
	}

	/**
	 * E-mail.
	 *
	 * @param mixed $raw Raw value.
	 * @return string|\WP_Error
	 */
	private function email( $raw ) {
		if ( ! is_string( $raw ) ) {
			return $this->error( 'type' );
		}

		if ( '' === trim( $raw ) ) {
			return '';
		}

		$value = sanitize_email( $raw );

		return ( '' !== $value && false !== is_email( $value ) ) ? $value : $this->error( 'email' );
	}

	/**
	 * URL: http or https only; https only when the field says so.
	 *
	 * @param array<string, mixed> $field Field.
	 * @param mixed                $raw   Raw value.
	 * @return string|\WP_Error
	 */
	private function url( array $field, $raw ) {
		if ( ! is_string( $raw ) ) {
			return $this->error( 'type' );
		}

		$raw = trim( $raw );
		if ( '' === $raw ) {
			return '';
		}

		$https_only = true === ( $field['https_only'] ?? false );
		$value      = esc_url_raw( $raw, $https_only ? array( 'https' ) : array( 'http', 'https' ) );
		$scheme     = wp_parse_url( $value, PHP_URL_SCHEME );
		$host       = wp_parse_url( $value, PHP_URL_HOST );

		if ( '' === $value || ! is_string( $scheme ) || ! is_string( $host ) || '' === $host ) {
			return $this->error( 'url' );
		}

		$scheme = strtolower( $scheme );
		if ( $https_only ? 'https' !== $scheme : ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			return $this->error( 'url' );
		}

		return $value;
	}

	/**
	 * Number and money: integers only, no floats (SECURITY.md §9 rule 6).
	 *
	 * @param array<string, mixed> $field Field.
	 * @param mixed                $raw   Raw value.
	 * @return int|\WP_Error
	 */
	private function integer( array $field, $raw ) {
		if ( is_int( $raw ) ) {
			$value = $raw;
		} elseif ( is_string( $raw ) && 1 === preg_match( '/^-?\d{1,18}$/D', $raw ) ) {
			$value = (int) $raw;
		} else {
			return $this->error( 'type' );
		}

		$min = $field['min'] ?? null;
		$max = $field['max'] ?? null;

		if ( 'number' === ( $field['type'] ?? '' ) && null === $min ) {
			$min = 0;
		}

		if ( ( is_int( $min ) && $value < $min ) || ( is_int( $max ) && $value > $max ) ) {
			return $this->error( 'range' );
		}

		return $value;
	}

	/**
	 * Select and radio: value must be one of the options.
	 *
	 * @param array<string, mixed> $field Field.
	 * @param mixed                $raw   Raw value.
	 * @return string|\WP_Error
	 */
	private function choice( array $field, $raw ) {
		$options = is_array( $field['options'] ?? null ) ? $field['options'] : array();

		if ( ! is_string( $raw ) || ! array_key_exists( $raw, $options ) ) {
			return $this->error( 'option' );
		}

		return $raw;
	}

	/**
	 * Multiselect: each value must be one of the options.
	 *
	 * @param array<string, mixed> $field Field.
	 * @param mixed                $raw   Raw value.
	 * @return array<int, string>|\WP_Error
	 */
	private function choices( array $field, $raw ) {
		$options = is_array( $field['options'] ?? null ) ? $field['options'] : array();

		if ( ! is_array( $raw ) || count( $raw ) > 1000 ) {
			return $this->error( 'option' );
		}

		$out = array();
		foreach ( $raw as $value ) {
			if ( ! is_string( $value ) || ! array_key_exists( $value, $options ) ) {
				return $this->error( 'option' );
			}
			$out[ $value ] = $value;
		}

		return array_values( $out );
	}

	/**
	 * Secret: a string. Empty keeps the stored value (MODULE-API.md §7).
	 *
	 * @param mixed $raw Raw value.
	 * @return string|\WP_Error
	 */
	private function secret( $raw ) {
		if ( ! is_string( $raw ) || strlen( $raw ) > 4096 ) {
			return $this->error( 'type' );
		}

		// Secrets are not text for people: keep them as given, only drop control characters.
		return (string) preg_replace( '/[\x00-\x1F\x7F]/', '', $raw );
	}

	/**
	 * IBAN: upper case, no spaces, mod-97.
	 *
	 * @param array<string, mixed> $field Field.
	 * @param mixed                $raw   Raw value.
	 * @return string|\WP_Error
	 */
	private function iban( array $field, $raw ) {
		if ( ! is_string( $raw ) ) {
			return $this->error( 'type' );
		}

		$value = Validators::normalise_iban( $raw );
		if ( '' === $value ) {
			return '';
		}

		$country = is_string( $field['country'] ?? null ) ? $field['country'] : '';

		return Validators::iban( $value, $country ) ? $value : $this->error( 'iban' );
	}

	/**
	 * EDRPOU: 8 digits and checksum. Kept as a string (leading zeros).
	 *
	 * @param mixed $raw Raw value.
	 * @return string|\WP_Error
	 */
	private function edrpou( $raw ) {
		if ( ! is_string( $raw ) ) {
			return $this->error( 'type' );
		}

		$value = trim( $raw );
		if ( '' === $value ) {
			return '';
		}

		return Validators::edrpou( $value ) ? $value : $this->error( 'edrpou' );
	}

	/**
	 * Media: an attachment id of a PNG or JPEG image.
	 *
	 * @param mixed $raw Raw value.
	 * @return int|\WP_Error
	 */
	private function media( $raw ) {
		if ( ! is_int( $raw ) || $raw <= 0 ) {
			return $this->error( 'type' );
		}

		$mime = get_post_mime_type( $raw );

		return ( is_string( $mime ) && in_array( $mime, self::MEDIA_MIMES, true ) ) ? $raw : $this->error( 'media' );
	}

	/**
	 * Order status: a registered WooCommerce status.
	 *
	 * @param mixed $raw Raw value.
	 * @return string|\WP_Error
	 */
	private function order_status( $raw ) {
		if ( ! function_exists( 'wc_get_order_statuses' ) ) {
			return $this->error( 'order_status' );
		}
		if ( ! is_string( $raw ) ) {
			return $this->error( 'order_status' );
		}

		$statuses = wc_get_order_statuses();

		return array_key_exists( $raw, $statuses ) ? $raw : $this->error( 'order_status' );
	}

	/**
	 * String length in characters.
	 *
	 * @param string $value Value.
	 */
	private function length( string $value ): int {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $value, 'UTF-8' ) : strlen( $value );
	}

	/**
	 * Builds the field error. The reason is a code for the UI; the text is generic.
	 *
	 * @param string $reason Reason code.
	 */
	private function error( string $reason ): \WP_Error {
		return new \WP_Error(
			'dextora_invalid_field',
			__( 'This value is not valid.', 'dextora' ),
			array( 'reason' => $reason )
		);
	}
}
