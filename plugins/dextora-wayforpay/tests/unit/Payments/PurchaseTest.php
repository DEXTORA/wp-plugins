<?php
/**
 * Purchase fields and payment start: SR-WFP-01, SR-WFP-04, SR-WFP-05, SR-WFP-06, SR-WFP-33.
 * T-WFP-01, T-WFP-05, T-WFP-06, T-WFP-07, T-WFP-08, T-WFP-10, T-WFP-11.
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Tests\Unit\Payments;

use Dextora\WayForPay\Payments\PaymentStarter;
use Dextora\WayForPay\Payments\PurchaseBuilder;
use Dextora\WayForPay\Payments\Reference;
use Dextora\WayForPay\Payments\Signature;
use Dextora\WayForPay\Support\Keys;
use Dextora\WayForPay\Tests\Unit\Support\FakeHttp;
use Dextora\WayForPay\Tests\Unit\Support\FakeOrder;
use Dextora\WayForPay\Tests\Unit\Support\FakeProductItem;
use Dextora\WayForPay\Tests\Unit\Support\FakeShippingItem;
use Dextora\WayForPay\Tests\Unit\TestCase;

final class PurchaseTest extends TestCase {

	private function order(): FakeOrder {
		$order        = new FakeOrder();
		$order->lines = array(
			new FakeProductItem( "CPU;\nIntel", '1000.00', 1 ),
			new FakeProductItem( 'RAM', '500.00', 2, '0' ),
			new FakeShippingItem( '47.36' ),
		);

		return $order;
	}

	public function test_fields_come_from_the_stored_order_and_are_signed(): void {
		$_POST['amount'] = '1.00';
		$fields          = ( new PurchaseBuilder( $this->config() ) )->build( $this->order(), '101-2000', 'live', 'UA' );
		unset( $_POST['amount'] );

		$this->assertNotNull( $fields );
		$this->assertSame( 'live_shop', $fields['merchantAccount'] );
		$this->assertSame( 'shop.example', $fields['merchantDomainName'] );
		$this->assertSame( '1547.36', $fields['amount'] );
		$this->assertSame( 'UAH', $fields['currency'] );
		$this->assertSame( 1415379863, $fields['orderDate'] );
		$this->assertSame( array( 'CPU Intel', 'RAM', 'Nova Poshta' ), $fields['productName'] );
		$this->assertSame( array( 1, 2, 1 ), $fields['productCount'] );
		$this->assertSame( array( '1000.00', '250.00', '47.36' ), $fields['productPrice'] );
		$this->assertSame( 'https://shop.example/?wc-api=dextora_wayforpay', $fields['serviceUrl'] );
		$this->assertSame( '380501234567', $fields['clientPhone'] );
		$this->assertSame( 'Test', $fields['clientLastName'] );
		$this->assertSame( 'AUTO', $fields['merchantTransactionSecureType'] );
		$this->assertSame( Signature::sign( $fields, Signature::PURCHASE, 'live-key-made-up' ), $fields['merchantSignature'] );
		$this->assertStringNotContainsString( 'live-key-made-up', (string) json_encode( $fields ) );
	}

	public function test_lines_fall_back_to_one_order_line(): void {
		$builder = new PurchaseBuilder( $this->config() );

		$order        = $this->order();
		$order->total = 1500.00;
		$this->assertSame( array( 'Order #101' ), $builder->lines( $order, 150000 )['names'] );

		$order        = $this->order();
		$order->lines = array( new FakeProductItem( 'Odd', '100.00', 3 ) );
		$this->assertSame( array( '100.00' ), $builder->lines( $order, 10000 )['prices'] );
		$this->assertSame( array( 1 ), $builder->lines( $order, 10000 )['counts'] );

		$this->assertSame( array( 'Order #101' ), ( new PurchaseBuilder( $this->config( array( 'send_items' => false ) ) ) )->lines( $this->order(), 154736 )['names'] );
	}

	public function test_no_key_or_bad_amount_or_bad_reference_builds_nothing(): void {
		$this->assertNull( ( new PurchaseBuilder( $this->config( array(), array( 'secret_key' => '' ) ) ) )->build( $this->order(), '101-1', 'live', 'UA' ) );

		$order        = $this->order();
		$order->total = 0.00;
		$this->assertNull( ( new PurchaseBuilder( $this->config() ) )->build( $order, '101-1', 'live', 'UA' ) );
		$this->assertNull( ( new PurchaseBuilder( $this->config() ) )->build( $this->order(), '101;1', 'live', 'UA' ) );
	}

	public function test_language(): void {
		$order = $this->order();
		$this->assertSame( 'UA', PurchaseBuilder::language( $order, 'site' ) );
		$this->assertSame( 'EN', PurchaseBuilder::language( $order, 'EN' ) );
		$order->meta['wpml_language'] = 'de';
		$this->assertSame( 'AUTO', PurchaseBuilder::language( $order, 'site' ) );
	}

	public function test_redirect_allowlist(): void {
		$this->assertTrue( PaymentStarter::is_allowed_redirect( 'https://secure.wayforpay.com/page?vkh=6b20' ) );
		foreach ( array( 'http://secure.wayforpay.com/page', 'https://evil.example/', 'https://secure.wayforpay.com.evil.example/', 'https://user@secure.wayforpay.com/', 'https://secure.wayforpay.com:8443/', 'javascript:alert(1)', '//secure.wayforpay.com/' ) as $url ) {
			$this->assertFalse( PaymentStarter::is_allowed_redirect( $url ), $url );
		}
	}

	public function test_start_returns_the_hosted_page_url_and_records_the_attempt(): void {
		$http          = new FakeHttp();
		$http->answers = array( array( 'url' => 'https://secure.wayforpay.com/page?vkh=1' ) );
		$order         = $this->order();

		$url = ( new PaymentStarter( $this->config(), $http ) )->start( $order );

		$this->assertSame( 'https://secure.wayforpay.com/page?vkh=1', $url );
		$this->assertSame( Keys::URL_PAY_OFFLINE, $http->requests[0]['url'] );
		$this->assertFalse( $http->requests[0]['json'] );
		$this->assertTrue( Reference::is_valid( $order->meta[ Keys::META_REFERENCE ] ) );
		$this->assertSame( 'live', $order->meta[ Keys::META_MODE ] );
		$this->assertStringContainsString( 'payment started', implode( ' ', $order->notes ) );
	}

	public function test_start_uses_the_fallback_page_for_a_network_error_or_a_foreign_url(): void {
		foreach ( array( null, array( 'url' => 'https://evil.example/' ) ) as $answer ) {
			$http          = new FakeHttp();
			$http->answers = array( $answer );
			$url           = ( new PaymentStarter( $this->config(), $http ) )->start( $this->order() );

			$this->assertSame( 'https://shop.example/?dextora-wayforpay-pay=wc_order_test', $url );
		}
	}

	public function test_duplicate_reference_retries_once_with_a_new_reference(): void {
		$http          = new FakeHttp();
		$http->answers = array(
			array(
				'reasonCode' => 1112,
				'reason'     => 'Duplicate Order ID',
			),
			array( 'url' => 'https://secure.wayforpay.com/page?vkh=2' ),
		);
		$order         = $this->order();

		$this->assertSame( 'https://secure.wayforpay.com/page?vkh=2', ( new PaymentStarter( $this->config(), $http ) )->start( $order ) );
		$this->assertCount( 2, $http->requests );
		$this->assertNotSame( $http->requests[0]['body']['orderReference'], $http->requests[1]['body']['orderReference'] );
		$this->assertCount( 2, $order->meta[ Keys::META_REFERENCES ] );
	}

	public function test_declined_request_fails_with_a_note(): void {
		$http          = new FakeHttp();
		$http->answers = array(
			array(
				'reasonCode' => 1113,
				'reason'     => 'Invalid signature',
			),
		);
		$order         = $this->order();

		$this->assertNull( ( new PaymentStarter( $this->config(), $http ) )->start( $order ) );
		$this->assertStringContainsString( '1113', implode( ' ', $order->notes ) );
	}

	public function test_test_mode_uses_the_test_account_and_marks_notes(): void {
		$http          = new FakeHttp();
		$http->answers = array( array( 'url' => 'https://secure.wayforpay.com/page?vkh=3' ) );
		$order         = $this->order();

		( new PaymentStarter( $this->config( array( 'test_mode' => true ) ), $http ) )->start( $order );

		$this->assertSame( 'test_shop', $http->requests[0]['body']['merchantAccount'] );
		$this->assertSame( 'test', $order->meta[ Keys::META_MODE ] );
		$this->assertStringStartsWith( 'TEST: ', $order->notes[0] );
	}

	public function test_fallback_fields_are_a_new_signed_attempt(): void {
		$order  = $this->order();
		$first  = ( new PaymentStarter( $this->config(), new FakeHttp() ) )->fallback_fields( $order );
		$second = ( new PaymentStarter( $this->config(), new FakeHttp() ) )->fallback_fields( $order );

		$this->assertNotNull( $first );
		$this->assertNotNull( $second );
		$this->assertNotSame( $first['orderReference'], $second['orderReference'] );
		$this->assertArrayHasKey( 'merchantSignature', $second );
	}
}
