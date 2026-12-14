<?php
/**
 * Tests of the secrets store (SR-CORE-07, SR-CORE-08, SR-CORE-11, T-CORE-07, T-CORE-11).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Security;

use Dextora\Core\Security\Crypto;
use Dextora\Core\Security\SecretStore;
use Dextora\Core\Tests\Unit\Support\TestCase;

/**
 * @covers \Dextora\Core\Security\SecretStore
 */
final class SecretStoreTest extends TestCase {

	private function store( string $key = 'key-1', string $module = 'wayforpay' ): SecretStore {
		return new SecretStore( $module, new Crypto( $key ) );
	}

	public function test_set_get_and_storage_is_encrypted_without_autoload(): void {
		$store = $this->store();

		self::assertTrue( $store->set( 'secret_key', 'fake_secret_ABCDEFGH1234' ) );
		self::assertSame( 'fake_secret_ABCDEFGH1234', $store->get( 'secret_key' ) );
		self::assertTrue( $store->has( 'secret_key' ) );

		$raw = $this->options['dextora_wayforpay_secrets'];
		self::assertIsArray( $raw );
		self::assertStringStartsWith( 'v1:', $raw['secret_key'] );
		self::assertStringNotContainsString( 'fake_secret', (string) wp_json_encode( $raw ) );
		self::assertFalse( $this->autoload['dextora_wayforpay_secrets'] );
	}

	public function test_status_never_contains_the_value(): void {
		$store = $this->store();
		$store->set( 'secret_key', 'fake_secret_ABCDEFGH1234' );

		$status = $store->status( 'secret_key' );

		self::assertSame(
			array(
				'set'      => true,
				'last4'    => '1234',
				'locked'   => false,
				'readable' => true,
			),
			$status
		);
		self::assertStringNotContainsString( 'fake_secret', (string) wp_json_encode( $status ) );
	}

	public function test_short_secret_shows_no_last4(): void {
		$store = $this->store();
		$store->set( 'pin', 'abc' );

		self::assertNull( $store->status( 'pin' )['last4'] );
	}

	public function test_not_set(): void {
		$status = $this->store()->status( 'secret_key' );

		self::assertFalse( $status['set'] );
		self::assertTrue( $status['readable'] );
		self::assertNull( $this->store()->get( 'secret_key' ) );
		self::assertSame( '', $this->store()->last4( 'secret_key' ) );
	}

	public function test_changed_salt_makes_secret_unreadable_without_error(): void {
		$this->store( 'old-salt' )->set( 'secret_key', 'value-12345678' );
		$store = $this->store( 'new-salt' );

		self::assertNull( $store->get( 'secret_key' ) );
		self::assertFalse( $store->has( 'secret_key' ) );
		self::assertSame( array( 'secret_key' ), $store->unreadable_keys() );
		self::assertSame(
			array(
				'set'      => false,
				'last4'    => null,
				'locked'   => false,
				'readable' => false,
			),
			$store->status( 'secret_key' )
		);
	}

	public function test_remove(): void {
		$store = $this->store();
		$store->set( 'a', 'value-1' );
		$store->set( 'b', 'value-2' );

		self::assertTrue( $store->remove( 'a' ) );
		self::assertNull( $store->get( 'a' ) );
		self::assertSame( 'value-2', $store->get( 'b' ) );
		self::assertTrue( $store->remove( 'b' ) );
		self::assertArrayNotHasKey( 'dextora_wayforpay_secrets', $this->options );
		self::assertFalse( $store->remove( 'b' ) );
	}

	public function test_invalid_keys_and_empty_values_are_refused(): void {
		$store = $this->store();

		self::assertFalse( $store->set( 'Bad-Key', 'x' ) );
		self::assertFalse( $store->set( 'ok', '' ) );
		self::assertNull( $store->get( '../x' ) );
		self::assertSame( array(), $this->options );
	}

	public function test_ignores_garbage_in_the_option(): void {
		$this->options['dextora_wayforpay_secrets'] = array(
			'ok'    => 'not-a-cipher',
			7       => 'x',
			'Bad!'  => 'y',
			'other' => array( 'z' ),
		);

		self::assertNull( $this->store()->get( 'ok' ) );
		self::assertSame( array( 'ok' ), $this->store()->unreadable_keys() );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_wp_config_constant_wins_and_locks(): void {
		define( 'DEXTORA_UA_B2B_API_TOKEN', 'from-config-9876' );
		$store = $this->store( 'k', 'ua-b2b' );

		self::assertSame( 'from-config-9876', $store->get( 'api_token' ) );
		self::assertTrue( $store->is_locked( 'api_token' ) );
		self::assertFalse( $store->set( 'api_token', 'other' ) );
		self::assertSame(
			array(
				'set'      => true,
				'last4'    => '9876',
				'locked'   => true,
				'readable' => true,
			),
			$store->status( 'api_token' )
		);
		self::assertSame( 'ua-b2b', $store->module() );
	}
}
