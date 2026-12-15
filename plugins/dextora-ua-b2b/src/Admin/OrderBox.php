<?php
/**
 * Order screen box "B2B" (spec §5).
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Admin;

use Dextora\B2B\Invoice\InvoiceData;
use Dextora\B2B\Invoice\InvoiceService;
use Dextora\B2B\Plugin;
use Dextora\B2B\Support\Keys;

defined( 'ABSPATH' ) || exit;

/**
 * Shows the business values (escaped, SR-B2B-21), the invoice state and the action links
 * (nonce per action and order, SR-B2B-19). HPOS and posts screens.
 */
final class OrderBox {

	/**
	 * Module.
	 *
	 * @var Plugin
	 */
	private Plugin $plugin;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Module.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Adds the hook.
	 */
	public function register(): void {
		add_action( 'add_meta_boxes', array( $this, 'add' ), 30, 0 );
	}

	/**
	 * Adds the box to the order screen.
	 */
	public function add(): void {
		$screens = array( 'shop_order' );
		if ( function_exists( 'wc_get_page_screen_id' ) ) {
			$screens[] = wc_get_page_screen_id( 'shop-order' );
		}

		foreach ( array_unique( $screens ) as $screen ) {
			add_meta_box( 'dextora-ua-b2b', __( 'B2B', 'dextora-ua-b2b' ), array( $this, 'render' ), $screen, 'side', 'default' );
		}
	}

	/**
	 * Renders the box.
	 *
	 * @param mixed $post_or_order Post (posts storage) or order (HPOS).
	 */
	public function render( $post_or_order ): void {
		$order = $post_or_order instanceof \WC_Order ? $post_or_order : ( $post_or_order instanceof \WP_Post ? wc_get_order( $post_or_order->ID ) : false );
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$business = 'yes' === $order->get_meta( Keys::META_IS_BUSINESS, true );
		$code     = (string) $order->get_meta( Keys::META_TAX_CODE, true );
		$vat      = (string) $order->get_meta( Keys::META_VAT_NUMBER, true );

		echo '<p>' . esc_html( $business ? __( 'Customer type: business', 'dextora-ua-b2b' ) : __( 'Customer type: private person', 'dextora-ua-b2b' ) ) . '</p>';

		if ( $business && '' !== $code ) {
			$valid = null !== ( 8 === strlen( $code ) ? \Dextora\Core\Plugin::instance()->validate()->edrpou( $code ) : \Dextora\Core\Plugin::instance()->validate()->rnokpp( $code ) );
			$label = 8 === strlen( $code ) ? __( 'EDRPOU', 'dextora-ua-b2b' ) : __( 'RNOKPP', 'dextora-ua-b2b' );
			echo '<p>' . esc_html( $label . ': ' . $code ) . '<br>' . esc_html( $valid ? __( 'Check digit: correct', 'dextora-ua-b2b' ) : __( 'Check digit: wrong', 'dextora-ua-b2b' ) ) . '</p>';
		}
		if ( $business && '' !== $vat ) {
			echo '<p>' . esc_html( __( 'VAT payer number', 'dextora-ua-b2b' ) . ': ' . $vat ) . '</p>';
		}

		if ( ! InvoiceService::is_invoice_order( $order ) ) {
			return;
		}

		$number = InvoiceService::number( $order );
		if ( '' === $number ) {
			echo '<p>' . esc_html__( 'No invoice yet.', 'dextora-ua-b2b' ) . '</p>';
		} else {
			/* translators: 1: invoice number, 2: date. */
			echo '<p>' . esc_html( sprintf( __( 'Invoice №%1$s of %2$s', 'dextora-ua-b2b' ), $number, InvoiceData::display_date( (string) $order->get_meta( Keys::META_INVOICE_DATE, true ) ) ) ) . '</p>';

			if ( $this->plugin->invoices()->is_outdated( $order ) ) {
				echo '<p class="dextora-ua-b2b-outdated"><strong>' . esc_html__( 'Outdated: the order or the supplier bank details changed after the invoice was made. Regenerate the invoice.', 'dextora-ua-b2b' ) . '</strong></p>';
			}

			$qr_error = (string) $order->get_meta( Keys::META_QR_ERROR, true );
			if ( '' !== $qr_error ) {
				echo '<p>' . esc_html__( 'The invoice has no payment QR code. See the order notes.', 'dextora-ua-b2b' ) . '</p>';
			}
		}

		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			return;
		}

		echo '<p>';
		if ( '' !== $number ) {
			echo '<a class="button" href="' . esc_url( OrderActions::url( Keys::ACTION_DOWNLOAD, $order->get_id() ) ) . '">' . esc_html__( 'Download invoice', 'dextora-ua-b2b' ) . '</a> ';
		}
		echo '<a class="button" href="' . esc_url( OrderActions::url( Keys::ACTION_REGENERATE, $order->get_id() ) ) . '">' . esc_html( '' === $number ? __( 'Generate invoice', 'dextora-ua-b2b' ) : __( 'Regenerate invoice', 'dextora-ua-b2b' ) ) . '</a> ';
		if ( '' !== $number ) {
			echo '<a class="button" href="' . esc_url( OrderActions::url( Keys::ACTION_SEND, $order->get_id() ) ) . '">' . esc_html__( 'Send invoice to customer', 'dextora-ua-b2b' ) . '</a>';
		}
		echo '</p>';
	}
}
