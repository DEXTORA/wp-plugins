<?php
/**
 * Uninstall of the core: exact keys only, multisite-aware (ARCHITECTURE.md §13, SR-CORE-33).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Lifecycle;

use Dextora\Core\Catalog\Actions;
use Dextora\Core\Catalog\Catalog;
use Dextora\Core\Log\Cleanup;
use Dextora\Core\Log\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Deletes the data of the core plugin. Never data of a module (AC-CORE-12): no wildcard delete.
 *
 * @security-critical
 */
final class Uninstaller {

	/**
	 * Options of the core on each site. Exact names; never a prefix match.
	 */
	public const OPTIONS = array(
		'dextora_modules',
		'dextora_core_settings',
		'dextora_core_secrets',
		'dextora_telemetry',
		'dextora_telemetry_last_report',
		'dextora_onboarding',
		'dextora_debug_until',
	);

	/**
	 * Transients of the core on each site.
	 */
	public const TRANSIENTS = array(
		Catalog::CACHE_KEY,
	);

	/**
	 * Scheduled hooks of the core.
	 */
	public const HOOKS = array(
		Cleanup::HOOK,
		'dextora_telemetry_send',
	);

	/**
	 * Option of the core settings, read to decide on the log table.
	 */
	private const SETTINGS_OPTION = 'dextora_core_settings';

	/**
	 * Runs the uninstall on one site or on every site of a network.
	 *
	 * @param \wpdb              $db            Database access.
	 * @param array<int, string> $catalog_slugs Slugs of the bundled catalog (lock options).
	 */
	public static function run( \wpdb $db, array $catalog_slugs = array() ): void {
		if ( ! is_multisite() ) {
			self::site( $db, $catalog_slugs );
			return;
		}

		$offset = 0;
		do {
			$ids = get_sites(
				array(
					'fields' => 'ids',
					'number' => 100,
					'offset' => $offset,
				)
			);
			foreach ( $ids as $blog_id ) {
				switch_to_blog( (int) $blog_id );
				try {
					self::site( $db, $catalog_slugs );
				} finally {
					restore_current_blog();
				}
			}
			$offset += 100;
			$found   = count( $ids );
		} while ( 100 === $found );
	}

	/**
	 * Deletes the core data of the current site.
	 *
	 * @param \wpdb              $db            Database access.
	 * @param array<int, string> $catalog_slugs Catalog slugs.
	 */
	public static function site( \wpdb $db, array $catalog_slugs = array() ): void {
		$settings    = get_option( self::SETTINGS_OPTION, array() );
		$delete_data = is_array( $settings ) && true === ( $settings['delete_data_on_uninstall'] ?? false );

		// The log table goes only when "Delete data on uninstall" is on (ARCHITECTURE.md §13).
		if ( $delete_data ) {
			( new Schema( $db ) )->drop();
		}

		foreach ( self::OPTIONS as $option ) {
			delete_option( $option );
		}

		// Lock options exist for static slugs and for slugs from the cached wordpress.org list (ADR 0012).
		foreach ( array_unique( array_merge( $catalog_slugs, self::cached_slugs() ) ) as $slug ) {
			if ( 1 === preg_match( '/^dextora(-[a-z0-9\-]{2,32})?$/D', $slug ) ) {
				delete_option( Actions::LOCK_PREFIX . $slug );
			}
		}

		foreach ( self::TRANSIENTS as $transient ) {
			delete_transient( $transient );
		}

		foreach ( self::HOOKS as $hook ) {
			wp_clear_scheduled_hook( $hook );
			if ( function_exists( 'as_unschedule_all_actions' ) ) {
				as_unschedule_all_actions( $hook, array(), Cleanup::GROUP );
			}
		}
	}

	/**
	 * Slugs in the cached wordpress.org answer of the current site.
	 *
	 * @return array<int, string>
	 */
	private static function cached_slugs(): array {
		$cached = get_transient( Catalog::CACHE_KEY );
		if ( ! is_array( $cached ) || ! isset( $cached['plugins'] ) || ! is_array( $cached['plugins'] ) ) {
			return array();
		}

		$slugs = array();
		foreach ( $cached['plugins'] as $plugin ) {
			if ( is_array( $plugin ) && isset( $plugin['slug'] ) && is_string( $plugin['slug'] ) ) {
				$slugs[] = $plugin['slug'];
			}
		}

		return $slugs;
	}
}
