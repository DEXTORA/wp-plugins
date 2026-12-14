<?php
/**
 * Module catalog: static file + wordpress.org author query (ARCHITECTURE.md §7, ADR 0010, ADR 0012).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Catalog;

use Dextora\Core\Log\Logger;
use Dextora\Core\Modules\Compatibility;
use Dextora\Core\Modules\ManifestValidator;
use Dextora\Core\ModuleRegistry;
use Dextora\Core\Onboarding\Onboarding;
use Dextora\Core\Plugin;
use Dextora\Core\Support\Shop;

defined( 'ABSPATH' ) || exit;

/**
 * Lists the DEXTORA modules with market order, status and the actions of the current user.
 */
final class Catalog {

	/**
	 * Transient with the cleaned wordpress.org answer.
	 */
	public const CACHE_KEY = 'dextora_catalog_wporg';

	/**
	 * Cache time of the wordpress.org answer (ARCHITECTURE.md §7).
	 */
	public const CACHE_TTL = 43200;

	/**
	 * Accepted static slug format.
	 */
	public const SLUG_PATTERN = '/^dextora-[a-z0-9-]{2,32}$/';

	/**
	 * Status values.
	 */
	public const STATUS_NOT_INSTALLED     = 'not_installed';
	public const STATUS_PLANNED           = 'planned';
	public const STATUS_INACTIVE          = 'inactive';
	public const STATUS_NEEDS_CORE_UPDATE = 'needs_core_update';
	public const STATUS_NOT_CONNECTED     = 'not_connected';
	public const STATUS_NEEDS_SETUP       = 'needs_setup';
	public const STATUS_DISABLED          = 'disabled';
	public const STATUS_ERROR             = 'error';
	public const STATUS_READY             = 'ready';

	/**
	 * Remote data states.
	 */
	public const REMOTE_OFF    = 'off';
	public const REMOTE_CACHED = 'cached';
	public const REMOTE_FRESH  = 'fresh';
	public const REMOTE_FAILED = 'failed';

	/**
	 * Allowed categories of the static file.
	 */
	public const CATEGORY_PATTERN = '/^[a-z0-9-]{1,32}$/';

	/**
	 * Path of the static catalog JSON.
	 *
	 * @var string
	 */
	private string $file;

	/**
	 * Module registry.
	 *
	 * @var ModuleRegistry
	 */
	private ModuleRegistry $modules;

	/**
	 * Core logger.
	 *
	 * @var Logger
	 */
	private Logger $log;

	/**
	 * Onboarding state (country chosen in the wizard).
	 *
	 * @var Onboarding
	 */
	private Onboarding $onboarding;

	/**
	 * The wordpress.org client.
	 *
	 * @var WporgClient
	 */
	private WporgClient $client;

	/**
	 * Returns installed plugins: plugin file → version.
	 *
	 * @var callable(): array<string, string>
	 */
	private $installed;

	/**
	 * Tells whether a plugin file is active.
	 *
	 * @var callable(string): bool
	 */
	private $is_active;

	/**
	 * Returns the unreadable secret keys of a module id.
	 *
	 * @var callable(string): array<int, string>
	 */
	private $unreadable;

	/**
	 * Static entries after the check.
	 *
	 * @var array<int, array<string, mixed>>|null
	 */
	private ?array $entries = null;

	/**
	 * Constructor.
	 *
	 * @param string                                      $catalog_file Path of the static catalog JSON.
	 * @param ModuleRegistry                              $modules      Module registry.
	 * @param Logger                                      $log          Core logger.
	 * @param Onboarding                                  $onboarding   Onboarding state.
	 * @param WporgClient|null                            $client       wordpress.org client.
	 * @param (callable(): array<string, string>)|null    $installed    Installed plugins lookup.
	 * @param (callable(string): bool)|null               $is_active    Active plugin check.
	 * @param (callable(string): array<int, string>)|null $unreadable Unreadable secrets lookup.
	 */
	public function __construct(
		string $catalog_file,
		ModuleRegistry $modules,
		Logger $log,
		Onboarding $onboarding,
		?WporgClient $client = null,
		?callable $installed = null,
		?callable $is_active = null,
		?callable $unreadable = null
	) {
		$this->file       = $catalog_file;
		$this->modules    = $modules;
		$this->log        = $log;
		$this->onboarding = $onboarding;
		$this->client     = $client ?? new WporgClient();
		$this->installed  = $installed ?? array( self::class, 'installed_plugins' );
		$this->is_active  = $is_active ?? array( self::class, 'plugin_is_active' );
		$this->unreadable = $unreadable ?? array( self::class, 'unreadable_secrets' );
	}

