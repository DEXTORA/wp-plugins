<?php
/**
 * Runs Strauss (packages/build/strauss) for one plugin: prefixes its runtime
 * dependencies into <plugin>/vendor-prefixed/ (QUALITY.md §2, [S29]).
 *
 * Strauss reads the composer.json of the current directory, and its own binary
 * would load the plugin's vendor/autoload.php first. This wrapper loads the
 * Strauss tools autoloader, then changes into the plugin folder.
 *
 * Usage: php bin/strauss.php plugins/<slug>
 * Needs: PHP >= 8.0, composer install --working-dir=packages/build/strauss,
 *        composer install --working-dir=plugins/<slug>.
 *
 * @package Dextora
 */

declare( strict_types = 1 );

$dextora_root   = dirname( __DIR__ );
$dextora_plugin = $argv[1] ?? '';
$dextora_tools  = $dextora_root . '/packages/build/strauss/vendor';

if ( '' === $dextora_plugin || ! is_file( $dextora_root . '/' . $dextora_plugin . '/composer.json' ) ) {
	fwrite( STDERR, "Usage: php bin/strauss.php plugins/<slug>\n" );
	exit( 2 );
}

if ( ! is_file( $dextora_tools . '/autoload.php' ) ) {
	fwrite( STDERR, "Run: composer install --working-dir=packages/build/strauss\n" );
	exit( 2 );
}

require $dextora_tools . '/autoload.php';

chdir( $dextora_root . '/' . $dextora_plugin );
$_SERVER['argv'] = array( 'strauss' );
$argv            = $_SERVER['argv'];

require $dextora_tools . '/brianhenryie/strauss/bin/strauss';
