<?php
/**
 * Tests of the telemetry REST routes (SR-CORE-01, SR-CORE-03, SR-CORE-26, AC-CORE-09).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Rest;

use Brain\Monkey\Functions;
use Dextora\Core\Rest\TelemetryController;
use Dextora\Core\Telemetry\Telemetry;
use Dextora\Core\Tests\Unit\Support\TestCase;

/**
 * @covers \Dextora\Core\Rest\TelemetryController
 */
final class TelemetryControllerTest extends TestCase {

	use RestFixtures;

	private const CONSENT = 'dextora/v1/telemetry/consent';
	private const STATE   = 'dextora/v1/telemetry';

	/**
	 * Controller under test.
	 *
	 * @var TelemetryController
	 */
	private TelemetryController $controller;

	protected function setUp(): void {
		parent::setUp();
		$this->stub_rest();
		$this->require_wpdb();
		Functions\when( 'wp_next_scheduled' )->justReturn( false );
		Functions\when( 'wp_clear_scheduled_hook' )->justReturn( 0 );
		Functions\expect( 'wp_safe_remote_post' )->never();

		$this->controller = new TelemetryController( $this->plugin() );
		$this->controller->register_routes();
	}

	public function test_every_route_has_a_permission_callback(): void {
		foreach ( array( self::STATE, self::CONSENT ) as $route ) {
			foreach ( $this->routes[ $route ] as $endpoint ) {
				self::assertIsCallable( $endpoint['permission_callback'] );
			}
		}
		self::assertTrue( $this->endpoint( self::CONSENT, 'POST' )['args']['allow']['required'] );
	}

	public function test_logged_out_user_gets_401_on_both_routes(): void {
		$this->user_id = 0;

		$read  = $this->permit( self::STATE, 'GET', $this->request( 'GET', '/' ) );
		$write = $this->permit( self::CONSENT, 'POST', $this->request( 'POST', '/', array( 'allow' => true ), $this->nonce ) );

		self::assertSame( 401, $read->get_error_data()['status'] );
		self::assertSame( 401, $write->get_error_data()['status'] );
	}

	public function test_subscriber_and_shop_manager_get_403(): void {
		foreach ( array( array( 'read' ), array( 'read', 'manage_woocommerce' ) ) as $caps ) {
			$this->caps = $caps;

			$read  = $this->permit( self::STATE, 'GET', $this->request( 'GET', '/' ) );
			$write = $this->permit( self::CONSENT, 'POST', $this->request( 'POST', '/', array( 'allow' => true ), $this->nonce ) );

			self::assertSame( 403, $read->get_error_data()['status'] );
			self::assertSame( 403, $write->get_error_data()['status'] );
		}
		self::assertArrayNotHasKey( Telemetry::OPTION, $this->options );
	}

	public function test_consent_without_or_with_wrong_nonce_is_403(): void {
		$this->caps = array( 'manage_options' );

		foreach ( array( null, '', 'forged' ) as $nonce ) {
			$result = $this->permit( self::CONSENT, 'POST', $this->request( 'POST', '/', array( 'allow' => true ), $nonce ) );

			self::assertInstanceOf( \WP_Error::class, $result );
			self::assertSame( 'dextora_invalid_nonce', $result->get_error_code() );
			self::assertSame( 403, $result->get_error_data()['status'] );
		}
		self::assertArrayNotHasKey( Telemetry::OPTION, $this->options );
	}

	public function test_admin_with_nonce_passes_permission(): void {
		$this->caps = array( 'manage_options' );

		self::assertTrue( $this->permit( self::CONSENT, 'POST', $this->request( 'POST', '/', array( 'allow' => true ), $this->nonce ) ) );
		self::assertTrue( $this->permit( self::STATE, 'GET', $this->request( 'GET', '/' ) ) );
	}

	public function test_allow_in_this_build_returns_409_and_stores_nothing(): void {
		$this->caps = array( 'manage_options' );

		$result = $this->controller->consent( $this->request( 'POST', '/', array( 'allow' => true ), $this->nonce ) );

		self::assertInstanceOf( \WP_Error::class, $result );
		self::assertSame( 409, $result->get_error_data()['status'] );
		self::assertArrayNotHasKey( Telemetry::OPTION, $this->options );
	}

	public function test_no_thanks_is_stored_and_returns_state(): void {
		$this->user_id = 3;
		$this->caps    = array( 'manage_options' );

		$response = $this->controller->consent( $this->request( 'POST', '/', array( 'allow' => false ), $this->nonce ) );

		self::assertInstanceOf( \WP_REST_Response::class, $response );
		$data = $response->get_data();
		self::assertFalse( $data['enabled'] );
		self::assertFalse( $data['available'] );
		self::assertSame( 3, $data['consent_by'] );
		self::assertFalse( $this->options[ Telemetry::OPTION ]['enabled'] );
	}

	public function test_consent_value_must_be_boolean(): void {
		foreach ( array( 'true', 1, null ) as $value ) {
			$request = $this->request( 'POST', '/', array(), $this->nonce );
			$request->set_param( 'allow', $value );

			$result = $this->controller->consent( $request );

			self::assertInstanceOf( \WP_Error::class, $result );
			self::assertSame( 400, $result->get_error_data()['status'] );
		}
		self::assertArrayNotHasKey( Telemetry::OPTION, $this->options );
	}

	public function test_state_shows_data_list_and_exact_last_payload(): void {
		$this->options[ Telemetry::REPORT_OPTION ] = '{"schema":"dextora.telemetry.v1"}';

		$data = $this->controller->get_state()->get_data();

		self::assertSame( '{"schema":"dextora.telemetry.v1"}', $data['last_payload'] );
		self::assertCount( 6, $data['data'] );
		self::assertFalse( $data['active'] );
	}
}