	/**
	 * Store country: WooCommerce option, else the wizard country, else ''.
	 */
	public function store_country(): string {
		$country = Shop::store_country();

		return '' !== $country ? $country : $this->onboarding->country();
	}

	/**
	 * Checked entries of the static catalog file. Invalid entries are skipped with a log line.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function entries(): array {
		if ( null !== $this->entries ) {
			return $this->entries;
		}

		$this->entries = array();
		$data          = is_readable( $this->file ) ? wp_json_file_decode( $this->file, array( 'associative' => true ) ) : null;

		if ( ! is_array( $data ) || ! isset( $data['modules'] ) || ! is_array( $data['modules'] ) ) {
			$this->log->error( 'core.catalog.file_invalid', 'The static catalog file cannot be read.', array() );
			return $this->entries;
		}

		$seen = array();
		foreach ( array_values( $data['modules'] ) as $index => $item ) {
			$entry = is_array( $item ) ? $this->check_entry( $item ) : 'not_object';

			if ( is_string( $entry ) || isset( $seen[ $entry['slug'] ] ) ) {
				$this->log->warning(
					'core.catalog.invalid_entry',
					'A static catalog entry was skipped.',
					array(
						'index'  => $index,
						'reason' => is_string( $entry ) ? $entry : 'duplicate_slug',
					)
				);
				continue;
			}

			$seen[ $entry['slug'] ] = true;
			$this->entries[]        = $entry;
		}

		return $this->entries;
	}

	/**
	 * Catalog view for the admin.
	 *
	 * @param string $market      '' = store view, 'all', '*', 'eu' or a country code.
	 * @param bool   $with_remote True only when the admin opens the catalog: may query wordpress.org.
	 * @return array{store_market: string, market: string, markets: array<string, int>, remote: string, modules: array<int, array<string, mixed>>}
	 */
	public function list( string $market = '', bool $with_remote = false ): array {
		$cc     = $this->store_country();
		$remote = $this->remote( $with_remote );
		$all    = $this->merged( $remote );

		if ( '' !== $market && 'all' !== $market && ! Markets::is_valid( $market ) ) {
			$market = '';
		}
		if ( '' === $market && '' === $cc ) {
			$market = 'all';
		}

		$counts = array();
		foreach ( $all as $entry ) {
			foreach ( $entry['markets'] as $code ) {
				$counts[ $code ] = ( $counts[ $code ] ?? 0 ) + 1;
			}
		}
		ksort( $counts );

		$selected = array();
		foreach ( $all as $index => $entry ) {
			$rank = $this->rank( $entry['markets'], $cc );

			if ( '' === $market && 2 === $rank ) {
				continue;
			}
			if ( '' !== $market && 'all' !== $market && ! $this->in_market( $entry['markets'], $market ) ) {
				continue;
			}

			$selected[] = array(
				'rank'  => $rank,
				'index' => $index,
				'entry' => $entry,
			);
		}

		usort(
			$selected,
			static function ( array $a, array $b ): int {
				return array( $a['rank'], $a['index'] ) <=> array( $b['rank'], $b['index'] );
			}
		);

		$modules = array();
		foreach ( $selected as $row ) {
			$modules[] = $this->decorate( $row['entry'], $remote );
		}

		return array(
			'store_market' => $cc,
			'market'       => '' === $market ? $cc : $market,
			'markets'      => $counts,
			'remote'       => $remote['state'],
			'modules'      => $modules,
		);
	}

	/**
	 * One entry with status and actions. Uses the cached wordpress.org data only, never a request.
	 *
	 * @param string $slug Plugin slug.
	 * @return array<string, mixed>|null
	 */
	public function find( string $slug ): ?array {
		if ( 1 !== preg_match( self::SLUG_PATTERN, $slug ) ) {
			return null;
		}

		$remote = $this->remote( false );

		foreach ( $this->merged( $remote ) as $entry ) {
			if ( $entry['slug'] === $slug ) {
				return $this->decorate( $entry, $remote );
			}
		}

		return null;
	}

