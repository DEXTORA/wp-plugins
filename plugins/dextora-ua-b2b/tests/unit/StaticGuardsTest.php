<?php
/**
 * Source scans: T-B2B-30 (no public route except the download endpoint), T-B2B-31 (no outbound
 * call in v1.0 code paths), 3-T2 (WC_Order CRUD only), SR-B2B-25/33 (no secrets in logs).
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Tests\Unit;

/**
 * @coversNothing
 */
final class StaticGuardsTest extends \PHPUnit\Framework\TestCase {

	/**
	 * Code of all PHP files of the plugin (without vendor and tests).
	 *
	 * @return array<string, string>
	 */
	private static function sources(): array {
		$root  = dirname( __DIR__, 2 );
		$top   = glob( $root . '/*.php' );
		$tpl   = glob( $root . '/templates/*.php' );
		$files = array_merge( false === $top ? array() : $top, false === $tpl ? array() : $tpl );
		$it    = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $root . '/src' ) );
		foreach ( $it as $file ) {
			if ( $file->isFile() && 'php' === $file->getExtension() ) {
				$files[] = $file->getPathname();
			}
		}

		$out = array();
		foreach ( $files as $file ) {
			$out[ substr( $file, strlen( $root ) + 1 ) ] = (string) file_get_contents( $file );
		}

		return $out;
	}

	public function test_no_rest_routes_ajax_or_nopriv_actions(): void {
		foreach ( self::sources() as $file => $code ) {
			self::assertStringNotContainsString( 'register_rest_route', $code, $file );
			self::assertStringNotContainsString( 'wp_ajax_', $code, $file );
			self::assertStringNotContainsString( 'admin_post_nopriv_', $code, $file );
		}
	}

	public function test_only_the_diagnostics_check_calls_out(): void {
		foreach ( self::sources() as $file => $code ) {
			if ( 'src/Diagnostics.php' === $file ) {
				continue;
			}
			self::assertDoesNotMatchRegularExpression( '/wp_(safe_)?remote_(get|post|head|request)\s*\(|curl_|fsockopen|file_get_contents\s*\(\s*[\'"]https?:/', $code, $file );
		}
	}

	public function test_orders_use_crud_only(): void {
		foreach ( self::sources() as $file => $code ) {
			self::assertDoesNotMatchRegularExpression( '/\b(update|get|add|delete)_post_meta\s*\(/', $code, $file );
			self::assertDoesNotMatchRegularExpression( '/\b(maybe_)?unserialize\s*\(|\beval\s*\(/', $code, $file );
		}
	}

	public function test_log_context_never_names_personal_or_secret_values(): void {
		foreach ( self::sources() as $file => $code ) {
			if ( ! preg_match_all( '/Log::(info|warning|error|public_event)\((.*?)\);/s', $code, $calls ) ) {
				continue;
			}
			foreach ( $calls[2] as $call ) {
				self::assertDoesNotMatchRegularExpression( '/tax_code|vat_number|phone|order_key|get_order_key|link_key|email|META_TAX|META_VAT/i', $call, $file );
			}
		}
	}

	public function test_template_escapes_every_echo(): void {
		$code = self::sources()['templates/invoice.php'];
		preg_match_all( '/<\?php echo (.*?); \?>/', $code, $echoes );

		self::assertNotEmpty( $echoes[1] );
		foreach ( $echoes[1] as $echo ) {
			self::assertMatchesRegularExpression( '/^esc_(html|attr)\(/', $echo );
		}
	}

	public function test_entry_files_stop_without_wordpress(): void {
		$sources = self::sources();

		// First statement after the file doc and strict types: the guard (T-B2B-42).
		self::assertMatchesRegularExpression( "/declare\\( strict_types = 1 \\);\\s+defined\\( 'WP_UNINSTALL_PLUGIN' \\) \\|\\| exit;/", $sources['uninstall.php'] );
		foreach ( $sources as $file => $code ) {
			if ( 'uninstall.php' === $file || 'templates/invoice.php' === $file ) {
				continue;
			}
			self::assertMatchesRegularExpression( "/defined\\( 'ABSPATH' \\) \\|\\| exit;/", $code, $file );
		}
	}
}
