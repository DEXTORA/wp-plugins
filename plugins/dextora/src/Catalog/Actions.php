<?php
/**
 * Catalog actions: install, activate, update (ARCHITECTURE.md §7, SR-CORE-16, SR-CORE-18, SR-CORE-39).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Catalog;

use Dextora\Core\Log\Logger;
use Dextora\Core\Support\Errors;

defined( 'ABSPATH' ) || exit;

/**
 * Runs catalog actions only through the WordPress installer and activation API.
 *
 * Accepts only slugs of the catalog (and "dextora" for "Update DEXTORA"). Takes a lock per slug.
 * Upgrader output and error details go to the log; the browser gets a generic error and the request id.
 *
 * @security-critical
 */
final class Actions {

	/**
	 * Hosts that may serve a plugin package (SR-CORE-18).
	 */
	public const ALLOWED_HOSTS = array( 'downloads.wordpress.org' );

	/**
	 * Lock option prefix.
	 */
	public const LOCK_PREFIX = 'dextora_catalog_lock_';

	/**
	 * Lock age after which a lock counts as stale (seconds).
	 */
	public const LOCK_TTL = 600;

	/**
	 * Slug of the core plugin.
	 */
	public const CORE_SLUG = 'dextora';

	/**
	 * Catalog.
	 *
	 * @var Catalog
	 */
	private Catalog $catalog;

	/**
	 * Core logger.
	 *
	 * @var Logger
	 */
	private Logger $log;

	/**
	 * Runs the upgrader: (action, target) → array{0: mixed result, 1: skin errors or null}.
	 *
	 * @var callable(string, string): array{0: mixed, 1: \WP_Error|null}
	 */
	private $runner;

	/**
	 * Constructor.
	 *
	 * @param Catalog                                                             $catalog Catalog.
	 * @param Logger                                                              $log     Core logger.
	 * @param (callable(string, string): array{0: mixed, 1: \WP_Error|null})|null $runner  Upgrader runner (tests).
	 */
	public function __construct( Catalog $catalog, Logger $log, ?callable $runner = null ) {
		$this->catalog = $catalog;
		$this->log     = $log;
		$this->runner  = $runner ?? array( self::class, 'run_plugin_upgrader' );
	}

	/**
	 * Installs a catalog module from wordpress.org.
	 *
	 * @param string $slug    Plugin slug.
	 * @param bool   $network Network context (multisite; recorded only).
	 * @return array<string, mixed>|\WP_Error
	 */
	public function install( string $slug, bool $network = false ) {
		$entry = $this->check( $slug, 'install', 'install_plugins' );
		if ( $entry instanceof \WP_Error ) {
			return $entry;
		}
		if ( null !== $entry['installed_version'] ) {
			return $this->fail( $slug, 'install', 'already_installed', 'dextora_conflict', 409 );
		}

		return $this->locked(
			$slug,
			'install',
			function () use ( $slug, $network ) {
				self::load_admin_files();

				$api = plugins_api(
					'plugin_information',
					array(
						'slug'   => $slug,
						'fields' => array(
							'sections'          => false,
							'short_description' => false,
							'icons'             => false,
							'banners'           => false,
							'reviews'           => false,
						),
					)
				);

				if ( $api instanceof \WP_Error || ! is_object( $api ) ) {
					return $this->fail( $slug, 'install', 'plugins_api_failed', 'dextora_not_available', 409 );
				}

				$link = isset( $api->download_link ) && is_string( $api->download_link ) ? $api->download_link : '';
				if ( ! self::allowed_package( $link ) ) {
					return $this->fail( $slug, 'install', 'package_host_refused', 'dextora_package_refused', 502 );
				}

				return $this->run_upgrader( $slug, 'install', $network, $link );
			}
		);
	}

	/**
	 * Activates an installed catalog module.
	 *
	 * @param string $slug    Plugin slug.
	 * @param bool   $network Network-wide activation on multisite.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function activate( string $slug, bool $network = false ) {
		$entry = $this->check( $slug, 'activate', 'activate_plugins' );
		if ( $entry instanceof \WP_Error ) {
			return $entry;
		}
		if ( null === $entry['installed_version'] ) {
			return $this->fail( $slug, 'activate', 'not_installed', 'dextora_conflict', 409 );
		}

		return $this->locked(
			$slug,
			'activate',
			function () use ( $slug, $network ) {
				self::load_admin_files();

				$network = $network && is_multisite();
				ob_start();
				$result = activate_plugin( $slug . '/' . $slug . '.php', '', $network );
				$output = (string) ob_get_clean();

				if ( $result instanceof \WP_Error ) {
					return $this->fail( $slug, 'activate', (string) $result->get_error_code(), 'dextora_action_failed', 500 );
				}

				return $this->success( $slug, 'activate', $network, '' !== $output );
			}
		);
	}

	/**
	 * Updates a catalog module, or the core ("Update DEXTORA").
	 *
	 * @param string $slug Plugin slug or "dextora".
	 * @return array<string, mixed>|\WP_Error
	 */
	public function update( string $slug ) {
		$entry = $this->check( $slug, 'update', 'update_plugins' );
		if ( $entry instanceof \WP_Error ) {
			return $entry;
		}

		return $this->locked(
			$slug,
			'update',
			function () use ( $slug ) {
				self::load_admin_files();

				return $this->run_upgrader( $slug, 'update', false, $slug . '/' . $slug . '.php' );
			}
		);
	}

