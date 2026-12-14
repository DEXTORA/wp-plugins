<?php
/**
 * Tests of the diagnostics runner and the core checks.
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Diagnostics;

use Brain\Monkey\Functions;
use Dextora\Core\Diagnostics\Check;
use Dextora\Core\Diagnostics\CoreChecks;
use Dextora\Core\Diagnostics\Diagnostics;

/**
 * @covers \Dextora\Core\Diagnostics\Diagnostics
 * @covers \Dextora\Core\Diagnostics\CoreChecks
 */
final class DiagnosticsTest extends DiagnosticsTestCase {

	public function test_core_checks_run_and_return_known_ids(): void {
		$results = ( new Diagnostics( $this->plugin() ) )->run();
		$ids     = array_column( $results, 'id' );

		foreach ( array( 'php_version', 'php_extensions', 'wp_version', 'wc_version', 'hpos', 'checkout_type', 'wp_cron', 'action_scheduler', 'https', 'log_table', 'encryption_key', 'secrets_readable' ) as $id ) {
			self::assertContains( $id, $ids );
		}

		self::assertSame( 'pass', $this->result( $results, 'log_table' )['status'] ?? null );
		self::assertSame( 'pass', $this->result( $results, 'https' )['status'] ?? null );
		self::assertSame( 'pass', $this->result( $results, 'wc_version' )['status'] ?? null );
		self::assertSame( 'pass', $this->result( $results, 'secrets_readable' )['status'] ?? null );
	}

	public function test_remote_checks_run_only_on_request(): void {
		$plugin = $this->plugin();
		$calls  = 0;
		$remote = function () use ( &$calls ): string {
			++$calls;
			return 'pass';
		};

		$plugin->modules()->register(
			$this->manifest(
				'ua-test',
				array(
					'diagnostics' => function () use ( $remote ): array {
						return array(
							$this->check( 'local', static fn (): string => 'warn' ),
							$this->check( 'api', $remote, true ),
						);
					},
				)
			)
		);

		$diagnostics = new Diagnostics( $plugin );
		$local       = $diagnostics->run();

		self::assertSame( 0, $calls );
		self::assertSame( 'warn', $this->result( $local, 'ua-test.local' )['status'] ?? null );
		self::assertNull( $this->result( $local, 'ua-test.api' ) );

		$all = $diagnostics->run( true );

		self::assertSame( 1, $calls );
		self::assertSame( 'pass', $this->result( $all, 'ua-test.api' )['status'] ?? null );
		self::assertTrue( $this->result( $all, 'ua-test.api' )['remote'] ?? null );
	}

	public function test_throwing_module_diagnostics_gives_one_failing_check(): void {
		$plugin = $this->plugin();
		$plugin->modules()->register(
			$this->manifest(
				'broken',
				array(
					'diagnostics' => static function (): array {
						throw new \RuntimeException( 'boom' );
					},
				)
			)
		);
		$plugin->modules()->register(
			$this->manifest(
				'good',
				array(
					'diagnostics' => function (): array {
						return array( $this->check( 'ok', static fn (): string => 'pass' ) );
					},
				)
			)
		);

		$results = ( new Diagnostics( $plugin ) )->run();

		self::assertSame( 'fail', $this->result( $results, 'broken.diagnostics' )['status'] ?? null );
		self::assertSame( 'pass', $this->result( $results, 'good.ok' )['status'] ?? null );
		self::assertSame( 1, count( (array) preg_grep( '/^broken\./', array_column( $results, 'id' ) ) ) );
	}

	public function test_non_check_items_give_one_failing_check(): void {
		$plugin = $this->plugin();
		$plugin->modules()->register(
			$this->manifest(
				'odd',
				array(
					'diagnostics' => static function (): array {
						return array( 'not a check' );
					},
				)
			)
		);

		$results = ( new Diagnostics( $plugin ) )->run();

		self::assertSame( 'fail', $this->result( $results, 'odd.diagnostics' )['status'] ?? null );
	}

