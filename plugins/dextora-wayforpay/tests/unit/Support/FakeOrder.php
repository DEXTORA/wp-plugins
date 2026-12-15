<?php
/**
 * In-memory order for unit tests (the WC_Order shim has no methods).
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Tests\Unit\Support;

/**
 * Models the WC_Order methods that the module calls. The parent is the WooCommerce class
 * (stubs for static analysis, an empty runtime double in unit tests).
 */
class FakeOrder extends \WC_Order {

	/**
	 * Order id.
	 *
	 * @var int
	 */
	public int $order_id = 101;

	/**
	 * Status without "wc-".
	 *
	 * @var string
	 */
	public string $status = 'pending';

	/**
	 * Total.
	 *
	 * @var float
	 */
	public float $total = 1547.36;

	/**
	 * Refunded total.
	 *
	 * @var string
	 */
	public string $refunded = '0';

	/**
	 * Currency.
	 *
	 * @var string
	 */
	public string $currency = 'UAH';

	/**
	 * Payment method.
	 *
	 * @var string
	 */
	public string $payment_method = 'dextora_wayforpay';

	/**
	 * Transaction id.
	 *
	 * @var string
	 */
	public string $transaction_id = '';

	/**
	 * Order key.
	 *
	 * @var string
	 */
	public string $key = 'wc_order_test';

	/**
	 * Creation time.
	 *
	 * @var int
	 */
	public int $created = 1415379863;

	/**
	 * Meta.
	 *
	 * @var array<string, mixed>
	 */
	public array $meta = array();

	/**
	 * Notes.
	 *
	 * @var array<int, string>
	 */
	public array $notes = array();

	/**
	 * Items.
	 *
	 * @var array<int, \WC_Order_Item>
	 */
	public array $lines = array();

	/**
	 * Save count.
	 *
	 * @var int
	 */
	public int $saves = 0;

	/**
	 * Count of payment_complete() calls.
	 *
	 * @var int
	 */
	public int $completes = 0;

	/**
	 * No parent constructor (no data store in unit tests).
	 */
	public function __construct() {
	}

	/**
	 * Double.
	 *
	 * @return int
	 */
	public function get_id() {
		return $this->order_id;
	}

	/**
	 * Double.
	 *
	 * @return string
	 */
	public function get_order_number() {
		return (string) $this->order_id;
	}

	/**
	 * Double.
	 *
	 * @param string $context Context.
	 * @return float
	 */
	public function get_total( $context = 'view' ) {
		unset( $context );
		return $this->total;
	}

	/**
	 * Double.
	 *
	 * @return string
	 */
	public function get_total_refunded() {
		return $this->refunded;
	}

	/**
	 * Double.
	 *
	 * @param string $context Context.
	 * @return string
	 */
	public function get_currency( $context = 'view' ) {
		unset( $context );
		return $this->currency;
	}

	/**
	 * Double.
	 *
	 * @param string $context Context.
	 * @return string
	 */
	public function get_payment_method( $context = 'view' ) {
		unset( $context );
		return $this->payment_method;
	}

	/**
	 * Double.
	 *
	 * @param string $context Context.
	 * @return string
	 */
	public function get_transaction_id( $context = 'view' ) {
		unset( $context );
		return $this->transaction_id;
	}

	/**
	 * Double.
	 *
	 * @param string $context Context.
	 * @return string
	 */
	public function get_order_key( $context = 'view' ) {
		unset( $context );
		return $this->key;
	}

	/**
	 * Double.
	 *
	 * @param string $context Context.
	 * @return \WC_DateTime|null
	 */
	public function get_date_created( $context = 'view' ) {
		unset( $context );
		return new \WC_DateTime( '@' . $this->created );
	}

	/**
	 * Double.
	 *
	 * @param string|array<int, string> $types Types.
	 * @return array<\WC_Order_Item>
	 */
	public function get_items( $types = 'line_item' ) {
		unset( $types );
		return $this->lines;
	}

