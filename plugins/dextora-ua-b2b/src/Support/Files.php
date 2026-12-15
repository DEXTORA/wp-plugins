<?php
/**
 * Local file writes through the WordPress direct file system class.
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Support;

defined( 'ABSPATH' ) || exit;

/**
 * The module writes only into its own folders (invoice folder, render folder). Those writes
 * happen at checkout and in e-mails, where no file system credentials can be asked, so the
 * module uses WP_Filesystem_Direct.
 */
final class Files {

	/**
	 * Direct file system instance.
	 *
	 * @var \WP_Filesystem_Direct|null
	 */
	private static ?\WP_Filesystem_Direct $fs = null;

	/**
	 * Returns the direct file system.
	 */
	public static function fs(): \WP_Filesystem_Direct {
		if ( null === self::$fs ) {
			if ( ! class_exists( 'WP_Filesystem_Direct', false ) ) {
				foreach ( array( 'class-wp-filesystem-base.php', 'class-wp-filesystem-direct.php' ) as $file ) {
					$path = ABSPATH . 'wp-admin/includes/' . $file;
					if ( is_readable( $path ) ) {
						require_once $path;
					}
				}
			}
			self::$fs = new \WP_Filesystem_Direct( null );
		}

		return self::$fs;
	}

	/**
	 * Writes a file. Returns true when all bytes are written.
	 *
	 * @param string $path  Absolute path.
	 * @param string $bytes Content.
	 */
	public static function put( string $path, string $bytes ): bool {
		// An explicit mode: FS_CHMOD_FILE exists only after WP_Filesystem() ran.
		return true === self::fs()->put_contents( $path, $bytes, 0644 );
	}

	/**
	 * Reads a file. Returns null on failure.
	 *
	 * @param string $path Absolute path.
	 */
	public static function get( string $path ): ?string {
		$bytes = self::fs()->get_contents( $path );

		return is_string( $bytes ) ? $bytes : null;
	}

	/**
	 * Deletes the files of a folder that the module created, then the folder. Never follows a link.
	 *
	 * @param string $dir Folder.
	 */
	public static function remove_dir( string $dir ): void {
		if ( '' === $dir || is_link( $dir ) || ! is_dir( $dir ) ) {
			return;
		}

		$entries = scandir( $dir );
		foreach ( false === $entries ? array() : $entries as $entry ) {
			if ( '.' === $entry || '..' === $entry ) {
				continue;
			}
			$path = $dir . '/' . $entry;
			if ( is_link( $path ) || is_file( $path ) ) {
				wp_delete_file( $path );
			} elseif ( is_dir( $path ) ) {
				self::remove_dir( $path );
			}
		}

		self::fs()->rmdir( $dir );
	}
}
