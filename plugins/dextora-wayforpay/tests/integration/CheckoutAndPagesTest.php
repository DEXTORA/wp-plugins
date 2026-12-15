<?php
/**
 * Checkout, fallback page, return page and status endpoint.
 * SR-WFP-01, SR-WFP-02, SR-WFP-06, SR-WFP-07, SR-WFP-12, SR-WFP-22, SR-WFP-30, SR-WFP-33.
 * T-WFP-01, T-WFP-02, T-WFP-04, T-WFP-11 … T-WFP-15, T-WFP-18, T-WFP-32 … T-WFP-34, T-WFP-45.
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Tests\Integration;

use Dextora\WayForPay\Front\PayPage;
use Dextora\WayForPay\Gateway\BlocksSupport;
use Dextora\WayForPay\Gateway\WayForPayGateway;
use Dextora\WayForPay\Payments\OrderState;
use Dextora\WayForPay\Plugin;
use Dextora\WayForPay\Support\Keys;
use Dextora\WayForPay\Support\RateLimiter;

/**
 * @coversNothing
 */
final class CheckoutAndPagesTest extends WfpTestCase {

	/**
	 * REST server.
	 *
	 * @var \WP_REST_Server
	 */
	private $server;

	public function set_up(): void {
		parent::set_up();
		global $wp_rest_server;
		$wp_rest_server = new \WP_REST_Server();
		$this->server   = $wp_rest_server;
		do_action( 'rest_api_init', $this->server );
	}

	public function tear_down(): void {
		global $wp_rest_server;
		$wp_rest_server = null;
		parent::tear_down();
	}

	public function test_process_payment_signs_stored_values_and_redirects_to_wayforpay(): void {
		$order           = $this->order();
		$this->answers   = array( array( 'url' => 'https://secure.wayforpay.com/page?vkh=it' ) );
		$_POST['amount'] = '1.00';

		$result = ( new WayForPayGateway() )->process_payment( $order->get_id() );
		unset( $_POST['amount'] );

		$this->assertSame( 'success', $result['result'] );
		$this->assertSame( 'https://secure.wayforpay.com/page?vkh=it', $result['redirect'] );
		$this->assertSame( Keys::URL_PAY_OFFLINE, $this->requests[0]['url'] );
		$body = $this->requests[0]['args']['body'];
		$this->assertSame( '1547.36', $body['amount'] );
		$this->assertSame( self::LIVE_ACCOUNT, $body['merchantAccount'] );
		$this->assertSame( 0, $this->requests[0]['args']['redirection'] );
		$this->assertStringNotContainsString( self::LIVE_KEY, (string) wp_json_encode( $body ) );
	}

	public function test_foreign_redirect_and_network_error_use_the_fallback_page(): void {
		foreach ( array( array( 'url' => 'http://evil.example/' ), null ) as $answer ) {
			$order         = $this->order();
			$this->answers = array( $answer );
			$result        = ( new WayForPayGateway() )->process_payment( $order->get_id() );

			$this->assertSame( 'success', $result['result'] );
			$this->assertStringContainsString( Keys::QUERY_PAY . '=' . $order->get_order_key(), $result['redirect'] );
		}
	}

	public function test_unsupported_currency_is_hidden_and_refused(): void {
		update_option( 'woocommerce_currency', 'USD' );
		$this->assertFalse( WayForPayGateway::available_for( 'USD' ) );

		$order  = $this->order( array( 'currency' => 'USD' ) );
		$result = ( new WayForPayGateway() )->process_payment( $order->get_id() );

		$this->assertSame( 'failure', $result['result'] );
		$this->assertSame( array(), $this->requests );
	}