	/**
	 * Filter "upgrader_pre_download": refuses a package from any host outside the allowlist.
	 *
	 * @param mixed $reply   Short-circuit value.
	 * @param mixed $package Package URL.
	 * @return mixed
	 */
	public function guard_download( $reply, $package ) {
		if ( ! is_string( $package ) || ! self::allowed_package( $package ) ) {
			$this->log->error( 'core.catalog.package_refused', 'Package download refused: host not allowed.', array() );
			return new \WP_Error( 'dextora_package_refused', __( 'The package source is not allowed.', 'dextora' ) );
		}

		return $reply;
	}

	/**
	 * Tells whether a package URL is https on an allowed host.
	 *
	 * @param string $url Package URL.
	 */
	public static function allowed_package( string $url ): bool {
		$scheme = wp_parse_url( $url, PHP_URL_SCHEME );
		$host   = wp_parse_url( $url, PHP_URL_HOST );
		$port   = wp_parse_url( $url, PHP_URL_PORT );
		$user   = wp_parse_url( $url, PHP_URL_USER );

		return 'https' === $scheme
			&& is_string( $host )
			&& in_array( strtolower( $host ), self::ALLOWED_HOSTS, true )
			&& null === $port
			&& null === $user;
	}

	/**
	 * Default runner: Plugin_Upgrader with a skin that keeps output and errors.
	 *
	 * @param string $action "install" or "update".
	 * @param string $target Package URL (install) or plugin file (update).
	 * @return array{0: mixed, 1: \WP_Error|null}
	 */
	public static function run_plugin_upgrader( string $action, string $target ): array {
		self::load_admin_files();

		$skin     = new \WP_Ajax_Upgrader_Skin();
		$upgrader = new \Plugin_Upgrader( $skin );
		$result   = 'install' === $action ? $upgrader->install( $target ) : $upgrader->upgrade( $target );
		$errors   = $skin->get_errors();

		return array( $result, $errors instanceof \WP_Error ? $errors : null );
	}

	/**
	 * Checks the slug, the catalog status and the capability (defence in depth to the REST check).
	 *
	 * @param string $slug       Slug.
	 * @param string $action     Action.
	 * @param string $capability Capability.
	 * @return array<string, mixed>|\WP_Error Catalog entry or an error.
	 */
	private function check( string $slug, string $action, string $capability ) {
		if ( 'update' === $action && self::CORE_SLUG === $slug ) {
			$entry = array(
				'slug'              => self::CORE_SLUG,
				'status'            => Catalog::STATUS_READY,
				'installed_version' => '',
			);
		} else {
			$entry = $this->catalog->find( $slug );
		}

		if ( null === $entry ) {
			$this->log->warning(
				'core.catalog.unknown_slug',
				'Catalog action refused: slug not in the catalog.',
				array(
					'action'  => $action,
					'user_id' => get_current_user_id(),
				)
			);
			return Errors::make( 'dextora_unknown_module', __( 'This plugin is not a DEXTORA module.', 'dextora' ), 400 );
		}

		if ( ! current_user_can( $capability ) ) {
			return Errors::forbidden();
		}

		if ( is_multisite() && ! is_super_admin() ) {
			return Errors::make( 'dextora_network_only', __( 'Ask the network administrator.', 'dextora' ), 403 );
		}

		if ( Catalog::STATUS_PLANNED === $entry['status'] ) {
			return Errors::make( 'dextora_not_available', __( 'This module is not available on WordPress.org yet.', 'dextora' ), 409 );
		}

		return $entry;
	}

	/**
	 * Runs a callback under the lock of a slug.
	 *
	 * @param string                                       $slug     Slug.
	 * @param string                                       $action   Action.
	 * @param callable(): (array<string, mixed>|\WP_Error) $callback Work.
	 * @return array<string, mixed>|\WP_Error
	 */
	private function locked( string $slug, string $action, callable $callback ) {
		if ( ! $this->lock( $slug ) ) {
			return $this->fail( $slug, $action, 'locked', 'dextora_busy', 409 );
		}

		try {
			return $callback();
		} catch ( \Throwable $e ) {
			$this->log->error(
				'core.catalog.exception',
				'Catalog action failed with an exception.',
				array(
					'slug'      => $slug,
					'action'    => $action,
					'exception' => get_class( $e ),
					'message'   => $e->getMessage(),
				)
			);
			return Errors::server();
		} finally {
			delete_option( self::LOCK_PREFIX . $slug );
		}
	}

