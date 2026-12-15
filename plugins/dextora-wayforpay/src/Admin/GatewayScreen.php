<?php
/**
 * Top of the gateway settings screen: test-mode banner, callback URL, last 10 callbacks (spec §5).
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Admin;

use Dextora\WayForPay\Payments\PurchaseBuilder;
use Dextora\WayForPay\Plugin;
use Dextora\WayForPay\Support\Stats;

defined( 'ABSPATH' ) || exit;

/**
 * Prints escaped text only (SR-WFP-32). The list holds time, order, status and the signature
 * result; never a signature value or personal data (SR-WFP-31).
 */
final class GatewayScreen {

	/**
	 * Prints the block.
	 */
	public function render(): void {
		$config = Plugin::instance()->config();

		if ( $config->is_test() ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html( Notices::test_mode_text() ) . '</p></div>';
		}
		if ( ! $config->has_credentials( $config->mode() ) ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'The merchant account or the secret key of the current mode is missing. The payment method is hidden at checkout.', 'dextora-wayforpay' ) . '</p></div>';
		}

		echo '<p>' . esc_html__( 'Merchant account, secret key, test mode and payment options:', 'dextora-wayforpay' ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=dextora#/modules/wayforpay' ) ) . '">' . esc_html__( 'DEXTORA > Modules > WayForPay', 'dextora-wayforpay' ) . '</a></p>';
		echo '<p>' . esc_html__( 'Callback URL (serviceUrl). The module sends it with each payment; you do not need to enter it in the WayForPay merchant cabinet:', 'dextora-wayforpay' ) . ' <code>' . esc_html( PurchaseBuilder::callback_url() ) . '</code></p>';

		$rows = array_reverse( Stats::callbacks() );
		echo '<h3>' . esc_html__( 'Last callbacks', 'dextora-wayforpay' ) . '</h3>';
		if ( array() === $rows ) {
			echo '<p>' . esc_html__( 'No callbacks yet.', 'dextora-wayforpay' ) . '</p>';
			return;
		}

		echo '<table class="widefat striped"><thead><tr>';
		foreach ( array( __( 'Time', 'dextora-wayforpay' ), __( 'Order', 'dextora-wayforpay' ), __( 'Status', 'dextora-wayforpay' ), __( 'Signature', 'dextora-wayforpay' ) ) as $head ) {
			echo '<th scope="col">' . esc_html( $head ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( $rows as $row ) {
			echo '<tr><td>' . esc_html( (string) wp_date( 'Y-m-d H:i:s', $row['time'] ) ) . '</td><td>' . esc_html( $row['order'] > 0 ? '#' . $row['order'] : '—' ) . '</td><td>' . esc_html( $row['status'] ) . '</td><td>' . esc_html( $row['signature'] ? __( 'valid', 'dextora-wayforpay' ) : __( 'invalid', 'dextora-wayforpay' ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
		/* translators: %d: number of failed signature checks. */
		echo '<p>' . esc_html( sprintf( __( 'Signature failures in the last 24 hours: %d', 'dextora-wayforpay' ), Stats::failures_24h() ) ) . '</p>';
	}
}