	public function test_checks_are_read_only(): void {
		Functions\expect( 'update_option' )->never();
		Functions\expect( 'add_option' )->never();
		Functions\expect( 'delete_option' )->never();
		Functions\expect( 'set_transient' )->never();
		Functions\expect( 'wp_schedule_event' )->never();
		$this->db->shouldReceive( 'query' )->never();
		$this->db->shouldReceive( 'insert' )->never();

		$this->options['dextora_core_secrets'] = array( 'token' => 'v1:bad:data' );

		$results = ( new Diagnostics( $this->plugin() ) )->run( true );

		self::assertNotEmpty( $results );
	}

	public function test_unreadable_secret_fails_with_module_id_only(): void {
		$this->options['dextora_core_secrets'] = array( 'token' => 'v1:AAAA:BBBB' );

		$result = ( new CoreChecks( $this->plugin() ) )->secrets_readable();

		self::assertSame( Check::FAIL, $result['status'] );
		self::assertStringContainsString( 'Secret cannot be read. Enter it again.', $result['text'] );
		self::assertStringContainsString( 'core', $result['text'] );
		self::assertStringNotContainsString( 'v1:', $result['text'] );
	}

	public function test_missing_log_table_fails(): void {
		$this->db->shouldReceive( 'get_var' )->andReturn( null );

		self::assertSame( Check::FAIL, ( new CoreChecks( $this->plugin() ) )->log_table()['status'] );
	}

	public function test_http_site_warns_without_url(): void {
		Functions\when( 'home_url' )->justReturn( 'http://plain.example.org' );

		$result = ( new CoreChecks( $this->plugin() ) )->https();

		self::assertSame( Check::WARN, $result['status'] );
		self::assertStringNotContainsString( 'plain.example.org', $result['text'] );
	}

	public function test_overdue_cleanup_event_warns(): void {
		Functions\when( 'wp_next_scheduled' )->justReturn( time() - 3 * DAY_IN_SECONDS );

		self::assertSame( Check::WARN, ( new CoreChecks( $this->plugin() ) )->wp_cron()['status'] );
	}

	public function test_old_wordpress_fails(): void {
		Functions\when( 'get_bloginfo' )->justReturn( '6.4' );

		self::assertSame( Check::FAIL, ( new CoreChecks( $this->plugin() ) )->wp_version()['status'] );
	}

	public function test_missing_key_constant_warns(): void {
		$result = ( new CoreChecks( $this->plugin() ) )->encryption_key();

		self::assertSame( Check::WARN, $result['status'] );
		self::assertStringContainsString( 'DEXTORA_ENCRYPTION_KEY', $result['text'] );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_key_constant_passes_and_is_never_shown(): void {
		$this->define_constant( 'DEXTORA_ENCRYPTION_KEY', 'known-test-key-value-0123456789-abcdef' );

		$results = ( new Diagnostics( $this->plugin() ) )->run();
		$result  = $this->result( $results, 'encryption_key' );

		self::assertSame( 'pass', $result['status'] ?? null );
		self::assertStringNotContainsString( 'known-test-key-value', (string) wp_json_encode( $results ) );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_short_key_constant_warns_without_value(): void {
		$this->define_constant( 'DEXTORA_ENCRYPTION_KEY', 'short-key' );

		$result = ( new CoreChecks( $this->plugin() ) )->encryption_key();

		self::assertSame( Check::WARN, $result['status'] );
		self::assertStringNotContainsString( 'short-key', $result['text'] );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_disabled_wp_cron_warns(): void {
		$this->define_constant( 'DISABLE_WP_CRON', true );

		self::assertSame( Check::WARN, ( new CoreChecks( $this->plugin() ) )->wp_cron()['status'] );
	}

	public function test_action_scheduler_late_actions_warn(): void {
		Functions\when( 'as_get_scheduled_actions' )->alias(
			static function ( array $args ): array {
				return 'failed' === $args['status'] ? array( 12 ) : array();
			}
		);

		self::assertSame( Check::WARN, ( new CoreChecks( $this->plugin() ) )->action_scheduler()['status'] );
	}
}
