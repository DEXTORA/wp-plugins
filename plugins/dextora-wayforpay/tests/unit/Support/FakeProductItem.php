<?php
/**
 * Order item doubles for unit tests.
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Tests\Unit\Support;

/**
 * Product line.
 */
class FakeProductItem extends \WC_Order_Item_Product {

	/**
	 * Value.
	 *
	 * @var string
	 */
	public string $name;

	/**
	 * Value.
	 *
	 * @var string
	 */
	public string $total;

	/**
	 * Value.
	 *
	 * @var string
	 */
	public string $tax;

	/**
	 * Value.
	 *
	 * @var int
	 */
	public int $qty;

	/**
	 * Constructor.
	 *
	 * @param string $name  Name.
	 * @param string $total Line total.
	 * @param int    $qty   Quantity.
	 * @param string $tax   Line tax.
	 */
	public function __construct( string $name, string $total, int $qty, string $tax = '0' ) {
		$this->name  = $name;
		$this->total = $total;
		$this->qty   = $qty;
		$this->tax   = $tax;
	}

	/**
	 * Double.
	 *
	 * @param string $context Context.
	 * @return string
	 */
	public function get_name( $context = 'view' ) {
		unset( $context );
		return $this->name;
	}

	/**
	 * Double.
	 *
	 * @param string $context Context.
	 * @return string
	 */
	public function get_total( $context = 'view' ) {
		unset( $context );
		return $this->total;
	}

	/**
	 * Double.
	 *
	 * @param string $context Context.
	 * @return string
	 */
	public function get_total_tax( $context = 'view' ) {
		unset( $context );
		return $this->tax;
	}

	/**
	 * Double.
	 *
	 * @param string $context Context.
	 * @return int
	 */
	public function get_quantity( $context = 'view' ) {
		unset( $context );
		return $this->qty;
	}
}
