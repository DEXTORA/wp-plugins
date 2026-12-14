<?php
/**
 * Removes the data of the core plugin (ARCHITECTURE.md §13, SR-CORE-33).
 *
 * Options, transients and scheduled jobs of the core are always removed, on every site of a
 * network. The log table is dropped only when "Delete data on uninstall" is on. Module data
 * (dextora_<module id>_*) is never touched here: each module has its own uninstall.php.
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/src/Autoloader.php';

( new Dextora\Core\Autoloader( 'Dextora\\Core\\', __DIR__ . '/src' ) )->register();

/**
 * Reads the slugs of the bundled catalog (for the lock options of catalog actions).
 *
 * @return array<int, string>
 */
function dextora_uninstall_catalog_slugs(): array {
	$file = __DIR__ . '/catalog/modules.json';
	$data = is_readable( $file ) ? wp_json_file_decode( $file, array( 'associative' => true ) ) : null;
	$out  = array( 'dextora' );

	if ( is_array( $data ) && isset( $data['modules'] ) && is_array( $data['modules'] ) ) {
		foreach ( $data['modules'] as $module ) {
			if ( is_array( $module ) && isset( $module['slug'] ) && is_string( $module['slug'] ) ) {
				$out[] = $module['slug'];
			}
		}
	}

	return $out;
}

Dextora\Core\Lifecycle\Uninstaller::run( $GLOBALS['wpdb'], dextora_uninstall_catalog_slugs() );
