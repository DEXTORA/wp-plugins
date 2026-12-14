<?php
/**
 * Tests of the opt-in telemetry (TELEMETRY.md §6, SR-CORE-25, SR-CORE-27, SR-CORE-43, SR-CORE-44).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Telemetry;

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use Dextora\Core\Telemetry\Telemetry;
use Dextora\Core\Tests\Unit\Support\TestCase;

/**
 * @covers \Dextora\Core\Telemetry\Telemetry
 * @covers \Dextora\Core\Telemetry\PayloadBuilder
 */
final class TelemetryTest extends TestCase {

	use TelemetryFixtures;

	protected function setUp(): void {
		parent::setUp();
		$this->stub_site();
	}

	public function test_build_is_hard_disabled(): void {
		$constants = ( new \ReflectionClass( Telemetry::class ) )->getConstants();

		self::assertFalse( $constants['BUILD_ENABLED'] );
		self::assertSame( '', $constants['ENDPOINT'] );
		self::assertFalse( $this->telemetry( Telemetry::BUILD_ENABLED, Telemetry::ENDPOINT )->available() );
	}

	public function test_fresh_install_makes_no_request(): void {
		Functions\expect( 'wp_safe_remote_post' )->never();
		Functions\expect( 'wp_safe_remote_request' )->never();

		$telemetry = $this->enabled_telemetry();
		$telemetry->sync_schedule();

		self::assertFalse( $telemetry->is_active() );
		self::assertFalse( $telemetry->send() );
		self::assertArrayNotHasKey( Telemetry::HOOK, $this->events );
		self::assertArrayNotHasKey( Telemetry::OPTION, $this->options );
	}

	public function test_disabled_build_ignores_stored_consent_and_sends_nothing(): void {
		Functions\expect( 'wp_safe_remote_post' )->never();
		$this->options[ Telemetry::OPTION ] = array(
			'enabled' => true,
			'site_id' => '3f0c9a1e-1b2c-4d3e-8f4a-5b6c7d8e9f00',
		);
		$this->events[ Telemetry::HOOK ]    = time();

		$telemetry = $this->telemetry();
		$telemetry->sync_schedule();

		self::assertFalse( $telemetry->is_active() );
		self::assertFalse( $telemetry->send() );
		self::assertArrayNotHasKey( Telemetry::HOOK, $this->events, 'A stale event is removed.' );
	}

	public function test_allow_while_disabled_returns_409_and_stores_nothing(): void {
		Functions\expect( 'wp_safe_remote_post' )->never();

		$result = $this->telemetry()->allow( 1 );

		self::assertInstanceOf( \WP_Error::class, $result );
		self::assertSame( 'dextora_telemetry_unavailable', $result->get_error_code() );
		self::assertSame( 409, $result->get_error_data()['status'] );
		self::assertArrayNotHasKey( Telemetry::OPTION, $this->options );
		self::assertSame( array(), $this->events );
	}

	public function test_endpoint_must_be_https(): void {
		self::assertFalse( $this->telemetry( true, 'http://telemetry.example.test/v1' )->available() );
		self::assertFalse( $this->telemetry( true, 'https://' )->available() );
		self::assertTrue( $this->enabled_telemetry()->available() );
	}

