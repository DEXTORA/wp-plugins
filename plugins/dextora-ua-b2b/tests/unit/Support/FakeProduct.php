<?php
/**
 * Product double.
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Tests\Unit\Support;

/**
 * Product double with attributes.
 */
class FakeProduct extends \WC_Product {

	/**
	 * Attributes.
	 *
	 * @var array<string, string>
	 */
	public array $attrs = array();

	/**
	 * No parent constructor.
	 */
	public function __construct() {
	}

	/**
	 * Attribute value.
	 *
	 * @param string $attribute Name.
	 * @return string
	 */
	public function get_attribute( $attribute ) {
		return $this->attrs[ $attribute ] ?? '';
	}
}
