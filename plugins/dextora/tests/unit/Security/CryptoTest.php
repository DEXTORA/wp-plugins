<?php
/**
 * Tests of the secret cipher (SR-CORE-08, T-CORE-08).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Security;

use Brain\Monkey\Functions;
use Dextora\Core\Security\Crypto;
use Dextora\Core\Tests\Unit\Support\TestCase;

/**
 * @covers \Dextora\Core\Security\Crypto
 */
final class CryptoTest extends TestCase {

	private static function b64( string $bin ): string {
		return sodium_bin2base64( $bin, SODIUM_BASE64_VARIANT_ORIGINAL );
	}

	public function test_round_trip_and_format(): void {
		$crypto = new Crypto( 'unit-test-key-material' );
		$stored = $crypto->encrypt( 'merchant-secret-123' );

		self::assertMatchesRegularExpression( '#^v1:[A-Za-z0-9+/]+=*:[A-Za-z0-9+/]+=*$#', $stored );
		self::assertStringNotContainsString( 'merchant-secret-123', $stored );
		self::assertSame( 'merchant-secret-123', $crypto->decrypt( $stored ) );
	}

	public function test_new_random_nonce_per_write(): void {
		$crypto = new Crypto( 'k' );

		self::assertNotSame( $crypto->encrypt( 'same' ), $crypto->encrypt( 'same' ) );
	}

	public function test_changed_ciphertext_returns_null(): void {
		$crypto    = new Crypto( 'k' );
		$parts     = explode( ':', $crypto->encrypt( 'value' ) );
		$cipher    = sodium_base642bin( $parts[2], SODIUM_BASE64_VARIANT_ORIGINAL );
		$cipher[0] = chr( ord( $cipher[0] ) ^ 1 );
		$parts[2]  = self::b64( $cipher );

		self::assertNull( $crypto->decrypt( implode( ':', $parts ) ) );
	}

	public function test_wrong_key_returns_null(): void {
		$stored = ( new Crypto( 'key-a' ) )->encrypt( 'value' );

		self::assertNull( ( new Crypto( 'key-b' ) )->decrypt( $stored ) );
	}

	/**
	 * @dataProvider bad_formats
	 */
	public function test_bad_format_returns_null( string $stored ): void {
		self::assertNull( ( new Crypto( 'k' ) )->decrypt( $stored ) );
	}

	/**
	 * @return array<string, array{string}>
	 */
	public function bad_formats(): array {
		return array(
			'empty'        => array( '' ),
			'plain'        => array( 'secret' ),
			'other prefix' => array( 'v2:AAAA:BBBB' ),
			'not base64'   => array( 'v1:!!!:???' ),
			'short nonce'  => array( 'v1:' . self::b64( 'short' ) . ':' . self::b64( str_repeat( 'x', 32 ) ) ),
			'short cipher' => array( 'v1:' . self::b64( str_repeat( 'n', 24 ) ) . ':' . self::b64( 'x' ) ),
			'four parts'   => array( 'v1:a:b:c' ),
		);
	}

	public function test_empty_key_material_is_refused(): void {
		$this->expectException( \InvalidArgumentException::class );
		new Crypto( '' );
	}

	public function test_from_environment_uses_salt_without_constant(): void {
		Functions\expect( 'wp_salt' )->once()->with( 'auth' )->andReturn( 'salt-value' );

		$stored = Crypto::from_environment()->encrypt( 'x' );

		self::assertSame( 'x', ( new Crypto( 'salt-value' ) )->decrypt( $stored ) );
		self::assertFalse( Crypto::has_key_constant() );
		self::assertFalse( Crypto::key_constant_is_strong() );
		self::assertTrue( Crypto::available() );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_constant_wins_over_salt(): void {
		define( 'DEXTORA_ENCRYPTION_KEY', str_repeat( 'k', 40 ) );
		Functions\expect( 'wp_salt' )->never();

		$stored = Crypto::from_environment()->encrypt( 'x' );

		self::assertSame( 'x', ( new Crypto( str_repeat( 'k', 40 ) ) )->decrypt( $stored ) );
		self::assertTrue( Crypto::has_key_constant() );
		self::assertTrue( Crypto::key_constant_is_strong() );
	}
}
