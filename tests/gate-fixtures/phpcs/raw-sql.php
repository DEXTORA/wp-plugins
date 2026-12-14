<?php
/**
 * Gate fixture (PHPCS WordPress.DB.PreparedSQL): a query built from a variable without prepare(). Must FAIL.
 *
 * @package Dextora\GateFixtures
 */

/**
 * Deletes log rows of a module without $wpdb->prepare().
 *
 * @param string $module Module id.
 */
function dextora_fixture_delete_rows( string $module ): void {
	global $wpdb;
	$wpdb->query( "DELETE FROM {$wpdb->prefix}dextora_log WHERE module = '" . $module . "'" );
}
