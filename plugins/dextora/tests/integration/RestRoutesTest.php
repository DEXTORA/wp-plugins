<?php
/**
 * Integration tests of the REST routes in a real WordPress (SR-CORE-01..05, T-CORE-01..03).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Integration;

/**
 * Route inventory, roles and nonces against the real REST server.
 *
 * @coversNothing
 */
final class RestRoutesTest extends \WP_UnitTestCase {

	/**
	 * REST server.
	 *
	 * @var \WP_REST_Server
	 */
	private $server;

	public function set_up(): void {
		parent::set_up();
		global $wp_rest_server;
		$wp_rest_server = new \WP_REST_Server();
		$this->server   = $wp_rest_server;
		do_action( 'rest_api_init', $this->server );
	}

	public function tear_down(): void {
		global $wp_rest_server;
		$wp_rest_server = null;
		parent::tear_down();
	}

	/**
	 * Every dextora/v1 route has a permission callback that is not __return_true (T-CORE-01).
	 */
	public function test_route_inventory(): void {
		$count = 0;
		foreach ( $this->server->get_routes( 'dextora/v1' ) as $route => $endpoints ) {
			if ( '/dextora/v1' === $route ) {
				continue;
			}
			foreach ( $endpoints as $endpoint ) {
				$this->assertArrayHasKey( 'permission_callback', $endpoint, $route );
				$this->assertIsCallable( $endpoint['permission_callback'], $route );
				$this->assertNotSame( '__return_true', $endpoint['permission_callback'], $route );
				++$count;
			}
		}
		$this->assertGreaterThan( 12, $count );
	}

	public function test_logged_out_gets_401(): void {
		wp_set_current_user( 0 );

		foreach ( array( '/dextora/v1/settings', '/dextora/v1/modules', '/dextora/v1/logs', '/dextora/v1/catalog', '/dextora/v1/diagnostics' ) as $route ) {
			$response = $this->server->dispatch( new \WP_REST_Request( 'GET', $route ) );
			$this->assertSame( 401, $response->get_status(), $route );
		}
	}

	/**
	 * @dataProvider low_roles
	 */
	public function test_low_roles_get_403( string $role ): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );

		$response = $this->server->dispatch( new \WP_REST_Request( 'GET', '/dextora/v1/settings' ) );

		$this->assertSame( 403, $response->get_status() );
	}

	/**
	 * @return array<string, array{string}>
	 */
	public function low_roles(): array {
		return array(
			'subscriber'   => array( 'subscriber' ),
			'customer'     => array( 'customer' ),
			'shop manager' => array( 'shop_manager' ),
		);
	}

	public function test_admin_write_needs_nonce_and_saves_nothing_without_it(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		delete_option( 'dextora_core_settings' );

		$request = new \WP_REST_Request( 'POST', '/dextora/v1/settings' );
		$request->set_param( 'values', array( 'log_retention_days' => 14 ) );
		$response = $this->server->dispatch( $request );

		$this->assertSame( 403, $response->get_status() );
		$this->assertFalse( get_option( 'dextora_core_settings' ) );

		$request->set_header( 'X-WP-Nonce', wp_create_nonce( 'wp_rest' ) );
		$response = $this->server->dispatch( $request );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( 14, get_option( 'dextora_core_settings' )['log_retention_days'] );
	}

	public function test_log_table_uses_prepared_queries_with_hostile_filter(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$request = new \WP_REST_Request( 'GET', '/dextora/v1/logs' );
		$request->set_param( 'module', "core' OR 1=1 -- " );
		$response = $this->server->dispatch( $request );

		$this->assertSame( 400, $response->get_status() );
	}
}
