<?php
/**
 * T-B2B-01, T-B2B-02 (unit part), T-B2B-03 (server phone check), T-B2B-05 (fixed texts).
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Tests\Unit\Checkout;

use Dextora\B2B\Checkout\BusinessInput;
use Dextora\B2B\Checkout\Messages;
use Dextora\B2B\Tests\Unit\TestCase;
use Dextora\Core\Lib\Validate\Validators;

/**
 * @covers \Dextora\B2B\Checkout\BusinessInput
 * @covers \Dextora\B2B\Checkout\Messages
 */
final class BusinessInputTest extends TestCase {

	/**
	 * Checks under test.
	 *
	 * @var BusinessInput
	 */
	private BusinessInput $input;

	protected function setUp(): void {
		parent::setUp();
		$this->input = new BusinessInput( new Validators() );
	}

	/**
	 * Spec §13 vectors.
	 *
	 * @return array<string, array{0: mixed, 1: string|null}>
	 */
	public function tax_codes(): array {
		return array(
			'edrpou first pass'            => array( '00032106', '00032106' ),
			'edrpou second pass'           => array( '43005393', '43005393' ),
			'edrpou 3x weights'            => array( '32855961', '32855961' ),
			'edrpou with spaces and dash'  => array( ' 0003-2106 ', '00032106' ),
			'rnokpp'                       => array( '1759013776', '1759013776' ),
			'edrpou wrong check digit'     => array( '00032107', null ),
			'rnokpp wrong check digit'     => array( '1759013777', null ),
			'nine digits'                  => array( '000321061', null ),
			'letters'                      => array( '0003210A', null ),
			'html'                         => array( '"><script>alert(1)</script>', null ),
			'empty'                        => array( '', null ),
			'over-long'                    => array( str_repeat( '1', 100 ), null ),
			'array'                        => array( array( '00032106' ), null ),
			'nbu example (fails checksum)' => array( '40723823', null ),
		);
	}

	/**
	 * @dataProvider tax_codes
	 *
	 * @param mixed       $raw      Input.
	 * @param string|null $expected Expected.
	 */
	public function test_tax_code( $raw, ?string $expected ): void {
		self::assertSame( $expected, $this->input->tax_code( $raw ) );
	}

	public function test_leading_zeros_stay_a_string(): void {
		self::assertSame( '00032106', $this->input->tax_code( '00032106' ) );
	}

	public function test_vat_number_rules(): void {
		self::assertSame( '000321012345', $this->input->vat_number( '000321012345', '00032106' ) );
		self::assertNull( $this->input->vat_number( '430053912345', '00032106' ), 'Digits 1–7 must equal the EDRPOU digits 1–7.' );
		self::assertSame( '123456789012', $this->input->vat_number( '1234 5678 9012', '1759013776' ), 'A ФОП (RNOKPP) gets the format check only.' );
		self::assertNull( $this->input->vat_number( '12345678901', '' ) );
		self::assertNull( $this->input->vat_number( '12345678901a', '' ) );
	}

	public function test_switch_off_ignores_and_stores_nothing(): void {
		$result = $this->input->check(
			array(
				'is_business' => '',
				'company'     => 'ACME',
				'tax_code'    => 'not-a-code',
				'vat_number'  => 'x',
			),
			true
		);

		self::assertSame( array(), $result['errors'] );
		self::assertFalse( $result['values']['is_business'] );
		self::assertSame( '', $result['values']['tax_code'] );
		self::assertSame( '', $result['values']['company'] );
	}

	public function test_switch_on_requires_company_and_code(): void {
		$result = $this->input->check( array( 'is_business' => '1' ), false );

		self::assertSame( BusinessInput::ERR_COMPANY_REQUIRED, $result['errors']['company'] );
		self::assertSame( BusinessInput::ERR_TAX_REQUIRED, $result['errors']['tax_code'] );
	}

	public function test_switch_on_valid_values(): void {
		$result = $this->input->check(
			array(
				'is_business' => 1,
				'company'     => 'ТОВ "Тест"',
				'tax_code'    => '43005393',
				'vat_number'  => '430053912345',
			),
			true
		);

		self::assertSame( array(), $result['errors'] );
		self::assertSame( '43005393', $result['values']['tax_code'] );
		self::assertSame( '430053912345', $result['values']['vat_number'] );
	}

	public function test_vat_value_ignored_when_the_field_is_off(): void {
		$result = $this->input->check(
			array(
				'is_business' => true,
				'company'     => 'ACME',
				'tax_code'    => '43005393',
				'vat_number'  => 'garbage',
			),
			false
		);

		self::assertSame( array(), $result['errors'] );
		self::assertSame( '', $result['values']['vat_number'] );
	}

	public function test_company_length_limit(): void {
		$result = $this->input->check(
			array(
				'is_business' => 'yes',
				'company'     => str_repeat( 'я', 256 ),
				'tax_code'    => '43005393',
			),
			false
		);

		self::assertSame( BusinessInput::ERR_COMPANY_LONG, $result['errors']['company'] );
	}

	public function test_phone(): void {
		self::assertSame( '+380501234567', $this->input->phone( '+380 50 123 45 67' ) );
		self::assertSame( '+380501234567', $this->input->phone( '050-123-45-67' ) );
		self::assertNull( $this->input->phone( '+380 12' ) );
		self::assertNull( $this->input->phone( 'phone' ) );
	}

	public function test_error_texts_are_fixed_and_carry_no_input(): void {
		$payload = '"><script>alert(1)</script>';
		$result  = $this->input->check(
			array(
				'is_business' => '1',
				'company'     => '',
				'tax_code'    => $payload,
			),
			true
		);

		foreach ( $result['errors'] as $code ) {
			$text = Messages::text( $code );
			self::assertStringNotContainsString( 'script', $text );
			self::assertNotSame( '', $text );
		}
		foreach ( array( BusinessInput::ERR_TAX_REQUIRED, BusinessInput::ERR_TAX_INVALID, BusinessInput::ERR_VAT_INVALID, BusinessInput::ERR_COMPANY_REQUIRED, BusinessInput::ERR_COMPANY_LONG, BusinessInput::ERR_PHONE_INVALID, 'other' ) as $code ) {
			self::assertNotSame( '', Messages::text( $code ) );
		}
	}

	public function test_truthy(): void {
		self::assertTrue( BusinessInput::truthy( true ) );
		self::assertTrue( BusinessInput::truthy( 1 ) );
		self::assertTrue( BusinessInput::truthy( 'on' ) );
		self::assertFalse( BusinessInput::truthy( '0' ) );
		self::assertFalse( BusinessInput::truthy( null ) );
		self::assertFalse( BusinessInput::truthy( array( 1 ) ) );
	}
}
