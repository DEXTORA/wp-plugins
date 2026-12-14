<?php
/**
 * Tests of the uninstall routine (SR-CORE-16, AC-CORE-12, T-CORE-17).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Lifecycle;

use Brain\Monkey\Functions;
use Dextora\Core\Lifecycle\Uninstaller;
use Dextora\Core\Tests\Unit\Support\TestCase;
use Mockery;

/**
 * @covers \Dextora\Core\Lifecycle\Uninstaller
 */
final class UninstallerTest extends TestCase {

	/**
	 * Cleared hooks.
	 *
	 * @var array<int, string>
	 */
	private array $cleared = array();

	protected function setUp(): void {
		parent::setUp();
		$this->cleared = array();
		Functions\when( 'wp_clear_scheduled_hook' )->alias(
			function ( $hook ) {
				$this->cleared[] = $hook;
				return 0;
			}
		);
		foreach ( Uninstaller::OPTIONS as $option ) {
			$this->options[ $option ] = 'x';
		}
		$this->options['dextora_core_settings']                = array( 'delete_data_on_uninstall' => false );
		$this->options['dextora_ua_b2b_settings']              = array( 'merchant' => 'keep' );
		$this->options['dextora_wayforpay_secrets']            = array( 'k' => 'v1:a:b' );
		$this->options['dextora_catalog_lock_dextora-ua-b2b']  = 1;
		$this->options['other_plugin_option']                  = 'keep';
		$this->options['dextora_catalog_lock_dextora-new-one'] = 1;
		$this->transients['dextora_catalog_wporg']             = array(
			'plugins' => array(
				array( 'slug' => 'dextora-new-one' ),
				array( 'slug' => array( 'bad' ) ),
				'garbage',
			),
		);
	}

	public function test_deletes_only_exact_core_keys_and_keeps_log_by_default(): void {
		$db = self::mock_wpdb();
		$db->shouldReceive( 'query' )->never();

		Uninstaller::run( self::as_wpdb( $db ), array( 'dextora-ua-b2b', '../evil', 'other-plugin' ) );

		foreach ( Uninstaller::OPTIONS as $option ) {
			self::assertArrayNotHasKey( $option, $this->options );
		}
		self::assertArrayNotHasKey( 'dextora_catalog_lock_dextora-ua-b2b', $this->options );
		self::assertArrayNotHasKey( 'dextora_catalog_lock_dextora-new-one', $this->options );
		self::assertArrayNotHasKey( 'dextora_catalog_wporg', $this->transients );
		// Module data belongs to the module uninstall (AC-CORE-12).
		self::assertSame( array( 'merchant' => 'keep' ), $this->options['dextora_ua_b2b_settings'] );
		self::assertArrayHasKey( 'dextora_wayforpay_secrets', $this->options );
		self::assertSame( 'keep', $this->options['other_plugin_option'] );
		self::assertSame( array( 'dextora_log_cleanup', 'dextora_telemetry_send' ), $this->cleared );
	}

	public function test_drops_log_table_when_setting_is_on(): void {
		$this->options['dextora_core_settings'] = array( 'delete_data_on_uninstall' => true );
		$db                                     = self::mock_wpdb();
		$db->shouldReceive( 'query' )->once()->with( 'DROP TABLE IF EXISTS `wp_dextora_log`' );

		Uninstaller::run( self::as_wpdb( $db ) );
	}

	public function test_truthy_string_does_not_drop_table(): void {
		$this->options['dextora_core_settings'] = array( 'delete_data_on_uninstall' => '1' );
		$db                                     = self::mock_wpdb();
		$db->shouldReceive( 'query' )->never();

		Uninstaller::run( self::as_wpdb( $db ) );
	}

	public function test_multisite_runs_on_every_site_in_pages(): void {
		Functions\when( 'is_multisite' )->justReturn( true );
		$pages = array( range( 1, 100 ), array( 101, 102 ) );
		Functions\expect( 'get_sites' )->twice()->andReturnUsing(
			static function ( array $args ) use ( &$pages ): array {
				TestCase::assertSame( 'ids', $args['fields'] );
				return array_shift( $pages ) ?? array();
			}
		);
		$switched = array();
		Functions\when( 'switch_to_blog' )->alias(
			static function ( $id ) use ( &$switched ) {
				$switched[] = $id;
				return true;
			}
		);
		Functions\expect( 'restore_current_blog' )->times( 102 );
		$db = self::mock_wpdb();

		Uninstaller::run( self::as_wpdb( $db ) );

		self::assertCount( 102, $switched );
		self::assertSame( 102, end( $switched ) );
	}
}
