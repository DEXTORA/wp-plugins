<?php
/**
 * WooCommerce payment gateway "WayForPay (DEXTORA)" (spec §2, §4).
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Gateway;

use Dextora\WayForPay\Admin\GatewayScreen;
use Dextora\WayForPay\Plugin;
use Dextora\WayForPay\Support\Keys;
use Dextora\WayForPay\Support\Log;
use Dextora\WayForPay\Support\RateLimiter;

defined( 'ABSPATH' ) || exit;

/**
 * Redirect gateway: the shopper pays on the WayForPay hosted page. No card field on the site
 * (SR-WFP-08). Credentials live in the DEXTORA module settings, not here (UI.md §1 exception).
 */
class WayForPayGateway extends \WC_Payment_Gateway {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id                 = Keys::GATEWAY_ID;
		$this->has_fields         = false;
		$this->method_title       = __( 'WayForPay (DEXTORA)', 'dextora-wayforpay' );
		$this->method_description = __( 'The customer pays on the WayForPay payment page: cards, Apple Pay, Google Pay and other methods of your WayForPay account. Set the merchant account and the secret key in DEXTORA > Modules.', 'dextora-wayforpay' );
		$this->supports           = array( 'products', 'refunds' );

		$this->init_form_fields();
		$this->init_settings();

		$this->title             = (string) $this->get_option( 'title' );
		$this->description       = (string) $this->get_option( 'description' );
		$this->order_button_text = (string) $this->get_option( 'order_button_text' );

		add_action( 'woocommerce_update_options_payment_gateways_' . Keys::GATEWAY_ID, array( $this, 'save_settings' ), 10, 0 );
	}

	/**
	 * Gateway settings (WooCommerce > Settings > Payments).
	 */
	public function init_form_fields(): void {
		$this->form_fields = array(
			'enabled'           => array(
				'title'   => __( 'Enable', 'dextora-wayforpay' ),
				'type'    => 'checkbox',
				'label'   => __( 'Enable WayForPay payments', 'dextora-wayforpay' ),
				'default' => 'no',
			),
			'title'             => array(
				'title'       => __( 'Title', 'dextora-wayforpay' ),
				'type'        => 'safe_text',
				'description' => __( 'Name of the payment method at checkout.', 'dextora-wayforpay' ),
				'default'     => __( 'Card, Apple Pay, Google Pay (WayForPay)', 'dextora-wayforpay' ),
				'desc_tip'    => true,
			),
			'description'       => array(
				'title'       => __( 'Description', 'dextora-wayforpay' ),
				'type'        => 'textarea',
				'description' => __( 'Text under the payment method at checkout.', 'dextora-wayforpay' ),
				'default'     => __( 'You pay on the secure WayForPay payment page. This site does not see your card details.', 'dextora-wayforpay' ),
				'desc_tip'    => true,
			),
			'order_button_text' => array(
				'title'       => __( 'Order button text', 'dextora-wayforpay' ),
				'type'        => 'safe_text',
				'description' => __( 'Text of the order button when this payment method is selected.', 'dextora-wayforpay' ),
				'default'     => __( 'Pay with WayForPay', 'dextora-wayforpay' ),
				'desc_tip'    => true,
			),
		);
	}

	/**
	 * Saves the gateway settings.
	 */
	public function save_settings(): void {
		$this->process_admin_options();
	}

	/**
	 * Available when enabled, credentials of the current mode are set, the currency is supported
	 * (SR-WFP-02), and in test mode only for staff (SR-WFP-12, owner default 2026-12-15).
	 */
	public function is_available() {
		if ( ! parent::is_available() ) {
			return false;
		}

		return self::available_for( self::checkout_currency() );
	}

	/**
	 * Shared availability rule (gateway and block integration).
	 *
	 * @param string $currency Currency.
	 */
	public static function available_for( string $currency ): bool {
		$config = Plugin::instance()->config();

		if ( ! $config->has_credentials( $config->mode() ) || ! $config->supports_currency( $currency ) ) {
			return false;
		}

		return ! $config->is_test() || current_user_can( 'manage_woocommerce' );
	}

	/**
	 * Currency of the order on the pay-for-order page, else the store currency.
	 */
	private static function checkout_currency(): string {
		$order_id = absint( get_query_var( 'order-pay' ) );
		if ( $order_id > 0 ) {
			$order = wc_get_order( $order_id );
			if ( $order instanceof \WC_Order ) {
				return (string) $order->get_currency();
			}
		}

		return (string) get_woocommerce_currency();
	}

	/**
	 * Admin screen: test-mode banner, callback URL, last callbacks, then the standard form.
	 *
	 * @return void
	 */
	public function admin_options() {
		( new GatewayScreen() )->render();
		parent::admin_options();
	}

	/**
	 * Starts the payment (spec §4.1). Amount, currency and lines come only from the stored order.
	 *
	 * @param int $order_id Order id.
	 * @return array<string, string>
	 */
	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );
		$ip    = RateLimiter::client_ip();
		$rl    = new RateLimiter();

		if ( ! $order instanceof \WC_Order ) {
			return array( 'result' => 'failure' );
		}

		if ( $rl->blocked( 'checkout', $ip ) ) {
			wc_add_notice( __( 'Too many payment attempts. Wait 10 minutes and try again.', 'dextora-wayforpay' ), 'error' );
			return array( 'result' => 'failure' );
		}

		if ( ! self::available_for( (string) $order->get_currency() ) || Keys::GATEWAY_ID !== $order->get_payment_method() ) {
			$rl->hit( 'checkout', $ip );
			Log::warning( 'wayforpay.purchase.refused', 'Payment refused: currency, credentials or test mode.', array( 'order_id' => $order->get_id() ) );
			wc_add_notice( $this->generic_error(), 'error' );
			return array( 'result' => 'failure' );
		}

		$url = Plugin::instance()->starter()->start( $order );
		if ( null === $url ) {
			$rl->hit( 'checkout', $ip );
			wc_add_notice( $this->generic_error(), 'error' );
			return array( 'result' => 'failure' );
		}

		\Dextora\WayForPay\Payments\StatusChecker::schedule( $order->get_id(), Plugin::instance()->config()->status_check_after() * MINUTE_IN_SECONDS );

		return array(
			'result'   => 'success',
			'redirect' => $url,
		);
	}

	/**
	 * Refund from the order screen (spec §7.2).
	 *
	 * @param int        $order_id Order id.
	 * @param float|null $amount   Amount.
	 * @param string     $reason   Reason.
	 * @return bool|\WP_Error
	 */
	public function process_refund( $order_id, $amount = null, $reason = '' ) {
		return Plugin::instance()->refunds()->refund( (int) $order_id, $amount, (string) $reason );
	}

	/**
	 * Refunds need a paid order with a reference.
	 *
	 * @param \WC_Order $order Order.
	 * @return bool
	 */
	public function can_refund_order( $order ) {
		return $order instanceof \WC_Order && Keys::GATEWAY_ID === $order->get_payment_method() && '' !== $order->get_transaction_id();
	}

	/**
	 * Generic error with the request id (SR-CORE-36).
	 */
	private function generic_error(): string {
		/* translators: %s: request id. */
		return (string) sprintf( __( 'The payment cannot start now. Choose another payment method or try again later. Request id: %s', 'dextora-wayforpay' ), \Dextora\WayForPay\Payments\OrderState::request_id() );
	}
}