	public function test_test_mode_is_staff_only(): void {
		$this->configure( array( 'test_mode' => true ) );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'customer' ) ) );
		$this->assertFalse( WayForPayGateway::available_for( 'UAH' ) );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$this->assertTrue( WayForPayGateway::available_for( 'UAH' ) );
	}

	public function test_failed_starts_are_limited_per_ip(): void {
		$order = $this->order();
		$this->configure( array( 'currencies' => array( 'EUR' ) ) );
		for ( $i = 0; $i < RateLimiter::LIMITS['checkout']; $i++ ) {
			( new WayForPayGateway() )->process_payment( $order->get_id() );
		}

		$this->assertTrue( ( new RateLimiter() )->blocked( 'checkout', RateLimiter::client_ip() ) );
	}

	public function test_fallback_page_needs_the_key_and_a_payable_order(): void {
		$order = $this->order();

		$this->assertNull( PayPage::order_for_key( 'wc_order_wrong' ) );
		$this->assertNull( PayPage::order_for_key( 'x' ) );
		$this->assertSame( $order->get_id(), PayPage::order_for_key( $order->get_order_key() )->get_id() );

		$order->set_status( 'processing' );
		$order->save();
		$this->assertNull( PayPage::order_for_key( $order->get_order_key() ) );

		$other = $this->order();
		$other->set_payment_method( 'bacs' );
		$other->save();
		$this->assertNull( PayPage::order_for_key( $other->get_order_key() ) );
	}

	public function test_fallback_fields_make_a_new_signed_attempt(): void {
		$order  = $this->order();
		$before = OrderState::reference( $order );
		$fields = Plugin::instance()->starter()->fallback_fields( $order );

		$this->assertNotNull( $fields );
		$this->assertNotSame( $before, $fields['orderReference'] );
		$this->assertContains( $before, OrderState::references( $this->reload( $order ) ) );
		$this->assertArrayHasKey( 'merchantSignature', $fields );
	}

	public function test_return_page_never_changes_the_status(): void {
		$order                      = $this->order();
		$_POST['transactionStatus'] = 'Approved';
		$_POST['orderReference']    = OrderState::reference( $order );

		ob_start();
		do_action( 'woocommerce_thankyou_' . Keys::GATEWAY_ID, $order->get_id() );
		$html = (string) ob_get_clean();
		unset( $_POST['transactionStatus'], $_POST['orderReference'] );

		$this->assertTrue( $this->reload( $order )->has_status( 'pending' ) );
		$this->assertStringContainsString( 'dextora-wayforpay-status', $html );
	}

	public function test_status_endpoint(): void {
		$order = $this->order();

		$bad = new \WP_REST_Request( 'GET', '/' . Keys::REST_NS . '/order-status' );
		$bad->set_param( 'order', $order->get_id() );
		$bad->set_param( 'key', 'wc_order_wrong' );
		$this->assertSame( 404, $this->server->dispatch( $bad )->get_status() );

		$good = new \WP_REST_Request( 'GET', '/' . Keys::REST_NS . '/order-status' );
		$good->set_param( 'order', $order->get_id() );
		$good->set_param( 'key', $order->get_order_key() );
		$response = $this->server->dispatch( $good );
		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( array( 'status' => 'pending' ), $response->get_data() );
		$this->assertStringContainsString( 'no-store', (string) $response->get_headers()['Cache-Control'] );

		for ( $i = 0; $i < RateLimiter::LIMITS['public']; $i++ ) {
			$this->server->dispatch( $bad );
		}
		$this->assertSame( 429, $this->server->dispatch( $good )->get_status() );
	}

	public function test_block_data_and_rest_never_hold_the_secret(): void {
		$blocks = new BlocksSupport();
		$blocks->initialize();
		$data = (string) wp_json_encode( $blocks->get_payment_method_data() );
		$this->assertStringNotContainsString( self::LIVE_KEY, $data );
		$this->assertSame( array( 'title', 'description', 'buttonLabel', 'supports' ), array_keys( $blocks->get_payment_method_data() ) );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$response = $this->server->dispatch( new \WP_REST_Request( 'GET', '/dextora/v1/modules/wayforpay/settings' ) );
		$this->assertSame( 200, $response->get_status() );
		$this->assertStringNotContainsString( self::LIVE_KEY, (string) wp_json_encode( $response->get_data() ) );
		$this->assertStringNotContainsString( self::TEST_KEY, (string) wp_json_encode( $response->get_data() ) );
	}
}
