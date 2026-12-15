<?php
/**
 * Privacy: order export and erase of the payment display data (SR-WFP-35, MODULE-API.md §12).
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Privacy;

use Dextora\WayForPay\Payments\OrderState;
use Dextora\WayForPay\Support\Keys;

defined( 'ABSPATH' ) || exit;

/**
 * The module stores the masked card number and the payment system in the order meta. The
 * WooCommerce order exporter gets them; the WooCommerce order eraser removes them (the eraser
 * follows the WooCommerce setting "Remove personal data from orders on request").
 */
final class Privacy {

	/**
	 * Adds the hooks.
	 */
	public function register(): void {
		add_filter( 'woocommerce_privacy_export_order_personal_data_props', array( $this, 'export_props' ), 10, 1 );
		add_filter( 'woocommerce_privacy_export_order_personal_data_prop', array( $this, 'export_value' ), 10, 3 );
		add_action( 'woocommerce_privacy_remove_order_personal_data', array( $this, 'erase' ), 10, 1 );
		add_action( 'admin_init', array( $this, 'policy' ), 10, 0 );
	}

	/**
	 * Export labels.
	 *
	 * @param mixed $props Props.
	 * @return mixed
	 */
	public function export_props( $props ) {
		if ( is_array( $props ) ) {
			$props[ Keys::META_CARD_MASK ]      = __( 'Card (masked, WayForPay)', 'dextora-wayforpay' );
			$props[ Keys::META_PAYMENT_SYSTEM ] = __( 'Payment system (WayForPay)', 'dextora-wayforpay' );
		}

		return $props;
	}

	/**
	 * Export values.
	 *
	 * @param mixed $value Value.
	 * @param mixed $prop  Prop.
	 * @param mixed $order Order.
	 * @return mixed
	 */
	public function export_value( $value, $prop, $order ) {
		if ( $order instanceof \WC_Order && in_array( $prop, array( Keys::META_CARD_MASK, Keys::META_PAYMENT_SYSTEM ), true ) ) {
			return OrderState::meta( $order, (string) $prop );
		}

		return $value;
	}

	/**
	 * Erase with the WooCommerce order eraser.
	 *
	 * @param mixed $order Order.
	 */
	public function erase( $order ): void {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$order->delete_meta_data( Keys::META_CARD_MASK );
		$order->delete_meta_data( Keys::META_PAYMENT_SYSTEM );
		$order->save();
	}

	/**
	 * Suggested text for the privacy policy guide.
	 */
	public function policy(): void {
		if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
			wp_add_privacy_policy_content( __( 'DEXTORA WayForPay for WooCommerce', 'dextora-wayforpay' ), wp_kses_post( wpautop( self::text() ) ) );
		}
	}

	/**
	 * Policy text.
	 */
	public static function text(): string {
		return __( 'When you pay with WayForPay, we send your order number, the amount, the currency, the product names, prices and quantities, your name, e-mail and phone number to WayForPay (WAYFORPAY LLC, Ukraine) to process the payment. You enter your card details only on the WayForPay payment page; this site does not receive them. From WayForPay we store with your order the payment status, the masked card number (for example 4111******1111) and the payment system.', 'dextora-wayforpay' );
	}
}
