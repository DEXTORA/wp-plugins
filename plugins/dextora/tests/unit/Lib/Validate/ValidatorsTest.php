<?php
/**
 * Tests of the library validators (SR-CORE-46, T-CORE-55; ua-b2b.md §13).
 *
 * All codes and IBANs here are synthetic: they satisfy the check digit
 * algorithm but are not taken from any register. The expected check digits
 * were computed independently with a Python port of the reference algorithms
 * [S21][S22] and of ISO 7064 MOD 97-10.
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Lib\Validate;

use Dextora\Core\Lib\Validate\Checksum;
use Dextora\Core\Lib\Validate\Validators;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Dextora\Core\Lib\Validate\Validators
 * @covers \Dextora\Core\Lib\Validate\Checksum
 */
final class ValidatorsTest extends TestCase {

	/**
	 * Validators under test.
	 *
	 * @var Validators
	 */
	private Validators $validate;

	protected function setUp(): void {
		parent::setUp();
		$this->validate = new Validators();
	}

	/**
	 * @return array<string, array{string}>
	 */
	public function valid_edrpou(): array {
		return array(
			'default weights'                 => array( '20413572' ),
			'leading zeros kept'              => array( '00032106' ),
			'first digit 2 (below 30000000)'  => array( '29999993' ),
			'first digit 3 (weights 7,1..6)'  => array( '30000005' ),
			'first digit 5 (weights 7,1..6)'  => array( '59999994' ),
			'first digit 6 (default weights)' => array( '60000006' ),
			'second pass, default weights'    => array( '10000062' ),
			'second pass, weights 7,1..6'     => array( '31000093' ),
			'second pass, another'            => array( '10000127' ),
		);
	}

	/**
	 * @dataProvider valid_edrpou
	 */
	public function test_edrpou_accepts_valid_codes( string $code ): void {
		self::assertSame( $code, $this->validate->edrpou( $code ) );
	}

	/**
	 * @return array<string, array{mixed}>
	 */
	public function invalid_edrpou(): array {
		return array(
			'wrong check digit'          => array( '20413573' ),
			'wrong digit, 2nd-pass code' => array( '10000060' ),
			'7 digits'                   => array( '2041357' ),
			'9 digits'                   => array( '204135720' ),
			'letter'                     => array( '2041357A' ),
			'empty'                      => array( '' ),
			'trailing newline'           => array( "20413572\n" ),
			'NUL byte'                   => array( "2041357\x002" ),
			'Arabic-Indic digits'        => array( '٢٠٤١٣٥٧٢' ),
			'integer (no leading zeros)' => array( 20413572 ),
			'float'                      => array( 20413572.0 ),
			'array'                      => array( array( '20413572' ) ),
			'null'                       => array( null ),
			'over-long'                  => array( str_repeat( ' ', 80 ) . '20413572' ),
			'invalid UTF-8'              => array( "20413572\xff" ),
			'RNOKPP is not EDRPOU'       => array( '1234567899' ),
		);
	}

	/**
	 * @dataProvider invalid_edrpou
	 *
	 * @param mixed $code Input.
	 */
	public function test_edrpou_rejects_invalid_input( $code ): void {
		self::assertNull( $this->validate->edrpou( $code ) );
	}

	public function test_edrpou_strips_spaces_and_hyphens(): void {
		self::assertSame( '20413572', $this->validate->edrpou( ' 2041 3572 ' ) );
		self::assertSame( '20413572', $this->validate->edrpou( '2041-3572' ) );
		self::assertSame( '20413572', $this->validate->edrpou( "2041\u{00A0}3572" ) );
	}

	/**
	 * @return array<string, array{string}>
	 */
	public function valid_rnokpp(): array {
		return array(
			'positive sum'                => array( '1234567899' ),
			'negative sum (-9), check 2'  => array( '9000000002' ),
			'negative sum (-1), check 0'  => array( '1000000000' ),
			'negative sum (-3), check 8'  => array( '3000000008' ),
			'sum 232, check 1'            => array( '2718281821' ),
			'sum 198 (0 mod 11), check 0' => array( '3141592650' ),
		);
	}

