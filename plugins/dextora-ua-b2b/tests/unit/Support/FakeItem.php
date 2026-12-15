<?php
/**
 * Line item double.
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Tests\Unit\Support;

/**
 * Line item double.
 */
class FakeItem extends \WC_Order_Item_Product {

	/**
	 * Values: name, qty, total, tax, product.
	 *
	 * @var array<string, mixed>
	 */
	public array $values;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $values Values.
	 */
	public function __construct( array $values ) {
		$this->values = $values;
	}

	/**
	 * Name.
	 *
	 * @param string $context Context.
	 * @return string
	 */
	public function get_name( $context = 'view' ) {
		unset( $context );
		return (string) $this->values['name'];
	}

	/**
	 * Quantity.
	 *
	 * @param string $context Context.
	 * @return int
	 */
	public function get_quantity( $context = 'view' ) {
		unset( $context );
		return (int) $this->values['qty'];
	}

	/**
	 * Total.
	 *
	 * @param string $context Context.
	 * @return string
	 */
	public function get_total( $context = 'view' ) {
		unset( $context );
		return (string) $this->values['total'];
	}

	/**
	 * Tax.
	 *
	 * @param string $context Context.
	 * @return string
	 */
	public function get_total_tax( $context = 'view' ) {
		unset( $context );
		return (string) ( $this->values['tax'] ?? '0' );
	}

	/**
	 * Product.
	 *
	 * @return \WC_Product|false
	 */
	public function get_product() {
		$product = $this->values['product'] ?? false;
		return $product instanceof \WC_Product ? $product : false;
	}
}
