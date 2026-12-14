<?php
/**
 * Minimal WP_Filesystem_Direct double for unit tests (the real class needs wp-admin files).
 *
 * @package Dextora
 */

declare( strict_types = 1 );

/**
 * Direct file system double.
 */
class WP_Filesystem_Direct {

	/**
	 * Constructor.
	 *
	 * @param mixed $arg Unused.
	 */
	public function __construct( $arg ) {
		unset( $arg );
	}

	/**
	 * Writes a file.
	 *
	 * @param string    $file     Path.
	 * @param string    $contents Bytes.
	 * @param int|false $mode     Mode.
	 */
	public function put_contents( $file, $contents, $mode = false ) {
		$ok = false !== file_put_contents( $file, $contents );
		if ( $ok && false !== $mode ) {
			chmod( $file, $mode );
		}
		return $ok;
	}

	/**
	 * Reads a file.
	 *
	 * @param string $file Path.
	 */
	public function get_contents( $file ) {
		return file_get_contents( $file );
	}

	/**
	 * Removes a folder.
	 *
	 * @param string $path Path.
	 */
	public function rmdir( $path ) {
		return rmdir( $path );
	}
}
