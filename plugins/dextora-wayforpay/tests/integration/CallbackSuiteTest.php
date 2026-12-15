<?php
/**
 * G2 payment callback suite (SECURITY.md §5) with WordPress, WooCommerce and real orders.
 * SR-WFP-09 … SR-WFP-21. T-WFP-17 … T-WFP-31, T-WFP-51.
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Tests\Integration;

use Dextora\WayForPay\Front\CallbackEndpoint;
use Dextora\WayForPay\Payments\Signature;
use Dextora\WayForPay\Plugin;
use Dextora\WayForPay\Support\Keys;
use Dextora\WayForPay\Support\OrderLock;
use Dextora\WayForPay\Support\Stats;

/**
 * @coversNothing
 */
final class CallbackSuiteTest extends WfpTestCase {

	public function test_valid_callback_pays_the_order_once(): void {
		$order  = $this->order();
		$result = $this->post_callback( $this->signed_callback( $order ) );

		$this->assertSame( 200, $result['status'] );
		$this->assertSame( 'accept', $result['body']['status'] );
		$this->assertSame( Signature::sign( $result['body'], Signature::ANSWER, self::LIVE_KEY ), $result['body']['signature'] );

		$paid = $this->reload( $order );
		$this->assertTrue( $paid->is_paid() );
		$this->assertSame( $paid->get_meta( Keys::META_REFERENCE ), $paid->get_transaction_id() );
		$this->assertSame( '4111******1111', $paid->get_meta( Keys::META_CARD_MASK ) );
		$this->assertSame( '', (string) $paid->get_meta( 'recToken' ) );
		$this->assertSame( 'wfp-it-buyer@example.com', $paid->get_billing_email(), 'Unsigned e-mail never overwrites billing data.' );
		$notes = count( wc_get_order_notes( array( 'order_id' => $order->get_id() ) ) );

		// Replay: no second change, still accept (AC-WFP-02).
		$again = $this->post_callback( $this->signed_callback( $order ) );
		$this->assertSame( 200, $again['status'] );
		$this->assertCount( $notes, wc_get_order_notes( array( 'order_id' => $order->get_id() ) ) );
	}

	public function test_bad_missing_and_foreign_signatures(): void {
		$order = $this->order();

		foreach (
			array(
				'bad'     => $this->signed_callback( $order, array( 'key' => 'other' ) ),
				'missing' => $this->signed_callback( $order, array( 'merchantSignature' => null ) ),
				'account' => $this->signed_callback( $order, array( 'merchantAccount' => 'someone_else' ) ),
			) as $case => $body
		) {
			$result = $this->post_callback( $body );
			$this->assertSame( 400, $result['status'], $case );
			$this->assertArrayNotHasKey( 'signature', $result['body'], $case );
			$this->assertTrue( $this->reload( $order )->has_status( 'pending' ), $case );
		}
		$this->assertGreaterThan( 0, Stats::failures_24h() );
	}

	public function test_wrong_amount_or_currency_puts_on_hold(): void {
		foreach ( array( array( 'amount' => 1.00 ), array( 'currency' => 'USD' ) ) as $over ) {
			$order  = $this->order();
			$result = $this->post_callback( $this->signed_callback( $order, $over ) );

			$this->assertSame( 200, $result['status'] );
			$fresh = $this->reload( $order );
			$this->assertTrue( $fresh->has_status( 'on-hold' ) );
			$this->assertFalse( $fresh->is_paid() );
		}
	}

	public function test_unknown_order_and_unknown_reference(): void {
		$order = $this->order();
		$body  = $this->signed_callback( $order, array( 'orderReference' => '999999-1' ) );

		$this->assertSame( 200, $this->post_callback( $body )['status'] );
		$this->assertTrue( $this->reload( $order )->has_status( 'pending' ) );

		$other = $this->signed_callback( $order, array( 'orderReference' => $order->get_id() . '-1' ) );
		$this->assertSame( 200, $this->post_callback( $other )['status'] );
		$this->assertTrue( $this->reload( $order )->has_status( 'pending' ) );
	}

