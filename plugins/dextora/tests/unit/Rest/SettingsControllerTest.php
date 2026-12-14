<?php
/**
 * Tests of the settings, modules and log REST routes (SR-CORE-01..05, SR-CORE-22, SR-CORE-45, T-CORE-01..06, T-CORE-29).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Rest;

use Brain\Monkey\Functions;
use Dextora\Core\ModuleRegistry;
use Dextora\Core\Plugin;
use Dextora\Core\Rest\LogController;
use Dextora\Core\Rest\ModulesController;
use Dextora\Core\Rest\SettingsController;
use Dextora\Core\Tests\Unit\Settings\SchemaTest;
use Dextora\Core\Tests\Unit\Support\TestCase;
use Mockery;

/**
 * @covers \Dextora\Core\Rest\SettingsController
 * @covers \Dextora\Core\Rest\ModulesController
 * @covers \Dextora\Core\Rest\LogController
 */
final class SettingsControllerTest extends TestCase {
	use RestFixtures;

	/**
	 * Database double.
	 *
	 * @var \Mockery\MockInterface
	 */
	private $db;

	/**
	 * Log rows written.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $rows = array();

	/**
	 * Plugin under test.
	 *
	 * @var Plugin
	 */
	private Plugin $core;

	protected function setUp(): void {
		parent::setUp();
		$this->stub_rest();
		$this->rows = array();
		$this->db   = self::mock_wpdb();
		$this->db->shouldReceive( 'insert' )->andReturnUsing(
			function ( $table, $row ) {
				$this->rows[] = $row;
				return 1;
			}
		)->byDefault();
		$GLOBALS['wpdb'] = $this->db;
		Functions\when( 'wp_salt' )->justReturn( 'salt' );
		Functions\when( 'add_query_arg' )->alias(
			static function ( array $args, string $url ): string {
				return $url . '?' . http_build_query( $args );
			}
		);

		$this->core = new Plugin( '/plugins/dextora/dextora.php', '1.0.0', '1.0', new ModuleRegistry( '1.0', '1.0.0' ) );
		$this->core->modules()->register(
			array(
				'id'          => 'ua-b2b',
				'markets'     => array( 'ua' ),
				'plugin_file' => 'dextora-ua-b2b/dextora-ua-b2b.php',
				'name'        => '<script>alert(1)</script>B2B',
				'version'     => '1.0.0',
				'core_api'    => '1.0',
				'service_url' => 'https://dextora.agency/services/b2b/',
				'boot'        => static function (): void {},
				'capability'  => 'manage_woocommerce',
				'settings'    => static fn (): array => SchemaTest::raw(),
			)
		);
		( new SettingsController( $this->core ) )->register_routes();
		( new ModulesController( $this->core ) )->register_routes();
		( new LogController( $this->core ) )->register_routes();
	}

	private const MODULE_ROUTE = 'dextora/v1/modules/(?P<id>[a-z0-9-]{2,32})/settings';

	/**
	 * Request to the module settings route.
	 *
	 * @param string               $method Method.
	 * @param array<string, mixed> $values Values.
	 * @param string|null          $nonce  Nonce.
	 * @param string               $id     Module id.
	 */
	private function module_request( string $method, array $values = array(), ?string $nonce = null, string $id = 'ua-b2b' ): \WP_REST_Request {
		$request = $this->request( $method, '/dextora/v1/modules/' . $id . '/settings', array() === $values ? array() : array( 'values' => $values ), $nonce );
		$request->set_param( 'id', $id );
		if ( array() !== $values ) {
			$request->set_param( 'values', $values );
		}
		return $request;
	}

	/**
	 * @return array<string, array{int, array<int, string>, string|null, int|true}>
	 */
	public function roles(): array {
		return array(
			'logged out'             => array( 0, array(), 'valid-nonce', 401 ),
			'subscriber'             => array( 5, array( 'read' ), 'valid-nonce', 403 ),
			'customer'               => array( 6, array( 'read' ), 'valid-nonce', 403 ),
			'shop manager no nonce'  => array( 7, array( 'manage_woocommerce' ), null, 403 ),
			'shop manager bad nonce' => array( 7, array( 'manage_woocommerce' ), 'forged', 403 ),
			'shop manager'           => array( 7, array( 'manage_woocommerce' ), 'valid-nonce', true ),
		);
	}

