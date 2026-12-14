<?php
/**
 * Tests of the REST permission checks (SR-CORE-01, SR-CORE-02, SR-CORE-03, T-CORE-01..03).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Rest;

use Brain\Monkey\Functions;
use Dextora\Core\Rest\Permissions;
use Dextora\Core\Tests\Unit\Support\TestCase;

/**
 * @covers \Dextora\Core\Rest\Permissions
 */
final class PermissionsTest extends TestCase {
	use RestFixtures;

	protected function setUp(): void {
		parent::setUp();
		$this->stub_rest();
	}

	public function test_read_needs_login_then_capability(): void {
		$this->user_id = 0;
		$result        = Permissions::read( 'manage_options' );
		self::assertInstanceOf( \WP_Error::class, $result );
		self::assertSame( 401, $result->get_error_data()['status'] );

		$this->user_id = 5;
		$this->caps    = array( 'read' );
		$result        = Permissions::read( 'manage_options' );
		self::assertInstanceOf( \WP_Error::class, $result );
		self::assertSame( 403, $result->get_error_data()['status'] );

		$this->caps = array( 'manage_options' );
		self::assertTrue( Permissions::read( 'manage_options' ) );
	}

	public function test_write_needs_valid_nonce(): void {
		$this->caps = array( 'manage_options' );

		$missing = Permissions::write( $this->request( 'POST', '/dextora/v1/settings' ), 'manage_options' );
		self::assertInstanceOf( \WP_Error::class, $missing );
		self::assertSame( 'dextora_invalid_nonce', $missing->get_error_code() );
		self::assertSame( 403, $missing->get_error_data()['status'] );

		$forged = Permissions::write( $this->request( 'POST', '/dextora/v1/settings', array(), 'forged' ), 'manage_options' );
		self::assertInstanceOf( \WP_Error::class, $forged );

		self::assertTrue( Permissions::write( $this->request( 'POST', '/dextora/v1/settings', array(), $this->nonce ), 'manage_options' ) );

		$param = $this->request( 'POST', '/dextora/v1/settings' );
		$param->set_param( '_wpnonce', $this->nonce );
		self::assertTrue( Permissions::write( $param, 'manage_options' ) );
	}

	public function test_capability_is_checked_before_nonce(): void {
		$this->caps = array( 'manage_woocommerce' );

		$result = Permissions::write( $this->request( 'POST', '/dextora/v1/settings', array(), $this->nonce ), 'manage_options' );

		self::assertInstanceOf( \WP_Error::class, $result );
		self::assertSame( 'dextora_forbidden', $result->get_error_code() );
	}

	public function test_application_password_needs_no_nonce(): void {
		$this->caps = array( 'manage_options' );
		Functions\when( 'rest_get_authenticated_app_password' )->justReturn( 'uuid-1' );

		self::assertTrue( Permissions::write( $this->request( 'POST', '/dextora/v1/settings' ), 'manage_options' ) );
	}

	public function test_catalog_write_on_multisite_needs_super_admin(): void {
		$this->caps = array( 'install_plugins' );
		Functions\when( 'is_multisite' )->justReturn( true );
		Functions\when( 'is_super_admin' )->justReturn( false );

		$result = Permissions::catalog_write( $this->request( 'POST', '/dextora/v1/catalog/x', array(), $this->nonce ), 'install_plugins' );

		self::assertInstanceOf( \WP_Error::class, $result );
		self::assertSame( 'dextora_network_only', $result->get_error_code() );
		self::assertSame( 403, $result->get_error_data()['status'] );
	}
}