	/**
	 * Double.
	 *
	 * @return string
	 */
	public function get_checkout_order_received_url() {
		return 'https://shop.example/checkout/order-received/' . $this->order_id . '/?key=' . $this->key;
	}

	/**
	 * Double.
	 *
	 * @return string
	 */
	public function get_edit_order_url() {
		return 'https://shop.example/wp-admin/post.php?post=' . $this->order_id . '&action=edit';
	}

	/**
	 * Double.
	 *
	 * @param string $context Context.
	 * @return string
	 */
	public function get_billing_first_name( $context = 'view' ) {
		unset( $context );
		return 'Ivan';
	}

	/**
	 * Double.
	 *
	 * @param string $context Context.
	 * @return string
	 */
	public function get_billing_last_name( $context = 'view' ) {
		unset( $context );
		return 'Test;<b>';
	}

	/**
	 * Double.
	 *
	 * @param string $context Context.
	 * @return string
	 */
	public function get_billing_email( $context = 'view' ) {
		unset( $context );
		return 'buyer@example.com';
	}

	/**
	 * Double.
	 *
	 * @param string $context Context.
	 * @return string
	 */
	public function get_billing_phone( $context = 'view' ) {
		unset( $context );
		return '+38 (050) 123-45-67';
	}

	/**
	 * Double.
	 *
	 * @param string $key     Key.
	 * @param bool   $single  Single.
	 * @param string $context Context.
	 * @return mixed
	 */
	public function get_meta( $key = '', $single = true, $context = 'view' ) {
		unset( $single, $context );
		return $this->meta[ $key ] ?? '';
	}

	/**
	 * Double.
	 *
	 * @param string       $key     Key.
	 * @param array<mixed>|string $value Value.
	 * @param int          $meta_id Meta id.
	 * @return void
	 */
	public function update_meta_data( $key, $value, $meta_id = 0 ) {
		unset( $meta_id );
		$this->meta[ $key ] = $value;
	}

	/**
	 * Double.
	 *
	 * @param string $key Key.
	 * @return void
	 */
	public function delete_meta_data( $key ) {
		unset( $this->meta[ $key ] );
	}

	/**
	 * Double.
	 *
	 * @param string            $note             Note.
	 * @param int               $is_customer_note Customer note.
	 * @param bool              $added_by_user    Added by user.
	 * @param array<int, mixed> $meta_data        Meta.
	 * @return int
	 */
	public function add_order_note( $note, $is_customer_note = 0, $added_by_user = false, $meta_data = array() ) {
		unset( $is_customer_note, $added_by_user, $meta_data );
		$this->notes[] = $note;
		return count( $this->notes );
	}

	/**
	 * Double.
	 *
	 * @return int
	 */
	public function save() {
		++$this->saves;
		return $this->order_id;
	}

	/**
	 * Double.
	 *
	 * @param string|array<int, string> $status Status.
	 * @return bool
	 */
	public function has_status( $status ) {
		return in_array( $this->status, (array) $status, true );
	}

	/**
	 * Double.
	 *
	 * @return bool
	 */
	public function is_paid() {
		return in_array( $this->status, array( 'processing', 'completed' ), true );
	}

	/**
	 * Double.
	 *
	 * @param string $new_status Status.
	 * @param string $note       Note.
	 * @param bool   $manual     Manual.
	 * @return bool
	 */
	public function update_status( $new_status, $note = '', $manual = false ) {
		unset( $manual );
		$this->status = $new_status;
		if ( '' !== $note ) {
			$this->notes[] = $note;
		}
		return true;
	}

	/**
	 * Double.
	 *
	 * @param string $transaction_id Transaction id.
	 * @return bool
	 */
	public function payment_complete( $transaction_id = '' ) {
		++$this->completes;
		$this->transaction_id = $transaction_id;
		$this->status         = 'processing';
		return true;
	}
}
