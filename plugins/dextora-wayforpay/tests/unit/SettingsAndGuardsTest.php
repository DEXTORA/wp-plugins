<?php
/**
 * Settings schema (SR-WFP-29), config rules (SR-WFP-02, SR-WFP-11, SR-WFP-12), and static guards
 * over the shipped files (SR-WFP-08, SR-WFP-09, SR-WFP-30, SR-WFP-33, SR-WFP-36; T-WFP-16, T-WFP-53).
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Tests\Unit;

use Dextora\WayForPay\Manifest;
use Dextora\WayForPay\SettingsSchema;

final class SettingsAndGuardsTest extends TestCase {

	private const ROOT = __DIR__ . '/../..';

	/**
	 * Plugin folder (resolved).
	 */
	private static function root(): string {
		return (string) realpath( self::ROOT );
	}

	public function test_credentials_section_needs_manage_options_and_is_audited(): void {
		$schema = SettingsSchema::build();
		$by_id  = array();
		foreach ( $schema['sections'] as $section ) {
			$by_id[ $section['id'] ] = $section;
		}

		$credentials = $by_id['credentials'];
		$this->assertSame( 'manage_options', $credentials['capability'] );
		$this->assertTrue( $credentials['audit'] );
		$ids = array_column( $credentials['fields'], 'id' );
		foreach ( array( 'merchant_account', 'secret_key', 'test_merchant_account', 'test_secret_key', 'test_mode', 'merchant_domain' ) as $id ) {
			$this->assertContains( $id, $ids );
		}

		foreach ( $credentials['fields'] as $field ) {
			if ( in_array( $field['id'], array( 'secret_key', 'test_secret_key' ), true ) ) {
				$this->assertSame( 'secret', $field['type'] );
				$this->assertArrayNotHasKey( 'default', $field );
			}
			if ( in_array( $field['id'], array( 'test_merchant_account', 'merchant_account' ), true ) ) {
				$this->assertArrayNotHasKey( 'default', $field, 'No public test credentials copied into the code (SECURITY.md §9 rule 14).' );
			}
		}

		$manifest = Manifest::manifest();
		$this->assertSame( array( 'secret_key', 'test_secret_key' ), $manifest['secrets'] );
		$this->assertSame( 'wayforpay', $manifest['id'] );
		$this->assertSame( array( 'wayforpay' ), $manifest['external_services'] );
	}

	/**
	 * SR-WFP-12: the test-mode banner shows only on the allowed screens (MODULE-API.md §14).
	 */
	public function test_test_mode_banner_screens(): void {
		foreach ( array( 'plugins', 'shop_order', 'toplevel_page_dextora', 'dextora_page_logs' ) as $id ) {
			$this->assertTrue( \Dextora\WayForPay\Admin\Notices::is_allowed_screen( $id ), $id );
		}
		foreach ( array( 'dashboard', 'edit-post', 'upload' ) as $id ) {
			$this->assertFalse( \Dextora\WayForPay\Admin\Notices::is_allowed_screen( $id ), $id );
		}
	}

	public function test_status_after_payment_validation(): void {
		$this->assertTrue( SettingsSchema::validate_status( 'wc-processing' ) );
		$this->assertTrue( SettingsSchema::validate_status( 'wc-completed' ) );
		$this->assertInstanceOf( \WP_Error::class, SettingsSchema::validate_status( 'wc-cancelled' ) );
		$this->assertInstanceOf( \WP_Error::class, SettingsSchema::validate_status( null ) );
	}

	public function test_config_rules(): void {
		$live = $this->config();
		$this->assertSame( 'live', $live->mode() );
		$this->assertSame( array( 'live' ), $live->modes_for_account( 'live_shop' ) );
		$this->assertSame( array( 'test' ), $live->modes_for_account( 'test_shop' ) );
		$this->assertSame( array(), $live->modes_for_account( 'LIVE_SHOP' ) );
		$this->assertSame( array(), $live->modes_for_account( array() ) );
		$this->assertTrue( $live->supports_currency( 'uah' ) );
		$this->assertFalse( $live->supports_currency( 'USD' ) );
		$this->assertTrue( $this->config( array( 'currencies' => array( 'USD', 'XXX' ) ) )->supports_currency( 'USD' ) );
		$this->assertSame( array( 'USD' ), $this->config( array( 'currencies' => array( 'USD', 'XXX' ) ) )->currencies() );
		$this->assertSame( 'completed', $this->config( array( 'status_after_payment' => 'wc-completed' ) )->status_after_payment() );
		$this->assertSame( 'processing', $this->config( array( 'status_after_payment' => 'wc-on-hold' ) )->status_after_payment() );
		$this->assertFalse( $this->config( array(), array( 'secret_key' => '' ) )->has_credentials( 'live' ) );
		$this->assertSame( 30, $this->config( array( 'status_check_after' => 'x' ) )->status_check_after() );
		$this->assertSame( 5, $this->config( array( 'status_check_after' => 1 ) )->status_check_after() );
		$this->assertTrue( ( new \Dextora\WayForPay\Support\Config( array(), static fn() => null ) )->is_test(), 'Test mode is the default.' );
	}

	/**
	 * Shipped PHP and JS files (no tests).
	 *
	 * @return array<string, string> Path → content.
	 */
	private static function shipped(): array {
		$out = array();
		$it  = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( self::root(), \FilesystemIterator::SKIP_DOTS ) );
		foreach ( $it as $file ) {
			$path = str_replace( '\\', '/', (string) $file );
			if ( false !== strpos( $path, '/tests/' ) || ! preg_match( '/\.(php|js)$/', $path ) ) {
				continue;
			}
			$out[ $path ] = (string) file_get_contents( $path );
		}

		return $out;
	}

	public function test_no_card_inputs_widget_or_iframe(): void {
		foreach ( self::shipped() as $path => $code ) {
			$this->assertDoesNotMatchRegularExpression( '/name=["\'][^"\']*(card|pan|cvv|cvc|expir)/i', $code, $path );
			$this->assertStringNotContainsStringIgnoringCase( '<iframe', $code, $path );
			$this->assertStringNotContainsString( 'pay.wayforpay.com/server', $code, $path );
		}
	}

	public function test_no_unserialize_eval_or_raw_http(): void {
		foreach ( self::shipped() as $path => $code ) {
			$this->assertDoesNotMatchRegularExpression( '/\b(unserialize|maybe_unserialize|eval|curl_exec)\s*\(/', $code, $path );
			$this->assertDoesNotMatchRegularExpression( '/\bwp_remote_(post|get|request)\s*\(/', $code, $path );
		}
	}

	public function test_outbound_urls_are_fixed_constants(): void {
		foreach ( self::shipped() as $path => $code ) {
			$code = (string) preg_replace( '#/\*.*?\*/#s', '', $code );
			$code = (string) preg_replace( '#^\s*//.*$#m', '', $code );
			if ( preg_match_all( '#https://(secure|api)\.wayforpay\.com[^\'"\s]*#', $code, $m ) ) {
				foreach ( $m[0] as $url ) {
					$this->assertStringEndsWith( 'Keys.php', $path, $url );
				}
			}
		}
	}

	public function test_blocks_data_has_no_secret(): void {
		$code = (string) file_get_contents( self::ROOT . '/src/Gateway/BlocksSupport.php' );
		$code = (string) preg_replace( '#/\*\*.*?\*/#s', '', $code );

		$this->assertStringNotContainsStringIgnoringCase( 'secret', $code );
		$this->assertStringNotContainsString( 'Config', $code );
	}

	public function test_readme_states_the_redirect_model_and_no_pci_claim(): void {
		$readme = (string) file_get_contents( self::ROOT . '/readme.txt' );

		$this->assertStringContainsString( 'WayForPay payment page', $readme );
		$this->assertStringContainsString( 'does not receive', $readme );
		$this->assertStringContainsString( '== External services ==', $readme );
		$this->assertDoesNotMatchRegularExpression( '/PCI[ -]DSS (compliant|certified)|PCI compliant/i', $readme );
	}
}
