<?php
/**
 * Loads optional WordPress core files on demand.
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Loads a WordPress core file only when it is readable.
 */
final class WpFiles {

	/**
	 * Loads a file relative to ABSPATH, for example "wp-admin/includes/upgrade.php".
	 *
	 * @param string $relative Path relative to ABSPATH. Fixed strings from the core code only.
	 */
	public static function load( string $relative ): void {
		$path = ABSPATH . $relative;

		if ( is_readable( $path ) ) {
			require_once $path;
		}
	}
}
