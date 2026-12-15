<?php
/**
 * Block checkout integration of the WayForPay payment method (spec §4.2) [S7].
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Gateway;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;
use Dextora\WayForPay\Support\Keys;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the script that calls registerPaymentMethod() of the WooCommerce blocks registry.
 * The data for the script holds only title, description and supports (SR-WFP-30). The order
 * runs through the gateway process_payment() for block orders too [S7].
 */
final class BlocksSupport extends AbstractPaymentMethodType {

	/**
	 * Payment method name.
	 *
	 * @var string
	 */
	protected $name = Keys::GATEWAY_ID;

	/**
	 * Loads the gateway settings.
	 *
	 * @return void
	 */
	public function initialize() {
		$settings       = get_option( Keys::OPTION_GATEWAY, array() );
		$this->settings = is_array( $settings ) ? $settings : array();
	}

	/**
	 * Active when the gateway is enabled and available for the store currency.
	 */
	public function is_active() {
		return 'yes' === ( $this->settings['enabled'] ?? 'no' ) && WayForPayGateway::available_for( (string) get_woocommerce_currency() );
	}

	/**
	 * Script handles.
	 *
	 * @return array<int, string>
	 */
	public function get_payment_method_script_handles() {
		$src = plugins_url( 'assets/js/blocks-gateway.js', \Dextora\WayForPay\FILE );
		if ( '' === $src ) {
			return array();
		}

		wp_register_script(
			'dextora-wayforpay-blocks-gateway',
			$src,
			array( 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities' ),
			\Dextora\WayForPay\VERSION,
			true
		);

		return array( 'dextora-wayforpay-blocks-gateway' );
	}

	/**
	 * Data for the script.
	 *
	 * @return array<string, mixed>
	 */
	public function get_payment_method_data() {
		return array(
			'title'       => (string) ( $this->settings['title'] ?? __( 'Card, Apple Pay, Google Pay (WayForPay)', 'dextora-wayforpay' ) ),
			'description' => (string) ( $this->settings['description'] ?? '' ),
			'buttonLabel' => (string) ( $this->settings['order_button_text'] ?? __( 'Pay with WayForPay', 'dextora-wayforpay' ) ),
			'supports'    => array( 'products', 'refunds' ),
		);
	}
}
