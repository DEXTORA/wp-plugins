<?php
/**
 * Tests of the onboarding REST routes (SR-CORE-01, SR-CORE-02, SR-CORE-03).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Rest;

use Dextora\Core\Onboarding\Onboarding;
use Dextora\Core\Rest\OnboardingController;
use Dextora\Core\Tests\Unit\Support\TestCase;

/**
 * @covers \Dextora\Core\Rest\OnboardingController
 */
final class OnboardingControllerTest extends TestCase {

	use RestFixtures;

	private const ROUTE = 'dextora/v1/onboarding';

	/**
	 * Controller under test.
	 *
	 * @var OnboardingController
	 */
	private OnboardingController $controller;

	protected function setUp(): void {
		parent::setUp();
		$this->stub_rest();
		$this->require_wpdb();

		$this->controller = new OnboardingController( $this->plugin() );
		$this->controller->register_routes();
	}

	public function test_permissions_by_role_and_nonce(): void {
		$this->user_id = 0;
		self::assertSame( 401, $this->permit( self::ROUTE, 'GET', $this->request( 'GET', '/' ) )->get_error_data()['status'] );

		$this->user_id = 1;
		$this->caps    = array( 'read', 'manage_woocommerce' );
		self::assertSame( 403, $this->permit( self::ROUTE, 'GET', $this->request( 'GET', '/' ) )->get_error_data()['status'] );
		self::assertSame( 403, $this->permit( self::ROUTE, 'POST', $this->request( 'POST', '/', array(), $this->nonce ) )->get_error_data()['status'] );

		$this->caps = array( 'manage_options' );
		self::assertTrue( $this->permit( self::ROUTE, 'GET', $this->request( 'GET', '/' ) ) );
		self::assertSame( 'dextora_invalid_nonce', $this->permit( self::ROUTE, 'POST', $this->request( 'POST', '/' ) )->get_error_code() );
		self::assertTrue( $this->permit( self::ROUTE, 'POST', $this->request( 'POST', '/', array(), $this->nonce ) ) );
	}

	public function test_get_returns_state_and_shop_profile_without_domain(): void {
		$data = $this->controller->get_state()->get_data();

		self::assertSame( 'pending', $data['state']['status'] );
		self::assertSame(
			array( 'woocommerce', 'country', 'currency', 'checkout_type' ),
			array_keys( $data['shop'] )
		);
		self::assertFalse( $data['shop']['woocommerce'] );
		self::assertSame( 'unknown', $data['shop']['checkout_type'] );
		self::assertFalse( $data['telemetry_available'] );
	}

	public function test_post_updates_state(): void {
		$response = $this->controller->update(
			$this->request(
				'POST',
				'/',
				array(
					'step'    => 'telemetry',
					'country' => 'bg',
				),
				$this->nonce
			)
		);

		self::assertInstanceOf( \WP_REST_Response::class, $response );
		self::assertSame( 'telemetry', $response->get_data()['state']['step'] );
		self::assertSame( 'bg', $this->options[ Onboarding::OPTION ]['country'] );
	}

	public function test_post_with_invalid_input_returns_400_and_stores_nothing(): void {
		$result = $this->controller->update(
			$this->request(
				'POST',
				'/',
				array(
					'status' => 'completed',
					'admin'  => true,
				),
				$this->nonce
			)
		);

		self::assertInstanceOf( \WP_Error::class, $result );
		self::assertSame( 400, $result->get_error_data()['status'] );
		self::assertArrayNotHasKey( Onboarding::OPTION, $this->options );
	}

	public function test_post_reads_plain_params_without_json_body(): void {
		$request = $this->request( 'POST', '/', array(), $this->nonce );
		$request->set_param( 'status', 'skipped' );

		$response = $this->controller->update( $request );

		self::assertInstanceOf( \WP_REST_Response::class, $response );
		self::assertSame( 'skipped', $response->get_data()['state']['status'] );
	}
}
