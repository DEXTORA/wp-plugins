<?php
/**
 * Amount, text, reference and status map rules (SR-WFP-04, SR-WFP-05, SR-WFP-13, SR-WFP-26).
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Tests\Unit\Payments;

use Dextora\WayForPay\Payments\Amount;
use Dextora\WayForPay\Payments\Reference;
use Dextora\WayForPay\Payments\StatusMap;
use Dextora\WayForPay\Payments\Text;
use Dextora\WayForPay\Tests\Unit\TestCase;

final class ValuesTest extends TestCase {

	/**
	 * T-WFP-21 (unit part): strict amount parse into minor units.
	 */
	public function test_amount_to_minor(): void {
		$this->assertSame( 154736, Amount::to_minor( '1547.36' ) );
		$this->assertSame( 154736, Amount::to_minor( 1547.36 ) );
		$this->assertSame( 10000, Amount::to_minor( 100 ) );
		$this->assertSame( 10000, Amount::to_minor( '100' ) );
		$this->assertSame( 150, Amount::to_minor( '1.5' ) );
		$this->assertSame( 0, Amount::to_minor( '0' ) );

		foreach ( array( '1,5', '-1', '1.555', '01', '1e3', ' 1', '', null, true, array(), 1.234, '12345678901' ) as $bad ) {
			$this->assertNull( Amount::to_minor( $bad ), (string) wp_json_encode( $bad ) );
		}
	}

	public function test_amount_format_and_store(): void {
		$this->assertSame( '1547.36', Amount::format( 154736 ) );
		$this->assertSame( '1.05', Amount::format( 105 ) );
		$this->assertSame( '0.00', Amount::format( -5 ) );

		$this->assertSame( 154736, Amount::from_store( '1547.36' ) );
		$this->assertSame( 154736, Amount::from_store( 1547.36 ) );
		$this->assertSame( 154737, Amount::from_store( '1547.365' ) );
		$this->assertSame( -500, Amount::from_store( '-5' ) );
		$this->assertNull( Amount::from_store( 'abc' ) );
	}

	/**
	 * T-WFP-06: product names without ";", CR, LF, tags; max 255 characters (sandbox limit).
	 */
	public function test_product_name_cleaning(): void {
		$this->assertSame( 'A B C', Text::product_name( "A;B\r\nC", 'x' ) );
		$this->assertSame( 'bold', Text::product_name( '<b>bold</b>', 'x' ) );
		$this->assertSame( 'Order #5', Text::product_name( ";\n", 'Order #5' ) );
		$this->assertSame( 255, mb_strlen( Text::product_name( str_repeat( 'я', 10000 ), 'x' ), 'UTF-8' ) );
		$this->assertStringNotContainsString( ';', Text::product_name( str_repeat( ';a', 300 ), 'x' ) );
	}

	/**
	 * SR-WFP-31: card mask keeps at most 4 + 4 digits; full numbers are dropped.
	 */
	public function test_card_mask(): void {
		$this->assertSame( '4111******1111', Text::card_mask( '411111******1111' ) );
		$this->assertSame( '41******8217', Text::card_mask( '41****8217' ) );
		$this->assertSame( '', Text::card_mask( '4111111111111111' ) );
		$this->assertSame( '', Text::card_mask( array() ) );
	}

	public function test_display_text_is_plain_and_short(): void {
		$this->assertSame( 'alert(1) ok', Text::display( '<script>alert(1)</script> ok' ) );
		$this->assertSame( 255, mb_strlen( Text::display( str_repeat( 'x', 400 ) ) ) );
		$this->assertSame( '', Text::display( array( 'x' ) ) );
		$this->assertSame( '12', Text::display( 12 ) );
	}

	/**
	 * T-WFP-07: reference format and unique attempt numbers.
	 */
	public function test_reference(): void {
		$this->assertTrue( Reference::is_valid( '101-1797291852' ) );
		foreach ( array( '101', '101-', '-1', '101-1;x', '0-1', 'a-1', '101-1-2', '' ) as $bad ) {
			$this->assertFalse( Reference::is_valid( $bad ), $bad );
		}
		$this->assertSame( 101, Reference::order_id( '101-5' ) );
		$this->assertSame( 0, Reference::order_id( 'DH783023' ) );
		$this->assertSame( 1000, Reference::next_attempt( 0, 1000 ) );
		$this->assertSame( 1001, Reference::next_attempt( 1000, 1000 ) );
		$this->assertSame( 2000, Reference::next_attempt( 2000 - 1, 2000 ) );
		$this->assertSame( '7-9', Reference::build( 7, 9 ) );
	}

	/**
	 * Spec §6 status map; case-insensitive (T-WFP-38 unit part).
	 */
	public function test_status_map(): void {
		$this->assertSame( StatusMap::PAID, StatusMap::action( 'Approved' ) );
		$this->assertSame( StatusMap::PAID, StatusMap::action( 'approved' ) );
		$this->assertSame( StatusMap::PROCESSING, StatusMap::action( 'InProcessing' ) );
		$this->assertSame( StatusMap::ON_HOLD, StatusMap::action( 'Pending' ) );
		$this->assertSame( StatusMap::ON_HOLD, StatusMap::action( 'WaitingAuthComplete' ) );
		$this->assertSame( StatusMap::FAILED, StatusMap::action( 'Declined' ) );
		$this->assertSame( StatusMap::FAILED, StatusMap::action( 'Expired' ) );
		$this->assertSame( StatusMap::REFUNDED, StatusMap::action( 'refunded' ) );
		$this->assertSame( StatusMap::REFUNDED, StatusMap::action( 'Voided' ) );
		$this->assertSame( StatusMap::NOTE, StatusMap::action( 'RefundInProcessing' ) );
		$this->assertSame( StatusMap::UNKNOWN, StatusMap::action( 'Paid' ) );
		$this->assertSame( StatusMap::UNKNOWN, StatusMap::action( null ) );
		$this->assertSame( 'Refunded', StatusMap::canonical( ' REFUNDED ' ) );
	}
}
