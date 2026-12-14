<?php
/**
 * Tests of the catalog REST routes (SR-CORE-01, SR-CORE-02, SR-CORE-16, AC-CORE-01, AC-CORE-03).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Catalog;

use Brain\Monkey\Functions;
use Dextora\Core\ModuleRegistry;
use Dextora\Core\Plugin;
use Dextora\Core\Rest\CatalogController;

/**
 * @covers \Dextora\Core\Rest\CatalogController
 */
final class CatalogControllerTest extends CatalogTestCase {

	/**
	 * Registered routes: route → args.
	 *
	 * @var array<string, array<int, array<string, mixed>>>
	 */
	private array $routes = array();

	/**
	 * Previous global $wpdb.
	 *
	 * @var mixed
	 */
	private $previous_wpdb;

	protected function setUp(): void {
		parent::setUp();

		$this->routes        = array();
		$this->previous_wpdb = $GLOBALS['wpdb'] ?? null;
		$GLOBALS['wpdb']     = new class() extends \wpdb {

			/**
			 * No database connection in unit tests.
			 */
			public function __construct() {}
		};

		Functions\when( 'register_rest_route' )->alias(
			function ( $route_namespace, $route, $args ) {
				$this->routes[ $route_namespace . $route ] = $args;
				return true;
			}
		);
		Functions\when( 'wp_verify_nonce' )->alias(
			static function ( $nonce, $action ) {
				return 'good-nonce' === $nonce && 'wp_rest' === $action ? 1 : false;
			}
		);
	}

	protected function tearDown(): void {
		$GLOBALS['wpdb'] = $this->previous_wpdb;
		parent::tearDown();
	}

	private function controller(): CatalogController {
		$plugin = new Plugin( dirname( __DIR__, 3 ) . '/dextora.php', '1.0.0', '1.0', new ModuleRegistry( '1.0', '1.0.0' ) );

		return new CatalogController( $plugin );
	}

	/**
	 * Action request.
	 *
	 * @param string $action Action.
	 * @param string $nonce  Nonce header.
	 */
	private function request( string $action, string $nonce = 'good-nonce' ): \WP_REST_Request {
		$request = new \WP_REST_Request( 'POST', '/dextora/v1/catalog/dextora-ua-b2b/' . $action );
		$request->set_param( 'slug', 'dextora-ua-b2b' );
		$request->set_param( 'action', $action );
		if ( '' !== $nonce ) {
			$request->set_header( 'X-WP-Nonce', $nonce );
		}
		return $request;
	}

	public function test_routes_have_non_public_permission_callbacks_and_typed_args(): void {
		$this->controller()->register_routes();

		self::assertSame(
			array( 'dextora/v1/catalog', 'dextora/v1/catalog/(?P<slug>dextora(?:-[a-z0-9-]{2,32})?)/(?P<action>install|activate|update)' ),
			array_keys( $this->routes )
		);

		foreach ( $this->routes as $endpoints ) {
			foreach ( $endpoints as $endpoint ) {
				self::assertIsCallable( $endpoint['permission_callback'] );
				self::assertNotSame( '__return_true', $endpoint['permission_callback'] );
				foreach ( $endpoint['args'] as $arg ) {
					self::assertArrayHasKey( 'type', $arg );
				}
			}
		}

		$this->user_id = 0;
		$get           = $this->routes['dextora/v1/catalog'][0]['permission_callback'];
		$result        = $get();
		self::assertInstanceOf( \WP_Error::class, $result );
		self::assertSame( 401, self::status( $result ) );
	}

	public function test_action_permission_per_capability(): void {
		$controller = $this->controller();

		$this->caps = array( 'manage_options', 'activate_plugins' );
		self::assertSame( 403, self::status( $controller->can_run_action( $this->request( 'install' ) ) ) );
		self::assertTrue( $controller->can_run_action( $this->request( 'activate' ) ) );
		self::assertSame( 403, self::status( $controller->can_run_action( $this->request( 'update' ) ) ) );
		self::assertSame( 403, self::status( $controller->can_run_action( $this->request( 'delete' ) ) ) );
	}

	public function test_action_needs_a_valid_nonce(): void {
		$controller = $this->controller();

		foreach ( array( '', 'bad-nonce' ) as $nonce ) {
			$result = $controller->can_run_action( $this->request( 'install', $nonce ) );
			self::assertInstanceOf( \WP_Error::class, $result );
			self::assertSame( 'dextora_invalid_nonce', self::error( $result )->get_error_code() );
		}

		self::assertTrue( $controller->can_run_action( $this->request( 'install' ) ) );
	}

	public function test_low_roles_are_refused(): void {
		$controller = $this->controller();

		$this->user_id = 0;
		self::assertSame( 401, self::status( $controller->can_run_action( $this->request( 'install' ) ) ) );

		$this->user_id = 7;
		$this->caps    = array( 'read', 'manage_woocommerce' );
		self::assertSame( 403, self::status( $controller->can_run_action( $this->request( 'install' ) ) ) );
	}

	public function test_multisite_sub_site_admin_is_refused(): void {
		Functions\when( 'is_multisite' )->justReturn( true );

		$result = $this->controller()->can_run_action( $this->request( 'activate' ) );

		self::assertSame( 'dextora_network_only', self::error( $result )->get_error_code() );
		self::assertSame( 403, self::status( $result ) );
	}

	public function test_get_catalog_reads_the_bundled_file_without_a_request(): void {
		Functions\when( 'get_plugins' )->justReturn( array() );
		$request = new \WP_REST_Request( 'GET', '/dextora/v1/catalog' );
		$request->set_param( 'market', 'all' );
		$request->set_param( 'remote', false );

		$response = $this->controller()->get_catalog( $request );
		$data     = $response->get_data();

		self::assertCount( 10, $data['modules'] );
		self::assertSame( 'off', $data['remote'] );
		self::assertSame( array(), $this->requests );
	}

	public function test_run_action_refuses_unknown_slug(): void {
		$request = $this->request( 'install' );
		$request->set_param( 'slug', 'dextora-not-in-catalog' );

		$result = $this->controller()->run_action( $request );

		self::assertInstanceOf( \WP_Error::class, $result );
		self::assertSame( 'dextora_unknown_module', self::error( $result )->get_error_code() );
	}
}
