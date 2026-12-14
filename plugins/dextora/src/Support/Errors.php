<?php
/**
 * Generic errors with a request id (SECURITY.md §9 rule 13, SR-CORE-36).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Builds WP_Error objects for the browser: a generic text, a status and the request id.
 * Details go to the log only.
 */
final class Errors {

	/**
	 * Makes an error.
	 *
	 * @param string               $code    Error code.
	 * @param string               $message Generic message.
	 * @param int                  $status  HTTP status.
	 * @param array<string, mixed> $data    Extra data (no secrets, no paths).
	 */
	public static function make( string $code, string $message, int $status, array $data = array() ): \WP_Error {
		$data['status']     = $status;
		$data['request_id'] = RequestId::get();

		return new \WP_Error( $code, $message, $data );
	}

	/**
	 * 401 or 403: the user may not do this.
	 *
	 * @param int $status 401 or 403.
	 */
	public static function forbidden( int $status = 403 ): \WP_Error {
		return self::make( 'dextora_forbidden', __( 'Sorry, you are not allowed to do this.', 'dextora' ), $status );
	}

	/**
	 * 403: the nonce is missing or not valid.
	 */
	public static function bad_nonce(): \WP_Error {
		return self::make( 'dextora_invalid_nonce', __( 'The link has expired. Reload the page and try again.', 'dextora' ), 403 );
	}

	/**
	 * 404: unknown object.
	 */
	public static function not_found(): \WP_Error {
		return self::make( 'dextora_not_found', __( 'The item was not found.', 'dextora' ), 404 );
	}

	/**
	 * 500: generic server error.
	 */
	public static function server(): \WP_Error {
		return self::make( 'dextora_error', __( 'Something went wrong. Give the request id to support.', 'dextora' ), 500 );
	}
}
