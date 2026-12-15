<?php
/**
 * Amount format, amount in words and payment purpose (spec §13 unit list; T-B2B-07 unit part).
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Tests\Unit\Invoice;

use Dextora\B2B\Invoice\AmountInWords;
use Dextora\B2B\Invoice\Money;
use Dextora\B2B\Invoice\Purpose;
use Dextora\B2B\Tests\Unit\TestCase;

/**
 * @covers \Dextora\B2B\Invoice\Money
 * @covers \Dextora\B2B\Invoice\AmountInWords
 * @covers \Dextora\B2B\Invoice\Purpose
 */
final class MoneyWordsPurposeTest extends TestCase {

	public function test_to_minor(): void {
		self::assertSame( 154736, Money::to_minor( '1547.36' ) );
		self::assertSame( 1200, Money::to_minor( '12' ) );
		self::assertSame( 350, Money::to_minor( '3.5' ) );
		self::assertSame( 101, Money::to_minor( '1.005' ) );
		self::assertSame( -350, Money::to_minor( '-3.5' ) );
		self::assertSame( 1200, Money::to_minor( 12 ) );
		self::assertSame( 1999, Money::to_minor( 19.99 ) );
		self::assertNull( Money::to_minor( '1,5' ) );
		self::assertNull( Money::to_minor( 'abc' ) );
		self::assertNull( Money::to_minor( null ) );
		self::assertNull( Money::to_minor( INF ) );
	}

	public function test_format(): void {
		self::assertSame( '1 547,36', Money::format( 154736 ) );
		self::assertSame( '0,05', Money::format( 5 ) );
		self::assertSame( '1 000 000,00', Money::format( 100000000 ) );
		self::assertSame( '-3,50', Money::format( -350 ) );
	}

	/**
	 * Amounts in words.
	 *
	 * @return array<string, array{0: int, 1: string}>
	 */
	public function words(): array {
		return array(
			'zero'       => array( 0, 'Нуль гривень 00 копійок' ),
			'one'        => array( 100, 'Одна гривня 00 копійок' ),
			'two'        => array( 200, 'Дві гривні 00 копійок' ),
			'five'       => array( 500, "П'ять гривень 00 копійок" ),
			'eleven'     => array( 1100, 'Одинадцять гривень 00 копійок' ),
			'twentyone'  => array( 2101, 'Двадцять одна гривня 01 копійка' ),
			'kopiyky'    => array( 22, 'Нуль гривень 22 копійки' ),
			'thousand'   => array( 100000, 'Одна тисяча гривень 00 копійок' ),
			'spec'       => array( 154736, "Одна тисяча п'ятсот сорок сім гривень 36 копійок" ),
			'million+1'  => array( 100000100, 'Один мільйон одна гривня 00 копійок' ),
			'2 thousand' => array( 200000, 'Дві тисячі гривень 00 копійок' ),
			'12 million' => array( 1200000000, 'Дванадцять мільйонів гривень 00 копійок' ),
			'max'        => array( 99999999999, "Дев'ятсот дев'яносто дев'ять мільйонів дев'ятсот дев'яносто дев'ять тисяч дев'ятсот дев'яносто дев'ять гривень 99 копійок" ),
		);
	}

	/**
	 * @dataProvider words
	 *
	 * @param int    $minor    Amount.
	 * @param string $expected Words.
	 */
	public function test_amount_in_words( int $minor, string $expected ): void {
		self::assertSame( $expected, AmountInWords::uah( $minor ) );
	}

	public function test_purpose_expands_only_known_placeholders_and_strips_controls(): void {
		$text = Purpose::expand( "Оплата {number}\r\nвід {date}, {vat} {other}", 'INV-7', '15.12.2026', 'без ПДВ' );

		self::assertSame( 'Оплата INV-7 від 15.12.2026, без ПДВ {other}', $text );
		self::assertTrue( Purpose::is_valid_template( 'Оплата {number} від {date}, {vat}' ) );
		self::assertFalse( Purpose::is_valid_template( 'Оплата {customer}' ) );
		self::assertFalse( Purpose::is_valid_template( 'Оплата {number' ) );
	}

	public function test_vat_text(): void {
		self::assertSame( 'без ПДВ', Purpose::vat_text( false, 500 ) );
		self::assertSame( 'у т.ч. ПДВ 257,89 грн', Purpose::vat_text( true, 25789 ) );
	}
}
