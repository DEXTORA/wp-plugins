<?php
/**
 * Tests of the typed field sanitisers (SR-CORE-05, T-CORE-05).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Settings;

use Brain\Monkey\Functions;
use Dextora\Core\Settings\FieldSanitizer;
use Dextora\Core\Tests\Unit\Support\TestCase;

/**
 * @covers \Dextora\Core\Settings\FieldSanitizer
 */
final class FieldSanitizerTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Functions\when( 'get_post_mime_type' )->alias(
			static function ( $id ) {
				$map = array(
					10 => 'image/png',
					11 => 'image/jpeg',
					12 => 'image/svg+xml',
					13 => 'application/pdf',
				);
				return $map[ $id ] ?? false;
			}
		);
		Functions\when( 'wc_get_order_statuses' )->justReturn(
			array(
				'wc-pending'    => 'Pending',
				'wc-processing' => 'Processing',
			)
		);
	}

	/**
	 * Field with defaults.
	 *
	 * @param string               $type Type.
	 * @param array<string, mixed> $more Extra keys.
	 * @return array<string, mixed>
	 */
	private function field( string $type, array $more = array() ): array {
		return $more + array(
			'id'         => 'f',
			'type'       => $type,
			'default'    => 'DEF',
			'options'    => array(
				'a' => 'A',
				'b' => 'B',
			),
			'pattern'    => '',
			'max_length' => 20,
			'min'        => null,
			'max'        => null,
			'https_only' => false,
			'country'    => '',
		);
	}

	/**
	 * @dataProvider valid_values
	 *
	 * @param array<string, mixed> $more     Extra field keys.
	 * @param mixed                $raw      Raw value.
	 * @param mixed                $expected Stored value.
	 */
	public function test_valid_values( string $type, array $more, $raw, $expected ): void {
		self::assertSame( $expected, ( new FieldSanitizer() )->sanitize( $this->field( $type, $more ), $raw ) );
	}

	/**
	 * @return array<string, array{string, array<string, mixed>, mixed, mixed}>
	 */
	public function valid_values(): array {
		return array(
			'text'               => array( 'text', array(), ' Hello <b>x</b> ', 'Hello x' ),
			'text pattern'       => array( 'text', array( 'pattern' => '^[A-Za-z0-9_.-]{1,64}$' ), 'merchant_1', 'merchant_1' ),
			'text empty pattern' => array( 'text', array( 'pattern' => '^\d+$' ), '', '' ),
			'textarea'           => array( 'textarea', array(), "a\nb", "a\nb" ),
			'email'              => array( 'email', array(), 'shop@example.com', 'shop@example.com' ),
			'email empty'        => array( 'email', array(), '', '' ),
			'url http'           => array( 'url', array(), 'http://example.com/a', 'http://example.com/a' ),
			'url https only'     => array( 'url', array( 'https_only' => true ), 'https://api.example.com', 'https://api.example.com' ),
			'number'             => array( 'number', array(), 15, 15 ),
			'number string'      => array( 'number', array(), '15', 15 ),
			'number in range'    => array(
				'number',
				array(
					'min' => 7,
					'max' => 90,
				),
				90,
				90,
			),
			'money'              => array( 'money', array(), 12050, 12050 ),
			'money negative'     => array( 'money', array( 'min' => -100 ), -5, -5 ),
			'toggle true'        => array( 'toggle', array(), true, true ),
			'toggle false'       => array( 'toggle', array(), false, false ),
			'select'             => array( 'select', array(), 'b', 'b' ),
			'radio'              => array( 'radio', array(), 'a', 'a' ),
			'multiselect'        => array( 'multiselect', array(), array( 'b', 'a', 'b' ), array( 'b', 'a' ) ),
			'secret'             => array( 'secret', array(), "key\n123", 'key123' ),
			'iban'               => array( 'iban', array( 'country' => 'UA' ), 'ua21 3223 1300 0002 6007 2335 6600 1', 'UA213223130000026007233566001' ),
			'iban empty'         => array( 'iban', array(), ' ', '' ),
			'edrpou'             => array( 'edrpou', array(), '00032106', '00032106' ),
			'media png'          => array( 'media', array(), 10, 10 ),
			'media jpeg'         => array( 'media', array(), 11, 11 ),
			'order status'       => array( 'order_status', array(), 'wc-processing', 'wc-processing' ),
			'null resets'        => array( 'text', array(), null, 'DEF' ),
		);
	}

	/**
	 * @dataProvider hostile_values
	 *
	 * @param array<string, mixed> $more Extra field keys.
	 * @param mixed                $raw  Raw value.
	 */
	public function test_hostile_values_are_errors( string $type, array $more, $raw, string $reason ): void {
		$result = ( new FieldSanitizer() )->sanitize( $this->field( $type, $more ), $raw );

		self::assertInstanceOf( \WP_Error::class, $result );
		self::assertSame( 'dextora_invalid_field', $result->get_error_code() );
		self::assertSame( $reason, $result->get_error_data()['reason'] );
	}

	/**
	 * @return array<string, array{string, array<string, mixed>, mixed, string}>
	 */
	public function hostile_values(): array {
		return array(
			'text array'           => array( 'text', array(), array( 'x' ), 'type' ),
			'text int'             => array( 'text', array(), 5, 'type' ),
			'text too long'        => array( 'text', array(), str_repeat( 'a', 21 ), 'max_length' ),
			'text pattern'         => array( 'text', array( 'pattern' => '^[a-z]+$' ), 'abc1', 'pattern' ),
			'email bad'            => array( 'email', array(), 'not-an-email', 'email' ),
			'url javascript'       => array( 'url', array(), 'javascript:alert(1)', 'url' ),
			'url data'             => array( 'url', array(), 'data:text/html,x', 'url' ),
			'url http when https'  => array( 'url', array( 'https_only' => true ), 'http://example.com', 'url' ),
			'url no host'          => array( 'url', array(), 'https://', 'url' ),
			'url array'            => array( 'url', array(), array( 'https://x.com' ), 'type' ),
			'number float'         => array( 'number', array(), 1.5, 'type' ),
			'number float string'  => array( 'number', array(), '1.5', 'type' ),
			'number negative'      => array( 'number', array(), -1, 'range' ),
			'number above max'     => array( 'number', array( 'max' => 90 ), 91, 'range' ),
			'money float'          => array( 'money', array(), 10.99, 'type' ),
			'money sci'            => array( 'money', array(), '1e3', 'type' ),
			'toggle string'        => array( 'toggle', array(), 'true', 'type' ),
			'toggle int'           => array( 'toggle', array(), 1, 'type' ),
			'select outside'       => array( 'select', array(), 'c', 'option' ),
			'select int'           => array( 'select', array(), 0, 'option' ),
			'multiselect outside'  => array( 'multiselect', array(), array( 'a', 'zzz' ), 'option' ),
			'multiselect string'   => array( 'multiselect', array(), 'a', 'option' ),
			'multiselect nested'   => array( 'multiselect', array(), array( array( 'a' ) ), 'option' ),
			'secret array'         => array( 'secret', array(), array( 'x' ), 'type' ),
			'secret too long'      => array( 'secret', array(), str_repeat( 'x', 5000 ), 'type' ),
			'iban bad'             => array( 'iban', array( 'country' => 'UA' ), 'UA213223130000026007233566002', 'iban' ),
			'edrpou bad'           => array( 'edrpou', array(), '00032107', 'edrpou' ),
			'edrpou int'           => array( 'edrpou', array(), 32106, 'type' ),
			'media svg'            => array( 'media', array(), 12, 'media' ),
			'media pdf'            => array( 'media', array(), 13, 'media' ),
			'media string'         => array( 'media', array(), '10', 'type' ),
			'order status unknown' => array( 'order_status', array(), 'wc-hacked', 'order_status' ),
			'readonly'             => array( 'readonly', array(), 'x', 'readonly' ),
		);
	}

	public function test_is_empty(): void {
		self::assertTrue( FieldSanitizer::is_empty( null ) );
		self::assertTrue( FieldSanitizer::is_empty( '' ) );
		self::assertTrue( FieldSanitizer::is_empty( array() ) );
		self::assertFalse( FieldSanitizer::is_empty( 0 ) );
		self::assertFalse( FieldSanitizer::is_empty( false ) );
	}
}
