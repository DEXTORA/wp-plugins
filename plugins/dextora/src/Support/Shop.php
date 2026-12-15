<?php
/**
 * Read-only facts about the WooCommerce shop (ARCHITECTURE.md §7, §11).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Support;

use Automattic\WooCommerce\Utilities\OrderUtil;

defined( 'ABSPATH' ) || exit;

/**
 * WooCommerce version, HPOS state, checkout type and store country. Never changes data.
 */
final class Shop {

	public const CHECKOUT_BLOCKS  = 'blocks';
	public const CHECKOUT_CLASSIC = 'classic';
	public const CHECKOUT_UNKNOWN = 'unknown';

	/**
	 * Tells whether WooCommerce is active.
	 */
	public static function woocommerce_active(): bool {
		return class_exists( 'WooCommerce' ) || defined( 'WC_VERSION' );
	}

	/**
	 * WooCommerce version, or null when WooCommerce is not active.
	 */
	public static function wc_version(): ?string {
		if ( ! defined( 'WC_VERSION' ) ) {
			return null;
		}

		/**
		 * Any version string on a site; static analysis stubs give a fixed literal.
		 *
		 * @var mixed $version
		 */
		$version = constant( 'WC_VERSION' );

		return is_string( $version ) && '' !== $version ? $version : null;
	}

	/**
	 * HPOS state: true = custom order tables, false = posts storage, null = no WooCommerce.
	 */
	public static function hpos_enabled(): ?bool {
		if ( ! self::woocommerce_active() || ! class_exists( OrderUtil::class ) ) {
			return null;
		}

		return OrderUtil::custom_orders_table_usage_is_enabled();
	}

	/**
	 * Checkout type of the checkout page: blocks, classic or unknown.
	 */
	public static function checkout_type(): string {
		if ( ! function_exists( 'wc_get_page_id' ) ) {
			return self::CHECKOUT_UNKNOWN;
		}
		if ( ! self::woocommerce_active() ) {
			return self::CHECKOUT_UNKNOWN;
		}

		$page_id = (int) wc_get_page_id( 'checkout' );
		if ( $page_id <= 0 ) {
			return self::CHECKOUT_UNKNOWN;
		}

		$post = get_post( $page_id );
		if ( ! $post instanceof \WP_Post ) {
			return self::CHECKOUT_UNKNOWN;
		}

		if ( has_block( 'woocommerce/checkout', $post ) ) {
			return self::CHECKOUT_BLOCKS;
		}

		return has_shortcode( $post->post_content, 'woocommerce_checkout' ) ? self::CHECKOUT_CLASSIC : self::CHECKOUT_UNKNOWN;
	}

	/**
	 * Store country from "woocommerce_default_country" ("CC" or "CC:STATE"), lower case, or ''.
	 */
	public static function store_country(): string {
		if ( ! self::woocommerce_active() ) {
			return '';
		}

		$value = get_option( 'woocommerce_default_country', '' );
		if ( ! is_string( $value ) ) {
			return '';
		}

		$country = strtolower( explode( ':', $value )[0] );

		return 1 === preg_match( '/^[a-z]{2}$/D', $country ) ? $country : '';
	}
}
