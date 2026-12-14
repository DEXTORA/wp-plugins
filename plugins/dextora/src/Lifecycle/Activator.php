<?php
/**
 * Activation and deactivation of the core.
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Lifecycle;

use Dextora\Core\Log\Cleanup;
use Dextora\Core\Log\Schema;
use Dextora\Core\Onboarding\Onboarding;
use Dextora\Core\Telemetry\Telemetry;

defined( 'ABSPATH' ) || exit;

/**
 * Creates the log table and the onboarding state; removes scheduled jobs on deactivation.
 */
final class Activator {

	/**
	 * Max sites to set up on a network activation. Larger networks set up on the first admin visit.
	 */
	public const MAX_SITES = 100;

	/**
	 * Activation hook.
	 *
	 * @param mixed $network_wide True on a network activation.
	 */
	public static function activate( $network_wide = false ): void {
		if ( is_multisite() && true === $network_wide ) {
			$ids = get_sites(
				array(
					'fields' => 'ids',
					'number' => self::MAX_SITES,
				)
			);
			foreach ( $ids as $blog_id ) {
				self::install_site( (int) $blog_id );
			}
			return;
		}

		self::install_current();
	}

	/**
	 * Sets up one site of a network.
	 *
	 * @param int $blog_id Site id.
	 */
	public static function install_site( int $blog_id ): void {
		if ( ! is_multisite() ) {
			self::install_current();
			return;
		}

		switch_to_blog( $blog_id );
		try {
			self::install_current();
		} finally {
			restore_current_blog();
		}
	}

	/**
	 * Deactivation hook: removes the scheduled jobs of the current site.
	 *
	 * @param mixed $network_wide True on a network deactivation (not used: jobs are per site).
	 */
	public static function deactivate( $network_wide = false ): void {
		unset( $network_wide );
		Cleanup::unschedule();
		wp_clear_scheduled_hook( Telemetry::HOOK );
	}

	/**
	 * Sets up the current site.
	 */
	private static function install_current(): void {
		global $wpdb;

		( new Schema( $wpdb ) )->install();
		( new Onboarding() )->mark_pending();
	}
}
