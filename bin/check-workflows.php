<?php
/**
 * Workflow lint (SECURITY.md G1 "Workflow lint" and G3 "Actions pinning", "Token permissions").
 *
 * Rules for every GitHub Actions workflow file:
 * 1. Every "uses:" is pinned to a full 40-character commit SHA with a "# vX.Y.Z" comment;
 *    a docker:// image is pinned by "@sha256:" digest; local "./" actions are allowed.
 * 2. Top-level "permissions:" is exactly "contents: read".
 * 3. Every job sets its own "permissions:".
 * 4. Every job that runs steps sets "timeout-minutes:".
 * 5. The workflow has a top-level "concurrency:" group.
 * 6. No "pull_request_target" trigger.
 * 7. No "${{ github.event.* }}" expression inside a "run:" script (pass it through env).
 *
 * Usage: php bin/check-workflows.php [<workflow file or directory>...]
 * Exit code: 0 = pass, 1 = fail.
 *
 * @package Dextora
 */

declare( strict_types = 1 );

require dirname( __DIR__ ) . '/vendor/autoload.php';

use Symfony\Component\Yaml\Yaml;

$root  = dirname( __DIR__ );
$paths = array_slice( $argv, 1 );
if ( array() === $paths ) {
	$paths = array( $root . '/.github/workflows' );
}

$files = array();
foreach ( $paths as $path ) {
	if ( is_dir( $path ) ) {
		$found = glob( rtrim( $path, '/' ) . '/*.{yml,yaml}', GLOB_BRACE );
		$files = array_merge( $files, false === $found ? array() : $found );
	} elseif ( is_file( $path ) ) {
		$files[] = $path;
	}
}

if ( array() === $files ) {
	fwrite( STDERR, "No workflow files found.\n" );
	exit( 1 );
}

$errors = array();

foreach ( $files as $file ) {
	$name = basename( $file );
	$text = (string) file_get_contents( $file );

	// Rule 1 works on the raw text, so the "# vX.Y.Z" comment is visible.
	foreach ( explode( "\n", $text ) as $number => $line ) {
		if ( 1 !== preg_match( '/^\s*(?:-\s*)?uses:\s*([^\s#]+)\s*(#.*)?$/', $line, $m ) ) {
			continue;
		}
		$ref   = trim( $m[1], '\'"' );
		$where = $name . ':' . ( $number + 1 );
		if ( 0 === strpos( $ref, './' ) ) {
			continue;
		}
		if ( 0 === strpos( $ref, 'docker://' ) ) {
			if ( 1 !== preg_match( '/@sha256:[0-9a-f]{64}$/', $ref ) ) {
				$errors[] = "{$where}: docker image \"{$ref}\" is not pinned by @sha256 digest.";
			}
			continue;
		}
		if ( 1 !== preg_match( '/^[\w.-]+\/[\w.\/-]+@[0-9a-f]{40}$/', $ref ) ) {
			$errors[] = "{$where}: \"{$ref}\" is not pinned to a full commit SHA.";
			continue;
		}
		if ( ! isset( $m[2] ) || 1 !== preg_match( '/^#\s*v?\d+(\.\d+)*/', $m[2] ) ) {
			$errors[] = "{$where}: pinned action without a \"# vX.Y.Z\" version comment.";
		}
	}

	try {
		$workflow = Yaml::parse( $text );
	} catch ( Throwable $e ) {
		$errors[] = "{$name}: YAML error: " . $e->getMessage();
		continue;
	}
	if ( ! is_array( $workflow ) ) {
		$errors[] = "{$name}: not a workflow.";
		continue;
	}

	// The YAML 1.1 parser may read the "on" key as boolean true.
	$on = $workflow['on'] ?? ( $workflow[1] ?? null );
	if ( ( is_array( $on ) && array_key_exists( 'pull_request_target', $on ) ) || 'pull_request_target' === $on ) {
		$errors[] = "{$name}: \"pull_request_target\" is not allowed.";
	}

	if ( ( $workflow['permissions'] ?? null ) !== array( 'contents' => 'read' ) ) {
		$errors[] = "{$name}: top-level permissions must be exactly \"contents: read\".";
	}

	if ( ! isset( $workflow['concurrency'] ) ) {
		$errors[] = "{$name}: no top-level concurrency group.";
	}

	$jobs = $workflow['jobs'] ?? array();
	if ( ! is_array( $jobs ) || array() === $jobs ) {
		$errors[] = "{$name}: no jobs.";
		continue;
	}

	foreach ( $jobs as $job_id => $job ) {
		if ( ! is_array( $job ) ) {
			continue;
		}
		if ( ! array_key_exists( 'permissions', $job ) ) {
			$errors[] = "{$name}: job \"{$job_id}\" has no permissions block.";
		}
		if ( isset( $job['steps'] ) && ! isset( $job['timeout-minutes'] ) ) {
			$errors[] = "{$name}: job \"{$job_id}\" has no timeout-minutes.";
		}
		foreach ( (array) ( $job['steps'] ?? array() ) as $index => $step ) {
			if ( is_array( $step ) && isset( $step['run'] ) && 1 === preg_match( '/\$\{\{\s*github\.event\./', (string) $step['run'] ) ) {
				$errors[] = "{$name}: job \"{$job_id}\" step #" . ( $index + 1 ) . ' uses ${{ github.event.* }} inside run; pass it through env.';
			}
		}
	}
}

if ( array() !== $errors ) {
	fwrite( STDERR, implode( "\n", $errors ) . "\n" );
	fwrite( STDERR, 'Workflow check failed: ' . count( $errors ) . " problem(s).\n" );
	exit( 1 );
}

echo 'Workflow check passed: ' . count( $files ) . " file(s).\n";
exit( 0 );
