<?php
/**
 * Tests of activation and deactivation.
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Lifecycle;

use Brain\Monkey\Functions;
use Dextora\Core\Lifecycle\Activator;
use Dextora\Core\Onboarding\Onboarding;
use Dextora\Core\Tests\Unit\Support\TestCase;
use Mockery;

/**
 * @covers \Dextora\Core\Lifecycle\Activator
 */
final class ActivatorTest extends TestCase {

	public function test_activation_creates_table_and_marks_onboarding(): void {
		$GLOBALS['wpdb'] = self::mock_wpdb();
		Functions\expect( 'dbDelta' )->once();

		Activator::activate( false );

		self::assertArrayHasKey( Onboarding::OPTION, $this->options );
		self::assertArrayHasKey( 'dextora_db_version', $this->options );
	}

	public function test_network_activation_sets_up_each_site(): void {
		Functions\when( 'is_multisite' )->justReturn( true );
		Functions\expect( 'get_sites' )->once()->andReturn( array( 1, 2, 3 ) );
		Functions\expect( 'switch_to_blog' )->times( 3 );
		Functions\expect( 'restore_current_blog' )->times( 3 );
		Functions\expect( 'dbDelta' )->times( 3 );

		Activator::activate( true );
	}

	public function test_deactivation_clears_jobs(): void {
		$cleared = array();
		Functions\when( 'wp_clear_scheduled_hook' )->alias(
			static function ( $hook ) use ( &$cleared ) {
				$cleared[] = $hook;
				return 0;
			}
		);

		Activator::deactivate();

		self::assertSame( array( 'dextora_log_cleanup', 'dextora_telemetry_send' ), $cleared );
	}
}
