<?php
/**
 * Tests of the support report (T-CORE-35, SR-CORE-17, AC-CORE-06).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Diagnostics;

use Brain\Monkey\Functions;
use Dextora\Core\Diagnostics\SupportReport;

/**
 * @covers \Dextora\Core\Diagnostics\SupportReport
 */
final class SupportReportTest extends DiagnosticsTestCase {

	private const SECRET   = 'fake_secret_known_value_7f3a9c';
	private const KEY      = 'known-encryption-key-value-0123456789abcdef';
	private const EMAIL    = 'owner@shop.example.com';
	private const PHONE    = '+380 67 123 45 67';
	private const HOST     = 'shop.example.com';
	private const CONTEXT  = 'CONTEXT_MARKER_9d2';
	private const SALT     = 'auth-key-constant-value-5b1e';
	private const DB_PASS  = 'db-password-value-c42';
	private const PRIV_KEY = 'priv-api-key-0001';

	/**
	 * Log rows with dangerous content.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function dangerous_rows(): array {
		return array(
			array(
				'id'         => 2,
				'created_at' => '2026-12-14 10:00:00',
				'level'      => 'error',
				'module'     => 'ua-test',
				'code'       => 'ua-test.api.error',
				'message'    => 'Call to https://' . self::HOST . '/wp-json failed for ' . self::EMAIL . ' phone ' . self::PHONE . ' key ' . self::SECRET,
				'context'    => '{"note":"' . self::CONTEXT . '"}',
				'order_id'   => 0,
				'request_id' => 'abcdef0123456789',
			),
			array(
				'id'         => 1,
				'created_at' => '2026-12-14 09:00:00',
				'level'      => 'warning',
				'module'     => 'core',
				'code'       => 'core.module.boot_failed',
				'message'    => 'File ' . ABSPATH . "wp-content/plugins/x.php\nline " . self::KEY . ' ' . self::SALT . ' ' . self::DB_PASS,
				'context'    => '',
				'order_id'   => 0,
				'request_id' => 'abcdef0123456780',
			),
		);
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_report_contains_no_secret_domain_email_or_path(): void {
		$this->define_constant( 'DEXTORA_ENCRYPTION_KEY', self::KEY );
		$this->define_constant( 'DEXTORA_UA_TEST_API_KEY', self::SECRET );
		$this->define_constant( 'AUTH_KEY', self::SALT );
		$this->define_constant( 'DB_PASSWORD', self::DB_PASS );
		$this->define_constant( 'WP_CONTENT_DIR', ABSPATH . 'wp-content' );

		$this->options['admin_email'] = self::EMAIL;
		$this->rows                   = $this->dangerous_rows();

		$plugin = $this->plugin();
		$plugin->modules()->register( $this->manifest( 'ua-test', array( 'secrets' => array( 'api_key' ) ) ) );

		$report = ( new SupportReport( $plugin ) )->build();

		foreach ( array( self::SECRET, self::KEY, self::EMAIL, self::HOST, self::CONTEXT, self::SALT, self::DB_PASS, ABSPATH, rtrim( ABSPATH, '/' ), '67 123 45 67' ) as $forbidden ) {
			self::assertStringNotContainsStringIgnoringCase( $forbidden, $report, 'Report leaks: ' . $forbidden );
		}

		self::assertStringContainsString( 'DEXTORA: 1.0.0 (core API 1.0)', $report );
		self::assertStringContainsString( 'ua-test 1.0.0', $report );
		self::assertStringContainsString( 'ua-test.api.error', $report );
		self::assertStringContainsString( '- encryption_key: pass', $report );
		self::assertStringContainsString( '[site]', $report );
		self::assertStringContainsString( '[path]', $report );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_report_hides_stored_module_secret(): void {
		$plugin = $this->plugin();
		$plugin->modules()->register( $this->manifest( 'ua-test', array( 'secrets' => array( 'api_key' ) ) ) );
		$this->assertTrue( $plugin->secrets( 'ua-test' )->set( 'api_key', self::PRIV_KEY ) );

		$this->rows = array(
			array(
				'created_at' => '2026-12-14 10:00:00',
				'level'      => 'info',
				'module'     => 'ua-test',
				'code'       => 'x',
				'message'    => 'value ' . self::PRIV_KEY,
			),
		);

		$report = ( new SupportReport( $plugin ) )->build();

		self::assertStringNotContainsString( self::PRIV_KEY, $report );
		self::assertStringContainsString( '[secret]', $report );
	}

	public function test_report_lists_no_options_or_server_data(): void {
		$this->options['some_plugin_option'] = 'OPTION_MARKER_77';
		$_SERVER['DEXTORA_TEST_MARKER']      = 'SERVER_MARKER_88';

		Functions\expect( 'wp_remote_post' )->never();
		Functions\expect( 'wp_safe_remote_post' )->never();
		Functions\expect( 'wp_mail' )->never();

		$report = ( new SupportReport( $this->plugin() ) )->build();

		unset( $_SERVER['DEXTORA_TEST_MARKER'] );

		self::assertStringNotContainsString( 'OPTION_MARKER_77', $report );
		self::assertStringNotContainsString( 'SERVER_MARKER_88', $report );
		self::assertStringContainsString( 'Last log lines:', $report );
		self::assertStringContainsString( '- none', $report );
	}

	public function test_report_reads_at_most_fifty_log_lines(): void {
		$this->db->shouldReceive( 'get_results' )->once()->with( \Mockery::on( static fn ( $sql ): bool => false !== strpos( (string) $sql, 'LIMIT 50 OFFSET 0' ) ), ARRAY_A )->andReturn( array() );

		( new SupportReport( $this->plugin() ) )->build();
	}
}