	/**
	 * Tells whether the current user can run a catalog action (SECURITY.md §9 rule 18).
	 *
	 * @param string $capability install_plugins, activate_plugins or update_plugins.
	 */
	public static function user_can( string $capability ): bool {
		if ( ! current_user_can( $capability ) ) {
			return false;
		}

		return ! is_multisite() || is_super_admin();
	}

	/**
	 * Installed plugins: plugin file → version.
	 *
	 * @return array<string, string>
	 */
	public static function installed_plugins(): array {
		if ( ! function_exists( 'get_plugins' ) ) {
			self::load_admin_file( 'wp-admin/includes/plugin.php' );
		}

		$out = array();
		foreach ( get_plugins() as $file => $data ) {
			$out[ (string) $file ] = isset( $data['Version'] ) && is_string( $data['Version'] ) ? $data['Version'] : '';
		}

		return $out;
	}

	/**
	 * Tells whether a plugin file is active on this site or network-wide.
	 *
	 * @param string $file Plugin file.
	 */
	public static function plugin_is_active( string $file ): bool {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			self::load_admin_file( 'wp-admin/includes/plugin.php' );
		}

		return is_plugin_active( $file ) || ( is_multisite() && is_plugin_active_for_network( $file ) );
	}

	/**
	 * Loads a file of WordPress below ABSPATH (wp-admin helpers are not loaded in REST requests).
	 *
	 * @param string $relative Fixed relative path.
	 */
	public static function load_admin_file( string $relative ): void {
		$path = ABSPATH . $relative;

		if ( is_readable( $path ) ) {
			require_once $path;
		}
	}

	/**
	 * Unreadable secret keys of a module (SR-CORE-11: the module then needs setup).
	 *
	 * @param string $id Module id.
	 * @return array<int, string>
	 */
	public static function unreadable_secrets( string $id ): array {
		try {
			return Plugin::instance()->secrets( $id )->unreadable_keys();
		} catch ( \Throwable $e ) {
			return array();
		}
	}

	/**
	 * The wordpress.org data: from the cache, or from a request when allowed.
	 *
	 * @param bool $allow_request Query wordpress.org when the cache is empty.
	 * @return array{state: string, plugins: array<string, array<string, mixed>>}
	 */
	private function remote( bool $allow_request ): array {
		$cached = get_transient( self::CACHE_KEY );

		if ( is_array( $cached ) && isset( $cached['plugins'] ) && is_array( $cached['plugins'] ) ) {
			// Re-check the cached data: another plugin can write the transient.
			$parsed = WporgClient::parse( array( 'plugins' => $cached['plugins'] ) );
			if ( is_array( $parsed ) ) {
				return array(
					'state'   => self::REMOTE_CACHED,
					'plugins' => $this->by_slug( $parsed ),
				);
			}
		}

		if ( ! $allow_request ) {
			return array(
				'state'   => self::REMOTE_OFF,
				'plugins' => array(),
			);
		}

		$result = $this->client->query();

		if ( $result instanceof \WP_Error ) {
			$this->log->warning( 'core.catalog.remote_failed', 'wordpress.org catalog query failed; the static list is shown.', array( 'reason' => $result->get_error_message() ) );
			return array(
				'state'   => self::REMOTE_FAILED,
				'plugins' => array(),
			);
		}

		set_transient(
			self::CACHE_KEY,
			array(
				'fetched_at' => time(),
				'plugins'    => $result,
			),
			self::CACHE_TTL
		);

		return array(
			'state'   => self::REMOTE_FRESH,
			'plugins' => $this->by_slug( $result ),
		);
	}

	/**
	 * Static entries with wordpress.org data, plus wordpress.org plugins that the file does not list.
	 *
	 * @param array{state: string, plugins: array<string, array<string, mixed>>} $remote Remote data.
	 * @return array<int, array<string, mixed>>
	 */
	private function merged( array $remote ): array {
		$out    = array();
		$listed = array();

		foreach ( $this->entries() as $entry ) {
			$entry['source']          = 'static';
			$entry['wporg']           = $remote['plugins'][ $entry['slug'] ] ?? null;
			$listed[ $entry['slug'] ] = true;
			$out[]                    = $entry;
		}

		foreach ( $remote['plugins'] as $slug => $plugin ) {
			// The core itself is not a catalog module.
			if ( isset( $listed[ $slug ] ) || 'dextora' === $slug ) {
				continue;
			}

			$out[] = array(
				'slug'                 => $slug,
				'id'                   => substr( $slug, strlen( 'dextora-' ) ),
				'name'                 => $plugin['name'],
				'description'          => $plugin['short_description'],
				'markets'              => $plugin['markets'],
				'category'             => 'other',
				'platform'             => 'wp',
				'requires_woocommerce' => false,
				'service_url'          => null,
				'source'               => 'wporg',
				'wporg'                => $plugin,
			);
		}

		return $out;
	}

	/**
	 * Adds status, versions and actions to an entry.
	 *
	 * @param array<string, mixed>                                               $entry  Entry.
	 * @param array{state: string, plugins: array<string, array<string, mixed>>} $remote Remote data.
	 * @return array<string, mixed>
	 */
	private function decorate( array $entry, array $remote ): array {
		$slug      = (string) $entry['slug'];
		$file      = $slug . '/' . $slug . '.php';
		$installed = ( $this->installed )();
		$wporg     = is_array( $entry['wporg'] ) ? $entry['wporg'] : null;
		$known     = self::REMOTE_OFF !== $remote['state'] && self::REMOTE_FAILED !== $remote['state'];
		$version   = $installed[ $file ] ?? null;
		$actions   = array();
		$reason    = '';
		$module    = null;

		if ( null === $version ) {
			if ( $known && null === $wporg ) {
				$status = self::STATUS_PLANNED;
			} else {
				$status    = self::STATUS_NOT_INSTALLED;
				$actions[] = $this->action( 'install', 'install_plugins', $slug );
			}
		} elseif ( ! ( $this->is_active )( $file ) ) {
			$status    = self::STATUS_INACTIVE;
			$actions[] = $this->action( 'activate', 'activate_plugins', $slug );
		} else {
			$id = $this->modules->id_for_plugin_file( $file );
			if ( null === $id ) {
				$status = self::STATUS_NOT_CONNECTED;
			} else {
				$module = $this->modules->status( $id );
				$status = $this->active_status( $id, (string) $module );
				$reason = in_array( $status, array( self::STATUS_ERROR, self::STATUS_NEEDS_CORE_UPDATE ), true ) ? (string) $module : '';

				if ( self::STATUS_NEEDS_CORE_UPDATE === $status ) {
					$actions[] = $this->action( 'update', 'update_plugins', 'dextora' );
				} elseif ( in_array( $status, array( self::STATUS_READY, self::STATUS_NEEDS_SETUP ), true ) ) {
					$manifest  = $this->modules->get( $id );
					$cap       = is_array( $manifest ) && is_string( $manifest['capability'] ?? null ) ? $manifest['capability'] : 'manage_options';
					$actions[] = array(
						'action'     => 'settings',
						'target'     => $id,
						'capability' => $cap,
						'can'        => current_user_can( $cap ),
					);
				}
			}

			if ( null !== $wporg && is_string( $wporg['version'] ?? null ) && version_compare( $wporg['version'], $version, '>' ) ) {
				$actions[] = $this->action( 'update', 'update_plugins', $slug );
			}
		}

		return array(
			'slug'                 => $slug,
			'id'                   => $entry['id'],
			'name'                 => $entry['name'],
			'description'          => $entry['description'],
			'markets'              => $entry['markets'],
			'category'             => $entry['category'],
			'platform'             => $entry['platform'],
			'requires_woocommerce' => $entry['requires_woocommerce'],
			'service_url'          => $entry['service_url'],
			'source'               => $entry['source'],
			'on_wporg'             => $known ? null !== $wporg : null,
			'wporg_version'        => null === $wporg ? null : $wporg['version'],
			'installed_version'    => $version,
			'status'               => $status,
			'reason'               => $reason,
			'module_status'        => $module,
			'actions'              => $actions,
		);
	}

	/**
	 * Status of an active module that registered.
	 *
	 * @param string $id     Module id.
	 * @param string $module Registry status.
	 */
	private function active_status( string $id, string $module ): string {
		switch ( $module ) {
			case Compatibility::NEEDS_CORE_UPDATE:
				return self::STATUS_NEEDS_CORE_UPDATE;
			case ModuleRegistry::STATUS_DISABLED:
				return self::STATUS_DISABLED;
			case ModuleRegistry::STATUS_ACTIVE:
				return array() === ( $this->unreadable )( $id ) ? self::STATUS_READY : self::STATUS_NEEDS_SETUP;
			default:
				// incompatible_api, requires_missing, error, registered (boot did not run).
				return self::STATUS_ERROR;
		}
	}

	/**
	 * Builds a catalog action with the "can" flag of the current user.
	 *
	 * @param string $action     Action.
	 * @param string $capability Capability.
	 * @param string $target     Target slug.
	 * @return array{action: string, target: string, capability: string, can: bool}
	 */
	private function action( string $action, string $capability, string $target ): array {
		return array(
			'action'     => $action,
			'target'     => $target,
			'capability' => $capability,
			'can'        => self::user_can( $capability ),
		);
	}

	/**
	 * Rank for the market order: 0 = store market, 1 = all markets, 2 = other markets.
	 *
	 * @param array<int, string> $markets Markets.
	 * @param string             $cc      Store country.
	 */
	private function rank( array $markets, string $cc ): int {
		if ( Markets::matches( $markets, $cc ) ) {
			return 0;
		}

		return in_array( Markets::ALL, $markets, true ) ? 1 : 2;
	}

	/**
	 * Tells whether an entry belongs to a selected market code.
	 *
	 * @param array<int, string> $markets Markets of the entry.
	 * @param string             $market  Selected code: '*', 'eu' or a country code.
	 */
	private function in_market( array $markets, string $market ): bool {
		return in_array( $market, $markets, true ) || Markets::matches( $markets, $market );
	}

	/**
	 * Checks one static entry.
	 *
	 * @param array<mixed> $item Raw entry.
	 * @return array<string, mixed>|string Entry, or a reason code.
	 */
	private function check_entry( array $item ) {
		$slug = isset( $item['slug'] ) && is_string( $item['slug'] ) ? $item['slug'] : '';
		if ( 1 !== preg_match( self::SLUG_PATTERN, $slug ) ) {
			return 'invalid_slug';
		}

		$id = substr( $slug, strlen( 'dextora-' ) );
		if ( ! isset( $item['id'] ) || $item['id'] !== $id ) {
			return 'invalid_id';
		}

		$name = isset( $item['name'] ) && is_string( $item['name'] ) ? sanitize_text_field( $item['name'] ) : '';
		if ( '' === $name ) {
			return 'invalid_name';
		}

		$markets = $item['markets'] ?? null;
		if ( ! is_array( $markets ) || array() === $markets ) {
			return 'invalid_markets';
		}
		$markets = array_values( $markets );
		foreach ( $markets as $market ) {
			if ( ! is_string( $market ) || ! Markets::is_valid( $market ) ) {
				return 'invalid_markets';
			}
		}
		if ( in_array( Markets::ALL, $markets, true ) && array( Markets::ALL ) !== $markets ) {
			return 'invalid_markets';
		}

		$service_url = isset( $item['service_url'] ) && is_string( $item['service_url'] ) ? ManifestValidator::https_url( $item['service_url'] ) : null;
		if ( null === $service_url ) {
			return 'invalid_service_url';
		}

		$category = isset( $item['category'] ) && is_string( $item['category'] ) && 1 === preg_match( self::CATEGORY_PATTERN, $item['category'] ) ? $item['category'] : 'other';
		$platform = isset( $item['platform'] ) && in_array( $item['platform'], array( 'woocommerce', 'wp' ), true ) ? $item['platform'] : 'wp';

		return array(
			'slug'                 => $slug,
			'id'                   => $id,
			'name'                 => $name,
			'description'          => isset( $item['description'] ) && is_string( $item['description'] ) ? sanitize_text_field( $item['description'] ) : '',
			'markets'              => $markets,
			'category'             => $category,
			'platform'             => $platform,
			'requires_woocommerce' => isset( $item['requires_woocommerce'] ) && true === $item['requires_woocommerce'],
			'service_url'          => $service_url,
		);
	}

	/**
	 * Indexes clean wordpress.org entries by slug.
	 *
	 * @param array<int, array<string, mixed>> $plugins Entries.
	 * @return array<string, array<string, mixed>>
	 */
	private function by_slug( array $plugins ): array {
		$out = array();
		foreach ( $plugins as $plugin ) {
			$out[ (string) $plugin['slug'] ] = $plugin;
		}

		return $out;
	}
}
