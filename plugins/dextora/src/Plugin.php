<?php
/**
 * Core plugin bootstrap.
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core;

use Automattic\WooCommerce\Utilities\FeaturesUtil;

defined( 'ABSPATH' ) || exit;

/**
 * Holds the core services and fires the core hooks (MODULE-API.md §3).
 */
final class Plugin {

	/**
	 * The one instance per request.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Absolute path of the main plugin file.
	 *
	 * @var string
	 */
	private string $file;

	/**
	 * Plugin version.
	 *
	 * @var string
	 */
	private string $version;

	/**
	 * Core API version, MAJOR.MINOR (MODULE-API.md §5).
	 *
	 * @var string
	 */
	private string $core_api;

	/**
	 * Module registry.
	 *
	 * @var ModuleRegistry
	 */
	private ModuleRegistry $modules;

	/**
	 * True after start() added the hooks.
	 *
	 * @var bool
	 */
	private bool $started = false;

	/**
	 * Constructor.
	 *
	 * @param string         $file     Absolute path of the main plugin file.
	 * @param string         $version  Plugin version.
	 * @param string         $core_api Core API version.
	 * @param ModuleRegistry $modules  Module registry.
	 */
	public function __construct( string $file, string $version, string $core_api, ModuleRegistry $modules ) {
		$this->file     = $file;
		$this->version  = $version;
		$this->core_api = $core_api;
		$this->modules  = $modules;
	}

	/**
	 * Creates the instance once and returns it.
	 *
	 * @param string $file     Absolute path of the main plugin file.
	 * @param string $version  Plugin version.
	 * @param string $core_api Core API version.
	 */
	public static function create( string $file, string $version, string $core_api ): self {
		if ( null === self::$instance ) {
			self::$instance = new self( $file, $version, $core_api, new ModuleRegistry() );
		}

		return self::$instance;
	}

	/**
	 * Returns the instance.
	 *
	 * @throws \LogicException When the core main file did not run.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			throw new \LogicException( 'The DEXTORA core plugin is not loaded.' );
		}

		return self::$instance;
	}

	/**
	 * Adds the WordPress hooks. Runs once.
	 */
	public function start(): void {
		if ( $this->started ) {
			return;
		}

		$this->started = true;

		add_action( 'before_woocommerce_init', array( $this, 'declare_woocommerce_compatibility' ), 10, 0 );
		add_action( 'plugins_loaded', array( $this, 'on_plugins_loaded' ), 5, 0 );
	}

	/**
	 * Fires the core hooks in the order of MODULE-API.md §3.
	 *
	 * The compatibility check and boot() of the modules come with core API 1.0 (phase 1).
	 */
	public function on_plugins_loaded(): void {
		do_action( 'dextora_loaded', $this );
		do_action( 'dextora_register_modules', $this->modules );
		do_action( 'dextora_modules_booted', $this->modules );
	}

	/**
	 * Declares compatibility with HPOS and the cart and checkout blocks.
	 *
	 * The core works without WooCommerce, so the class can be missing.
	 */
	public function declare_woocommerce_compatibility(): void {
		if ( ! class_exists( FeaturesUtil::class ) ) {
			return;
		}

		FeaturesUtil::declare_compatibility( 'custom_order_tables', $this->file, true );
		FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', $this->file, true );
	}

	/**
	 * Module registry.
	 */
	public function modules(): ModuleRegistry {
		return $this->modules;
	}

	/**
	 * Plugin version.
	 */
	public function version(): string {
		return $this->version;
	}

	/**
	 * Core API version.
	 */
	public function core_api(): string {
		return $this->core_api;
	}

	/**
	 * Absolute path of the main plugin file.
	 */
	public function file(): string {
		return $this->file;
	}
}
