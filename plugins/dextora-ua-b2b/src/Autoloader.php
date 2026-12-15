<?php
/**
 * PSR-4 autoloader of the module. The module loads before the core (MODULE-API.md §3),
 * so it cannot use the core autoloader.
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B;

defined( 'ABSPATH' ) || exit;

/**
 * Maps the namespace prefix to the src folder.
 */
final class Autoloader {

	/**
	 * Namespace prefix with a trailing backslash.
	 *
	 * @var string
	 */
	private string $prefix;

	/**
	 * Base folder without a trailing slash.
	 *
	 * @var string
	 */
	private string $base_dir;

	/**
	 * Constructor.
	 *
	 * @param string $prefix   Namespace prefix.
	 * @param string $base_dir Base folder.
	 */
	public function __construct( string $prefix, string $base_dir ) {
		$this->prefix   = trim( $prefix, '\\' ) . '\\';
		$this->base_dir = rtrim( $base_dir, '/\\' );
	}

	/**
	 * Registers the loader.
	 */
	public function register(): bool {
		return spl_autoload_register( array( $this, 'load' ) );
	}

	/**
	 * Loads a class file.
	 *
	 * @param string $class_name Class name.
	 */
	public function load( string $class_name ): void {
		$path = $this->path_for( $class_name );

		if ( null !== $path && is_readable( $path ) ) {
			require_once $path;
		}
	}

	/**
	 * File path of a class, or null when the class is not ours.
	 *
	 * @param string $class_name Class name.
	 */
	public function path_for( string $class_name ): ?string {
		$class_name = ltrim( $class_name, '\\' );

		if ( 0 !== strpos( $class_name, $this->prefix ) ) {
			return null;
		}

		$relative = (string) substr( $class_name, strlen( $this->prefix ) );

		// Strauss-prefixed third-party classes load through vendor-prefixed/autoload.php.
		if ( 0 === strpos( $relative, 'Vendor\\' ) ) {
			return null;
		}

		// Only valid PHP identifiers, so a class name never walks out of the base folder.
		if ( 1 !== preg_match( '/^[A-Za-z_][A-Za-z0-9_]*(\\\\[A-Za-z_][A-Za-z0-9_]*)*$/', $relative ) ) {
			return null;
		}

		return $this->base_dir . '/' . str_replace( '\\', '/', $relative ) . '.php';
	}
}
