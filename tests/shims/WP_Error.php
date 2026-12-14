<?php
/**
 * Minimal WP_Error for unit tests (same public API subset as WordPress).
 *
 * @package Dextora
 */

declare( strict_types = 1 );

if ( class_exists( 'WP_Error' ) ) {
	return;
}

/**
 * Test double of WP_Error.
 */
class WP_Error {

	/**
	 * Messages by code.
	 *
	 * @var array<string, array<int, string>>
	 */
	public $errors = array();

	/**
	 * Data by code.
	 *
	 * @var array<string, mixed>
	 */
	public $error_data = array();

	/**
	 * Constructor.
	 *
	 * @param string|int $code    Code.
	 * @param string     $message Message.
	 * @param mixed      $data    Data.
	 */
	public function __construct( $code = '', $message = '', $data = '' ) {
		if ( '' === $code ) {
			return;
		}
		$this->add( $code, $message, $data );
	}

	/**
	 * Adds an error.
	 *
	 * @param string|int $code    Code.
	 * @param string     $message Message.
	 * @param mixed      $data    Data.
	 */
	public function add( $code, $message, $data = '' ): void {
		$this->errors[ (string) $code ][] = $message;
		if ( '' !== $data ) {
			$this->error_data[ (string) $code ] = $data;
		}
	}

	/**
	 * First code.
	 *
	 * @return string|int
	 */
	public function get_error_code() {
		$codes = array_keys( $this->errors );
		return $codes[0] ?? '';
	}

	/**
	 * All codes.
	 *
	 * @return array<int, string>
	 */
	public function get_error_codes(): array {
		return array_map( 'strval', array_keys( $this->errors ) );
	}

	/**
	 * First message of a code.
	 *
	 * @param string|int $code Code.
	 */
	public function get_error_message( $code = '' ): string {
		if ( '' === $code ) {
			$code = $this->get_error_code();
		}
		return $this->errors[ (string) $code ][0] ?? '';
	}

	/**
	 * Data of a code.
	 *
	 * @param string|int $code Code.
	 * @return mixed
	 */
	public function get_error_data( $code = '' ) {
		if ( '' === $code ) {
			$code = $this->get_error_code();
		}
		return $this->error_data[ (string) $code ] ?? null;
	}

	/**
	 * Tells whether there are errors.
	 */
	public function has_errors(): bool {
		return array() !== $this->errors;
	}
}
