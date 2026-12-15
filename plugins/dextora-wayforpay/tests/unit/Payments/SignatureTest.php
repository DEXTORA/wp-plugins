<?php
/**
 * SR-WFP-03 (T-WFP-05): signature builders, known-answer vectors.
 *
 * The expected values were computed outside PHP (Python hmac, md5) with the made-up key
 * TestCase::KAT_KEY. The Purchase field order and the joined string equal the WayForPay docs
 * example [S40]; the builder was confirmed against the public sandbox on 2026-12-15 (spec §16 W-1).
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Tests\Unit\Payments;

use Dextora\WayForPay\Payments\Signature;
use Dextora\WayForPay\Tests\Unit\TestCase;

final class SignatureTest extends TestCase {

	/**
	 * Purchase fields of the docs example [S40].
	 *
	 * @return array<string, mixed>
	 */
	public static function purchase(): array {
		return array(
			'merchantAccount'    => 'test_merchant',
			'merchantDomainName' => 'www.market.ua',
			'orderReference'     => 'DH783023',
			'orderDate'          => 1415379863,
			'amount'             => '1547.36',
			'currency'           => 'UAH',
			'productName'        => array( 'Процесор Intel Core i5-4670 3.4GHz', "Пам'ять Kingston DDR3-1600 4096MB PC3-12800" ),
			'productCount'       => array( 1, 1 ),
			'productPrice'       => array( '1000', '547.36' ),
			'returnUrl'          => 'https://ignored.example/',
		);
	}

	public function test_purchase_string_matches_the_docs_example(): void {
		$parts = Signature::parts( self::purchase(), Signature::PURCHASE );

		$this->assertNotNull( $parts );
		$this->assertSame(
			"test_merchant;www.market.ua;DH783023;1415379863;1547.36;UAH;Процесор Intel Core i5-4670 3.4GHz;Пам'ять Kingston DDR3-1600 4096MB PC3-12800;1;1;1000;547.36",
			implode( ';', $parts )
		);
	}

	public function test_purchase_known_answer(): void {
		$this->assertSame( '85a4c553ae3c369d8d4dcd4a0b51c513', Signature::sign( self::purchase(), Signature::PURCHASE, self::KAT_KEY ) );
	}

	public function test_callback_known_answer(): void {
		$data = array(
			'merchantAccount'   => 'test_merchant',
			'orderReference'    => 'DH783023',
			'amount'            => 1547.36,
			'currency'          => 'UAH',
			'authCode'          => '541963',
			'cardPan'           => '41****8217',
			'transactionStatus' => 'Approved',
			'reasonCode'        => 1100,
			'email'             => 'not-signed@example.com',
		);

		$this->assertSame( '3e2741db0a72108b6162b195ec8638d6', Signature::sign( $data, Signature::CALLBACK, self::KAT_KEY ) );
	}

	public function test_answer_refund_and_check_known_answers(): void {
		$this->assertSame(
			'ac7e79be10c73aebf705104e51ae5199',
			Signature::sign(
				array(
					'orderReference' => 'DH783023',
					'status'         => 'accept',
					'time'           => 1415379863,
				),
				Signature::ANSWER,
				self::KAT_KEY
			)
		);
		$this->assertSame(
			'da6fe981fb51cabf167b89c4bea6d0fc',
			Signature::sign(
				array(
					'merchantAccount' => 'test_merchant',
					'orderReference'  => 'DH783023',
					'amount'          => '1547.36',
					'currency'        => 'UAH',
				),
				Signature::REFUND,
				self::KAT_KEY
			)
		);
		$this->assertSame(
			'3dc2d4f6d58e32a81b064038adfdb55a',
			Signature::sign(
				array(
					'merchantAccount'   => 'test_merchant',
					'orderReference'    => 'DH783023',
					'transactionStatus' => 'Refunded',
					'reasonCode'        => '1100',
				),
				Signature::REFUND_ANSWER,
				self::KAT_KEY
			)
		);
		$this->assertSame(
			'788a71dab7ff18e4730a05d00afb4cb9',
			Signature::sign(
				array(
					'merchantAccount' => 'test_merchant',
					'orderReference'  => 'DH783023',
				),
				Signature::CHECK,
				self::KAT_KEY
			)
		);
	}

	public function test_missing_field_is_an_empty_part_and_bad_types_fail(): void {
		$this->assertSame( array( 'a', '' ), Signature::parts( array( 'merchantAccount' => 'a' ), Signature::CHECK ) );
		$this->assertNull( Signature::sign( array( 'merchantAccount' => true ), Signature::CHECK, self::KAT_KEY ) );
		$this->assertNull( Signature::sign( array( 'merchantAccount' => array( array( 'x' ) ) ), Signature::CHECK, self::KAT_KEY ) );
		$this->assertNull( Signature::sign( array( 'merchantAccount' => 'a' ), Signature::CHECK, '' ) );
	}

	public function test_equals_is_strict(): void {
		$known = Signature::sign( array( 'merchantAccount' => 'a' ), Signature::CHECK, self::KAT_KEY );

		$this->assertTrue( Signature::equals( $known, $known ) );
		$this->assertFalse( Signature::equals( $known, strtoupper( (string) $known ) ) );
		$this->assertFalse( Signature::equals( $known, '' ) );
		$this->assertFalse( Signature::equals( $known, null ) );
		$this->assertFalse( Signature::equals( null, $known ) );
		$this->assertFalse( Signature::equals( $known, array( $known ) ) );
	}
}
