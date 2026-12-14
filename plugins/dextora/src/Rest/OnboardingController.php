<?php
/**
 * REST routes of the onboarding wizard (UI.md §3).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Rest;

use Dextora\Core\Onboarding\Onboarding;
use Dextora\Core\Plugin;
use Dextora\Core\Support\Shop;

defined( 'ABSPATH' ) || exit;

/**
 * Routes:
 * - GET  dextora/v1/onboarding  wizard state and shop profile (manage_options)
 * - POST dextora/v1/onboarding  status, step, country (manage_options + nonce)
 */
final class OnboardingController {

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
			'/onboarding',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_state' ),
					'permission_callback' => static fn () => Permissions::read( 'manage_options' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'update' ),
					'permission_callback' => static fn ( \WP_REST_Request $request ) => Permissions::write( $request, 'manage_options' ),
					'args'                => array(
						'status'  => array(
							'type' => 'string',
							'enum' => Onboarding::STATUSES,
						),
						'step'    => array(
							'type' => 'string',
							'enum' => Onboarding::STEPS,
						),
						'country' => array(
							'type'    => 'string',
							'pattern' => '^([A-Za-z]{2})?$',
						),
					),
				),
			)
		);
	}

	/**
	 * GET: wizard state and the shop profile.
	 */
	public function get_state(): \WP_REST_Response {
		return new \WP_REST_Response( $this->payload( $this->plugin->onboarding()->state() ), 200 );
	}

	/**
	 * POST: updates the wizard state. Strict: unknown keys or bad values → 400, nothing stored.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function update( \WP_REST_Request $request ) {
		$body = $request->get_json_params();
		if ( ! is_array( $body ) ) {
			$body = array();
			foreach ( Onboarding::INPUT_KEYS as $key ) {
				$value = $request->get_param( $key );
				if ( null !== $value ) {
					$body[ $key ] = $value;
				}
			}
		}

		$result = $this->plugin->onboarding()->update( $body );
		if ( $result instanceof \WP_Error ) {
			return $result;
		}

		return new \WP_REST_Response( $this->payload( $result ), 200 );
	}

	/**
	 * Response body: state + shop profile. No domain, no e-mail.
	 *
	 * @param array{status: string, step: string, country: string, updated_at: int} $state Wizard state.
	 * @return array<string, mixed>
	 */
	private function payload( array $state ): array {
		$currency = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : '';

		return array(
			'state'               => $state,
			'shop'                => array(
				'woocommerce'   => Shop::woocommerce_active(),
				'country'       => Shop::store_country(),
				'currency'      => is_string( $currency ) ? $currency : '',
				'checkout_type' => Shop::checkout_type(),
			),
			'telemetry_available' => $this->plugin->telemetry()->available(),
		);
	}
}
