<?php
/**
 * REST routes of the diagnostics screen (UI.md §3, SR-CORE-24, SR-CORE-42).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Rest;

use Dextora\Core\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * GET /diagnostics, POST /diagnostics/remote, GET /diagnostics/report. All need manage_options.
 */
final class DiagnosticsController {

	/**
	 * Capability of the diagnostics screen (SR-CORE-03).
	 */
	public const CAPABILITY = 'manage_options';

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
			'/diagnostics',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_checks' ),
				'permission_callback' => array( $this, 'can_read' ),
				'args'                => array(),
			)
		);

		register_rest_route(
			Permissions::REST_NAMESPACE,
			'/diagnostics/remote',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'run_remote' ),
				'permission_callback' => array( $this, 'can_write' ),
				'args'                => array(),
			)
		);

		register_rest_route(
			Permissions::REST_NAMESPACE,
			'/diagnostics/report',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_report' ),
				'permission_callback' => array( $this, 'can_read' ),
				'args'                => array(),
			)
		);
	}

	/**
	 * Permission for the read routes.
	 *
	 * @return true|\WP_Error
	 */
	public function can_read() {
		return Permissions::read( self::CAPABILITY );
	}

	/**
	 * Permission for "Run remote checks": capability and nonce.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function can_write( \WP_REST_Request $request ) {
		return Permissions::write( $request, self::CAPABILITY );
	}

	/**
	 * Local checks only. Remote checks never run here (SR-CORE-24).
	 */
	public function get_checks(): \WP_REST_Response {
		return new \WP_REST_Response(
			array(
				'checks' => $this->plugin->diagnostics()->run( false ),
				'notice' => $this->notice(),
			),
			200
		);
	}

	/**
	 * Local and remote checks, on the explicit click.
	 */
	public function run_remote(): \WP_REST_Response {
		return new \WP_REST_Response(
			array(
				'checks' => $this->plugin->diagnostics()->run( true ),
				'notice' => $this->notice(),
			),
			200
		);
	}

	/**
	 * Support report text for "Copy support report". Nothing is sent.
	 */
	public function get_report(): \WP_REST_Response {
		return new \WP_REST_Response(
			array(
				'report' => $this->plugin->support_report()->build(),
				'notice' => $this->notice(),
			),
			200
		);
	}

	/**
	 * Text next to "Copy support report" (SR-CORE-42).
	 */
	private function notice(): string {
		return __( 'DEXTORA never asks for keys or passwords.', 'dextora' );
	}
}