	/**
	 * @dataProvider roles
	 *
	 * @param array<int, string> $caps     Capabilities.
	 * @param int|true           $expected Status or true.
	 */
	public function test_module_settings_write_permission( int $user, array $caps, ?string $nonce, $expected ): void {
		$this->user_id = $user;
		$this->caps    = $caps;

		$result = $this->permit( self::MODULE_ROUTE, 'POST', $this->module_request( 'POST', array( 'merchant' => 'x' ), $nonce ) );

		if ( true === $expected ) {
			self::assertTrue( $result );
			return;
		}
		self::assertInstanceOf( \WP_Error::class, $result );
		self::assertSame( $expected, $result->get_error_data()['status'] );
	}

	public function test_core_settings_need_manage_options(): void {
		$this->caps = array( 'manage_woocommerce' );

		$result = $this->permit( 'dextora/v1/settings', 'GET', $this->request( 'GET', '/dextora/v1/settings' ) );

		self::assertInstanceOf( \WP_Error::class, $result );
		self::assertSame( 403, $result->get_error_data()['status'] );
	}

	public function test_unknown_module_needs_manage_options_and_then_404(): void {
		$this->caps = array( 'manage_woocommerce' );
		$result     = $this->permit( self::MODULE_ROUTE, 'GET', $this->module_request( 'GET', array(), null, 'nope' ) );
		self::assertInstanceOf( \WP_Error::class, $result );
		self::assertSame( 403, $result->get_error_data()['status'] );

		$this->caps = array( 'manage_options' );
		$response   = ( new SettingsController( $this->core ) )->get_module( $this->module_request( 'GET', array(), null, 'nope' ) );
		self::assertInstanceOf( \WP_Error::class, $response );
		self::assertSame( 404, $response->get_error_data()['status'] );
	}

	public function test_save_module_and_invalid_payloads(): void {
		$this->caps = array( 'manage_options', 'manage_woocommerce' );
		$controller = new SettingsController( $this->core );

		$ok = $controller->save_module( $this->module_request( 'POST', array( 'merchant' => 'shop_1' ), $this->nonce ) );
		self::assertInstanceOf( \WP_REST_Response::class, $ok );
		self::assertSame( 200, $ok->get_status() );
		self::assertSame( 'shop_1', $ok->get_data()['values']['merchant'] );

		$bad = $this->module_request( 'POST', array(), $this->nonce );
		$bad->set_param( 'values', 'not-an-object' );
		$error = $controller->save_module( $bad );
		self::assertInstanceOf( \WP_Error::class, $error );
		self::assertSame( 400, $error->get_error_data()['status'] );

		$unknown = $controller->save_module( $this->module_request( 'POST', array( 'role' => 'administrator' ), $this->nonce ) );
		self::assertInstanceOf( \WP_Error::class, $unknown );
		self::assertSame( 400, $unknown->get_error_data()['status'] );
	}

	public function test_core_settings_round_trip(): void {
		$this->caps = array( 'manage_options' );
		$controller = new SettingsController( $this->core );

		$request = $this->request( 'POST', '/dextora/v1/settings', array(), $this->nonce );
		$request->set_param( 'values', array( 'log_retention_days' => 3 ) );
		$error = $controller->save_core( $request );
		self::assertInstanceOf( \WP_Error::class, $error );

		$request->set_param( 'values', array( 'log_retention_days' => 14 ) );
		$ok = $controller->save_core( $request );
		self::assertInstanceOf( \WP_REST_Response::class, $ok );
		self::assertSame( 14, $this->options['dextora_core_settings']['log_retention_days'] );
	}

	public function test_modules_list_returns_plain_text_and_utm_link(): void {
		$this->caps = array( 'manage_options' );

		$data = ( new ModulesController( $this->core ) )->list_modules()->get_data();

		self::assertSame( 'alert(1)B2B', $data['modules'][0]['name'] );
		self::assertSame( 'https://dextora.agency/services/b2b/?utm_source=wp-plugin&utm_medium=ua-b2b&utm_campaign=settings', $data['modules'][0]['service_url'] );
		self::assertTrue( $data['modules'][0]['has_settings'] );
	}

