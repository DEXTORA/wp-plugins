<?php
/**
 * Core plugin bootstrap and service container.
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core;

use Automattic\WooCommerce\Utilities\FeaturesUtil;
use Dextora\Core\Admin\Menu;
use Dextora\Core\Admin\Notices;
use Dextora\Core\Catalog\Actions as CatalogActions;
use Dextora\Core\Catalog\Catalog;
use Dextora\Core\Diagnostics\Diagnostics;
use Dextora\Core\Diagnostics\SiteHealth;
use Dextora\Core\Diagnostics\SupportReport;
use Dextora\Core\Lib\Qr\NbuQr;
use Dextora\Core\Lib\Validate\Validators;
use Dextora\Core\Lifecycle\Activator;
use Dextora\Core\Log\Cleanup;
use Dextora\Core\Log\CsvExporter;
use Dextora\Core\Log\Logger;
use Dextora\Core\Log\Redactor;
use Dextora\Core\Log\Repository;
use Dextora\Core\Log\Schema;
use Dextora\Core\Onboarding\Onboarding;
use Dextora\Core\Rest;
use Dextora\Core\Security\Crypto;
use Dextora\Core\Security\SecretStore;
use Dextora\Core\Settings\CoreSettings;
use Dextora\Core\Settings\FieldSanitizer;
use Dextora\Core\Settings\Owner;
use Dextora\Core\Settings\Settings;
use Dextora\Core\Settings\SettingsService;
use Dextora\Core\Support\Ids;
use Dextora\Core\Telemetry\Telemetry;

defined( 'ABSPATH' ) || exit;

/**
 * Holds the core services and fires the core hooks (MODULE-API.md §3, §8).
 *
 * Services are created lazily (ARCHITECTURE.md §12).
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
	 * Lazily created services by name.
	 *
	 * @var array<string, object>
	 */
	private array $services = array();

	/**
	 * Loggers by module id.
	 *
	 * @var array<string, Logger>
	 */
	private array $loggers = array();

	/**
	 * Secrets stores by module id.
	 *
	 * @var array<string, SecretStore>
	 */
	private array $secret_stores = array();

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
			self::$instance = new self( $file, $version, $core_api, new ModuleRegistry( $core_api, $version ) );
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
		add_action( 'init', array( $this, 'on_init' ), 10, 0 );
		add_action( 'admin_init', array( $this, 'on_admin_init' ), 10, 0 );
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ), 10, 0 );
		add_action( Cleanup::HOOK, array( $this, 'run_log_cleanup' ), 10, 0 );
		add_action( Telemetry::HOOK, array( $this, 'send_telemetry' ), 10, 0 );
		add_action( 'admin_post_' . Rest\LogController::EXPORT_ACTION, array( $this, 'export_log' ), 10, 0 );
		add_action( 'dextora_settings_saved', array( $this->core_settings(), 'on_saved' ), 10, 3 );
		add_filter( 'site_status_tests', array( $this, 'site_status_tests' ), 10, 1 );
		add_action( 'admin_notices', array( $this, 'admin_notices' ), 10, 0 );
		add_action( 'admin_menu', array( $this, 'admin_menu' ), 10, 0 );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue' ), 10, 1 );
		add_action( 'wp_initialize_site', array( $this, 'on_new_site' ), 20, 1 );

		register_activation_hook( $this->file, array( Activator::class, 'activate' ) );
		register_deactivation_hook( $this->file, array( Activator::class, 'deactivate' ) );
	}

	/**
	 * Fires the core hooks in the order of MODULE-API.md §3 and boots the modules.
	 */
	public function on_plugins_loaded(): void {
		$this->modules->set_logger( $this->log( Ids::CORE ) );

		do_action( 'dextora_loaded', $this );
		do_action( 'dextora_register_modules', $this->modules );
		$this->modules->boot_all();
		do_action( 'dextora_modules_booted', $this->modules );
	}

	/**
	 * Init: keeps the scheduled jobs in line with the settings.
	 */
	public function on_init(): void {
		$this->log_cleanup()->schedule();
		$this->telemetry()->sync_schedule();
	}

	/**
	 * Admin init: creates or updates the log table of the current site.
	 */
	public function on_admin_init(): void {
		$this->log_schema()->maybe_install();
	}

	/**
	 * Creates the log table for a new site of a network where the core is network-active.
	 *
	 * @param mixed $site New site (WP_Site).
	 */
	public function on_new_site( $site ): void {
		if ( is_object( $site ) && isset( $site->blog_id ) ) {
			Activator::install_site( (int) $site->blog_id );
		}
	}

	/**
	 * Registers the REST routes of the core (namespace dextora/v1).
	 */
	public function register_rest_routes(): void {
		$controllers = array(
			new Rest\SettingsController( $this ),
			new Rest\ModulesController( $this ),
			new Rest\LogController( $this ),
			new Rest\DiagnosticsController( $this ),
			new Rest\CatalogController( $this ),
			new Rest\OnboardingController( $this ),
			new Rest\TelemetryController( $this ),
		);

		foreach ( $controllers as $controller ) {
			$controller->register_routes();
		}
	}

	/**
	 * Cron and Action Scheduler callback of the log cleanup.
	 */
	public function run_log_cleanup(): void {
		$this->log_cleanup()->run();
	}

	/**
	 * Cron callback of the weekly telemetry send.
	 */
	public function send_telemetry(): void {
		$this->telemetry()->send();
	}

	/**
	 * Admin-post handler of the CSV export.
	 */
	public function export_log(): void {
		( new Rest\LogController( $this ) )->export();
	}

	/**
	 * Adds the core and module tests to Site Health.
	 *
	 * @param mixed $tests Site Health tests.
	 * @return mixed
	 */
	public function site_status_tests( $tests ) {
		return is_array( $tests ) ? $this->site_health()->add_tests( $tests ) : $tests;
	}

	/**
	 * Shows the "Update DEXTORA" notice on DEXTORA screens and the Plugins screen only.
	 */
	public function admin_notices(): void {
		( new Notices( $this->modules ) )->render();
	}

	/**
	 * Adds the DEXTORA menu and screens.
	 */
	public function admin_menu(): void {
		$this->admin()->register();
	}

	/**
	 * Loads the admin app on DEXTORA screens only.
	 *
	 * @param mixed $hook_suffix Hook suffix of the admin screen.
	 */
	public function admin_enqueue( $hook_suffix ): void {
		$this->admin()->enqueue( $hook_suffix );
	}

	/**
	 * Admin menu and app loader.
	 */
	public function admin(): Menu {
		return $this->service( 'admin_menu', fn (): Menu => new Menu( $this ) );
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
	 * Log service of a module (MODULE-API.md §8). The id is fixed in the instance (SR-CORE-41).
	 *
	 * @param string $module Module id or "core".
	 * @throws \InvalidArgumentException When the id is not valid.
	 */
	public function log( string $module ): Logger {
		if ( Ids::CORE !== $module && ! Ids::is_module_id( $module ) ) {
			throw new \InvalidArgumentException( 'Invalid module id.' );
		}

		if ( ! isset( $this->loggers[ $module ] ) ) {
			$settings                 = $this->core_settings();
			$this->loggers[ $module ] = new Logger(
				$module,
				$this->log_repository(),
				$this->redactor(),
				static function () use ( $settings ): bool {
					return $settings->debug_active();
				}
			);
		}

		return $this->loggers[ $module ];
	}

	/**
	 * Settings of a module or of the core (MODULE-API.md §6).
	 *
	 * @param string $module Module id or "core".
	 * @throws \InvalidArgumentException When the module is not registered.
	 */
	public function settings( string $module ): Settings {
		$owner = $this->owner( $module );
		if ( null === $owner ) {
			throw new \InvalidArgumentException( 'Unknown module id.' );
		}

		return new Settings( $owner );
	}

	/**
	 * Secrets store of a module (MODULE-API.md §7).
	 *
	 * @param string $module Module id or "core".
	 * @throws \InvalidArgumentException When the id is not valid.
	 */
	public function secrets( string $module ): SecretStore {
		if ( Ids::CORE !== $module && ! Ids::is_module_id( $module ) ) {
			throw new \InvalidArgumentException( 'Invalid module id.' );
		}

		if ( ! isset( $this->secret_stores[ $module ] ) ) {
			$this->secret_stores[ $module ] = new SecretStore( $module, $this->crypto() );
		}

		return $this->secret_stores[ $module ];
	}

	/**
	 * Settings owner: the core or a registered module.
	 *
	 * @param string $module Module id or "core".
	 */
	public function owner( string $module ): ?Owner {
		return Ids::CORE === $module ? $this->core_settings()->owner() : $this->modules->owner( $module );
	}

	/**
	 * Module registry.
	 */
	public function modules(): ModuleRegistry {
		return $this->modules;
	}

	/**
	 * Core settings.
	 */
	public function core_settings(): CoreSettings {
		return $this->service( 'core_settings', static fn (): CoreSettings => new CoreSettings() );
	}

	/**
	 * Settings read and save service.
	 */
	public function settings_service(): SettingsService {
		return $this->service(
			'settings_service',
			fn (): SettingsService => new SettingsService(
				new FieldSanitizer(),
				fn ( string $id ): SecretStore => $this->secrets( $id ),
				$this->log( Ids::CORE )
			)
		);
	}

	/**
	 * Cipher of the secrets store.
	 */
	public function crypto(): Crypto {
		return $this->service( 'crypto', static fn (): Crypto => Crypto::from_environment() );
	}

	/**
	 * Redactor of the log.
	 */
	public function redactor(): Redactor {
		return $this->service( 'redactor', static fn (): Redactor => new Redactor() );
	}

	/**
	 * Log table schema.
	 */
	public function log_schema(): Schema {
		return $this->service( 'log_schema', fn (): Schema => new Schema( $this->wpdb() ) );
	}

	/**
	 * Log table access.
	 */
	public function log_repository(): Repository {
		return $this->service( 'log_repository', fn (): Repository => new Repository( $this->wpdb(), $this->log_schema() ) );
	}

	/**
	 * Log cleanup job.
	 */
	public function log_cleanup(): Cleanup {
		$settings = $this->core_settings();

		return $this->service(
			'log_cleanup',
			fn (): Cleanup => new Cleanup(
				$this->log_repository(),
				static fn (): int => $settings->retention_days()
			)
		);
	}

	/**
	 * CSV exporter of the log.
	 */
	public function csv_exporter(): CsvExporter {
		return $this->service( 'csv_exporter', fn (): CsvExporter => new CsvExporter( $this->log_repository(), $this->redactor() ) );
	}

	/**
	 * Diagnostics checks.
	 */
	public function diagnostics(): Diagnostics {
		return $this->service( 'diagnostics', fn (): Diagnostics => new Diagnostics( $this ) );
	}

	/**
	 * Site Health integration.
	 */
	public function site_health(): SiteHealth {
		return $this->service( 'site_health', fn (): SiteHealth => new SiteHealth( $this->diagnostics() ) );
	}

	/**
	 * Support report builder.
	 */
	public function support_report(): SupportReport {
		return $this->service( 'support_report', fn (): SupportReport => new SupportReport( $this ) );
	}

	/**
	 * Module catalog.
	 */
	public function catalog(): Catalog {
		return $this->service(
			'catalog',
			fn (): Catalog => new Catalog( dirname( $this->file ) . '/catalog/modules.json', $this->modules, $this->log( Ids::CORE ), $this->onboarding() )
		);
	}

	/**
	 * Catalog actions: install, activate, update.
	 */
	public function catalog_actions(): CatalogActions {
		return $this->service( 'catalog_actions', fn (): CatalogActions => new CatalogActions( $this->catalog(), $this->log( Ids::CORE ) ) );
	}

	/**
	 * Onboarding state.
	 */
	public function onboarding(): Onboarding {
		return $this->service( 'onboarding', static fn (): Onboarding => new Onboarding() );
	}

	/**
	 * Opt-in telemetry (hard-disabled in this build, TELEMETRY.md §5).
	 */
	public function telemetry(): Telemetry {
		return $this->service(
			'telemetry',
			fn (): Telemetry => new Telemetry( $this->modules, $this->log_repository(), $this->log( Ids::CORE ), $this->version, Telemetry::BUILD_ENABLED, Telemetry::ENDPOINT )
		);
	}

	/**
	 * Validators of the shared library: edrpou(), rnokpp(), iban(), iban_ua(), phone_ua() (MODULE-API.md §8).
	 */
	public function validate(): Validators {
		return $this->service( 'validate', static fn (): Validators => new Validators() );
	}

	/**
	 * NBU payment QR builder of the shared library: build(), svg(), png() (ADR 0009).
	 */
	public function nbu_qr(): NbuQr {
		return $this->service( 'nbu_qr', fn (): NbuQr => new NbuQr( $this->validate() ) );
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

	/**
	 * Returns a service, creating it once.
	 *
	 * @template T of object
	 * @param string        $name    Service name.
	 * @param callable(): T $factory Factory.
	 * @return T
	 */
	private function service( string $name, callable $factory ) {
		if ( ! isset( $this->services[ $name ] ) ) {
			$this->services[ $name ] = $factory();
		}

		/**
		 * The factory made the service, so it has the type T.
		 *
		 * @var T $service
		 */
		$service = $this->services[ $name ];

		return $service;
	}

	/**
	 * The WordPress database object.
	 */
	private function wpdb(): \wpdb {
		global $wpdb;

		return $wpdb;
	}
}
