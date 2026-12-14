<?php
/**
 * Gate fixture (Psalm taint, TaintedSql): request data in a wpdb query. Must FAIL.
 *
 * @package Dextora\GateFixtures
 */

declare( strict_types = 1 );

/**
 * Reads rows by a module id from the request.
 *
 * @return array<int, object>|null
 */
function dextora_fixture_rows(): ?array {
	global $wpdb;
	$module = isset( $_GET['module'] ) ? wp_unslash( (string) $_GET['module'] ) : '';
	return $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}dextora_log WHERE module = '{$module}'" );
}
