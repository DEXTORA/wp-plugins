<?php
/**
 * Gate fixture (Psalm taint, TaintedHtml): request data printed into HTML. Must FAIL.
 *
 * sanitize_text_field() does not escape quotes, so the attribute is still injectable.
 *
 * @package Dextora\GateFixtures
 */

declare( strict_types = 1 );

/**
 * Prints the search term into an attribute.
 */
function dextora_fixture_search_field(): void {
	$term = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['s'] ) ) : '';
	echo '<input value="' . $term . '">';
}
