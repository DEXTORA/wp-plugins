<?php
/**
 * Gate fixture (PHPCS WordPress.Security.EscapeOutput): unescaped output. Must FAIL.
 *
 * @package Dextora\GateFixtures
 */

/**
 * Prints a title without escaping.
 *
 * @param string $title Title.
 */
function dextora_fixture_print_title( string $title ): void {
	echo '<h1>' . $title . '</h1>';
}
