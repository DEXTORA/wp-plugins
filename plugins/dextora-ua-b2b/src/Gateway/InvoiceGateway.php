<?php
/**
 * Payment method "Invoice for bank transfer" (spec §2, §6).
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Gateway;

use Dextora\B2B\Invoice\InvoiceService;
use Dextora\B2B\Plugin;
use Dextora\B2B\Support\Keys;

defined( 'ABSPATH' ) || exit;

/**
 * Like BACS: the order goes to "On hold" (default), the customer gets the invoice PDF.
 * Only for UAH orders with a total above 0 (spec §12). The manager confirms the payment.
 */
class InvoiceGateway extends \WC_Payment_Gateway {

	/**
	 * Instructions on the thank-you page and in e-mails.
	 *
	 * @var string
	 */
	public $instructions = '';

	/**
	 * Order status after checkout.
	 *
	 * @var string
	 */
	public $order_status = 'on-hold';

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id                 = Keys::GATEWAY_ID;
		$this->has_fields         = false;
		$this->method_title       = __( 'Invoice for bank transfer (DEXTORA)', 'dextora-ua-b2b' );
		$this->method_description = __( 'The customer gets a Ukrainian invoice PDF with the NBU payment QR code and pays by bank transfer. You confirm the payment by hand.', 'dextora-ua-b2b' );
		$this->supports           = array( 'products' );

		$this->init_form_fields();
		$this->init_settings();

		$this->title        = (string) $this->get_option( 'title' );
		$this->description  = (string) $this->get_option( 'description' );
		$this->instructions = (string) $this->get_option( 'instructions' );
		$status             = (string) $this->get_option( 'order_status', 'on-hold' );
		$this->order_status = in_array( $status, array( 'on-hold', 'pending' ), true ) ? $status : 'on-hold';

		add_action( 'woocommerce_update_options_payment_gateways_' . Keys::GATEWAY_ID, array( $this, 'save_settings' ), 10, 0 );
	}

	/**
	 * Gateway settings (WooCommerce > Settings > Payments).
	 */
	public function init_form_fields(): void {
		$this->form_fields = array(
			'enabled'      => array(
				'title'   => __( 'Enable', 'dextora-ua-b2b' ),
				'type'    => 'checkbox',
				'label'   => __( 'Enable the invoice for bank transfer', 'dextora-ua-b2b' ),
				'default' => 'no',
			),
			'title'        => array(
				'title'       => __( 'Title', 'dextora-ua-b2b' ),
				'type'        => 'safe_text',
				'description' => __( 'Name of the payment method at checkout.', 'dextora-ua-b2b' ),
				'default'     => __( 'Invoice for bank transfer', 'dextora-ua-b2b' ),
				'desc_tip'    => true,
			),
			'description'  => array(
				'title'       => __( 'Description', 'dextora-ua-b2b' ),
				'type'        => 'textarea',
				'description' => __( 'Text under the payment method at checkout.', 'dextora-ua-b2b' ),
				'default'     => __( 'You get an invoice in PDF with the payment QR code. The order ships after the payment arrives.', 'dextora-ua-b2b' ),
				'desc_tip'    => true,
			),
			'instructions' => array(
				'title'       => __( 'Instructions', 'dextora-ua-b2b' ),
				'type'        => 'textarea',
				'description' => __( 'Text on the thank-you page and in the order e-mails.', 'dextora-ua-b2b' ),
				'default'     => __( 'Pay the invoice by bank transfer. Use the payment purpose from the invoice.', 'dextora-ua-b2b' ),
				'desc_tip'    => true,
			),
			'order_status' => array(
				'title'   => __( 'Order status after checkout', 'dextora-ua-b2b' ),
				'type'    => 'select',
				'options' => array(
					'on-hold' => _x( 'On hold', 'Order status', 'dextora-ua-b2b' ),
					'pending' => _x( 'Pending payment', 'Order status', 'dextora-ua-b2b' ),
				),
				'default' => 'on-hold',
			),
		);
	}

	/**
	 * Saves the gateway settings (WooCommerce settings screen).
	 */
	public function save_settings(): void {
		$this->process_admin_options();
	}

	/**
	 * Available only for UAH and a total above 0 (spec §12).
	 */
	public function is_available() {
		if ( ! parent::is_available() ) {
			return false;
		}

		if ( 'UAH' !== strtoupper( (string) get_woocommerce_currency() ) ) {
			return false;
		}

		$order_id = absint( get_query_var( 'order-pay' ) );
		if ( $order_id > 0 ) {
			$order = wc_get_order( $order_id );
			return $order instanceof \WC_Order && 'UAH' === strtoupper( (string) $order->get_currency() ) && (float) $order->get_total() > 0;
		}

		if ( function_exists( 'WC' ) && null !== WC()->cart ) {
			return (float) WC()->cart->get_total( 'edit' ) > 0;
		}

		return true;
	}

	/**
	 * Admin screen: a warning when the store currency is not UAH.
	 *
	 * @return void
	 */
	public function admin_options() {
		if ( 'UAH' !== strtoupper( (string) get_woocommerce_currency() ) ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'The store currency is not UAH. The invoice payment method is hidden at checkout: the NBU payment QR code supports only UAH.', 'dextora-ua-b2b' ) . '</p></div>';
		}

		parent::admin_options();
	}

	/**
	 * Processes the payment: invoice number, status, stock, cart (spec §6).
	 *
	 * @param int $order_id Order id.
	 * @return array<string, string>
	 */
	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order instanceof \WC_Order ) {
			return array( 'result' => 'failure' );
		}

		$invoices = Plugin::instance()->invoices();

		// The number first: the "On hold" e-mail below attaches the PDF and needs it.
		$invoices->assign_number( $order );

		if ( (float) $order->get_total() > 0 ) {
			$order->update_status( $this->order_status, __( 'Awaiting payment by invoice.', 'dextora-ua-b2b' ) );
		} else {
			$order->payment_complete();
		}

		wc_maybe_reduce_stock_levels( $order->get_id() );

		if ( function_exists( 'WC' ) && null !== WC()->cart ) {
			WC()->cart->empty_cart();
		}

		// No e-mail built the file (e-mail off or no attachment): build it in the background.
		if ( null === $invoices->file( $order, false ) ) {
			InvoiceService::schedule( $order->get_id() );
		}

		return array(
			'result'   => 'success',
			'redirect' => $this->get_return_url( $order ),
		);
	}
}
