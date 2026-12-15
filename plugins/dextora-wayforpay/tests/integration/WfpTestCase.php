<?php
/**
 * Base case of the WayForPay integration tests (WordPress test library + WooCommerce + core + module).
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Tests\Integration;

use Automattic\WooCommerce\Internal\DataStores\Orders\DataSynchronizer;
use Automattic\WooCommerce\Utilities\OrderUtil;
use Dextora\WayForPay\Payments\OrderState;
use Dextora\WayForPay\Payments\Signature;
use Dextora\WayForPay\Plugin;
use Dextora\WayForPay\Support\Keys;

abstract class WfpTestCase extends \WP_UnitTestCase {

	/**
	 * Made-up credentials (never provider keys).
	 */
	protected const LIVE_ACCOUNT = 'wfp_it_live';
	protected const LIVE_KEY     = 'it-live-key-made-up';
	protected const TEST_ACCOUNT = 'wfp_it_test';
	protected const TEST_KEY     = 'it-test-key-made-up';

	/**
	 * Outbound requests: url, args.
	 *
	 * @var array<int, array{url: string, args: array<string, mixed>}>
	 */
	protected array $requests = array();

	/**
	 * Queued JSON answers for outbound requests (null = network error).
	 *
	 * @var array<int, array<string, mixed>|null>
	 */
	protected array $answers = array();

	/**
	 * Mails (to, subject) seen by the wp_mail filter.
	 *
	 * @var array<int, array{to: mixed, subject: mixed}>
	 */
	protected array $mails = array();

	public static function set_up_before_class(): void {
		parent::set_up_before_class();

		if ( class_exists( OrderUtil::class ) && OrderUtil::custom_orders_table_usage_is_enabled() && function_exists( 'wc_get_container' ) ) {
			wc_get_container()->get( DataSynchronizer::class )->create_database_tables();
		}
	}

	public function set_up(): void {
		parent::set_up();

		$this->requests = array();
		$this->answers  = array();
		add_filter( 'pre_http_request', array( $this, 'spy' ), 1, 3 );
		$this->mails = array();
		add_filter( 'wp_mail', array( $this, 'mail_spy' ), 1, 1 );
		update_option( 'woocommerce_currency', 'UAH' );
		update_option( 'admin_email', 'wfp-it-admin@example.com' );

		$this->configure( array() );
		$this->secrets();
	}

	public function tear_down(): void {
		remove_filter( 'pre_http_request', array( $this, 'spy' ), 1 );
		remove_filter( 'wp_mail', array( $this, 'mail_spy' ), 1 );
		Plugin::instance()->forget_config();
		delete_option( Keys::OPTION_CALLBACKS );
		delete_option( Keys::OPTION_SIG_FAILS );
		parent::tear_down();
	}

	/**
	 * HTTP spy: records every outbound request and answers from the queue.
	 *
	 * @param mixed  $pre  Short-circuit value.
	 * @param mixed  $args Arguments.
	 * @param string $url  URL.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function spy( $pre, $args, $url ) {
		unset( $pre );
		$this->requests[] = array(
			'url'  => (string) $url,
			'args' => is_array( $args ) ? $args : array(),
		);

		$answer = array() === $this->answers ? null : array_shift( $this->answers );
		if ( null === $answer ) {
			return new \WP_Error( 'http_request_failed', 'Blocked by the test spy.' );
		}

		return array(
			'headers'  => array(),
			'body'     => (string) wp_json_encode( $answer ),
			'response' => array(
				'code'    => 200,
				'message' => 'OK',
			),
			'cookies'  => array(),
			'filename' => null,
		);
	}

	/**
	 * Mail spy.
	 *
	 * @param mixed $args wp_mail arguments.
	 * @return mixed
	 */
	public function mail_spy( $args ) {
		if ( is_array( $args ) ) {
			$this->mails[] = array(
				'to'      => $args['to'] ?? '',
				'subject' => $args['subject'] ?? '',
			);
		}

		return $args;
	}

	/**
	 * Module settings (live mode, made-up accounts) + overrides.
	 *
	 * @param array<string, mixed> $over Overrides.
	 */
	protected function configure( array $over ): void {
		update_option(
			Keys::OPTION_SETTINGS,
			array_merge(
				array(
					'merchant_account'      => self::LIVE_ACCOUNT,
					'test_merchant_account' => self::TEST_ACCOUNT,
					'test_mode'             => false,
					'currencies'            => array( 'UAH' ),
				),
				$over
			),
			false
		);
		update_option(
			Keys::OPTION_GATEWAY,
			array(
				'enabled'           => 'yes',
				'title'             => 'WayForPay',
				'description'       => 'Pay',
				'order_button_text' => 'Pay',
			),
			false
		);
		Plugin::instance()->forget_config();
		if ( function_exists( 'WC' ) && null !== WC()->payment_gateways() ) {
			WC()->payment_gateways()->init();
		}
	}

	/**
	 * Stores the made-up keys in the core secrets store.
	 */
	protected function secrets(): void {
		$store = dextora()->secrets( Keys::MODULE_ID );
		$store->set( Keys::SECRET_LIVE, self::LIVE_KEY );
		$store->set( Keys::SECRET_TEST, self::TEST_KEY );
		Plugin::instance()->forget_config();
	}

	/**
	 * Order in UAH with one product, payment method WayForPay, one started attempt.
	 *
	 * @param array<string, mixed> $args Keys: price, currency, mode, customer_id.
	 */
	protected function order( array $args = array() ): \WC_Order {
		$product = new \WC_Product_Simple();
		$product->set_name( 'wfp-it товар' );
		$product->set_regular_price( (string) ( $args['price'] ?? '1547.36' ) );
		$product->save();

		$order = wc_create_order( array( 'customer_id' => (int) ( $args['customer_id'] ?? 0 ) ) );
		$this->assertInstanceOf( \WC_Order::class, $order );
		$order->add_product( $product, 1 );
		$order->set_currency( (string) ( $args['currency'] ?? 'UAH' ) );
		$order->set_billing_first_name( 'wfp-it' );
		$order->set_billing_email( 'wfp-it-buyer@example.com' );
		$order->set_billing_phone( '+380501234567' );
		$order->set_payment_method( Keys::GATEWAY_ID );
		$order->calculate_totals( false );
		$order->save();

		OrderState::new_attempt( $order, (string) ( $args['mode'] ?? Keys::MODE_LIVE ), time() );
		$order->save();

		return $this->reload( $order );
	}

	/**
	 * Fresh copy of an order.
	 *
	 * @param \WC_Order $order Order.
	 */
	protected function reload( \WC_Order $order ): \WC_Order {
		$fresh = OrderState::fresh( $order->get_id() );
		$this->assertInstanceOf( \WC_Order::class, $fresh );

		return $fresh;
	}

	/**
	 * Signed callback body for an order.
	 *
	 * @param \WC_Order            $order Order.
	 * @param array<string, mixed> $over  Overrides (key "key" = signing key).
	 */
	protected function signed_callback( \WC_Order $order, array $over = array() ): string {
		$key = $over['key'] ?? self::LIVE_KEY;
		unset( $over['key'] );

		$data = array_merge(
			array(
				'merchantAccount'   => self::LIVE_ACCOUNT,
				'orderReference'    => OrderState::reference( $order ),
				'amount'            => (float) $order->get_total(),
				'currency'          => $order->get_currency(),
				'authCode'          => '541963',
				'email'             => 'wfp-it-cb@example.com',
				'phone'             => '380509999999',
				'cardPan'           => '411111******1111',
				'transactionStatus' => 'Approved',
				'reason'            => 'Ok',
				'reasonCode'        => 1100,
				'recToken'          => 'wfp-it-rec-token-value',
				'paymentSystem'     => 'card',
				'fee'               => 0,
			),
			$over
		);
		if ( ! array_key_exists( 'merchantSignature', $over ) ) {
			$data['merchantSignature'] = Signature::sign( $data, Signature::CALLBACK, (string) $key );
		}

		return (string) wp_json_encode( $data );
	}

	/**
	 * Runs a callback through the processor.
	 *
	 * @param string $body Body.
	 * @param string $ip   IP.
	 * @return array{status: int, body: array<string, mixed>}
	 */
	protected function post_callback( string $body, string $ip = '203.0.113.10' ): array {
		return Plugin::instance()->callbacks()->handle( 'POST', $body, $ip );
	}
}