	/**
	 * @dataProvider valid_rnokpp
	 */
	public function test_rnokpp_accepts_valid_codes( string $code ): void {
		self::assertSame( $code, $this->validate->rnokpp( $code ) );
	}

	/**
	 * @return array<string, array{mixed}>
	 */
	public function invalid_rnokpp(): array {
		return array(
			'wrong check digit'         => array( '1234567890' ),
			'wrong digit, negative sum' => array( '9000000009' ),
			'9 digits'                  => array( '123456789' ),
			'11 digits'                 => array( '12345678990' ),
			'letters'                   => array( 'АБ12345678' ),
			'integer'                   => array( 1234567899 ),
			'null'                      => array( null ),
			'EDRPOU is not RNOKPP'      => array( '20413572' ),
		);
	}

	/**
	 * @dataProvider invalid_rnokpp
	 *
	 * @param mixed $code Input.
	 */
	public function test_rnokpp_rejects_invalid_input( $code ): void {
		self::assertNull( $this->validate->rnokpp( $code ) );
	}

	public function test_rnokpp_strips_spaces(): void {
		self::assertSame( '1234567899', $this->validate->rnokpp( '12345 67899' ) );
	}

	/**
	 * @return array<string, array{string, string}>
	 */
	public function valid_iban(): array {
		return array(
			'UA electronic format' => array( 'UA469999990000026001234567890', 'UA469999990000026001234567890' ),
			'UA paper format'      => array( 'UA46 9999 9900 0002 6001 2345 6789 0', 'UA469999990000026001234567890' ),
			'UA lower case'        => array( 'ua469999990000026001234567890', 'UA469999990000026001234567890' ),
			'UA another account'   => array( 'UA599999990000000000000000001', 'UA599999990000000000000000001' ),
			'DE (22 characters)'   => array( 'DE93 9999 9999 0000 0000 01', 'DE93999999990000000001' ),
			'GB with letters'      => array( 'GB29XXXX99999900000001', 'GB29XXXX99999900000001' ),
			'NO (15, shortest)'    => array( 'NO6099990000001', 'NO6099990000001' ),
		);
	}

	/**
	 * @dataProvider valid_iban
	 */
	public function test_iban_accepts_and_normalises( string $input, string $expected ): void {
		self::assertSame( $expected, $this->validate->iban( $input ) );
	}

	/**
	 * @return array<string, array{mixed}>
	 */
	public function invalid_iban(): array {
		return array(
			'wrong check digits' => array( 'UA479999990000026001234567890' ),
			'swapped digits'     => array( 'UA469999990000026001234567809' ),
			'check digits 00'    => array( 'UA009999990000026001234567890' ),
			'check digits 99'    => array( 'UA999999990000026001234567890' ),
			'14 characters'      => array( 'NO609999000000' ),
			'35 characters'      => array( 'UA46999999000002600123456789012345' ),
			'country with digit' => array( 'U1469999990000026001234567890' ),
			'punctuation'        => array( 'UA46-9999-9900-0002-6001-2345-6789-0' ),
			'empty'              => array( '' ),
			'array'              => array( array() ),
			'null'               => array( null ),
			'over-long input'    => array( str_repeat( 'UA46', 20 ) ),
		);
	}

	/**
	 * @dataProvider invalid_iban
	 *
	 * @param mixed $iban Input.
	 */
	public function test_iban_rejects_invalid_input( $iban ): void {
		self::assertNull( $this->validate->iban( $iban ) );
	}

