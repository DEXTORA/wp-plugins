<?php
/**
 * Gate fixture (PHPCompatibilityWP, testVersion 7.4-): a function removed in PHP 8.0. Must FAIL.
 *
 * @package Dextora\GateFixtures
 */

/**
 * Reads the first pair of an array with each().
 *
 * @param array<string, string> $items Items.
 */
function dextora_fixture_first_pair( array $items ): array {
	return (array) each( $items );
}
