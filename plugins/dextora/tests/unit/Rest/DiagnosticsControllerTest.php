<?php
/**
 * Tests of the diagnostics REST routes (SR-CORE-01, SR-CORE-02, SR-CORE-03, SR-CORE-24).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Rest;

use Brain\Monkey\Functions;
use Dextora\Core\Rest\DiagnosticsController;
use Dextora\Core\Tests\Unit\Diagnostics\DiagnosticsTestCase;

/**
 * @covers \Dextora\Core\Rest\DiagnosticsController
 */
final class DiagnosticsControllerTest extends DiagnosticsTestCase {

	protected function setUp(): void {
		parent::setUp();
		Functions\when( 'rest_get_authenticated_app_password' )->justReturn( null );
		Functions\when( 'wp_verify_nonce' )->alias(
			static function ( $nonce, $action ) {
				return ( 'good-nonce' === $nonce && 'wp_rest' === $action ) ? 1 : false;
			}
		);
	}

	public function test_registers_three_routes_with_permission_callbacks(): void {
		$routes = array();
		Functions\when( 'register_rest_route' )->alias(
			static function ( $ns, $route, $args ) use ( &$routes ): bool {
				$routes[ $ns . $route ] = $args;
				return true;
			}
		);

		( new DiagnosticsController( $this->plugin() ) )->register_routes();

		self::assertSame( array( 'dextora/v1/diagnostics', 'dextora/v1/diagnostics/remote', 'dextora/v1/diagnostics/report' ), array_keys( $routes ) );
		foreach ( $routes as $args ) {
			self::assertIsCallable( $args['permission_callback'] );
			self::assertNotSame( '__return_true', $args['permission_callback'] );
		}
		self::assertSame( 'POST', $routes['dextora/v1/diagnostics/remote']['methods'] );
	}

	public function test_logged_out_user_gets_401(): void {
		$this->user_id = 0;
		$controller    = new DiagnosticsController( $this->plugin() );

		$read  = $controller->can_read();
		$write = $controller->can_write( $this->request( 'good-nonce' ) );

		self::assertInstanceOf( \WP_Error::class, $read );
		self::assertSame( 401, $read->get_error_data()['status'] );
		self::assertInstanceOf( \WP_Error::class, $write );
		self::assertSame( 401, $write->get_error_data()['status'] );
	}

	/**
	 * @dataProvider low_roles
	 *
	 * @param array<int, string> $caps Capabilities of the role.
	 */
	public function test_low_role_gets_403( array $caps ): void {
		$this->caps = $caps;
		$controller = new DiagnosticsController( $this->plugin() );

		$read  = $controller->can_read();
		$write = $controller->can_write( $this->request( 'good-nonce' ) );

		self::assertInstanceOf( \WP_Error::class, $read );
		self::assertSame( 403, $read->get_error_data()['status'] );
		self::assertInstanceOf( \WP_Error::class, $write );
		self::assertSame( 403, $write->get_error_data()['status'] );
	}

	/**
	 * @return array<string, array{array<int, string>}>
	 */
	public function low_roles(): array {
		return array(
			'subscriber'   => array( array( 'read' ) ),
			'customer'     => array( array( 'read' ) ),
			'shop manager' => array( array( 'read', 'manage_woocommerce', 'edit_shop_orders' ) ),
		);
	}

	/**
	 * @dataProvider bad_nonces
	 */
	public function test_remote_without_valid_nonce_gets_403( string $nonce ): void {
		$this->caps = array( 'manage_options' );

		$result = ( new DiagnosticsController( $this->plugin() ) )->can_write( $this->request( $nonce ) );

		self::assertInstanceOf( \WP_Error::class, $result );
		self::assertSame( 'dextora_invalid_nonce', $result->get_error_code() );
		self::assertSame( 403, $result->get_error_data()['status'] );
	}

	/**
	 * @return array<string, array{string}>
	 */
	public function bad_nonces(): array {
		return array(
			'missing' => array( '' ),
			'wrong'   => array( 'wrong-nonce' ),
		);
	}

	public function test_admin_with_nonce_may_run_remote_checks(): void {
		$this->caps = array( 'manage_options' );
		$controller = new DiagnosticsController( $this->plugin() );

		self::assertTrue( $controller->can_read() );
		self::assertTrue( $controller->can_write( $this->request( 'good-nonce' ) ) );
	}

	public function test_get_checks_skips_remote_checks_and_has_notice(): void {
		$plugin = $this->plugin();
		$calls  = 0;
		$plugin->modules()->register(
			$this->manifest(
				'ua-test',
				array(
					'diagnostics' => function () use ( &$calls ): array {
						return array(
							$this->check(
								'api',
								static function () use ( &$calls ): string {
									++$calls;
									return 'pass';
								},
								true
							),
						);
					},
				)
			)
		);
		$controller = new DiagnosticsController( $plugin );

		$data = $controller->get_checks()->get_data();

		self::assertSame( 0, $calls );
		self::assertSame( 'DEXTORA never asks for keys or passwords.', $data['notice'] );
		self::assertNull( $this->result( $data['checks'], 'ua-test.api' ) );

		$remote = $controller->run_remote()->get_data();

		self::assertSame( 1, $calls );
		self::assertSame( 'pass', $this->result( $remote['checks'], 'ua-test.api' )['status'] ?? null );
	}

	public function test_report_route_returns_text_and_notice(): void {
		$data = ( new DiagnosticsController( $this->plugin() ) )->get_report()->get_data();

		self::assertIsString( $data['report'] );
		self::assertStringStartsWith( 'DEXTORA support report', $data['report'] );
		self::assertSame( 'DEXTORA never asks for keys or passwords.', $data['notice'] );
	}

	/**
	 * A POST request with an X-WP-Nonce header.
	 *
	 * @param string $nonce Nonce.
	 */
	private function request( string $nonce ): \WP_REST_Request {
		$request = new \WP_REST_Request( 'POST', '/dextora/v1/diagnostics/remote' );
		if ( '' !== $nonce ) {
			$request->set_header( 'X-WP-Nonce', $nonce );
		}
		return $request;
	}
}