	public function test_iban_ua_accepts_only_ukrainian_29_character_ibans(): void {
		self::assertSame( 'UA469999990000026001234567890', $this->validate->iban_ua( 'UA46 9999 9900 0002 6001 2345 6789 0' ) );
		self::assertNull( $this->validate->iban_ua( 'DE93999999990000000001' ) );
		self::assertNull( $this->validate->iban_ua( 'UA479999990000026001234567890' ) );
		self::assertNull( $this->validate->iban_ua( 'UA' . Checksum::iban_check_digits( 'UA', '99999900000260012345678' ) . '99999900000260012345678' ) );

		// A letter in the 6-digit bank id fails even with correct check digits.
		$bban = '99999A0000026001234567890';
		self::assertNotNull( $this->validate->iban( 'UA' . Checksum::iban_check_digits( 'UA', $bban ) . $bban ) );
		self::assertNull( $this->validate->iban_ua( 'UA' . Checksum::iban_check_digits( 'UA', $bban ) . $bban ) );
	}

	/**
	 * @return array<string, array{string, string}>
	 */
	public function valid_phones(): array {
		return array(
			'E.164'             => array( '+380501234567', '+380501234567' ),
			'E.164 with spaces' => array( '+380 50 123 45 67', '+380501234567' ),
			'mask format'       => array( '+38 (050) 123-45-67', '+380501234567' ),
			'national'          => array( '050 123 45 67', '+380501234567' ),
			'without plus'      => array( '380501234567', '+380501234567' ),
			'international 00'  => array( '00380501234567', '+380501234567' ),
			'dots'              => array( '050.123.45.67', '+380501234567' ),
			'landline Kyiv'     => array( '044 123 4567', '+380441234567' ),
		);
	}

	/**
	 * @dataProvider valid_phones
	 */
	public function test_phone_ua_normalises_to_e164( string $input, string $expected ): void {
		self::assertSame( $expected, $this->validate->phone_ua( $input ) );
	}

	/**
	 * @return array<string, array{mixed}>
	 */
	public function invalid_phones(): array {
		return array(
			'8 national digits'      => array( '+38050123456' ),
			'10 national digits'     => array( '+3805012345678' ),
			'national starts with 0' => array( '+380001234567' ),
			'other country'          => array( '+381501234567' ),
			'old 8 prefix'           => array( '80501234567' ),
			'letters'                => array( '+38050ABC4567' ),
			'plus inside'            => array( '380+501234567' ),
			'newline'                => array( "+380501234567\n" ),
			'empty'                  => array( '' ),
			'integer'                => array( 380501234567 ),
			'null'                   => array( null ),
		);
	}

	/**
	 * @dataProvider invalid_phones
	 *
	 * @param mixed $phone Input.
	 */
	public function test_phone_ua_rejects_invalid_input( $phone ): void {
		self::assertNull( $this->validate->phone_ua( $phone ) );
	}

	public function test_check_digit_functions(): void {
		self::assertSame( 2, Checksum::edrpou_check_digit( '2041357' ) );
		self::assertSame( 2, Checksum::edrpou_check_digit( '1000006' ) );
		self::assertSame( 2, Checksum::rnokpp_check_digit( '900000000' ) );
		self::assertSame( '46', Checksum::iban_check_digits( 'UA', '9999990000026001234567890' ) );
		self::assertSame( 1, Checksum::iban_mod97( 'UA469999990000026001234567890' ) );
	}

	/**
	 * @return array<string, array{callable(): mixed}>
	 */
	public function bad_checksum_input(): array {
		return array(
			'edrpou 6 digits'  => array( static fn() => Checksum::edrpou_check_digit( '204135' ) ),
			'edrpou letter'    => array( static fn() => Checksum::edrpou_check_digit( '204135A' ) ),
			'rnokpp 10 digits' => array( static fn() => Checksum::rnokpp_check_digit( '1234567899' ) ),
			'mod97 lower case' => array( static fn() => Checksum::iban_mod97( 'ua469999990000026001234567890' ) ),
			'mod97 too short'  => array( static fn() => Checksum::iban_mod97( 'UA46' ) ),
		);
	}

	/**
	 * @dataProvider bad_checksum_input
	 *
	 * @param callable(): mixed $call Call that must throw.
	 */
	public function test_check_digit_functions_reject_bad_input( callable $call ): void {
		$this->expectException( \InvalidArgumentException::class );
		$call();
	}
}
