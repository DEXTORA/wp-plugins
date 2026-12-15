<?php
/**
 * Bootstrap of the integration tests: WordPress test library + WooCommerce + the core plugin.
 *
 * Runs inside the wp-env "tests-cli" container, where WP_TESTS_DIR points to the test library.
 *
 * @package Dextora
 */

declare( strict_types = 1 );

require_once dirname( __DIR__ ) . '/vendor/autoload.php';

$dextora_tests_dir = getenv( 'WP_TESTS_DIR' );
if ( false === $dextora_tests_dir || '' === $dextora_tests_dir ) {
	$dextora_tests_dir = '/wordpress-phpunit';
}

if ( ! is_readable( $dextora_tests_dir . '/includes/functions.php' ) ) {
	fwrite( STDERR, "WordPress test library not found. Run the tests in wp-env (docs/handbook/CI.md).\n" );
	exit( 1 );
}

if ( ! defined( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH' ) ) {
	define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', dirname( __DIR__ ) . '/vendor/yoast/phpunit-polyfills' );
}

require_once $dextora_tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function (): void {
		$plugins = WP_CONTENT_DIR . '/plugins';
		// wp-env names a zip plugin folder after the zip file ("woocommerce.latest-stable"), so look for any WooCommerce folder.
		$woocommerce = glob( $plugins . '/woocommerce*/woocommerce.php' );
		if ( is_array( $woocommerce ) && array() !== $woocommerce && is_readable( $woocommerce[0] ) ) {
			require_once $woocommerce[0];
		}
		// Modules load before the core, as in WordPress (MODULE-API.md §3).
		if ( is_readable( $plugins . '/dextora-ua-b2b/dextora-ua-b2b.php' ) ) {
			require_once $plugins . '/dextora-ua-b2b/dextora-ua-b2b.php';
		}
		if ( is_readable( $plugins . '/dextora-wayforpay/dextora-wayforpay.php' ) ) {
			require_once $plugins . '/dextora-wayforpay/dextora-wayforpay.php';
		}
		require_once $plugins . '/dextora/dextora.php';
	}
);

require_once $dextora_tests_dir . '/includes/bootstrap.php';

// WooCommerce tables and roles (customer, shop_manager) for the role tests.
if ( class_exists( 'WC_Install' ) ) {
	WC_Install::install();
	$GLOBALS['wp_roles'] = null;
	wp_roles();
}

// The activation hook does not run in the test install: create the log table and the onboarding state.
\Dextora\Core\Lifecycle\Activator::activate( false );
