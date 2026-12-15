<?php
/**
 * Block checkout integration of the invoice payment method (spec §4.2) [S7].
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Gateway;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;
use Dextora\B2B\Support\Keys;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the script that calls registerPaymentMethod() of the WooCommerce blocks registry
 * (handle "wc-blocks-registry", an external; nothing installed from npm).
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
		$settings       = get_option( 'woocommerce_' . Keys::GATEWAY_ID . '_settings', array() );
		$this->settings = is_array( $settings ) ? $settings : array();
	}

	/**
	 * Active when the gateway is enabled and the store currency is UAH.
	 */
	public function is_active() {
		return 'yes' === ( $this->settings['enabled'] ?? 'no' ) && 'UAH' === strtoupper( (string) get_woocommerce_currency() );
	}

	/**
	 * Script handles.
	 *
	 * @return array<int, string>
	 */
	public function get_payment_method_script_handles() {
		$src = plugins_url( 'assets/js/blocks-gateway.js', \Dextora\B2B\FILE );
		if ( '' === $src ) {
			return array();
		}

		wp_register_script(
			'dextora-ua-b2b-blocks-gateway',
			$src,
			array( 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities' ),
			\Dextora\B2B\VERSION,
			true
		);

		return array( 'dextora-ua-b2b-blocks-gateway' );
	}

	/**
	 * Data for the script.
	 *
	 * @return array<string, mixed>
	 */
	public function get_payment_method_data() {
		return array(
			'title'       => (string) ( $this->settings['title'] ?? __( 'Invoice for bank transfer', 'dextora-ua-b2b' ) ),
			'description' => (string) ( $this->settings['description'] ?? '' ),
			'supports'    => array( 'products' ),
		);
	}
}
