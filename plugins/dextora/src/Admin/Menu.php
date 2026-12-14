<?php
/**
 * DEXTORA admin menu and the React admin app (UI.md §1–§3).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Admin;

use Dextora\Core\Plugin;
use Dextora\Core\Rest\LogController;
use Dextora\Core\Support\Shop;

defined( 'ABSPATH' ) || exit;

/**
 * Adds the one top-level menu "DEXTORA" with its screens and loads the admin app on them only.
 *
 * The page HTML is one empty root element; the app reads its data from the REST API.
 * The inline config holds no secret value (SR-CORE-07) and no remote URL of an asset (SR-CORE-37).
 */
final class Menu {

	/**
	 * Script and style handle.
	 */
	public const HANDLE = 'dextora-admin';

	/**
	 * Capability of all core screens (SR-CORE-03).
	 */
	public const CAPABILITY = 'manage_options';

	/**
	 * Menu slug of the dashboard (top-level item).
	 */
	public const SLUG = 'dextora';

	/**
	 * Docs of the core (public repository).
	 */
	public const DOCS_URL = 'https://github.com/DEXTORA/wp-plugins/tree/main/docs/user/woocommerce/dextora/en';

	/**
	 * Service page of the core (BUSINESS-FIT.md), plain link with UTM tags.
	 */
	public const SERVICE_URL = 'https://dextora.agency/en/services/online-stores/?utm_source=wp-plugin&utm_medium=core&utm_campaign=settings';

	/**
	 * The core plugin.
	 *
	 * @var Plugin
	 */
	private Plugin $plugin;

	/**
	 * Hook suffix → app page id of the registered screens.
	 *
	 * @var array<string, string>
	 */
	private array $screens = array();

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin The core plugin.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Menu slug → app page id.
	 *
	 * @return array<string, string>
	 */
	public static function pages(): array {
		return array(
			self::SLUG           => 'dashboard',
			'dextora-modules'    => 'modules',
			'dextora-settings'   => 'settings',
			'dextora-logs'       => 'logs',
			'dextora-onboarding' => 'onboarding',
		);
	}

	/**
	 * Admin menu callback: adds the menu and the screens.
	 */
	public function register(): void {
		$render = array( $this, 'render' );

		$top = add_menu_page(
			__( 'DEXTORA', 'dextora' ),
			__( 'DEXTORA', 'dextora' ),
			self::CAPABILITY,
			self::SLUG,
			$render,
			self::menu_icon(),
			58
		);

		$items = array(
			self::SLUG           => __( 'Dashboard', 'dextora' ),
			'dextora-modules'    => __( 'Modules', 'dextora' ),
			'dextora-settings'   => __( 'Settings', 'dextora' ),
			'dextora-logs'       => __( 'Log and diagnostics', 'dextora' ),
			'dextora-onboarding' => __( 'Getting started', 'dextora' ),
		);

		$pages = self::pages();
		if ( is_string( $top ) && '' !== $top ) {
			$this->screens[ $top ] = $pages[ self::SLUG ];
		}

		foreach ( $items as $slug => $title ) {
			$hook = add_submenu_page( self::SLUG, $title, $title, self::CAPABILITY, $slug, $render );
			if ( is_string( $hook ) && '' !== $hook ) {
				$this->screens[ $hook ] = $pages[ $slug ];
			}
		}
	}

	/**
	 * Tells whether a hook suffix is a DEXTORA screen.
	 *
	 * @param string $hook_suffix Hook suffix of the admin screen.
	 */
	public function is_screen( string $hook_suffix ): bool {
		return isset( $this->screens[ $hook_suffix ] );
	}

