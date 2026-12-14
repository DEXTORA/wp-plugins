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
