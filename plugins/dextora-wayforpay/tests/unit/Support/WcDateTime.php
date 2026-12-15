<?php
/**
 * Runtime double of WC_DateTime for unit tests (only when WooCommerce is not loaded).
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

if ( ! class_exists( 'WC_DateTime', false ) ) {
	/**
	 * Runtime double of WC_DateTime.
	 */
	class WC_DateTime extends DateTime {
	}
}
