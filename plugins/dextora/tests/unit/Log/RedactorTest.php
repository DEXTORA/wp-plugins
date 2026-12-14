<?php
/**
 * Tests of the log redactor (SR-CORE-09, SR-CORE-20, T-CORE-26).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Log;

use Dextora\Core\Log\Redactor;
use Dextora\Core\Tests\Unit\Support\TestCase;

/**
 * @covers \Dextora\Core\Log\Redactor
 */
final class RedactorTest extends TestCase {

	/**
	 * @dataProvider sensitive_texts
	 */
	public function test_redacts_personal_data_in_text( string $input, string $secret, string $mask ): void {
		$out = ( new Redactor() )->message( $input );

		self::assertStringNotContainsString( $secret, $out );
		self::assertStringContainsString( $mask, $out );
	}

	/**
	 * @return array<string, array{string, string, string}>
	 */
	public function sensitive_texts(): array {
		return array(
			'email'       => array( 'Mail to buyer@example.com failed', 'buyer@example.com', '[email]' ),
			'phone ua'    => array( 'Call +380 67 123 45 67 now', '123 45 67', '[phone]' ),
			'phone plain' => array( 'Phone 380671234567', '380671234567', '[phone]' ),
			'card spaced' => array( 'Card 4111 1111 1111 1111 declined', '4111 1111 1111 1111', '[card]' ),
			'card plain'  => array( 'PAN 5555555555554444', '5555555555554444', '[card]' ),
			'iban'        => array( 'IBAN UA213223130000026007233566001 set', 'UA213223130000026007233566001', '[iban]' ),
			'iban spaced' => array( 'IBAN UA21 3223 1300 0002 6007 2335 6600 1', '3223 1300 0002', '[iban]' ),
		);
	}

	public function test_keeps_short_numbers_and_order_ids(): void {
		$out = ( new Redactor() )->message( 'Order 12345 total 999' );

		self::assertSame( 'Order 12345 total 999', $out );
	}

	public function test_luhn(): void {
		self::assertTrue( Redactor::luhn( '4111111111111111' ) );
		self::assertFalse( Redactor::luhn( '4111111111111112' ) );
		self::assertFalse( Redactor::luhn( '123' ) );
	}

	public function test_message_strips_control_characters_and_line_breaks(): void {
		$out = ( new Redactor() )->message( "line1\r\nline2\x00\x07\x1B[31m" );

		self::assertSame( 'line1 line2[31m', $out );
	}

	public function test_message_is_limited_to_1000_characters(): void {
		$out = ( new Redactor() )->message( str_repeat( 'ж', 1500 ) );

		self::assertSame( 1000, mb_strlen( $out, 'UTF-8' ) );
	}

	public function test_xss_payload_stays_as_data(): void {
		$payload = '<img src=x onerror=alert(1)>';

		// The log stores data; the viewer escapes it (SR-CORE-22). No control characters remain.
		self::assertSame( $payload, ( new Redactor() )->message( $payload ) );
	}

	public function test_context_keys_are_redacted_recursively(): void {
		$context = array(
			'secret_key'        => 'abc',
			'merchantSignature' => 'sig',
			'Authorization'     => 'Bearer x',
			'nested'            => array(
				'customer_email' => 'a@b.cd',
				'note'           => 'phone +380671234567',
				'amount'         => 1200,
				'ok'             => true,
			),
			'object'            => new \stdClass(),
		);

		$out = ( new Redactor() )->context( $context );

		self::assertSame( Redactor::MASK, $out['secret_key'] );
		self::assertSame( Redactor::MASK, $out['merchantSignature'] );
		self::assertSame( Redactor::MASK, $out['Authorization'] );
		self::assertSame( Redactor::MASK, $out['nested']['customer_email'] );
		self::assertSame( 'phone [phone]', $out['nested']['note'] );
		self::assertSame( 1200, $out['nested']['amount'] );
		self::assertTrue( $out['nested']['ok'] );
		self::assertSame( '[object]', $out['object'] );
	}

	public function test_extra_keys(): void {
		$out = ( new Redactor( array( 'Merchant_Account' ) ) )->context( array( 'merchant_account' => 'x' ) );

		self::assertSame( Redactor::MASK, $out['merchant_account'] );
	}

	public function test_context_depth_is_limited(): void {
		$deep = array( 'v' => 1 );
		for ( $i = 0; $i < 20; $i++ ) {
			$deep = array( 'l' => $deep );
		}

		$json = ( new Redactor() )->encode( ( new Redactor() )->context( $deep ) );

		self::assertStringContainsString( '[depth]', $json );
	}

	public function test_encode_limits_size(): void {
		$redactor = new Redactor();

		self::assertSame( '', $redactor->encode( array() ) );
		self::assertSame( '{"_truncated":true}', $redactor->encode( array( 'x' => str_repeat( 'a', 20000 ) ) ) );
		self::assertSame( '{"a":1}', $redactor->encode( array( 'a' => 1 ) ) );
	}
}
