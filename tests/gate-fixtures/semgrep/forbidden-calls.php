<?php
/**
 * Gate fixture (Semgrep DEXTORA rules): unserialize, eval, $_REQUEST, wp_remote_get. Must FAIL.
 *
 * @package Dextora\GateFixtures
 */

/**
 * Runs forbidden calls.
 *
 * @param string $payload Data from a provider.
 */
function dextora_fixture_forbidden( string $payload ): void {
	$data = unserialize( $payload );
	eval( '$x = 1;' );
	$id = $_REQUEST['id'];
	wp_remote_get( 'https://example.com/?id=' . $id );
}
