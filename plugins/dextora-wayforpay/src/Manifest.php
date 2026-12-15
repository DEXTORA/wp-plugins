<?php
/**
 * Module manifest, compatibility declarations and lifecycle (MODULE-API.md §3, §4).
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay;

use Automattic\WooCommerce\Utilities\FeaturesUtil;
use Dextora\WayForPay\Front\CallbackEndpoint;
use Dextora\WayForPay\Privacy\Privacy;
use Dextora\WayForPay\Support\Keys;
use Dextora\WayForPay\Support\Log;
use Dextora\WayForPay\Support\RateLimiter;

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
			'id'                => Keys::MODULE_ID,
			'plugin_file'       => plugin_basename( FILE ),
			'name'              => static function (): string {
				return __( 'DEXTORA WayForPay for WooCommerce', 'dextora-wayforpay' );
			},
			'version'           => VERSION,
			'markets'           => array( 'ua' ),
			'languages'         => array( 'uk', 'en' ),
			'core_api'          => '1.0',
			'requires'          => array( 'woocommerce' => '9.9' ),
			'capability'        => 'manage_woocommerce',
			'settings'          => array( SettingsSchema::class, 'build' ),
			'secrets'           => array( Keys::SECRET_LIVE, Keys::SECRET_TEST ),
			'diagnostics'       => array( Diagnostics::class, 'checks' ),
			'privacy'           => array( self::class, 'privacy' ),
			'docs_url'          => 'https://dextora.agency/en/plugins/woocommerce/dextora-wayforpay/',
			'service_url'       => 'https://dextora.agency/en/services/integrations/payment-integration/',
			'external_services' => array( 'wayforpay' ),
			'error_codes'       => array( 'wayforpay.callback.invalid', 'wayforpay.purchase.declined', 'wayforpay.refund.unknown', 'wayforpay.event.amount' ),
			'boot'              => array( Plugin::class, 'boot' ),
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
					'keys'      => array( Keys::META_CARD_MASK, Keys::META_PAYMENT_SYSTEM, Keys::META_STATUS, Keys::META_HISTORY, Keys::META_REFERENCE ),
					'purpose'   => 'Payment status and the masked card number from WayForPay (accounting record of the shop).',
					'retention' => 'With the order.',
				),
			),
			'sends'  => array(
				array(
					'service' => 'WayForPay (WAYFORPAY LLC, Ukraine)',
					'fields'  => array( 'order number', 'amount', 'currency', 'product names, prices and quantities', 'customer name', 'e-mail', 'phone', 'return and callback URLs' ),
					'purpose' => 'Payment, refund and status check.',
					'terms'   => 'https://wayforpay.com/',
				),
			),
			'policy' => Privacy::text(),
		);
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

		echo '<div class="notice notice-error"><p>' . esc_html__( 'DEXTORA WayForPay for WooCommerce needs the DEXTORA core plugin. Install and activate "DEXTORA".', 'dextora-wayforpay' ) . '</p></div>';
	}

	/**
	 * Callback answer when the module did not boot (MODULE-API.md §5 payment rule): log, 503,
	 * no "accept". WayForPay retries for 4 days [S40].
	 */
	public static function callback_not_ready(): void {
		Log::public_event( 'wayforpay.callback.not_ready', 'Callback while the module is not booted. Answered 503: WayForPay retries.', array(), RateLimiter::client_ip() );
		CallbackEndpoint::send(
			503,
			array( 'status' => 'retry' )
		);
	}
}