	public function test_declined_after_approved_keeps_the_order_paid(): void {
		$order = $this->order();
		$this->post_callback( $this->signed_callback( $order ) );
		$this->post_callback(
			$this->signed_callback(
				$order,
				array(
					'transactionStatus' => 'Declined',
					'reasonCode'        => 1006,
				)
			)
		);

		$this->assertTrue( $this->reload( $order )->is_paid() );
	}

	public function test_public_test_key_cannot_pay_a_live_order(): void {
		$order  = $this->order();
		$result = $this->post_callback(
			$this->signed_callback(
				$order,
				array(
					'merchantAccount' => self::TEST_ACCOUNT,
					'key'             => self::TEST_KEY,
				)
			)
		);

		$this->assertSame( 200, $result['status'] );
		$this->assertFalse( $this->reload( $order )->is_paid() );

		$test_order = $this->order( array( 'mode' => Keys::MODE_TEST ) );
		$this->post_callback(
			$this->signed_callback(
				$test_order,
				array(
					'merchantAccount' => self::TEST_ACCOUNT,
					'key'             => self::TEST_KEY,
				)
			)
		);
		$this->assertTrue( $this->reload( $test_order )->is_paid() );
	}

	public function test_second_payment_with_a_new_reference_on_a_paid_order(): void {
		$order = $this->order();
		$first = $this->signed_callback( $order );
		\Dextora\WayForPay\Payments\OrderState::new_attempt( $order, Keys::MODE_LIVE, time() + 5 );
		$order->save();
		$order = $this->reload( $order );
		$this->post_callback( $this->signed_callback( $order ) );
		$this->mails = array();

		$this->post_callback( $first );

		$fresh = $this->reload( $order );
		$this->assertTrue( $fresh->is_paid() );
		$notes = wp_list_pluck( wc_get_order_notes( array( 'order_id' => $order->get_id() ) ), 'content' );
		$this->assertStringContainsString( 'duplicate payment', implode( ' ', $notes ) );
		$this->assertNotEmpty( $this->mails );
	}

	public function test_locked_order_gets_no_accept(): void {
		$order = $this->order();
		$lock  = OrderLock::from_globals();
		$this->assertTrue( $lock->acquire( $order->get_id(), 0 ) );

		$result = $this->post_callback( $this->signed_callback( $order ) );
		$lock->release( $order->get_id() );

		$this->assertSame( 503, $result['status'] );
		$this->assertFalse( $this->reload( $order )->is_paid() );
		$this->assertSame( 200, $this->post_callback( $this->signed_callback( $order ) )['status'] );
	}

	public function test_flood_limit_never_blocks_a_valid_callback(): void {
		$order = $this->order();
		for ( $i = 0; $i < 31; $i++ ) {
			$this->post_callback( '{"x":1}', '203.0.113.99' );
		}

		$this->assertSame( 429, $this->post_callback( '{"x":1}', '203.0.113.99' )['status'] );
		$this->assertSame( 400, $this->post_callback( str_repeat( 'a', 70000 ), '203.0.113.98' )['status'] );
		$this->assertSame( 200, $this->post_callback( $this->signed_callback( $order ), '203.0.113.99' )['status'] );
	}

	public function test_endpoint_ignores_the_logged_in_user_and_answers_no_store(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$result = ( new CallbackEndpoint( Plugin::instance()->callbacks() ) )->result();

		$this->assertSame( 0, get_current_user_id() );
		$this->assertContains( $result['status'], array( 400, 405 ) );
		$this->assertTrue( defined( 'DONOTCACHEPAGE' ) );
	}

	public function test_not_ready_handler_is_registered_after_the_booted_one(): void {
		$this->assertTrue( (bool) has_action( 'woocommerce_api_dextora_wayforpay' ) );
		$this->assertSame( 999, has_action( 'woocommerce_api_dextora_wayforpay', array( \Dextora\WayForPay\Manifest::class, 'callback_not_ready' ) ) );
	}
}
