<?php
/**
 * PHPUnit bootstrap for unit tests of all plugins.
 *
 * @package Dextora
 */

declare( strict_types = 1 );

require_once dirname( __DIR__ ) . '/vendor/autoload.php';

// Plugin files stop without ABSPATH (direct access guard).
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', sys_get_temp_dir() . '/dextora-unit-wp/' );
}

// WordPress time constants that the plugin code uses.
foreach ( array(
	'MINUTE_IN_SECONDS' => 60,
	'HOUR_IN_SECONDS'   => 3600,
	'DAY_IN_SECONDS'    => 86400,
	'WEEK_IN_SECONDS'   => 604800,
	'ARRAY_A'           => 'ARRAY_A',
) as $dextora_name => $dextora_value ) {
	if ( ! defined( $dextora_name ) ) {
		define( $dextora_name, $dextora_value );
	}
}

// Test doubles of WordPress classes (no WordPress in unit tests).
require_once __DIR__ . '/shims/WP_Error.php';
require_once __DIR__ . '/shims/WP_REST_Request.php';
require_once __DIR__ . '/shims/WP_REST_Response.php';
require_once __DIR__ . '/shims/wpdb.php';

// The core reads the global $wpdb (Plugin::wpdb()). Unit tests replace it with Mockery doubles when needed.
$GLOBALS['wpdb'] = new wpdb();
