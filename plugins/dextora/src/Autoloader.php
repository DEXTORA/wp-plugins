<?php
/**
 * PSR-4 autoloader for the core plugin classes.
 *
 * The release build may replace it with a Composer classmap (QUALITY.md §2).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Maps one namespace prefix to one base directory.
 */
final class Autoloader {

	/**
	 * Namespace prefix with a trailing backslash, for example "Dextora\Core\".
	 *
	 * @var string
	 */
	private string $prefix;

	/**
	 * Base directory without a trailing slash.
	 *
	 * @var string
	 */
	private string $base_dir;

	/**
	 * Constructor.
	 *
	 * @param string $prefix   Namespace prefix.
	 * @param string $base_dir Directory that holds the classes of the prefix.
	 */
	public function __construct( string $prefix, string $base_dir ) {
		$this->prefix   = trim( $prefix, '\\' ) . '\\';
		$this->base_dir = rtrim( $base_dir, '/\\' );
	}

	/**
	 * Adds the loader to the SPL autoload stack.
	 */
	public function register(): bool {
		return spl_autoload_register( array( $this, 'load' ) );
	}

	/**
	 * Loads the file of a class when the class belongs to the prefix.
	 *
	 * @param string $class_name Fully qualified class name.
	 */
	public function load( string $class_name ): void {
		$path = $this->path_for( $class_name );

		if ( null !== $path && is_readable( $path ) ) {
			require_once $path;
		}
	}

	/**
	 * Returns the file path for a class, or null when the class is not in the prefix.
	 *
	 * @param string $class_name Fully qualified class name.
	 */
	public function path_for( string $class_name ): ?string {
		$class_name = ltrim( $class_name, '\\' );

		if ( 0 !== strpos( $class_name, $this->prefix ) ) {
			return null;
		}

		// substr() can return false on PHP 7.4; an empty name fails the identifier check below.
		$relative = (string) substr( $class_name, strlen( $this->prefix ) );

		// Allow only valid PHP identifiers, so a class name never walks out of the base directory.
		if ( 1 !== preg_match( '/^[A-Za-z_][A-Za-z0-9_]*(\\\\[A-Za-z_][A-Za-z0-9_]*)*$/', $relative ) ) {
			return null;
		}

		return $this->base_dir . '/' . str_replace( '\\', '/', $relative ) . '.php';
	}
}
