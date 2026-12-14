<?php
/**
 * REST routes of the module catalog (ARCHITECTURE.md §7, SR-CORE-16).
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
 * - GET  dextora/v1/catalog                         catalog view (manage_options)
 * - POST dextora/v1/catalog/<slug>/install          install_plugins
 * - POST dextora/v1/catalog/<slug>/activate         activate_plugins
 * - POST dextora/v1/catalog/<slug>/update           update_plugins
 *
 * On multisite, catalog actions are for super admins only (SECURITY.md §9 rule 18).
 */
final class CatalogController {

	/**
	 * Capability per action.
	 */
	public const CAPABILITIES = array(
		'install'  => 'install_plugins',
		'activate' => 'activate_plugins',
		'update'   => 'update_plugins',
	);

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
			'/catalog',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_catalog' ),
					'permission_callback' => static fn () => Permissions::read( 'manage_options' ),
					'args'                => array(
						'market' => array(
							'type'    => 'string',
							'pattern' => '^(|all|\*|[a-z]{2})$',
							'default' => '',
						),
						'remote' => array(
							'type'    => 'boolean',
							'default' => false,
						),
					),
				),
			)
		);

		register_rest_route(
			Permissions::REST_NAMESPACE,
			'/catalog/(?P<slug>dextora(?:-[a-z0-9-]{2,32})?)/(?P<action>install|activate|update)',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'run_action' ),
					'permission_callback' => array( $this, 'can_run_action' ),
					'args'                => array(
						'slug'    => array(
							'type'     => 'string',
							'pattern'  => '^dextora(-[a-z0-9-]{2,32})?$',
							'required' => true,
						),
						'action'  => array(
							'type'     => 'string',
							'enum'     => array_keys( self::CAPABILITIES ),
							'required' => true,
						),
						'network' => array(
							'type'    => 'boolean',
							'default' => false,
						),
					),
				),
			)
		);
	}

	/**
	 * Permission callback of the action route: capability per action, nonce, multisite rule.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function can_run_action( \WP_REST_Request $request ) {
		$action = $request->get_param( 'action' );
		$cap    = is_string( $action ) && isset( self::CAPABILITIES[ $action ] ) ? self::CAPABILITIES[ $action ] : 'do_not_allow';

		return Permissions::catalog_write( $request, $cap );
	}

	/**
	 * GET the catalog. "remote" = true only when the admin opens the catalog screen (SR-CORE-19).
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function get_catalog( \WP_REST_Request $request ) {
		$market = $request->get_param( 'market' );
		$remote = $request->get_param( 'remote' );

		return new \WP_REST_Response(
			$this->plugin->catalog()->list( is_string( $market ) ? $market : '', true === $remote ),
			200
		);
	}

	/**
	 * POST a catalog action.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function run_action( \WP_REST_Request $request ) {
		$slug    = $request->get_param( 'slug' );
		$action  = $request->get_param( 'action' );
		$network = true === $request->get_param( 'network' );

		if ( ! is_string( $slug ) || ! is_string( $action ) || ! isset( self::CAPABILITIES[ $action ] ) ) {
			return Errors::make( 'dextora_invalid_request', __( 'The request is not valid.', 'dextora' ), 400 );
		}

		$actions = $this->plugin->catalog_actions();

		switch ( $action ) {
			case 'install':
				$result = $actions->install( $slug, $network );
				break;
			case 'activate':
				$result = $actions->activate( $slug, $network );
				break;
			default:
				$result = $actions->update( $slug );
		}

		return $result instanceof \WP_Error ? $result : new \WP_REST_Response( $result, 200 );
	}
}
