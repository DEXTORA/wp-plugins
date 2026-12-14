<?php
/**
 * Public API functions of the core (QUALITY.md §2: the only global functions).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

/**
 * Returns the core plugin instance (the service container).
 *
 * @throws LogicException When the core main file did not run.
 */
function dextora(): Dextora\Core\Plugin {
	return Dextora\Core\Plugin::instance();
}

/**
 * Registers a module manifest. Call it on the "dextora_register_modules" hook only.
 *
 * @param array<string, mixed> $manifest Module manifest (MODULE-API.md §4).
 * @return bool True when the core accepted the manifest.
 */
function dextora_register_module( array $manifest ): bool {
	return dextora()->modules()->register( $manifest );
}
