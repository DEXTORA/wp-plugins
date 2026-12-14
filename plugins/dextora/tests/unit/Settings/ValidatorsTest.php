<?php
/**
 * Tests of the IBAN and EDRPOU checks (ua-b2b.md §7.1, MODULE-API.md §6).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Settings;

use Dextora\Core\Settings\Validators;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Dextora\Core\Settings\Validators
 */
final class ValidatorsTest extends TestCase {

	/**
	 * @dataProvider edrpou_codes
	 */
	public function test_edrpou( string $code, bool $valid ): void {
		self::assertSame( $valid, Validators::edrpou( $code ) );
	}

	/**
	 * @return array<string, array{string, bool}>
	 */
	public function edrpou_codes(): array {
		return array(
			'leading zeros'   => array( '00032106', true ),
			'second pass'     => array( '43005393', true ),
			'range 3-5'       => array( '32855961', true ),
			'bad check digit' => array( '00032107', false ),
			'seven digits'    => array( '0003210', false ),
			'letters'         => array( '0003210A', false ),
			'nine digits'     => array( '000321060', false ),
			'with LF'         => array( "00032106\n", false ),
			'empty'           => array( '', false ),
		);
	}

	/**
	 * @dataProvider ibans
	 */
	public function test_iban( string $iban, string $country, bool $valid ): void {
		self::assertSame( $valid, Validators::iban( Validators::normalise_iban( $iban ), $country ) );
	}

	/**
	 * @return array<string, array{string, string, bool}>
	 */
	public function ibans(): array {
		return array(
			'ua valid'        => array( 'UA21 3223 1300 0002 6007 2335 6600 1', 'UA', true ),
			'ua lower case'   => array( 'ua213223130000026007233566001', '', true ),
			'de valid'        => array( 'DE89370400440532013000', '', true ),
			'bad checksum'    => array( 'UA213223130000026007233566002', 'UA', false ),
			'wrong country'   => array( 'DE89370400440532013000', 'UA', false ),
			'ua wrong length' => array( 'UA2132231300000260072335660', 'UA', false ),
			'garbage'         => array( 'not an iban', '', false ),
			'control chars'   => array( "UA21\x003223130000026007233566001", '', false ),
		);
	}
}
