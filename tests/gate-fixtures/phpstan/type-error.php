<?php
/**
 * Gate fixture (PHPStan level 8): a nullable value passed where a string is required. Must FAIL.
 *
 * @package Dextora\GateFixtures
 */

declare( strict_types = 1 );

/**
 * Returns a name or null.
 */
function dextora_fixture_find_name( int $id ): ?string {
	return 1 === $id ? 'one' : null;
}

/**
 * Upper-cases a name.
 */
function dextora_fixture_upper( string $name ): string {
	return strtoupper( $name );
}

/**
 * Passes ?string to a string parameter.
 */
function dextora_fixture_main(): string {
	return dextora_fixture_upper( dextora_fixture_find_name( 2 ) );
}
