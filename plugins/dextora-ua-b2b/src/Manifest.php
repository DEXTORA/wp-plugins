<?php
/**
 * Module manifest, compatibility declarations and lifecycle (MODULE-API.md §3, §4).
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B;

use Automattic\WooCommerce\Utilities\FeaturesUtil;
use Dextora\B2B\Download\LinkSigner;
use Dextora\B2B\Support\Keys;

defined( 'ABSPATH' ) || exit;

/**
 * Static entry points used from the main file.
 */
final class Manifest {

	/**
	 * Hook "dextora_register_modules".
	 */
	public static function register(): void {
		if ( ! function_exists( 'dextora_register_module' ) ) {
			return;
		}

		dextora_register_module( self::manifest() );
	}

	/**
	 * The manifest.
	 *
	 * @return array<string, mixed>
	 */
	public static function manifest(): array {
		return array(
			'id'          => Keys::MODULE_ID,
			'plugin_file' => plugin_basename( FILE ),
			'name'        => static function (): string {
				return __( 'DEXTORA B2B Invoices for WooCommerce', 'dextora-ua-b2b' );
			},
			'version'     => VERSION,
			'markets'     => array( 'ua' ),
			'languages'   => array( 'uk', 'en' ),
			'core_api'    => '1.0',
			'requires'    => array( 'woocommerce' => '9.9' ),
			'capability'  => 'manage_woocommerce',
			'settings'    => array( SettingsSchema::class, 'build' ),
			'diagnostics' => array( Diagnostics::class, 'checks' ),
			'privacy'     => array( self::class, 'privacy' ),
			'docs_url'    => 'https://dextora.agency/en/plugins/woocommerce/dextora-ua-b2b/',
			'service_url' => 'https://dextora.agency/en/services/integrations/erp-accounting-integration/',
			'boot'        => array( Plugin::class, 'boot' ),
		);
	}

	/**
	 * Privacy data of the module (MODULE-API.md §12).
	 *
	 * @return array<string, mixed>
	 */
	public static function privacy(): array {
		return array(
			'stores' => array(
				array(
					'where'     => 'order meta',
					'keys'      => array( Keys::META_IS_BUSINESS, Keys::META_TAX_CODE, Keys::META_VAT_NUMBER, Keys::META_INVOICE_NUMBER, Keys::META_INVOICE_DATE, Keys::META_INVOICE_FILE ),
					'purpose'   => 'Invoice for bank transfer (accounting record of the shop).',
					'retention' => 'With the order.',
				),
				array(
					'where'     => 'user meta',
					'keys'      => Keys::CUSTOMER_META,
					'purpose'   => 'Pre-fill of the checkout for the same logged-in customer.',
					'retention' => 'Until the customer or an erase request removes it.',
				),
				array(
					'where'     => 'files',
					'keys'      => array( 'wp-content/uploads/dextora-ua-b2b/<random>/<random>.pdf' ),
					'purpose'   => 'Invoice PDF.',
					'retention' => 'With the order; deleted on uninstall only when the setting is on.',
				),
			),
			'sends'  => array(),
			'policy' => self::policy_text(),
		);
	}

	/**
	 * Suggested privacy policy text.
	 */
	public static function policy_text(): string {
		return __( 'When you buy as a business, we store the company name, the EDRPOU or RNOKPP code and, if you enter it, the VAT payer number with your order. We use them to make the invoice for bank transfer. The invoice PDF is stored on this site and is available only to you (through a link that works for 24 hours, or from your account) and to the shop staff. If you have an account, we also save the last values for the next checkout. We do not send these data to other services.', 'dextora-ua-b2b' );
	}

	/**
	 * Declares compatibility with HPOS and the cart and checkout blocks.
	 */
	public static function declare_compatibility(): void {
		if ( ! class_exists( FeaturesUtil::class ) ) {
			return;
		}

		FeaturesUtil::declare_compatibility( 'custom_order_tables', FILE, true );
		FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', FILE, true );
	}

	/**
	 * Safety net: shows a notice on the Plugins screen when the core did not load.
	 */
	public static function check_core(): void {
		if ( ! did_action( 'dextora_loaded' ) ) {
			add_action( 'admin_notices', array( self::class, 'notice_core_missing' ), 10, 0 );
		}
	}

	/**
	 * The notice (Plugins screen only, MODULE-API.md §14).
	 */
	public static function notice_core_missing(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( null === $screen || 'plugins' !== $screen->id ) {
			return;
		}

		echo '<div class="notice notice-error"><p>' . esc_html__( 'DEXTORA B2B Invoices for WooCommerce needs the DEXTORA core plugin. Install and activate "DEXTORA".', 'dextora-ua-b2b' ) . '</p></div>';
	}

	/**
	 * Activation: creates the signed-link key when the core is ready (else on first use).
	 *
	 * @param bool $network_wide Network activation (unused: the key is per site, made on first use).
	 */
	public static function activate( bool $network_wide = false ): void {
		unset( $network_wide );
		if ( did_action( 'dextora_loaded' ) ) {
			LinkSigner::from_secrets();
		}
	}
}
