<?php
/**
 * Test-mode banner (SR-WFP-12) on DEXTORA screens, the Plugins screen, WooCommerce order screens
 * and the payment settings (MODULE-API.md §14).
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Admin;

use Dextora\WayForPay\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Persistent while test mode is on; not dismissible.
 */
final class Notices {

	/**
	 * Adds the hook.
	 */
	public function register(): void {
		add_action( 'admin_notices', array( $this, 'render' ), 10, 0 );
	}

	/**
	 * Text of the banner.
	 */
	public static function test_mode_text(): string {
		return __( 'WayForPay test mode is on. Only shop staff see the WayForPay payment method, and payments use the test merchant. Turn off test mode in DEXTORA > Modules > WayForPay before you take real orders.', 'dextora-wayforpay' );
	}

	/**
	 * Prints the banner on the allowed screens.
	 */
	public function render(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! Plugin::instance()->config()->is_test() ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( null === $screen || ! self::is_allowed_screen( (string) $screen->id ) ) {
			return;
		}

		echo '<div class="notice notice-warning"><p>' . esc_html( self::test_mode_text() ) . '</p></div>';
	}

	/**
	 * Screens where the banner may show.
	 *
	 * @param string $id Screen id.
	 */
	public static function is_allowed_screen( string $id ): bool {
		$order_screen = function_exists( 'wc_get_page_screen_id' ) ? (string) wc_get_page_screen_id( 'shop-order' ) : 'shop_order';

		return in_array( $id, array( 'plugins', 'shop_order', 'edit-shop_order', $order_screen ), true ) || 0 === strpos( $id, 'toplevel_page_dextora' ) || 0 === strpos( $id, 'dextora_page_' );
	}
}
