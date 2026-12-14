<?php
/**
 * Tests of the log cleanup job (SR-CORE-21, T-CORE-27).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Log;

use Brain\Monkey\Functions;
use Dextora\Core\Log\Cleanup;
use Dextora\Core\Log\Repository;
use Dextora\Core\Log\Schema;
use Dextora\Core\Tests\Unit\Support\TestCase;
use Mockery;

/**
 * @covers \Dextora\Core\Log\Cleanup
 */
final class CleanupTest extends TestCase {

	private function repo(): Repository {
		$db = self::mock_wpdb();
		return new Repository( self::as_wpdb( $db ), new Schema( self::as_wpdb( $db ) ) );
	}

	public function test_run_deletes_expired_rows_then_enforces_cap(): void {
		$db = self::mock_wpdb();
		$db->shouldReceive( 'query' )->once()->with( Mockery::pattern( '/created_at < \'\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\'/' ) )->andReturn( 5 );
		$db->shouldReceive( 'get_var' )->once()->andReturn( null );

		$cleanup = new Cleanup( new Repository( self::as_wpdb( $db ), new Schema( self::as_wpdb( $db ) ) ), static fn (): int => 500 );

		self::assertSame(
			array(
				'expired' => 5,
				'capped'  => 0,
			),
			$cleanup->run()
		);
	}

	public function test_schedules_wp_cron_once_without_action_scheduler(): void {
		Functions\expect( 'wp_next_scheduled' )->twice()->with( Cleanup::HOOK )->andReturn( false, 123 );
		Functions\expect( 'wp_schedule_event' )->once()->with( Mockery::type( 'int' ), 'daily', Cleanup::HOOK );

		$cleanup = new Cleanup( $this->repo(), static fn (): int => 30 );
		$cleanup->schedule();
		$cleanup->schedule();
	}

	public function test_prefers_action_scheduler(): void {
		Functions\expect( 'as_has_scheduled_action' )->once()->andReturn( false );
		Functions\expect( 'as_schedule_recurring_action' )->once()->with( Mockery::type( 'int' ), DAY_IN_SECONDS, Cleanup::HOOK, array(), Cleanup::GROUP );
		Functions\expect( 'wp_next_scheduled' )->once()->andReturn( 55 );
		Functions\expect( 'wp_clear_scheduled_hook' )->once()->with( Cleanup::HOOK );
		Functions\expect( 'wp_schedule_event' )->never();

		( new Cleanup( $this->repo(), static fn (): int => 30 ) )->schedule();
	}

	public function test_unschedule_clears_both_schedulers(): void {
		Functions\expect( 'wp_clear_scheduled_hook' )->once()->with( Cleanup::HOOK );
		Functions\expect( 'as_unschedule_all_actions' )->once()->with( Cleanup::HOOK, array(), Cleanup::GROUP );

		Cleanup::unschedule();
	}
}
