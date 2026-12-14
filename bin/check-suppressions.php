<?php
/**
 * Suppression check (SECURITY.md §1).
 *
 * - Every entry in .security/suppressions.yml is complete, approved by the owner
 *   and not expired (max 6 months).
 * - Every inline ignore in the code (phpcs:ignore, phpcs:disable, @psalm-suppress,
 *   @phpstan-ignore, nosemgrep, gitleaks:allow, eslint-disable) carries a valid
 *   suppression id whose location names the same file.
 *
 * Usage: php bin/check-suppressions.php [--file=<suppressions.yml>] [--today=YYYY-MM-DD] [<path>...]
 * Exit code: 0 = pass, 1 = fail, 2 = usage or read error.
 *
 * @package Dextora
 */

declare( strict_types = 1 );

require dirname( __DIR__ ) . '/vendor/autoload.php';

use Symfony\Component\Yaml\Yaml;

const DEXTORA_SUP_ID_PATTERN = '/\bSUP-\d{4}\b/';
const DEXTORA_SUP_MAX_DAYS   = 184;
const DEXTORA_SUP_FIELDS     = array( 'id', 'gate', 'tool', 'rule', 'location', 'reason', 'approved_by', 'approved_on', 'expires_on' );
const DEXTORA_SUP_EXTENSIONS = array( 'php', 'phpstub', 'js', 'mjs', 'cjs', 'jsx', 'ts', 'tsx', 'css', 'scss', 'yml', 'yaml', 'sh', 'neon', 'xml', 'toml' );
const DEXTORA_SUP_SKIP_DIRS  = array( 'vendor', 'vendor-prefixed', 'node_modules', 'build', '.git', 'gate-fixtures' );

/**
 * Builds the marker pattern from parts, so this file does not match itself.
 */
function dextora_sup_marker_pattern(): string {
	$markers = array(
		'phpcs' . ':ignore',
		'phpcs' . ':disable',
		'@psalm' . '-suppress',
		'@phpstan' . '-ignore',
		'no' . 'semgrep',
		'gitleaks' . ':allow',
		'eslint' . '-disable',
	);

	return '/(' . implode( '|', array_map( 'preg_quote', $markers ) ) . ')/';
}

/**
 * Parses a YYYY-MM-DD date.
 *
 * @param mixed $value Date string or a timestamp from the YAML parser.
 */
function dextora_sup_date( $value ): ?DateTimeImmutable {
	if ( is_int( $value ) ) {
		return ( new DateTimeImmutable( '@' . $value ) )->setTime( 0, 0 );
	}
	if ( ! is_string( $value ) || 1 !== preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
		return null;
	}
	$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $value, new DateTimeZone( 'UTC' ) );

	return false === $date ? null : $date;
}

/**
 * Lists the files to scan.
 *
 * @param string[] $paths Files or directories.
 * @return string[]
 */
function dextora_sup_files( array $paths ): array {
	$files = array();

	foreach ( $paths as $path ) {
		if ( is_file( $path ) ) {
			$files[] = $path;
			continue;
		}
		if ( ! is_dir( $path ) ) {
			continue;
		}
		$iterator = new RecursiveIteratorIterator(
			new RecursiveCallbackFilterIterator(
				new RecursiveDirectoryIterator( $path, FilesystemIterator::SKIP_DOTS ),
				static function ( SplFileInfo $item ): bool {
					return ! ( $item->isDir() && in_array( $item->getFilename(), DEXTORA_SUP_SKIP_DIRS, true ) );
				}
			)
		);
		foreach ( $iterator as $item ) {
			if ( $item instanceof SplFileInfo && in_array( strtolower( $item->getExtension() ), DEXTORA_SUP_EXTENSIONS, true ) ) {
				$files[] = $item->getPathname();
			}
		}
	}

	sort( $files );

	return $files;
}

$root    = dirname( __DIR__ );
$options = array(
	'file'  => $root . '/.security/suppressions.yml',
	'today' => gmdate( 'Y-m-d' ),
);
$paths   = array();

foreach ( array_slice( $argv, 1 ) as $arg ) {
	if ( 1 === preg_match( '/^--(file|today)=(.+)$/', $arg, $m ) ) {
		$options[ $m[1] ] = $m[2];
	} else {
		$paths[] = $arg;
	}
}

