<?php
/**
 * Permission checks for the dextora/v1 routes (SR-CORE-01, SR-CORE-02, SR-CORE-03).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Rest;

use Dextora\Core\Support\Errors;

defined( 'ABSPATH' ) || exit;

/**
 * Builds permission_callback results: login, capability, and the REST nonce on writes.
 *
 * @security-critical
 */
final class Permissions {

	/**
	 * REST namespace of the core.
	 */
	public const REST_NAMESPACE = 'dextora/v1';

	/**
	 * Read access: a logged-in user with the capability.
	 *
	 * @param string $capability Capability.
	 * @return true|\WP_Error
	 */
	public static function read( string $capability ) {
		if ( ! is_user_logged_in() ) {
			return Errors::forbidden( 401 );
		}

		return current_user_can( $capability ) ? true : Errors::forbidden();
	}

	/**
	 * Write access: read access plus a valid "wp_rest" nonce for cookie requests.
	 *
	 * WordPress already drops the user of a cookie request without a nonce. This check repeats
	 * it explicitly. Requests with an application password carry no nonce (RR-CORE-5).
	 *
	 * @param \WP_REST_Request $request    Request.
	 * @param string           $capability Capability.
	 * @return true|\WP_Error
	 */
	public static function write( \WP_REST_Request $request, string $capability ) {
		$read = self::read( $capability );
		if ( true !== $read ) {
			return $read;
		}

		return self::nonce_ok( $request ) ? true : Errors::bad_nonce();
	}

	/**
	 * Catalog access (SECURITY.md §9 rule 18): on multisite only super admins.
	 *
	 * @param \WP_REST_Request $request    Request.
	 * @param string           $capability install_plugins, activate_plugins or update_plugins.
	 * @return true|\WP_Error
	 */
	public static function catalog_write( \WP_REST_Request $request, string $capability ) {
		$write = self::write( $request, $capability );
		if ( true !== $write ) {
			return $write;
		}

		if ( is_multisite() && ! is_super_admin() ) {
			return Errors::make( 'dextora_network_only', __( 'Ask the network administrator.', 'dextora' ), 403 );
		}

		return true;
	}

	/**
	 * Tells whether the request has a valid REST nonce, or uses an application password.
	 *
	 * @param \WP_REST_Request $request Request.
	 */
	public static function nonce_ok( \WP_REST_Request $request ): bool {
		if ( function_exists( 'rest_get_authenticated_app_password' ) && null !== rest_get_authenticated_app_password() ) {
			return true;
		}

		$nonce = $request->get_header( 'X-WP-Nonce' );
		if ( ! is_string( $nonce ) || '' === $nonce ) {
			$param = $request->get_param( '_wpnonce' );
			$nonce = is_string( $param ) ? $param : '';
		}

		return '' !== $nonce && false !== wp_verify_nonce( $nonce, 'wp_rest' );
	}
}
