<?php
/**
 * E-mail to the site admin address for payment events that need a person (spec §8 step 6, §12).
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Support;

defined( 'ABSPATH' ) || exit;

/**
 * The e-mail holds the order number, the event text and the link to the order. No personal
 * data, no amounts from the provider, no signature (SR-WFP-31).
 */
final class Notify {

	/**
	 * Sends the e-mail. Never throws.
	 *
	 * @param \WC_Order $order Order.
	 * @param string    $text  Event text (fixed, translated).
	 */
	public static function admin( \WC_Order $order, string $text ): void {
		$to = get_option( 'admin_email' );
		if ( ! is_string( $to ) || ! is_email( $to ) ) {
			return;
		}

		/* translators: %s: order number. */
		$subject = (string) sprintf( __( 'DEXTORA WayForPay: check order #%s', 'dextora-wayforpay' ), $order->get_order_number() );
		$body    = $text . "\n\n" . $order->get_edit_order_url() . "\n";

		try {
			wp_mail( $to, $subject, $body );
		} catch ( \Throwable $e ) {
			unset( $e );
		}
	}
}
