<?php
/**
 * Loads the Strauss-prefixed third-party libraries on first use.
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Lib;

defined( 'ABSPATH' ) || exit;

/**
 * The runtime dependencies of the core (chillerlan/php-qrcode) live in
 * vendor-prefixed/ under the namespace Dextora\Core\Vendor\ (Strauss [S29]).
 * Library classes call ensure() before they use a prefixed class, so a request
 * that never renders a QR code never loads the vendor code.
 */
final class VendorAutoload {

	/**
	 * True after the vendor autoloader was registered.
	 *
	 * @var bool
	 */
	private static bool $loaded = false;

	/**
	 * Registers the autoloader of vendor-prefixed/ once.
	 *
	 * @throws \RuntimeException When the vendor folder is missing (broken build).
	 */
	public static function ensure(): void {
		if ( self::$loaded ) {
			return;
		}

		$file = dirname( __DIR__, 2 ) . '/vendor-prefixed/autoload.php';
		if ( ! is_readable( $file ) ) {
			throw new \RuntimeException( 'DEXTORA: vendor-prefixed/autoload.php is missing.' );
		}

		require_once $file;
		self::$loaded = true;
	}
}
