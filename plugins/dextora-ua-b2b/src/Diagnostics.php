<?php
/**
 * Diagnostic checks of the module (MODULE-API.md §10).
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B;

use Dextora\B2B\Download\LinkSigner;
use Dextora\B2B\Invoice\Storage;
use Dextora\Core\Diagnostics\Check;

defined( 'ABSPATH' ) || exit;

/**
 * Local checks, and one remote check (direct access to the invoice folder) that runs only when
 * the admin clicks "Run remote checks".
 */
final class Diagnostics {

	/**
	 * Checks.
	 *
	 * @return list<Check>
	 */
	public static function checks(): array {
		return array(
			new Check( 'supplier', __( 'Supplier bank details are set', 'dextora-ua-b2b' ), array( self::class, 'supplier' ) ),
			new Check( 'currency', __( 'Store currency is UAH', 'dextora-ua-b2b' ), array( self::class, 'currency' ) ),
			new Check( 'pdf', __( 'Invoice PDF can be made', 'dextora-ua-b2b' ), array( self::class, 'pdf' ) ),
			new Check( 'images', __( 'Images on the invoice (PHP GD)', 'dextora-ua-b2b' ), array( self::class, 'images' ) ),
			new Check( 'link-key', __( 'Key of the invoice links', 'dextora-ua-b2b' ), array( self::class, 'link_key' ) ),
			new Check( 'storage', __( 'Invoice folder', 'dextora-ua-b2b' ), array( self::class, 'storage' ) ),
			new Check( 'direct-access', __( 'Invoice files are not public', 'dextora-ua-b2b' ), array( self::class, 'direct_access' ), true ),
		);
	}

	/**
	 * Supplier name, code and IBAN.
	 *
	 * @return array{status: string, text: string}
	 */
	public static function supplier(): array {
		$s = SettingsSchema::values();
		foreach ( array( 'supplier_name', 'supplier_code', 'supplier_iban' ) as $key ) {
			if ( ! is_string( $s[ $key ] ?? null ) || '' === $s[ $key ] ) {
				return array(
					'status' => 'fail',
					'text'   => __( 'Enter the supplier name, code and IBAN. Invoices need them.', 'dextora-ua-b2b' ),
				);
			}
		}

		return array(
			'status' => 'pass',
			'text'   => '',
		);
	}

	/**
	 * Store currency.
	 *
	 * @return array{status: string, text: string}
	 */
	public static function currency(): array {
		$uah = function_exists( 'get_woocommerce_currency' ) && 'UAH' === strtoupper( (string) get_woocommerce_currency() );

		return array(
			'status' => $uah ? 'pass' : 'warn',
			'text'   => $uah ? '' : __( 'The invoice payment method works only for UAH orders. With another currency it is hidden at checkout.', 'dextora-ua-b2b' ),
		);
	}

	/**
	 * Bundled PDF engine and a writable temporary folder.
	 *
	 * @return array{status: string, text: string}
	 */
	public static function pdf(): array {
		$ok = is_readable( dirname( __DIR__ ) . '/vendor-prefixed/autoload.php' ) && wp_is_writable( get_temp_dir() ) && extension_loaded( 'dom' ) && extension_loaded( 'mbstring' );

		return array(
			'status' => $ok ? 'pass' : 'fail',
			'text'   => $ok ? '' : __( 'The PDF engine cannot run: the PHP extensions dom and mbstring and a writable temporary folder are needed.', 'dextora-ua-b2b' ),
		);
	}

	/**
	 * GD for the logo, the signature and the PNG QR code.
	 *
	 * @return array{status: string, text: string}
	 */
	public static function images(): array {
		$gd = function_exists( 'imagecreatefrompng' ) && function_exists( 'imagepng' );

		return array(
			'status' => $gd ? 'pass' : 'warn',
			'text'   => $gd ? '' : __( 'PHP GD is missing: the invoice has no logo and no signature image, and the QR code is drawn as SVG.', 'dextora-ua-b2b' ),
		);
	}

	/**
	 * Signed-link key in the secrets store.
	 *
	 * @return array{status: string, text: string}
	 */
	public static function link_key(): array {
		$ok = null !== LinkSigner::from_secrets();

		return array(
			'status' => $ok ? 'pass' : 'fail',
			'text'   => $ok ? '' : __( 'The key of the invoice links cannot be stored. Guests cannot download invoices. Check the DEXTORA secrets status (PHP sodium).', 'dextora-ua-b2b' ),
		);
	}

	/**
	 * Folder of the invoice files.
	 *
	 * @return array{status: string, text: string}
	 */
	public static function storage(): array {
		$dir = ( new Storage() )->dir();
		if ( null === $dir ) {
			return array(
				'status' => 'fail',
				'text'   => __( 'The invoice folder cannot be created. Check the write permissions of the uploads folder.', 'dextora-ua-b2b' ),
			);
		}

		return array(
			'status' => 'pass',
			'text'   => Storage::is_private()
				? __( 'Invoice files are outside the web root (DEXTORA_UA_B2B_INVOICE_DIR).', 'dextora-ua-b2b' )
				: __( 'Invoice files are in a folder with a random name in uploads. To move them outside the web root, set DEXTORA_UA_B2B_INVOICE_DIR in wp-config.php.', 'dextora-ua-b2b' ),
		);
	}

	/**
	 * Remote check: a direct request to a probe file in the invoice folder must not succeed.
	 *
	 * @return array{status: string, text: string}
	 */
	public static function direct_access(): array {
		$url = ( new Storage() )->probe_url();
		if ( null === $url ) {
			return array(
				'status' => 'pass',
				'text'   => __( 'The invoice folder is outside the web root.', 'dextora-ua-b2b' ),
			);
		}

		$response = wp_safe_remote_get(
			$url,
			array(
				'timeout'     => 5,
				'redirection' => 0,
			)
		);
		$code     = is_array( $response ) ? (int) wp_remote_retrieve_response_code( $response ) : 0;
		$body     = is_array( $response ) ? (string) wp_remote_retrieve_body( $response ) : '';

		if ( 200 === $code && false !== strpos( $body, 'dextora-ua-b2b probe' ) ) {
			return array(
				'status' => 'warn',
				'text'   => __( 'The web server serves files from the invoice folder. The folder and file names are random, but add a deny rule for wp-content/uploads/dextora-ua-b2b/ (Nginx: location block) or set DEXTORA_UA_B2B_INVOICE_DIR.', 'dextora-ua-b2b' ),
			);
		}

		return array(
			'status' => 'pass',
			'text'   => '',
		);
	}
}
