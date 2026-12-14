<?php
/**
 * REST routes of the module registry state (ARCHITECTURE.md §5).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Rest;

use Dextora\Core\Modules\ManifestValidator;
use Dextora\Core\Plugin;
use Dextora\Core\Support\Errors;

defined( 'ABSPATH' ) || exit;

/**
 * Routes:
 * - GET  dextora/v1/modules        registered and rejected modules (manage_options)
 * - POST dextora/v1/modules/<id>   enable or disable a module (manage_options)
 */
final class ModulesController {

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
			'/modules',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'list_modules' ),
					'permission_callback' => static fn () => Permissions::read( 'manage_options' ),
				),
			)
		);

		register_rest_route(
			Permissions::REST_NAMESPACE,
			'/modules/(?P<id>[a-z0-9-]{2,32})',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'set_enabled' ),
					'permission_callback' => static fn ( \WP_REST_Request $request ) => Permissions::write( $request, 'manage_options' ),
					'args'                => array(
						'id'      => array(
							'type'     => 'string',
							'pattern'  => '^[a-z0-9-]{2,32}$',
							'required' => true,
						),
						'enabled' => array(
							'type'     => 'boolean',
							'required' => true,
						),
					),
				),
			)
		);
	}

	/**
	 * GET the modules. Manifest strings are plain text; URLs are https only (SR-CORE-15).
	 *
	 * @return \WP_REST_Response
	 */
	public function list_modules() {
		$registry = $this->plugin->modules();
		$modules  = array();

		foreach ( $registry->all() as $id => $manifest ) {
			$modules[] = array(
				'id'           => $id,
				'name'         => $registry->name( $id ),
				'version'      => $manifest['version'],
				'markets'      => $manifest['markets'],
				'core_api'     => $manifest['core_api'],
				'status'       => $registry->status( $id ),
				'missing'      => $registry->detail( $id ),
				'capability'   => $manifest['capability'],
				'has_settings' => isset( $manifest['settings'] ),
				'docs_url'     => isset( $manifest['docs_url'] ) && is_string( $manifest['docs_url'] ) ? ManifestValidator::https_url( $manifest['docs_url'] ) : null,
				'service_url'  => is_string( $manifest['service_url'] ) ? $this->service_link( $manifest['service_url'], $id ) : null,
			);
		}

		return new \WP_REST_Response(
			array(
				'core_api' => $this->plugin->core_api(),
				'version'  => $this->plugin->version(),
				'modules'  => $modules,
				'rejected' => $registry->rejected(),
			),
			200
		);
	}

	/**
	 * POST enabled flag.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function set_enabled( \WP_REST_Request $request ) {
		$id      = $request->get_param( 'id' );
		$enabled = $request->get_param( 'enabled' );

		if ( ! is_string( $id ) || ! is_bool( $enabled ) ) {
			return Errors::make( 'dextora_invalid_request', __( 'The request is not valid.', 'dextora' ), 400 );
		}

		if ( ! $this->plugin->modules()->set_enabled( $id, $enabled ) ) {
			return Errors::not_found();
		}

		return new \WP_REST_Response(
			array(
				'id'      => $id,
				'enabled' => $enabled,
			),
			200
		);
	}

	/**
	 * Service page link with the UTM tags of BUSINESS-FIT.md §3.
	 *
	 * @param string $url Service URL.
	 * @param string $id  Module id.
	 */
	private function service_link( string $url, string $id ): ?string {
		$clean = ManifestValidator::https_url( $url );
		if ( null === $clean ) {
			return null;
		}

		return add_query_arg(
			array(
				'utm_source'   => 'wp-plugin',
				'utm_medium'   => $id,
				'utm_campaign' => 'settings',
			),
			$clean
		);
	}
}
