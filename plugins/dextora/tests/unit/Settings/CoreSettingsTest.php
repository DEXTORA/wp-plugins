<?php
/**
 * Tests of the core settings (retention, debug timer, uninstall flag).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Settings;

use Dextora\Core\Settings\CoreSettings;
use Dextora\Core\Settings\Schema;
use Dextora\Core\Tests\Unit\Support\TestCase;

/**
 * @covers \Dextora\Core\Settings\CoreSettings
 */
final class CoreSettingsTest extends TestCase {

	public function test_defaults(): void {
		$settings = new CoreSettings();

		self::assertSame( 30, $settings->retention_days() );
		self::assertFalse( $settings->delete_data_on_uninstall() );
		self::assertFalse( $settings->debug_active() );
		self::assertSame( 'core', $settings->owner()->id() );
		self::assertSame( 'manage_options', $settings->owner()->capability() );
	}

	public function test_schema_is_valid(): void {
		$schema = Schema::from_array( CoreSettings::schema(), 'manage_options' );

		self::assertSame( 30, $schema->defaults()['log_retention_days'] );
		self::assertFalse( $schema->defaults()['delete_data_on_uninstall'] );
	}

	public function test_retention_is_clamped(): void {
		$this->options['dextora_core_settings'] = array( 'log_retention_days' => 500 );
		self::assertSame( 90, ( new CoreSettings() )->retention_days() );

		$this->options['dextora_core_settings'] = array( 'log_retention_days' => '20' );
		self::assertSame( 30, ( new CoreSettings() )->retention_days() );
	}

	public function test_debug_timer_starts_and_stops(): void {
		$settings                               = new CoreSettings();
		$this->options['dextora_core_settings'] = array( 'debug' => true );

		$settings->on_saved( 'core', array( 'debug' => true ), array( 'debug' => false ) );
		self::assertTrue( $settings->debug_active() );
		self::assertGreaterThan( time() + DAY_IN_SECONDS - 10, $this->options[ CoreSettings::DEBUG_UNTIL_OPTION ] );
		self::assertFalse( $this->autoload[ CoreSettings::DEBUG_UNTIL_OPTION ] );

		$this->options[ CoreSettings::DEBUG_UNTIL_OPTION ] = time() - 1;
		self::assertFalse( $settings->debug_active(), 'Debug expires after 24 h.' );

		$settings->on_saved( 'core', array( 'debug' => false ), array( 'debug' => true ) );
		self::assertArrayNotHasKey( CoreSettings::DEBUG_UNTIL_OPTION, $this->options );

		$settings->on_saved( 'ua-b2b', array( 'debug' => true ), array() );
		self::assertArrayNotHasKey( CoreSettings::DEBUG_UNTIL_OPTION, $this->options );
	}
}