	public function test_module_toggle(): void {
		$controller = new ModulesController( $this->core );
		$request    = $this->request( 'POST', '/dextora/v1/modules/ua-b2b', array(), $this->nonce );
		$request->set_param( 'id', 'ua-b2b' );
		$request->set_param( 'enabled', 'yes' );
		self::assertInstanceOf( \WP_Error::class, $controller->set_enabled( $request ) );

		$request->set_param( 'enabled', false );
		$response = $controller->set_enabled( $request );
		self::assertInstanceOf( \WP_REST_Response::class, $response );
		self::assertFalse( $this->options[ ModuleRegistry::OPTION ]['ua-b2b']['enabled'] );

		$request->set_param( 'id', 'nope' );
		$missing = $controller->set_enabled( $request );
		self::assertInstanceOf( \WP_Error::class, $missing );
		self::assertSame( 404, $missing->get_error_data()['status'] );
	}

	public function test_log_list_returns_plain_data_and_rejects_bad_filters(): void {
		$this->db->shouldReceive( 'get_results' )->andReturn(
			array(
				array(
					'id'         => '1',
					'created_at' => '2026-12-14 10:00:00',
					'level'      => 'error',
					'module'     => 'core',
					'code'       => 'x',
					'message'    => '<img src=x onerror=alert(1)>',
					'context'    => '{"a":"<b>"}',
					'order_id'   => '0',
					'request_id' => 'abcdef0123456789',
				),
			)
		);
		$this->db->shouldReceive( 'get_var' )->andReturn( '1' );
		$controller = new LogController( $this->core );

		$request = new \WP_REST_Request( 'GET', '/dextora/v1/logs' );
		$request->set_param( 'level', 'error' );
		$data = $controller->list_rows( $request );
		self::assertInstanceOf( \WP_REST_Response::class, $data );
		$rows = $data->get_data()['rows'];
		self::assertSame( '<img src=x onerror=alert(1)>', $rows[0]['message'] );
		self::assertSame( array( 'a' => '<b>' ), $rows[0]['context'] );
		self::assertSame( 1, $data->get_data()['pages'] );

		foreach ( array(
			array( 'level', 'critical' ),
			array( 'module', "core' OR 1=1" ),
			array( 'from', '2026-13-45; DROP' ),
			array( 'order_id', '-1' ),
			array( 'code', array( 'x' ) ),
		) as $bad ) {
			$request = new \WP_REST_Request( 'GET', '/dextora/v1/logs' );
			$request->set_param( $bad[0], $bad[1] );
			$error = $controller->list_rows( $request );
			self::assertInstanceOf( \WP_Error::class, $error, (string) wp_json_encode( $bad ) );
			self::assertSame( 400, $error->get_error_data()['status'] );
		}
	}

	public function test_log_clear_needs_confirm_and_writes_a_line(): void {
		$this->db->shouldReceive( 'query' )->once()->andReturn( 12 );
		$controller = new LogController( $this->core );

		$request = new \WP_REST_Request( 'DELETE', '/dextora/v1/logs' );
		$request->set_param( 'module', 'ua-b2b' );
		$error = $controller->clear( $request );
		self::assertInstanceOf( \WP_Error::class, $error );

		$request->set_param( 'confirm', true );
		$response = $controller->clear( $request );
		self::assertInstanceOf( \WP_REST_Response::class, $response );
		self::assertSame( array( 'deleted' => 12 ), $response->get_data() );
		self::assertSame( 'core.log.cleared', $this->rows[0]['code'] );
	}

	public function test_log_routes_need_manage_options_and_nonce(): void {
		$this->caps = array( 'manage_woocommerce' );
		self::assertInstanceOf( \WP_Error::class, $this->permit( 'dextora/v1/logs', 'GET', new \WP_REST_Request( 'GET', '/dextora/v1/logs' ) ) );

		$this->caps = array( 'manage_options' );
		self::assertTrue( $this->permit( 'dextora/v1/logs', 'GET', new \WP_REST_Request( 'GET', '/dextora/v1/logs' ) ) );
		self::assertInstanceOf( \WP_Error::class, $this->permit( 'dextora/v1/logs', 'DELETE', $this->request( 'DELETE', '/dextora/v1/logs' ) ) );
		self::assertTrue( $this->permit( 'dextora/v1/logs', 'DELETE', $this->request( 'DELETE', '/dextora/v1/logs', array(), $this->nonce ) ) );
	}
}
