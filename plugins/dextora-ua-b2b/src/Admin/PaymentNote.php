<?php
/**
 * Note when an invoice order is confirmed as paid (SR-B2B-30).
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Admin;

use Dextora\B2B\Invoice\InvoiceService;
use Dextora\B2B\Support\Log;

defined( 'ABSPATH' ) || exit;

/**
 * The status change stays in WooCommerce with its own checks; the module adds the user id.
 */
final class PaymentNote {

	/**
	 * Adds the hooks.
	 */
	public function register(): void {
		add_action( 'woocommerce_order_status_on-hold_to_processing', array( $this, 'note' ), 10, 2 );
		add_action( 'woocommerce_order_status_pending_to_processing', array( $this, 'note' ), 10, 2 );
	}

	/**
	 * Adds the note.
	 *
	 * @param mixed $order_id Order id.
	 * @param mixed $order    Order.
	 */
	public function note( $order_id, $order = null ): void {
		if ( ! $order instanceof \WC_Order ) {
			$order = wc_get_order( is_numeric( $order_id ) ? (int) $order_id : 0 );
		}
		if ( ! $order instanceof \WC_Order || ! InvoiceService::is_invoice_order( $order ) ) {
			return;
		}

		$user_id = get_current_user_id();
		/* translators: %d: user id (0 = automatic). */
		$order->add_order_note( sprintf( __( 'Invoice payment confirmed by user #%d.', 'dextora-ua-b2b' ), $user_id ) );
		Log::info(
			'invoice.paid',
			'Invoice order confirmed as paid.',
			array(
				'order_id' => $order->get_id(),
				'user_id'  => $user_id,
			)
		);
	}
}
