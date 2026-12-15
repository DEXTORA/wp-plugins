<?php
/**
 * T-B2B-23 (unit part): signed links, expiry, changed exp, wrong key; SR-B2B-11.
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Tests\Unit\Download;

use Brain\Monkey\Functions;
use Dextora\B2B\Download\LinkSigner;
use Dextora\B2B\Tests\Unit\TestCase;

/**
 * @covers \Dextora\B2B\Download\LinkSigner
 */
final class LinkSignerTest extends TestCase {

	private const NOW = 1800000000;

	private function signer( int $now = self::NOW, string $key = '' ): LinkSigner {
		$key = '' === $key ? self::hmac_material() : $key;
		return new LinkSigner(
			$key,
			static function () use ( $now ): int {
				return $now;
			}
		);
	}

	public function test_fresh_link_verifies_and_has_no_order_key(): void {
		$args = $this->signer()->args( 42, 'wc_order_SECRETKEY' );

		self::assertSame( '42', $args['dextora-ua-b2b-invoice'] );
		self::assertSame( (string) ( self::NOW + LinkSigner::TTL ), $args['exp'] );
		self::assertTrue( $this->signer()->verify( 42, 'wc_order_SECRETKEY', $args['exp'], $args['sig'] ) );
		self::assertStringNotContainsString( 'SECRETKEY', implode( '|', $args ) );
	}

	public function test_signature_is_hmac_of_id_key_exp(): void {
		self::assertSame( hash_hmac( 'sha256', '42|k|100', self::hmac_material() ), $this->signer()->sign( 42, 'k', 100 ) );
	}

	public function test_rejections(): void {
		$args   = $this->signer()->args( 42, 'key' );
		$signer = $this->signer();

		self::assertFalse( $signer->verify( 43, 'key', $args['exp'], $args['sig'] ), 'Other order id.' );
		self::assertFalse( $signer->verify( 42, 'other', $args['exp'], $args['sig'] ), 'Other order key.' );
		self::assertFalse( $signer->verify( 42, 'key', (string) ( (int) $args['exp'] - 1 ), $args['sig'] ), 'Changed exp.' );
		self::assertFalse( $signer->verify( 42, 'key', $args['exp'], strtoupper( $args['sig'] ) ), 'Sig format.' );
		self::assertFalse( $signer->verify( 42, 'key', $args['exp'], '' ), 'No sig.' );
		self::assertFalse( $signer->verify( 42, 'key', '', $args['sig'] ), 'No exp.' );
		self::assertFalse( $signer->verify( 42, 'key', null, null ), 'Missing values.' );
		self::assertFalse( $signer->verify( 42, '', $args['exp'], $args['sig'] ), 'Empty order key.' );
		self::assertFalse( $this->signer( self::NOW, str_repeat( 'z', 64 ) )->verify( 42, 'key', $args['exp'], $args['sig'] ), 'Other secret.' );
		self::assertFalse( $this->signer( self::NOW + LinkSigner::TTL + 1 )->verify( 42, 'key', $args['exp'], $args['sig'] ), 'Expired.' );
	}

	public function test_far_future_expiry_is_refused_even_when_signed(): void {
		$exp = self::NOW + 10 * LinkSigner::TTL;
		$sig = $this->signer()->sign( 42, 'key', $exp );

		self::assertFalse( $this->signer()->verify( 42, 'key', (string) $exp, $sig ) );
	}

	public function test_short_key_is_refused(): void {
		$this->expectException( \InvalidArgumentException::class );
		new LinkSigner( 'short' );
	}

	public function test_url(): void {
		Functions\when( 'home_url' )->justReturn( 'https://shop.example/' );
		Functions\when( 'add_query_arg' )->alias(
			static function ( array $args, string $url ): string {
				return $url . '?' . http_build_query( $args );
			}
		);

		self::assertStringStartsWith( 'https://shop.example/?dextora-ua-b2b-invoice=7&exp=', $this->signer()->url( 7, 'k' ) );
	}

	/**
	 * Fixed test material for the HMAC (64 hex characters, not a real value).
	 */
	private static function hmac_material(): string {
		return str_repeat( '0123456789abcdef', 4 );
	}
}
