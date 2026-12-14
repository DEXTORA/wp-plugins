<?php
/**
 * Removes the data of the core plugin (ARCHITECTURE.md §13).
 *
 * The log table and the module data come with phase 1; the log table is dropped
 * only when the "Delete data on uninstall" setting is on.
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'dextora_modules' );
