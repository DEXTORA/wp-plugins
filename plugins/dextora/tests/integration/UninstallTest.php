<?php
/**
 * Integration test of the uninstall routine (SR-CORE-16, AC-CORE-12).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Integration;

use Dextora\Core\Lifecycle\Uninstaller;
use Dextora\Core\Log\Schema;

/**
 * Uninstall deletes only the core keys and keeps the log unless the setting says so.
 *
 * @coversNothing
 */
final class UninstallTest extends \WP_UnitTestCase {

	public function test_uninstall_keeps_module_data_and_log_by_default(): void {
		global $wpdb;

		update_option( 'dextora_modules', array() );
		update_option( 'dextora_ua_b2b_settings', array( 'merchant' => 'keep' ) );
		update_option( 'dextora_core_settings', array( 'delete_data_on_uninstall' => false ) );

		Uninstaller::run( $wpdb );

		$this->assertFalse( get_option( 'dextora_modules' ) );
		$this->assertSame( array( 'merchant' => 'keep' ), get_option( 'dextora_ua_b2b_settings' ) );
		$this->assertTrue( ( new Schema( $wpdb ) )->exists() );
	}
}
