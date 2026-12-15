<?php
/**
 * Order item doubles for unit tests.
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Tests\Unit\Support;

/**
 * Shipping line.
 */
class FakeShippingItem extends \WC_Order_Item_Shipping {

	/**
	 * Value.
	 *
	 * @var string
	 */
	public string $total;

	/**
	 * Constructor.
	 *
	 * @param string $total Total.
	 */
	public function __construct( string $total ) {
		$this->total = $total;
	}

	/**
	 * Double.
	 *
	 * @param string $context Context.
	 * @return string
	 */
	public function get_name( $context = 'view' ) {
		unset( $context );
		return 'Nova Poshta';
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
		return '0';
	}
}
