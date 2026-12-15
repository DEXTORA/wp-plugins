<?php
/**
 * Thank-you page and My Account > Orders (spec §4.3).
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Front;

use Dextora\B2B\Download\LinkSigner;
use Dextora\B2B\Invoice\InvoiceBuilder;
use Dextora\B2B\Invoice\InvoiceData;
use Dextora\B2B\Invoice\InvoiceService;
use Dextora\B2B\Invoice\Money;
use Dextora\B2B\Plugin;
use Dextora\B2B\Support\Keys;

defined( 'ABSPATH' ) || exit;

/**
 * Each view makes a fresh signed link (24 hours). Values are escaped on output (SR-B2B-21).
 */
final class CustomerLinks {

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
	 * Adds the hooks.
	 */
	public function register(): void {
		add_action( 'woocommerce_thankyou_' . Keys::GATEWAY_ID, array( $this, 'thank_you' ), 10, 1 );
		add_filter( 'woocommerce_my_account_my_orders_actions', array( $this, 'my_account_action' ), 10, 2 );
	}

	/**
	 * Thank-you page: instructions, payment details (same text as the invoice) and the button.
	 * WooCommerce shows this page only with the order key of the order.
	 *
	 * @param mixed $order_id Order id.
	 */
	public function thank_you( $order_id ): void {
		$order = wc_get_order( is_numeric( $order_id ) ? (int) $order_id : 0 );
		if ( ! $order instanceof \WC_Order || ! InvoiceService::is_invoice_order( $order ) ) {
			return;
		}

		$gateways     = function_exists( 'WC' ) ? WC()->payment_gateways()->payment_gateways() : array();
		$gateway      = $gateways[ Keys::GATEWAY_ID ] ?? null;
		$instructions = is_object( $gateway ) && isset( $gateway->instructions ) && is_string( $gateway->instructions ) ? $gateway->instructions : '';

		$settings = $this->plugin->settings();
		$number   = InvoiceService::number( $order );
		$data     = ( new InvoiceBuilder() )->build( $order, $settings, $number, (string) $order->get_meta( Keys::META_INVOICE_DATE, true ) );
		$url      = $this->link( $order );

		echo '<section class="dextora-ua-b2b-payment">';
		if ( '' !== $instructions ) {
			echo wp_kses_post( wpautop( wptexturize( $instructions ) ) );
		}
		echo '<h2>' . esc_html__( 'Payment details', 'dextora-ua-b2b' ) . '</h2>';
		echo '<ul class="dextora-ua-b2b-details">';
		self::row( __( 'Recipient', 'dextora-ua-b2b' ), $data->supplier['name'] );
		self::row( __( 'EDRPOU or RNOKPP', 'dextora-ua-b2b' ), $data->supplier['code'] );
		self::row( __( 'IBAN', 'dextora-ua-b2b' ), $data->supplier['iban'] );
		self::row( __( 'Bank', 'dextora-ua-b2b' ), $data->supplier['bank'] );
		self::row( __( 'Amount', 'dextora-ua-b2b' ), Money::format( $data->total ) . ' ' . $data->currency );
		if ( '' !== $number ) {
			self::row( __( 'Invoice', 'dextora-ua-b2b' ), $number . ' / ' . InvoiceData::display_date( $data->date ) );
			self::row( __( 'Payment purpose', 'dextora-ua-b2b' ), $data->purpose );
		}
		echo '</ul>';
		if ( '' !== $url ) {
			echo '<p><a class="button" href="' . esc_url( $url ) . '" rel="nofollow">' . esc_html__( 'Download invoice (PDF)', 'dextora-ua-b2b' ) . '</a></p>';
		}
		echo '</section>';
	}

	/**
	 * My Account > Orders: "Invoice" action for orders with an invoice number.
	 *
	 * @param mixed $actions Actions.
	 * @param mixed $order   Order.
	 * @return mixed
	 */
	public function my_account_action( $actions, $order ) {
		if ( ! is_array( $actions ) || ! $order instanceof \WC_Order || ! InvoiceService::is_invoice_order( $order ) || '' === InvoiceService::number( $order ) ) {
			return $actions;
		}

		// Same ownership rule as the download endpoint (11-I).
		if ( get_current_user_id() <= 0 || $order->get_customer_id() !== get_current_user_id() ) {
			return $actions;
		}

		$url = $this->link( $order );
		if ( '' !== $url ) {
			$actions['dextora-ua-b2b-invoice'] = array(
				'url'  => $url,
				'name' => __( 'Invoice', 'dextora-ua-b2b' ),
			);
		}

		return $actions;
	}

	/**
	 * Fresh signed link, or "" when the secrets store is not ready.
	 *
	 * @param \WC_Order $order Order.
	 */
	private function link( \WC_Order $order ): string {
		$signer = LinkSigner::from_secrets();

		return null === $signer ? '' : $signer->url( $order->get_id(), (string) $order->get_order_key() );
	}

	/**
	 * One escaped details row.
	 *
	 * @param string $label Label.
	 * @param string $value Value.
	 */
	private static function row( string $label, string $value ): void {
		if ( '' === $value ) {
			return;
		}

		echo '<li>' . esc_html( $label ) . ': <strong>' . esc_html( $value ) . '</strong></li>';
	}
}
