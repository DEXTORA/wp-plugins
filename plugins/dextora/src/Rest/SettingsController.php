<?php
/**
 * REST routes of the core and module settings (MODULE-API.md §6, §7).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Rest;

use Dextora\Core\Plugin;
use Dextora\Core\Settings\Owner;
use Dextora\Core\Support\Errors;
use Dextora\Core\Support\Ids;

defined( 'ABSPATH' ) || exit;

/**
 * Routes:
 * - GET|POST dextora/v1/settings                               core settings (manage_options)
 * - GET|POST dextora/v1/modules/<id>/settings                  module settings (module capability)
 * - DELETE   dextora/v1/modules/<id>/secrets/<key>             remove a secret (module capability)
 *
 * The section capability and audit rules run in SettingsService (SR-CORE-45).
 *
 * @security-critical
 */
final class SettingsController {

	/**
	 * Max number of fields in one save.
	 */
	public const MAX_FIELDS = 200;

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
		$id_arg = array(
			'type'     => 'string',
			'pattern'  => '^[a-z0-9-]{2,32}$',
			'required' => true,
		);

		register_rest_route(
			Permissions::REST_NAMESPACE,
			'/settings',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_core' ),
					'permission_callback' => static fn () => Permissions::read( 'manage_options' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'save_core' ),
					'permission_callback' => static fn ( \WP_REST_Request $request ) => Permissions::write( $request, 'manage_options' ),
					'args'                => $this->values_arg(),
				),
			)
		);

		register_rest_route(
			Permissions::REST_NAMESPACE,
			'/modules/(?P<id>[a-z0-9-]{2,32})/settings',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_module' ),
					'permission_callback' => fn ( \WP_REST_Request $request ) => $this->module_permission( $request, false ),
					'args'                => array( 'id' => $id_arg ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'save_module' ),
					'permission_callback' => fn ( \WP_REST_Request $request ) => $this->module_permission( $request, true ),
					'args'                => array( 'id' => $id_arg ) + $this->values_arg(),
				),
			)
		);

		register_rest_route(
			Permissions::REST_NAMESPACE,
			'/modules/(?P<id>[a-z0-9-]{2,32})/secrets/(?P<key>[a-z0-9_]{1,64})',
			array(
				array(
					'methods'             => 'DELETE',
					'callback'            => array( $this, 'remove_secret' ),
					'permission_callback' => fn ( \WP_REST_Request $request ) => $this->module_permission( $request, true ),
					'args'                => array(
						'id'  => $id_arg,
						'key' => array(
							'type'     => 'string',
							'pattern'  => '^[a-z0-9_]{1,64}$',
							'required' => true,
						),
					),
				),
			)
		);
	}

	/**
	 * GET core settings.
	 *
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_core() {
		return $this->respond( $this->plugin->settings_service()->read( $this->plugin->core_settings()->owner() ) );
	}

	/**
	 * POST core settings.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function save_core( \WP_REST_Request $request ) {
		$values = $this->values( $request );
		if ( $values instanceof \WP_Error ) {
			return $values;
		}

		return $this->respond( $this->plugin->settings_service()->save( $this->plugin->core_settings()->owner(), $values ) );
	}

	/**
	 * GET module settings.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_module( \WP_REST_Request $request ) {
		$owner = $this->module_owner( $request );
		if ( null === $owner ) {
			return Errors::not_found();
		}

		return $this->respond( $this->plugin->settings_service()->read( $owner ) );
	}

	/**
	 * POST module settings.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function save_module( \WP_REST_Request $request ) {
		$owner = $this->module_owner( $request );
		if ( null === $owner ) {
			return Errors::not_found();
		}

		$values = $this->values( $request );
		if ( $values instanceof \WP_Error ) {
			return $values;
		}

		return $this->respond( $this->plugin->settings_service()->save( $owner, $values ) );
	}

	/**
	 * DELETE a module secret.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function remove_secret( \WP_REST_Request $request ) {
		$owner = $this->module_owner( $request );
		$key   = $request->get_param( 'key' );
		if ( null === $owner || ! is_string( $key ) || ! Ids::is_key( $key ) ) {
			return Errors::not_found();
		}

		return $this->respond( $this->plugin->settings_service()->remove_secret( $owner, $key ) );
	}

	/**
	 * Permission of a module route: the module capability from the manifest (SR-CORE-04).
	 * An unknown module id gets 403 for users without manage_options, so ids do not leak.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @param bool             $write   Write route.
	 * @return true|\WP_Error
	 */
	public function module_permission( \WP_REST_Request $request, bool $write ) {
		$owner      = $this->module_owner( $request );
		$capability = null === $owner ? 'manage_options' : $owner->capability();

		return $write ? Permissions::write( $request, $capability ) : Permissions::read( $capability );
	}

	/**
	 * Settings owner of the module in the route.
	 *
	 * @param \WP_REST_Request $request Request.
	 */
	private function module_owner( \WP_REST_Request $request ): ?Owner {
		$id = $request->get_param( 'id' );

		if ( ! is_string( $id ) || ! Ids::is_module_id( $id ) ) {
			return null;
		}

		return $this->plugin->modules()->owner( $id );
	}

	/**
	 * The "values" object of a save request.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array<string, mixed>|\WP_Error
	 */
	private function values( \WP_REST_Request $request ) {
		$values = $request->get_param( 'values' );

		if ( ! is_array( $values ) || count( $values ) > self::MAX_FIELDS ) {
			return Errors::make( 'dextora_invalid_settings', __( 'Some values are not valid. Nothing was saved.', 'dextora' ), 400 );
		}

		$out = array();
		foreach ( $values as $key => $value ) {
			$out[ (string) $key ] = $value;
		}

		return $out;
	}

	/**
	 * Arg schema of the "values" object.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function values_arg(): array {
		return array(
			'values' => array(
				'type'                 => 'object',
				'required'             => true,
				'additionalProperties' => true,
			),
		);
	}

	/**
	 * Wraps a service result.
	 *
	 * @param array<string, mixed>|\WP_Error $result Result.
	 * @return \WP_REST_Response|\WP_Error
	 */
	private function respond( $result ) {
		return $result instanceof \WP_Error ? $result : new \WP_REST_Response( $result, 200 );
	}
}