	public function test_allow_stores_consent_and_schedules_weekly_event(): void {
		$telemetry = $this->enabled_telemetry();

		self::assertTrue( $telemetry->allow( 7 ) );

		$state = $telemetry->state();
		self::assertTrue( $state['enabled'] );
		self::assertSame( 7, $state['consent_by'] );
		self::assertMatchesRegularExpression( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $state['consent_at'] );
		self::assertMatchesRegularExpression( '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $state['site_id'] );
		self::assertFalse( $this->autoload[ Telemetry::OPTION ] );
		self::assertArrayHasKey( Telemetry::HOOK, $this->events );
	}

	public function test_opt_out_removes_event_and_stops_requests(): void {
		Functions\expect( 'wp_safe_remote_post' )->never();
		$telemetry = $this->enabled_telemetry();
		$telemetry->allow( 1 );
		$first_id = $telemetry->state()['site_id'];

		$telemetry->deny( 1 );

		self::assertArrayNotHasKey( Telemetry::HOOK, $this->events );
		self::assertFalse( $telemetry->state()['enabled'] );
		self::assertSame( '', $telemetry->state()['site_id'] );
		self::assertFalse( $telemetry->send() );

		$telemetry->allow( 1 );
		self::assertNotSame( $first_id, $telemetry->state()['site_id'], 'A new opt-in makes a new site id.' );
	}

	public function test_true_filter_does_not_turn_on_without_consent(): void {
		Functions\expect( 'wp_safe_remote_post' )->never();
		Filters\expectApplied( 'dextora_telemetry_enabled' )->never();

		$telemetry = $this->enabled_telemetry();
		add_filter( 'dextora_telemetry_enabled', '__return_true' );

		self::assertFalse( $telemetry->is_active() );
		self::assertFalse( $telemetry->send() );
	}

	public function test_false_filter_forces_off_after_consent(): void {
		Functions\expect( 'wp_safe_remote_post' )->never();
		$this->options[ Telemetry::OPTION ] = array(
			'enabled' => true,
			'site_id' => '3f0c9a1e-1b2c-4d3e-8f4a-5b6c7d8e9f00',
		);
		$this->events[ Telemetry::HOOK ]    = time();
		Filters\expectApplied( 'dextora_telemetry_enabled' )->andReturn( false );

		$telemetry = $this->enabled_telemetry();
		$telemetry->sync_schedule();

		self::assertFalse( $telemetry->is_active() );
		self::assertFalse( $telemetry->send() );
		self::assertArrayNotHasKey( Telemetry::HOOK, $this->events );
	}

	public function test_non_false_filter_values_are_ignored(): void {
		$telemetry                          = $this->enabled_telemetry();
		$this->options[ Telemetry::OPTION ] = array(
			'enabled' => true,
			'site_id' => '3f0c9a1e-1b2c-4d3e-8f4a-5b6c7d8e9f00',
		);

		Filters\expectApplied( 'dextora_telemetry_enabled' )->andReturn( 0 );
		self::assertTrue( $telemetry->is_active() );
	}

	public function test_send_posts_once_with_safe_args_and_stores_exact_payload(): void {
		$telemetry = $this->enabled_telemetry();
		$telemetry->allow( 1 );
		$captured = array();

		Functions\expect( 'wp_safe_remote_post' )->once()->andReturnUsing(
			static function ( $url, $args ) use ( &$captured ) {
				$captured = array( $url, $args );
				return array();
			}
		);
		Functions\expect( 'wp_remote_post' )->never();

		self::assertTrue( $telemetry->send() );

		list( $url, $args ) = $captured;
		self::assertSame( 'https://telemetry.example.test/v1', $url );
		self::assertSame( 5, $args['timeout'] );
		self::assertFalse( $args['blocking'] );
		self::assertSame( 0, $args['redirection'] );
		self::assertSame( 'DEXTORA/1.0.0', $args['user-agent'] );
		self::assertStringNotContainsString( 'secret-shop-domain', $args['user-agent'] );
		self::assertSame( $args['body'], $telemetry->last_payload() );
		self::assertSame( $args['body'], $this->options[ Telemetry::REPORT_OPTION ] );
		self::assertFalse( $this->autoload[ Telemetry::REPORT_OPTION ] );
		self::assertNotSame( '', $telemetry->state()['last_sent_at'] );
	}

	public function test_last_payload_is_null_before_any_send(): void {
		self::assertNull( $this->telemetry()->last_payload() );
	}

	public function test_consent_change_writes_log_line_with_user(): void {
		$inserted = array();
		$this->db->shouldReceive( 'insert' )->andReturnUsing(
			static function ( $table, $row ) use ( &$inserted ) {
				$inserted[] = $row;
				return 1;
			}
		);

		$telemetry = $this->enabled_telemetry();
		$telemetry->allow( 5 );
		$telemetry->deny( 5 );

		self::assertCount( 2, $inserted );
		self::assertSame( 'core.telemetry.consent', $inserted[0]['code'] );
		self::assertStringContainsString( '"choice":"allow"', $inserted[0]['context'] );
		self::assertStringContainsString( '"user_id":5', $inserted[0]['context'] );
		self::assertStringContainsString( '"choice":"deny"', $inserted[1]['context'] );
	}
}