	/**
	 * Enqueue callback: loads the app on DEXTORA screens only.
	 *
	 * @param mixed $hook_suffix Hook suffix of the admin screen.
	 */
	public function enqueue( $hook_suffix ): void {
		if ( ! is_string( $hook_suffix ) || ! $this->is_screen( $hook_suffix ) ) {
			return;
		}

		$dir   = dirname( $this->plugin->file() );
		$asset = $dir . '/build/index.asset.php';
		if ( ! is_readable( $asset ) ) {
			return;
		}

		$meta = require $asset;
		$deps = is_array( $meta ) && isset( $meta['dependencies'] ) && is_array( $meta['dependencies'] ) ? $meta['dependencies'] : array();
		$ver  = is_array( $meta ) && isset( $meta['version'] ) && is_string( $meta['version'] ) ? $meta['version'] : $this->plugin->version();

		wp_enqueue_script( self::HANDLE, plugins_url( 'build/index.js', $this->plugin->file() ), $deps, $ver, true );
		wp_set_script_translations( self::HANDLE, 'dextora', $dir . '/languages' );

		// The "media" field type opens the media library on the settings screen.
		if ( 'settings' === $this->screens[ $hook_suffix ] && function_exists( 'wp_enqueue_media' ) ) {
			wp_enqueue_media();
		}

		if ( is_readable( $dir . '/build/style-index.css' ) ) {
			wp_enqueue_style( self::HANDLE, plugins_url( 'build/style-index.css', $this->plugin->file() ), array( 'wp-components' ), $ver );
			wp_style_add_data( self::HANDLE, 'rtl', 'replace' );
		}

		wp_add_inline_script(
			self::HANDLE,
			'window.dextoraAdmin = ' . (string) wp_json_encode( $this->config( $this->screens[ $hook_suffix ] ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';',
			'before'
		);
	}

	/**
	 * Page callback: one root element for the app.
	 */
	public function render(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'dextora' ), '', array( 'response' => 403 ) );
		}

