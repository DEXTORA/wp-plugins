<?php
/**
 * Invoice file storage (spec §9, SR-B2B-10, SR-B2B-12).
 *
 * @package Dextora\B2B
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Invoice;

use Dextora\B2B\Support\Files;
use Dextora\B2B\Support\Keys;

defined( 'ABSPATH' ) || exit;

/**
 * Folder outside the web root when the constant DEXTORA_UA_B2B_INVOICE_DIR names one;
 * else wp-content/uploads/dextora-ua-b2b/<32 random hex>/ with index.php and deny rules.
 * File names are 32 random hex characters (128 bits), never derived from order data.
 * The order meta holds only the file name; a read resolves it with realpath() inside the folder.
 */
final class Storage {

	/**
	 * Stored file name pattern.
	 */
	public const FILE_PATTERN = '/^[a-f0-9]{32}\.pdf$/D';

	/**
	 * Folder name pattern.
	 */
	public const DIR_PATTERN = '/^[a-f0-9]{32}$/D';

	/**
	 * Name of the probe file of the diagnostics check.
	 */
	public const PROBE = 'probe.txt';

	/**
	 * Base folder (absolute, no trailing slash), or null to compute.
	 *
	 * @var string|null
	 */
	private ?string $base;

	/**
	 * Constructor.
	 *
	 * @param string|null $base Base folder for tests; null = from the constant or the uploads folder.
	 */
	public function __construct( ?string $base = null ) {
		$this->base = null === $base ? null : rtrim( $base, '/' );
	}

	/**
	 * True when the folder is outside the uploads folder (the constant is set).
	 */
	public static function is_private(): bool {
		return '' !== self::private_dir();
	}

	/**
	 * Value of the constant DEXTORA_UA_B2B_INVOICE_DIR, or "".
	 */
	private static function private_dir(): string {
		$value = defined( 'DEXTORA_UA_B2B_INVOICE_DIR' ) ? constant( 'DEXTORA_UA_B2B_INVOICE_DIR' ) : '';

		return is_string( $value ) ? $value : '';
	}

	/**
	 * Absolute path of the folder. Creates it with the guard files when it is missing.
	 *
	 * @return string|null Path, or null when it cannot be created.
	 */
	public function dir(): ?string {
		if ( null !== $this->base ) {
			return $this->prepare( $this->base, false ) ? $this->base : null;
		}

		if ( self::is_private() ) {
			$dir = rtrim( self::private_dir(), '/' );
			if ( ImageCopy::has_wrapper( $dir ) ) {
				return null;
			}
			return $this->prepare( $dir, false ) ? $dir : null;
		}

		$uploads = wp_get_upload_dir();
		if ( ! is_array( $uploads ) || ! isset( $uploads['basedir'] ) || ! is_string( $uploads['basedir'] ) ) {
			return null;
		}

		$name = get_option( Keys::OPTION_STORAGE );
		if ( ! is_string( $name ) || 1 !== preg_match( self::DIR_PATTERN, $name ) ) {
			$name = bin2hex( random_bytes( 16 ) );
			if ( ! add_option( Keys::OPTION_STORAGE, $name, '', false ) ) {
				$stored = get_option( Keys::OPTION_STORAGE );
				$name   = is_string( $stored ) && 1 === preg_match( self::DIR_PATTERN, $stored ) ? $stored : '';
			}
			if ( '' === $name ) {
				return null;
			}
		}

		$parent = rtrim( $uploads['basedir'], '/' ) . '/dextora-ua-b2b';
		if ( ! $this->prepare( $parent, true ) ) {
			return null;
		}

		$dir = $parent . '/' . $name;

		return $this->prepare( $dir, true ) ? $dir : null;
	}

	/**
	 * Writes a new file with a random name. Returns the file name, or null.
	 *
	 * @param string $bytes PDF bytes.
	 */
	public function write( string $bytes ): ?string {
		$dir = $this->dir();
		if ( null === $dir || '' === $bytes ) {
			return null;
		}

		$name = bin2hex( random_bytes( 16 ) ) . '.pdf';
		$path = $dir . '/' . $name;

		if ( ! Files::put( $path, $bytes ) ) {
			return null;
		}

		return $name;
	}

	/**
	 * Resolves a stored file name to the absolute path (SR-B2B-12).
	 *
	 * @param mixed $name Stored meta value.
	 * @return string|null Path of an existing regular .pdf file inside the folder, or null.
	 */
	public function resolve( $name ): ?string {
		if ( ! is_string( $name ) || 1 !== preg_match( self::FILE_PATTERN, $name ) ) {
			return null;
		}

		$dir = $this->dir();
		if ( null === $dir ) {
			return null;
		}

		$base = realpath( $dir );
		$path = realpath( $dir . '/' . $name );

		if ( false === $base || false === $path || is_link( $dir . '/' . $name ) ) {
			return null;
		}

		if ( 0 !== strpos( $path, $base . '/' ) || '.pdf' !== substr( $path, -4 ) || ! is_file( $path ) ) {
			return null;
		}

		return $path;
	}

	/**
	 * Deletes a stored file.
	 *
	 * @param mixed $name Stored meta value.
	 */
	public function delete( $name ): bool {
		$path = $this->resolve( $name );

		return null !== $path && wp_delete_file_from_directory( $path, dirname( $path ) );
	}

	/**
	 * Writes the probe file for the direct-access check and returns its URL, or null when the
	 * folder is outside the uploads folder (no URL exists).
	 */
	public function probe_url(): ?string {
		if ( null !== $this->base || self::is_private() ) {
			return null;
		}

		$dir = $this->dir();
		if ( null === $dir ) {
			return null;
		}

		$path = $dir . '/' . self::PROBE;
		if ( ! is_file( $path ) ) {
			Files::put( $path, 'dextora-ua-b2b probe' );
		}

		$uploads = wp_get_upload_dir();
		if ( ! is_array( $uploads ) || ! isset( $uploads['baseurl'] ) || ! is_string( $uploads['baseurl'] ) ) {
			return null;
		}

		return rtrim( $uploads['baseurl'], '/' ) . '/dextora-ua-b2b/' . basename( $dir ) . '/' . self::PROBE;
	}

	/**
	 * Creates a folder with index.php and deny rules (the rules are not a control on Nginx).
	 *
	 * @param string $dir    Folder.
	 * @param bool   $in_web_root True when the folder is under the web root.
	 */
	private function prepare( string $dir, bool $in_web_root ): bool {
		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			return false;
		}

		if ( is_link( $dir ) || ! wp_is_writable( $dir ) ) {
			return false;
		}

		$files = array( 'index.php' => "<?php\n// Silence is golden.\n" );
		if ( $in_web_root ) {
			$files['.htaccess']  = "Require all denied\nDeny from all\n";
			$files['web.config'] = "<?xml version=\"1.0\"?>\n<configuration><system.webServer><authorization><deny users=\"*\" /></authorization></system.webServer></configuration>\n";
		}

		foreach ( $files as $file => $content ) {
			if ( ! is_file( $dir . '/' . $file ) ) {
				Files::put( $dir . '/' . $file, $content );
			}
		}

		return true;
	}
}
