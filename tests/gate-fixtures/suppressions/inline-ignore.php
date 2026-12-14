<?php
/**
 * Gate fixture (suppression check): an inline ignore without a suppression id. Must FAIL.
 *
 * @package Dextora\GateFixtures
 */

/**
 * Prints a value and hides the PHPCS error.
 *
 * @param string $value Value.
 */
function dextora_fixture_hidden( string $value ): void {
	echo $value; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
