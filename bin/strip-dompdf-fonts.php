<?php
/**
 * Post-processing of dompdf in a plugin's vendor-prefixed/ folder, after Strauss:
 *
 * 1. Removes the fonts that the B2B invoice does not use (spec ua-b2b §7.6:
 *    "Strip unused fonts in the build").
 * 2. Fixes the dynamic class names of php-font-lib that Strauss cannot rewrite:
 *    TrueType\File::getFontType() reads the second part of its own class name, and
 *    parseTableEntries() builds "FontLib\<type>\TableDirectoryEntry" from a string.
 *    With the namespace prefix both must use the prefixed names.
 *
 * Keeps DejaVu Sans (normal and bold) and the 14 core PDF font metrics (AFM).
 * The italic styles of "DejaVu Sans" point to the upright files, so a stray
 * italic style never loads a missing file. "DejaVu Sans Mono" and "DejaVu Serif"
 * are removed from the font list.
 *
 * Usage: php bin/strip-dompdf-fonts.php plugins/<slug>
 * Run it after bin/strauss.php. The result is deterministic.
 *
 * @package Dextora
 */

declare( strict_types = 1 );

$dextora_root   = dirname( __DIR__ );
$dextora_plugin = $argv[1] ?? '';
$dextora_fonts  = $dextora_root . '/' . $dextora_plugin . '/vendor-prefixed/dompdf/dompdf/lib/fonts';

if ( '' === $dextora_plugin || ! is_dir( $dextora_fonts ) ) {
	fwrite( STDERR, "Usage: php bin/strip-dompdf-fonts.php plugins/<slug> (after bin/strauss.php)\n" );
	exit( 2 );
}

$dextora_keep = array( 'DejaVuSans.ttf', 'DejaVuSans.ufm', 'DejaVuSans-Bold.ttf', 'DejaVuSans-Bold.ufm', 'installed-fonts.dist.json' );

foreach ( scandir( $dextora_fonts ) as $dextora_file ) {
	if ( '.' === $dextora_file || '..' === $dextora_file ) {
		continue;
	}
	$dextora_is_afm = '.afm' === substr( $dextora_file, -4 );
	if ( ! $dextora_is_afm && ! in_array( $dextora_file, $dextora_keep, true ) ) {
		unlink( $dextora_fonts . '/' . $dextora_file );
	}
}

$dextora_list_file = $dextora_fonts . '/installed-fonts.dist.json';
$dextora_list      = json_decode( (string) file_get_contents( $dextora_list_file ), true, 8, JSON_THROW_ON_ERROR );

unset( $dextora_list['dejavu sans mono'], $dextora_list['dejavu serif'] );
$dextora_list['dejavu sans'] = array(
	'bold'        => 'DejaVuSans-Bold',
	'bold_italic' => 'DejaVuSans-Bold',
	'italic'      => 'DejaVuSans',
	'normal'      => 'DejaVuSans',
);

file_put_contents( $dextora_list_file, json_encode( $dextora_list, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) . "\n" );

// php-font-lib: dynamic class names under the Strauss prefix.
$dextora_composer = json_decode( (string) file_get_contents( $dextora_root . '/' . $dextora_plugin . '/composer.json' ), true, 16, JSON_THROW_ON_ERROR );
$dextora_prefix   = (string) ( $dextora_composer['extra']['strauss']['namespace_prefix'] ?? '' );
$dextora_ttf      = $dextora_root . '/' . $dextora_plugin . '/vendor-prefixed/dompdf/php-font-lib/src/FontLib/TrueType/File.php';
if ( '' !== $dextora_prefix && is_file( $dextora_ttf ) ) {
	$dextora_code  = (string) file_get_contents( $dextora_ttf );
	$dextora_fixed = str_replace(
		array( 'return $class_parts[1];', '$class = "FontLib\\\\$type\\\\TableDirectoryEntry";' ),
		array( 'return $class_parts[ count( $class_parts ) - 2 ];', '$class = "' . str_replace( '\\', '\\\\', $dextora_prefix ) . 'FontLib\\\\$type\\\\TableDirectoryEntry";' ),
		$dextora_code
	);
	if ( $dextora_fixed === $dextora_code ) {
		fwrite( STDERR, "strip-dompdf-fonts: php-font-lib patch did not apply (already applied or upstream changed).\n" );
	}
	file_put_contents( $dextora_ttf, $dextora_fixed );
}

// Command line tools of a dependency never run in the plugin.
$dextora_bin = $dextora_root . '/' . $dextora_plugin . '/vendor-prefixed/masterminds/html5/bin';
if ( is_dir( $dextora_bin ) ) {
	foreach ( scandir( $dextora_bin ) as $dextora_file ) {
		if ( is_file( $dextora_bin . '/' . $dextora_file ) ) {
			unlink( $dextora_bin . '/' . $dextora_file );
		}
	}
	rmdir( $dextora_bin );
}

echo "strip-dompdf-fonts: done.\n";
