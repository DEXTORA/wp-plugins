<?php
/**
 * Refunds, status check action, settings rights and audit, log redaction, privacy, uninstall.
 * SR-WFP-23 … SR-WFP-35. T-WFP-09, T-WFP-26, T-WFP-35 … T-WFP-50.
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Tests\Integration;

use Dextora\WayForPay\Admin\OrderBox;
use Dextora\WayForPay\Payments\OrderState;
use Dextora\WayForPay\Payments\Signature;
use Dextora\WayForPay\Plugin;
use Dextora\WayForPay\Support\Keys;

/**
 * @coversNothing
 */
final class AdminAndDataTest extends WfpTestCase {

	/**
	 * Paid order.
	 */
	private function paid(): \WC_Order {
		$order = $this->order();
		$this->assertSame( 200, $this->post_callback( $this->signed_callback( $order ) )['status'] );
		$paid = $this->reload( $order );
		$this->assertTrue( $paid->is_paid() );

		return $paid;
	}

	/**
	 * Signed REFUND answer.
	 *
	 * @param \WC_Order $order  Order.
	 * @param string    $status Status.
	 * @return array<string, mixed>
	 */
	private function refund_answer( \WC_Order $order, string $status ): array {
		$answer                      = array(
			'merchantAccount'   => self::LIVE_ACCOUNT,
			'orderReference'    => OrderState::reference( $order ),
			'transactionStatus' => $status,
			'reason'            => 'Ok',
			'reasonCode'        => 1100,
		);
		$answer['merchantSignature'] = Signature::sign( $answer, Signature::REFUND_ANSWER, self::LIVE_KEY );

		return $answer;
	}