if ( array() === $paths ) {
	chdir( $root );
	$paths = array( 'plugins', 'packages', 'bin', 'tests', '.github' );
}

$today = dextora_sup_date( $options['today'] );
if ( null === $today ) {
	fwrite( STDERR, "Invalid --today value.\n" );
	exit( 2 );
}

if ( ! is_readable( $options['file'] ) ) {
	fwrite( STDERR, "Cannot read {$options['file']}.\n" );
	exit( 2 );
}

$errors  = array();
$entries = Yaml::parseFile( $options['file'] );
$entries = null === $entries ? array() : $entries;
$valid   = array();

if ( ! is_array( $entries ) || array_values( $entries ) !== $entries ) {
	fwrite( STDERR, "The suppressions file must hold a YAML list.\n" );
	exit( 2 );
}

foreach ( $entries as $index => $entry ) {
	$label = 'entry #' . ( $index + 1 );
	if ( ! is_array( $entry ) ) {
		$errors[] = "{$label}: not a map.";
		continue;
	}
	$missing = array_diff( DEXTORA_SUP_FIELDS, array_keys( $entry ) );
	if ( array() !== $missing ) {
		$errors[] = "{$label}: missing field(s) " . implode( ', ', $missing ) . '.';
		continue;
	}
	$id = (string) $entry['id'];
	if ( 1 !== preg_match( '/^SUP-\d{4}$/', $id ) ) {
		$errors[] = "{$label}: invalid id \"{$id}\".";
		continue;
	}
	if ( isset( $valid[ $id ] ) ) {
		$errors[] = "{$id}: duplicate id.";
		continue;
	}
	if ( 'owner' !== $entry['approved_by'] ) {
		$errors[] = "{$id}: approved_by must be \"owner\" (SECURITY.md §1).";
		continue;
	}
	$approved = dextora_sup_date( $entry['approved_on'] );
	$expires  = dextora_sup_date( $entry['expires_on'] );
	if ( null === $approved || null === $expires ) {
		$errors[] = "{$id}: approved_on and expires_on must be YYYY-MM-DD dates.";
		continue;
	}
	if ( $expires < $approved || $approved->diff( $expires )->days > DEXTORA_SUP_MAX_DAYS ) {
		$errors[] = "{$id}: expires_on must be at most 6 months after approved_on.";
		continue;
	}
	if ( $expires < $today ) {
		$errors[] = "{$id}: expired on {$expires->format( 'Y-m-d' )}; review it again.";
		continue;
	}
	$valid[ $id ] = explode( ':', (string) $entry['location'] )[0];
}

$pattern = dextora_sup_marker_pattern();
$self    = realpath( __FILE__ );
$count   = 0;

foreach ( dextora_sup_files( $paths ) as $file ) {
	if ( realpath( $file ) === $self ) {
		continue;
	}
	$lines = file( $file );
	if ( false === $lines ) {
		continue;
	}
	$relative = ltrim( str_replace( $root, '', (string) realpath( $file ) ), '/' );
	foreach ( $lines as $number => $line ) {
		if ( 1 !== preg_match( $pattern, $line, $marker ) ) {
			continue;
		}
		++$count;
		$where = $relative . ':' . ( $number + 1 );
		if ( 1 !== preg_match( DEXTORA_SUP_ID_PATTERN, $line, $sup ) ) {
			$errors[] = "{$where}: inline ignore \"{$marker[1]}\" without a suppression id (SECURITY.md §1).";
			continue;
		}
		if ( ! isset( $valid[ $sup[0] ] ) ) {
			$errors[] = "{$where}: {$sup[0]} is not a valid, unexpired entry of the suppressions file.";
			continue;
		}
		if ( $valid[ $sup[0] ] !== $relative ) {
			$errors[] = "{$where}: {$sup[0]} is for {$valid[ $sup[0] ]}, not for this file.";
		}
	}
}

if ( array() !== $errors ) {
	fwrite( STDERR, implode( "\n", $errors ) . "\n" );
	fwrite( STDERR, 'Suppression check failed: ' . count( $errors ) . " problem(s).\n" );
	exit( 1 );
}

echo 'Suppression check passed: ' . count( $valid ) . " suppression(s), {$count} inline ignore(s).\n";
exit( 0 );
