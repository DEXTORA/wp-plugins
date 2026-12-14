<?php
/**
 * REST routes of the telemetry consent (TELEMETRY.md §2, SR-CORE-26, SR-CORE-43).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Rest;

use Dextora\Core\Plugin;
use Dextora\Core\Support\Errors;

defined( 'ABSPATH' ) || exit;

/**
 * Routes:
 * - GET  dextora/v1/telemetry          state, data list, last sent payload (manage_options)
 * - POST dextora/v1/telemetry/consent  explicit choice "allow" true or false (manage_options + nonce)
 *
 * @security-critical
 */
final class TelemetryController {

	/**
	 * Core plugin.
	 *
	 * @var Plugin
	 */
	private Plugin $plugin;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Core plugin.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Registers the routes.
	 */
	public function register_routes(): void {
		register_rest_route(
			Permissions::REST_NAMESPACE,
			'/telemetry',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_state' ),
					'permission_callback' => static fn () => Permissions::read( 'manage_options' ),
				),
			)
		);

		register_rest_route(
			Permissions::REST_NAMESPACE,
			'/telemetry/consent',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'consent' ),
					'permission_callback' => static fn ( \WP_REST_Request $request ) => Permissions::write( $request, 'manage_options' ),
					'args'                => array(
						'allow' => array(
							'type'     => 'boolean',
							'required' => true,
						),
					),
				),
			)
		);
	}

	/**
	 * GET: availability, consent state, the data list and the exact last sent payload.
	 */
	public function get_state(): \WP_REST_Response {
		$telemetry = $this->plugin->telemetry();
		$state     = $telemetry->state();

		return new \WP_REST_Response(
			array(
				'available'    => $telemetry->available(),
				'active'       => $telemetry->is_active(),
				'enabled'      => $state['enabled'],
				'consent_at'   => $state['consent_at'],
				'consent_by'   => $state['consent_by'],
				'last_sent_at' => $state['last_sent_at'],
				'data'         => self::data_list(),
				'last_payload' => $telemetry->last_payload(),
			),
			200
		);
	}

	/**
	 * POST: explicit "Allow" (true) or "No, thanks" (false). Never a default value.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function consent( \WP_REST_Request $request ) {
		$allow = $request->get_param( 'allow' );

		if ( ! is_bool( $allow ) ) {
			return Errors::make( 'dextora_invalid_consent', __( 'Choose "Allow" or "No, thanks".', 'dextora' ), 400 );
		}

		$telemetry = $this->plugin->telemetry();
		$user_id   = get_current_user_id();

		if ( $allow ) {
			$result = $telemetry->allow( $user_id );
			if ( $result instanceof \WP_Error ) {
				return $result;
			}
		} else {
			$telemetry->deny( $user_id );
		}

		return $this->get_state();
	}

	/**
	 * The data list that the consent screens show (TELEMETRY.md §3).
	 *
	 * @return array<int, string>
	 */
	public static function data_list(): array {
		return array(
			__( 'A random site id, made on this site at opt-in', 'dextora' ),
			__( 'WordPress, WooCommerce, PHP and DEXTORA versions', 'dextora' ),
			__( 'DEXTORA modules: id, version, on or off', 'dextora' ),
			__( 'HPOS on or off, Checkout block used or not', 'dextora' ),
			__( 'Site language', 'dextora' ),
			__( 'Error counts by error code for the last 7 days', 'dextora' ),
		);
	}
}