	public function test_shop_manager_refunds_and_customer_cannot(): void {
		$order = $this->paid();

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'customer' ) ) );
		$denied = wc_create_refund(
			array(
				'order_id'       => $order->get_id(),
				'amount'         => '10.00',
				'refund_payment' => true,
			)
		);
		$this->assertInstanceOf( \WP_Error::class, $denied );
		$this->assertSame( array(), $this->requests );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$this->answers = array( $this->refund_answer( $order, 'refunded' ) );
		$refund        = wc_create_refund(
			array(
				'order_id'       => $order->get_id(),
				'amount'         => '10.00',
				'reason'         => 'wfp-it partial',
				'refund_payment' => true,
			)
		);
		$this->assertInstanceOf( \WC_Order_Refund::class, $refund );
		$this->assertSame( Keys::URL_API, $this->requests[0]['url'] );
		$sent = json_decode( (string) $this->requests[0]['args']['body'], true );
		$this->assertSame( 'REFUND', $sent['transactionType'] );
		$this->assertSame( '10.00', $sent['amount'] );
		$this->assertSame( 0, $this->requests[0]['args']['redirection'] );
	}

	public function test_refund_timeout_blocks_the_next_refund_until_a_status_check(): void {
		$order = $this->paid();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );

		$this->answers = array( null );
		$first         = wc_create_refund(
			array(
				'order_id'       => $order->get_id(),
				'amount'         => '10.00',
				'refund_payment' => true,
			)
		);
		$this->assertInstanceOf( \WP_Error::class, $first );
		$this->assertSame( 0.0, (float) $this->reload( $order )->get_total_refunded() );

		$this->answers = array( $this->refund_answer( $order, 'Refunded' ) );
		$second        = wc_create_refund(
			array(
				'order_id'       => $order->get_id(),
				'amount'         => '10.00',
				'refund_payment' => true,
			)
		);
		$this->assertInstanceOf( \WP_Error::class, $second );
		$this->assertCount( 1, $this->requests );

		$status                      = array(
			'merchantAccount'   => self::LIVE_ACCOUNT,
			'orderReference'    => OrderState::reference( $order ),
			'amount'            => (float) $order->get_total(),
			'currency'          => 'UAH',
			'authCode'          => '541963',
			'cardPan'           => '411111******1111',
			'transactionStatus' => 'Refunded',
			'reasonCode'        => 1100,
			'refundAmount'      => 10,
		);
		$status['merchantSignature'] = Signature::sign( $status, Signature::CALLBACK, self::LIVE_KEY );
		$this->answers               = array( $status );
		$this->assertSame( 'ok', Plugin::instance()->checker()->check( $this->reload( $order ) ) );
		$this->assertSame( '', OrderState::meta( $this->reload( $order ), Keys::META_REFUND_UNKNOWN ) );
	}

	public function test_check_status_action_needs_capability(): void {
		$order = $this->paid();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'customer' ) ) );

		try {
			( new OrderBox() )->check();
			$this->fail( 'wp_die expected' );
		} catch ( \WPDieException $e ) {
			$this->assertSame( array(), $this->requests );
		}
		$this->assertStringContainsString( '_wpnonce=', OrderBox::check_url( $order->get_id() ) );
	}

	public function test_credentials_need_an_administrator_and_are_audited(): void {
		global $wp_rest_server;
		$wp_rest_server = new \WP_REST_Server();
		do_action( 'rest_api_init', $wp_rest_server );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$request = new \WP_REST_Request( 'POST', '/dextora/v1/modules/wayforpay/settings' );
		$request->set_header( 'X-WP-Nonce', wp_create_nonce( 'wp_rest' ) );
		$request->set_body_params( array( 'values' => array( 'merchant_account' => 'attacker' ) ) );
		$request->set_param( 'values', array( 'merchant_account' => 'attacker' ) );
		$this->assertSame( 403, $wp_rest_server->dispatch( $request )->get_status() );

		$request->set_param( 'values', array( 'test_mode' => true ) );
		$this->assertSame( 403, $wp_rest_server->dispatch( $request )->get_status() );
		$this->assertSame( self::LIVE_ACCOUNT, get_option( Keys::OPTION_SETTINGS )['merchant_account'] );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$request = new \WP_REST_Request( 'POST', '/dextora/v1/modules/wayforpay/settings' );
		$request->set_header( 'X-WP-Nonce', wp_create_nonce( 'wp_rest' ) );
		$request->set_param( 'values', array( 'merchant_account' => 'wfp_it_new' ) );
		$this->mails = array();
		$this->assertSame( 200, $wp_rest_server->dispatch( $request )->get_status() );
		$this->assertSame( 'wfp_it_new', get_option( Keys::OPTION_SETTINGS )['merchant_account'] );
		$this->assertNotEmpty( $this->mails );

		$wp_rest_server = null;
	}

	public function test_logs_notes_and_list_hold_no_secret_signature_or_contact_data(): void {
		update_option( 'dextora_debug_until', time() + HOUR_IN_SECONDS );
		$order = $this->paid();
		$this->post_callback( $this->signed_callback( $order, array( 'key' => 'bad' ) ) );
		$this->answers = array( null );
		( new \Dextora\WayForPay\Gateway\WayForPayGateway() )->process_payment( $this->order()->get_id() );

		$rows  = dextora()->log_repository()->find( array( 'module' => Keys::MODULE_ID ), 1, 500 );
		$notes = wp_list_pluck( wc_get_order_notes( array( 'order_id' => $order->get_id() ) ), 'content' );
		$blob  = (string) wp_json_encode( array( $rows, $notes, get_option( Keys::OPTION_CALLBACKS ), OrderState::history( $this->reload( $order ) ) ) );

		$this->assertNotEmpty( $rows );
		foreach ( array( self::LIVE_KEY, self::TEST_KEY, 'wfp-it-rec-token-value', 'wfp-it-cb@example.com', '380509999999', '4111111111111111' ) as $needle ) {
			$this->assertStringNotContainsString( $needle, $blob, $needle );
		}
		$signature = Signature::sign( json_decode( $this->signed_callback( $order ), true ), Signature::CALLBACK, self::LIVE_KEY );
		$this->assertStringNotContainsString( (string) $signature, $blob );
		delete_option( 'dextora_debug_until' );
	}

	public function test_privacy_export_and_erase(): void {
		$order    = $this->paid();
		$exported = apply_filters( 'woocommerce_privacy_export_order_personal_data_prop', null, Keys::META_CARD_MASK, $order );
		$this->assertSame( '4111******1111', $exported );
		$this->assertArrayHasKey( Keys::META_CARD_MASK, apply_filters( 'woocommerce_privacy_export_order_personal_data_props', array(), $order ) );

		do_action( 'woocommerce_privacy_remove_order_personal_data', $order );
		$this->assertSame( '', OrderState::meta( $this->reload( $order ), Keys::META_CARD_MASK ) );
	}

	public function test_uninstall_removes_settings_and_secrets_and_keeps_order_meta(): void {
		$order = $this->paid();
		update_option( 'dextora_wayforpay_lock_1', '1', false );

		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'dextora-wayforpay/dextora-wayforpay.php' );
		}
		include dirname( __DIR__, 2 ) . '/uninstall.php';

		foreach ( array( Keys::OPTION_SETTINGS, Keys::OPTION_SECRETS, Keys::OPTION_GATEWAY, Keys::OPTION_CALLBACKS, 'dextora_wayforpay_lock_1' ) as $option ) {
			$this->assertFalse( get_option( $option ), $option );
		}
		$this->assertNotSame( '', OrderState::reference( $this->reload( $order ) ) );
	}

	public function test_diagnostics_show_signature_failures_without_the_secret(): void {
		$order = $this->order();
		$this->post_callback( $this->signed_callback( $order, array( 'key' => 'bad' ) ) );

		$result = \Dextora\WayForPay\Diagnostics::signatures();
		$this->assertSame( 'warn', $result['status'] );
		$this->assertStringNotContainsString( self::LIVE_KEY, (string) wp_json_encode( \Dextora\WayForPay\Diagnostics::credentials() ) );
		$this->assertSame( 'pass', \Dextora\WayForPay\Diagnostics::credentials()['status'] );
	}
}
