<?php
/**
 * Daily log cleanup: retention and cap (ARCHITECTURE.md §10, SR-CORE-21).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Log;

defined( 'ABSPATH' ) || exit;

/**
 * Schedules and runs the cleanup job.
 *
 * The job runs in Action Scheduler when it is available (ARCHITECTURE.md §12), else in WP-Cron.
 */
final class Cleanup {

	/**
	 * Hook of the job.
	 */
	public const HOOK = 'dextora_log_cleanup';

	/**
	 * Action Scheduler group of the core.
	 */
	public const GROUP = 'dextora';

	/**
	 * Default retention in days.
	 */
	public const DEFAULT_DAYS = 30;

	/**
	 * Log table access.
	 *
	 * @var Repository
	 */
	private Repository $repository;

	/**
	 * Returns the retention in days.
	 *
	 * @var callable(): int
	 */
	private $retention_days;

	/**
	 * Constructor.
	 *
	 * @param Repository      $repository     Log table access.
	 * @param callable(): int $retention_days Retention setting.
	 */
	public function __construct( Repository $repository, callable $retention_days ) {
		$this->repository     = $repository;
		$this->retention_days = $retention_days;
	}

	/**
	 * Makes sure the daily job is scheduled once.
	 */
	public function schedule(): void {
		if ( function_exists( 'as_has_scheduled_action' ) && function_exists( 'as_schedule_recurring_action' ) ) {
			if ( ! as_has_scheduled_action( self::HOOK, array(), self::GROUP ) ) {
				as_schedule_recurring_action( time() + HOUR_IN_SECONDS, DAY_IN_SECONDS, self::HOOK, array(), self::GROUP );
			}
			// One scheduler only: remove a WP-Cron event from a time without Action Scheduler.
			if ( false !== wp_next_scheduled( self::HOOK ) ) {
				wp_clear_scheduled_hook( self::HOOK );
			}
			return;
		}

		if ( false === wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::HOOK );
		}
	}

	/**
	 * Removes the job from both schedulers.
	 */
	public static function unschedule(): void {
		wp_clear_scheduled_hook( self::HOOK );

		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( self::HOOK, array(), self::GROUP );
		}
	}

	/**
	 * Runs the cleanup.
	 *
	 * @return array{expired: int, capped: int}
	 */
	public function run(): array {
		$days    = max( 7, min( 90, ( $this->retention_days )() ) );
		$before  = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );
		$expired = $this->repository->delete_older_than( $before );
		$capped  = $this->repository->enforce_cap();

		return array(
			'expired' => $expired,
			'capped'  => $capped,
		);
	}
}