		echo '<div class="wrap dextora-wrap"><h1 class="screen-reader-text">' . esc_html__( 'DEXTORA', 'dextora' ) . '</h1>';
		echo '<div id="dextora-admin-root"></div>';
		echo '<noscript><p>' . esc_html__( 'The DEXTORA screens need JavaScript. Turn on JavaScript in the browser and reload the page.', 'dextora' ) . '</p></noscript>';
		echo '</div>';
	}

	/**
	 * Data for the app. No secret, no remote asset (SR-CORE-07, SR-CORE-37).
	 *
	 * @param string $page App page id.
	 * @return array<string, mixed>
	 */
	public function config( string $page ): array {
		$urls = array();
		foreach ( self::pages() as $slug => $id ) {
			$urls[ $id ] = admin_url( 'admin.php?page=' . $slug );
		}

		return array(
			'page'          => $page,
			'version'       => $this->plugin->version(),
			'coreApi'       => $this->plugin->core_api(),
			'urls'          => $urls,
			'exportUrl'     => admin_url( 'admin-post.php' ),
			'exportAction'  => LogController::EXPORT_ACTION,
			'exportNonce'   => wp_create_nonce( LogController::EXPORT_ACTION ),
			'orderUrl'      => $this->order_url(),
			'docsUrl'       => self::DOCS_URL,
			'serviceUrl'    => self::SERVICE_URL,
			'woocommerce'   => Shop::woocommerce_active(),
			'orderStatuses' => $this->order_statuses(),
			'countries'     => $this->countries(),
			'canInstall'    => current_user_can( 'install_plugins' ) && ( ! is_multisite() || is_super_admin() ),
			'multisite'     => is_multisite(),
		);
	}

	/**
	 * Order edit URL with the placeholder "%d" for the order id (HPOS or legacy screen).
	 */
	private function order_url(): string {
		if ( ! Shop::woocommerce_active() ) {
			return '';
		}

		if ( true === Shop::hpos_enabled() ) {
			return admin_url( 'admin.php?page=wc-orders&action=edit&id=%d' );
		}

		return admin_url( 'post.php?post=%d&action=edit' );
	}

	/**
	 * WooCommerce order statuses for the "order_status" field type.
	 *
	 * @return array<string, string>
	 */
	private function order_statuses(): array {
		if ( ! function_exists( 'wc_get_order_statuses' ) ) {
			return array();
		}

		$out = array();
		foreach ( (array) wc_get_order_statuses() as $key => $label ) {
			if ( is_string( $key ) && is_string( $label ) ) {
				$out[ $key ] = wp_strip_all_tags( $label );
			}
		}

		return $out;
	}

	/**
	 * Country names by lower-case code for the wizard (WooCommerce list when active).
	 *
	 * @return array<string, string>
	 */
	private function countries(): array {
		if ( ! function_exists( 'WC' ) ) {
			return array();
		}

		// Psalm has no WooCommerce stubs: read the list through a callable.
		$list = array( WC()->countries, 'get_countries' );
		if ( ! is_callable( $list ) ) {
			return array();
		}

		$out = array();
		foreach ( (array) call_user_func( $list ) as $code => $name ) {
			if ( is_string( $code ) && is_string( $name ) && 1 === preg_match( '/^[A-Z]{2}$/', $code ) ) {
				$out[ strtolower( $code ) ] = html_entity_decode( wp_strip_all_tags( $name ), ENT_QUOTES, 'UTF-8' );
			}
		}

		return $out;
	}

	/**
	 * Menu icon: the DEXTORA mark (20×20, from the Figma logo) as a local SVG data URI, no remote asset.
	 *
	 * WordPress documents this base64 data URI format for SVG menu icons (add_menu_page); the SVG is plain path data.
	 */
	public static function menu_icon(): string {
		return 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyMCAyMCI+PHBhdGggZmlsbD0iYmxhY2siIGQ9Ik0xMS4yOTM5IDAuNzM4MjgxTDguODA0NjkgMi4xNzY3NlYzLjY5NzI3TDEyLjYxODIgMS40OTQxNEwxNC44Mzc5IDIuNzYxNzJMOC44MDQ2OSA2LjI2NzU4VjcuNzg4MDlMMTYuMTYxMSAzLjUxNzU4TDE4Ljc1NjggNVY2LjUwMDk4TDE2LjI2MjcgNS4wNDI5N0wxNC45NDYzIDUuODAyNzNMMTguNzU2OCA4LjAyMTQ4VjEwLjU3MzJMMTIuNzE5NyA3LjA4Nzg5TDExLjQwMzMgNy44NDg2M0wxOC43NTY4IDEyLjA5MzhWMTVMMTcuNTU4NiAxNS42ODM2VjEyLjkzNTVMMTYuMjQxMiAxMi4xNzU4VjE2LjQzNTVMMTQuMDE1NiAxNy43MDdWMTAuODkwNkwxMi42OTkyIDEwLjEyOTlWMTguNDU4TDEwIDIwTDguNzQ5MDIgMTkuMjg1MkwxMS4zNzc5IDE3Ljc3NTRWMTYuMjU1OUw3LjQyNDggMTguNTI5M0w1LjE5MDQzIDE3LjI1MzlMMTEuMzc3OSAxMy42ODQ2VjEyLjE2NUwzLjkyMjg1IDE2LjQ2ODhMMy44NzU5OCAxNi41MDI5TDEuMjQzMTYgMTVWMTMuNDkxMkwzLjg3MjA3IDE0Ljk2NDhMNS4xODg0OCAxNC4yMDUxTDEuMjQzMTYgMTEuOTcyN1Y5LjM5MTZMNy40MTUwNCAxMi45MTk5TDguNzMxNDUgMTIuMTU5MkwxLjI0MzE2IDcuODcxMDlWNUwyLjYyODkxIDQuMjA4MDFWNy4wNTg1OUwzLjk0NTMxIDcuODE4MzZWMy40NTcwM0w2LjE1MTM3IDIuMTk3MjdWOS4xMzE4NEw3LjQ2Nzc3IDkuODkxNlYxLjQ0NTMxTDEwIDBMMTEuMjkzOSAwLjczODI4MVoiLz48L3N2Zz4=';
	}
}
