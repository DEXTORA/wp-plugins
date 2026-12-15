<?php
/**
 * Order double with in-memory meta (no WooCommerce in unit tests).
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Tests\Unit\Support;

/**
 * Order double. The parent is the WooCommerce class (stubs for static analysis, an empty
 * runtime double in unit tests).
 */
class FakeOrder extends \WC_Order {

	/**
	 * Properties.
	 *
	 * @var array<string, mixed>
	 */
	public array $props = array(
		'id'             => 1,
		'total'          => '0',
		'total_tax'      => '0',
		'shipping_total' => '0',
		'shipping_tax'   => '0',
		'currency'       => 'UAH',
		'payment_method' => 'dextora_ua_b2b_invoice',
		'order_key'      => 'wc_order_testkey',
		'customer_id'    => 0,
		'billing'        => array(),
	);

	/**
	 * Meta.
	 *
	 * @var array<string, mixed>
	 */
	public array $meta = array();

	/**
	 * Items by type.
	 *
	 * @var array<string, array<\WC_Order_Item>>
	 */
	public $items = array();

	/**
	 * Notes.
	 *
	 * @var array<int, string>
	 */
	public array $notes = array();

	/**
	 * Save count.
	 *
	 * @var int
	 */
	public int $saved = 0;

	/**
	 * No parent constructor (no data store in unit tests).
	 */
	public function __construct() {
	}

	/**
	 * Double of get_id().
	 *
	 * @return int
	 */
	public function get_id() {
		return (int) $this->props['id'];
	}

	/**
	 * Double of get_total().
	 *
	 * @param mixed $context Argument.
	 * @return float
	 */
	public function get_total( $context = 'view' ) {
		unset( $context );
		return $this->props['total'];
	}

	/**
	 * Double of get_total_tax().
	 *
	 * @param mixed $context Argument.
	 * @return float
	 */
	public function get_total_tax( $context = 'view' ) {
		unset( $context );
		return $this->props['total_tax'];
	}

	/**
	 * Double of get_shipping_total().
	 *
	 * @param mixed $context Argument.
	 * @return string
	 */
	public function get_shipping_total( $context = 'view' ) {
		unset( $context );
		return $this->props['shipping_total'];
	}

	/**
	 * Double of get_shipping_tax().
	 *
	 * @param mixed $context Argument.
	 * @return string
	 */
	public function get_shipping_tax( $context = 'view' ) {
		unset( $context );
		return $this->props['shipping_tax'];
	}

	/**
	 * Double of get_currency().
	 *
	 * @param mixed $context Argument.
	 * @return string
	 */
	public function get_currency( $context = 'view' ) {
		unset( $context );
		return (string) $this->props['currency'];
	}

	/**
	 * Double of get_payment_method().
	 *
	 * @param mixed $context Argument.
	 * @return string
	 */
	public function get_payment_method( $context = 'view' ) {
		unset( $context );
		return (string) $this->props['payment_method'];
	}

	/**
	 * Double of get_order_key().
	 *
	 * @param mixed $context Argument.
	 * @return string
	 */
	public function get_order_key( $context = 'view' ) {
		unset( $context );
		return (string) $this->props['order_key'];
	}

	/**
	 * Double of get_customer_id().
	 *
	 * @param mixed $context Argument.
	 * @return int
	 */
	public function get_customer_id( $context = 'view' ) {
		unset( $context );
		return (int) $this->props['customer_id'];
	}

	/**
	 * Double of get_items().
	 *
	 * @param mixed $types Argument.
	 * @return array<\WC_Order_Item>
	 */
	public function get_items( $types = 'line_item' ) {
		return $this->items[ (string) $types ] ?? array();
	}

	/**
	 * Double of get_meta().
	 *
	 * @param mixed $key Argument.
	 * @param mixed $single Argument.
	 * @param mixed $context Argument.
	 * @return mixed
	 */
	public function get_meta( $key = '', $single = true, $context = 'view' ) {
		unset( $single, $context );
		return $this->meta[ $key ] ?? '';
	}

	/**
	 * Double of update_meta_data().
	 *
	 * @param mixed $key Argument.
	 * @param mixed $value Argument.
	 * @param mixed $meta_id Argument.
	 * @return void
	 */
	public function update_meta_data( $key, $value, $meta_id = 0 ) {
		unset( $meta_id );
		$this->meta[ $key ] = $value;
	}

	/**
	 * Double of delete_meta_data().
	 *
	 * @param mixed $key Argument.
	 * @return void
	 */
	public function delete_meta_data( $key ) {
		unset( $this->meta[ $key ] );
	}

	/**
	 * Double of save().
	 *
	 * @return int
	 */
	public function save() {
		++$this->saved;
		return $this->get_id();
	}

	/**
	 * Double of add_order_note().
	 *
	 * @param mixed $note Argument.
	 * @param mixed $is_customer_note Argument.
	 * @param mixed $added_by_user Argument.
	 * @param mixed $meta_data Argument.
	 * @return int
	 */
	public function add_order_note( $note, $is_customer_note = 0, $added_by_user = false, $meta_data = array() ) {
		unset( $is_customer_note, $added_by_user, $meta_data );
		$this->notes[] = (string) $note;
		return 1;
	}

	/**
	 * Double of set_billing_phone().
	 *
	 * @param mixed $value Argument.
	 * @return void
	 */
	public function set_billing_phone( $value ) {
		$this->props['billing']['phone'] = $value;
	}

	/**
	 * Double of get_billing_company().
	 *
	 * @param mixed $context Argument.
	 * @return string
	 */
	public function get_billing_company( $context = 'view' ) {
		unset( $context );
		return (string) ( $this->props['billing']['company'] ?? '' );
	}

	/**
	 * Double of get_billing_first_name().
	 *
	 * @param mixed $context Argument.
	 * @return string
	 */
	public function get_billing_first_name( $context = 'view' ) {
		unset( $context );
		return (string) ( $this->props['billing']['first_name'] ?? '' );
	}

	/**
	 * Double of get_billing_last_name().
	 *
	 * @param mixed $context Argument.
	 * @return string
	 */
	public function get_billing_last_name( $context = 'view' ) {
		unset( $context );
		return (string) ( $this->props['billing']['last_name'] ?? '' );
	}

	/**
	 * Double of get_billing_city().
	 *
	 * @param mixed $context Argument.
	 * @return string
	 */
	public function get_billing_city( $context = 'view' ) {
		unset( $context );
		return (string) ( $this->props['billing']['city'] ?? '' );
	}

	/**
	 * Double of get_billing_postcode().
	 *
	 * @param mixed $context Argument.
	 * @return string
	 */
	public function get_billing_postcode( $context = 'view' ) {
		unset( $context );
		return (string) ( $this->props['billing']['postcode'] ?? '' );
	}

	/**
	 * Double of get_billing_address_1().
	 *
	 * @param mixed $context Argument.
	 * @return string
	 */
	public function get_billing_address_1( $context = 'view' ) {
		unset( $context );
		return (string) ( $this->props['billing']['address_1'] ?? '' );
	}

	/**
	 * Double of get_billing_address_2().
	 *
	 * @param mixed $context Argument.
	 * @return string
	 */
	public function get_billing_address_2( $context = 'view' ) {
		unset( $context );
		return (string) ( $this->props['billing']['address_2'] ?? '' );
	}

	/**
	 * Double of get_billing_phone().
	 *
	 * @param mixed $context Argument.
	 * @return string
	 */
	public function get_billing_phone( $context = 'view' ) {
		unset( $context );
		return (string) ( $this->props['billing']['phone'] ?? '' );
	}
}
