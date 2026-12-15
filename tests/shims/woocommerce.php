<?php
/**
 * Loads the runtime doubles of WooCommerce classes for unit tests (only when WooCommerce is not loaded).
 *
 * @package Dextora
 */

declare( strict_types = 1 );

foreach ( array( 'WC_Data', 'WC_Abstract_Order', 'WC_Order', 'WC_Order_Item', 'WC_Order_Item_Product', 'WC_Order_Item_Fee', 'WC_Order_Item_Shipping', 'WC_Product' ) as $dextora_class ) {
	if ( ! class_exists( $dextora_class, false ) ) {
		require_once __DIR__ . '/woocommerce/' . $dextora_class . '.php';
	}
}

if ( ! class_exists( 'Automattic\\WooCommerce\\StoreApi\\Exceptions\\RouteException', false ) ) {
	require_once __DIR__ . '/woocommerce/RouteException.php';
}

if ( ! class_exists( 'WP_Filesystem_Direct', false ) ) {
	require_once __DIR__ . '/WP_Filesystem_Direct.php';
}