	/**
	 * Takes the lock of a slug. add_option() is atomic: it fails when the option exists.
	 *
	 * @param string $slug Slug.
	 */
	private function lock( string $slug ): bool {
		$name = self::LOCK_PREFIX . $slug;

		if ( add_option( $name, time(), '', false ) ) {
			return true;
		}

		$since = get_option( $name, 0 );
		if ( is_numeric( $since ) && time() - (int) $since > self::LOCK_TTL ) {
			delete_option( $name );
			return add_option( $name, time(), '', false );
		}

		return false;
	}

	/**
	 * Runs Plugin_Upgrader install or upgrade with the download guard and output capture.
	 *
	 * @param string $slug    Slug.
	 * @param string $action  "install" or "update".
	 * @param bool   $network Network context.
	 * @param string $target  Package URL (install) or plugin file (update).
	 * @return array<string, mixed>|\WP_Error
	 */
	private function run_upgrader( string $slug, string $action, bool $network, string $target ) {
		add_filter( 'upgrader_pre_download', array( $this, 'guard_download' ), 10, 2 );

		ob_start();
		try {
			list( $result, $skin_error ) = ( $this->runner )( $action, $target );
		} finally {
			ob_end_clean();
			remove_filter( 'upgrader_pre_download', array( $this, 'guard_download' ), 10 );
		}

		if ( $result instanceof \WP_Error ) {
			return $this->fail( $slug, $action, (string) $result->get_error_code(), 'dextora_action_failed', 500 );
		}
		if ( null !== $skin_error && $skin_error->has_errors() ) {
			return $this->fail( $slug, $action, (string) $skin_error->get_error_code(), 'dextora_action_failed', 500 );
		}
		if ( true !== $result ) {
			return $this->fail( $slug, $action, 'no_result', 'dextora_action_failed', 500 );
		}

		return $this->success( $slug, $action, $network, false );
	}

	/**
	 * Success: log line and result.
	 *
	 * @param string $slug    Slug.
	 * @param string $action  Action.
	 * @param bool   $network Network context.
	 * @param bool   $output  The action printed output (captured, not sent).
	 * @return array<string, mixed>
	 */
	private function success( string $slug, string $action, bool $network, bool $output ): array {
		$this->log->info(
			'core.catalog.action',
			'Catalog action done.',
			array(
				'slug'    => $slug,
				'action'  => $action,
				'result'  => 'ok',
				'network' => $network,
				'output'  => $output,
				'user_id' => get_current_user_id(),
			)
		);

		return array(
			'slug'   => $slug,
			'action' => $action,
			'result' => 'ok',
		);
	}

	/**
	 * Failure: log line with the detail, generic error to the browser.
	 *
	 * @param string $slug   Slug.
	 * @param string $action Action.
	 * @param string $detail Detail code for the log.
	 * @param string $code   Error code for the browser.
	 * @param int    $status HTTP status.
	 */
	private function fail( string $slug, string $action, string $detail, string $code, int $status ): \WP_Error {
		$this->log->error(
			'core.catalog.action',
			'Catalog action failed.',
			array(
				'slug'    => $slug,
				'action'  => $action,
				'result'  => 'error',
				'detail'  => $detail,
				'user_id' => get_current_user_id(),
			)
		);

		$messages = array(
			'dextora_busy'            => __( 'Another action on this module is running. Try again in a minute.', 'dextora' ),
			'dextora_not_available'   => __( 'This module is not available on WordPress.org yet.', 'dextora' ),
			'dextora_package_refused' => __( 'The package source is not allowed.', 'dextora' ),
			'dextora_conflict'        => __( 'This action does not fit the module state. Reload the page.', 'dextora' ),
		);

		return Errors::make( $code, $messages[ $code ] ?? __( 'The action failed. Give the request id to support.', 'dextora' ), $status );
	}

	/**
	 * Loads the WordPress admin files of the installer when they are missing.
	 */
	private static function load_admin_files(): void {
		$files = array(
			'plugins_api'                    => 'wp-admin/includes/plugin-install.php',
			'activate_plugin'                => 'wp-admin/includes/plugin.php',
			'request_filesystem_credentials' => 'wp-admin/includes/file.php',
			'show_message'                   => 'wp-admin/includes/misc.php',
		);
		foreach ( $files as $function => $file ) {
			if ( ! function_exists( $function ) ) {
				Catalog::load_admin_file( $file );
			}
		}

		if ( ! class_exists( 'Plugin_Upgrader', false ) ) {
			Catalog::load_admin_file( 'wp-admin/includes/class-wp-upgrader.php' );
		}
	}
}
