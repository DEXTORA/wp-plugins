<?php
/**
 * Tests of the logger (SR-CORE-20, SR-CORE-21, SR-CORE-41, T-CORE-25).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Log;

use Brain\Monkey\Functions;
use Dextora\Core\Log\Logger;
use Dextora\Core\Log\Redactor;
use Dextora\Core\Log\Repository;
use Dextora\Core\Log\Schema;
use Dextora\Core\Tests\Unit\Support\TestCase;
use Mockery;

/**
 * @covers \Dextora\Core\Log\Logger
 */
final class LoggerTest extends TestCase {

	/**
	 * Inserted rows.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $rows = array();

	/**
	 * Mocked database.
	 *
	 * @var \Mockery\MockInterface
	 */
	private $db;

	protected function setUp(): void {
		parent::setUp();
		$this->rows = array();
		$this->db   = self::mock_wpdb();
		$this->db->shouldReceive( 'insert' )->andReturnUsing(
			function ( $table, $row ) {
				$this->rows[]                         = $row + array( '_table' => $table );
				self::as_wpdb( $this->db )->insert_id = count( $this->rows );
				return 1;
			}
		);
	}

	private function logger( string $module = 'ua-b2b', bool $debug = false ): Logger {
		return new Logger(
			$module,
			new Repository( self::as_wpdb( $this->db ), new Schema( self::as_wpdb( $this->db ) ) ),
			new Redactor(),
			static fn (): bool => $debug
		);
	}

	public function test_writes_redacted_row_with_module_from_instance(): void {
		$id = $this->logger()->error(
			'b2b.invoice.failed',
			"Mail buyer@example.com\nfailed",
			array(
				'module'   => 'wayforpay',
				'order_id' => 77,
				'token'    => 'abc',
			)
		);

		self::assertSame( 1, $id );
		$row = $this->rows[0];
		self::assertSame( 'wp_dextora_log', $row['_table'] );
		self::assertSame( 'ua-b2b', $row['module'] );
		self::assertSame( 'error', $row['level'] );
		self::assertSame( 'b2b.invoice.failed', $row['code'] );
		self::assertSame( 'Mail [email] failed', $row['message'] );
		self::assertSame( 77, $row['order_id'] );
		self::assertMatchesRegularExpression( '/^[a-f0-9]{16}$/', $row['request_id'] );
		self::assertMatchesRegularExpression( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $row['created_at'] );
		// A module id in the context does not change the module column (SR-CORE-41).
		self::assertSame( '{"module":"wayforpay","token":"[redacted]"}', $row['context'] );
	}

	public function test_debug_lines_only_in_debug_mode(): void {
		self::assertSame( 0, $this->logger()->debug( 'x.debug', 'Hidden' ) );
		self::assertSame( array(), $this->rows );

		self::assertSame( 1, $this->logger( 'ua-b2b', true )->debug( 'x.debug', 'Shown' ) );
	}

	public function test_invalid_level_and_code_are_normalised(): void {
		$this->logger()->log( 'emergency', 'Bad Code!', 'm' );

		self::assertSame( 'error', $this->rows[0]['level'] );
		self::assertSame( 'invalid_code', $this->rows[0]['code'] );
	}

	public function test_all_levels(): void {
		$logger = $this->logger();
		$logger->info( 'a', 'm' );
		$logger->warning( 'b', 'm' );
		$logger->error( 'c', 'm' );

		self::assertSame( array( 'info', 'warning', 'error' ), array_column( $this->rows, 'level' ) );
		self::assertSame( 'ua-b2b', $logger->module() );
	}

	public function test_public_events_are_throttled_per_ip_and_code(): void {
		$logger = $this->logger();

		self::assertSame( 1, $logger->public_event( 'warning', 'cb.bad_signature', 'm', array(), '203.0.113.5' ) );
		self::assertSame( 0, $logger->public_event( 'warning', 'cb.bad_signature', 'm', array(), '203.0.113.5' ) );
		self::assertSame( 2, $logger->public_event( 'warning', 'cb.bad_signature', 'm', array(), '203.0.113.6' ) );
		self::assertSame( 3, $logger->public_event( 'warning', 'cb.other', 'm', array(), '203.0.113.5' ) );
		self::assertCount( 3, $this->rows );
	}

	public function test_failed_insert_never_throws(): void {
		$db = self::mock_wpdb();
		$db->shouldReceive( 'insert' )->andThrow( new \RuntimeException( 'db down' ) );
		$logger = new Logger( 'core', new Repository( self::as_wpdb( $db ), new Schema( self::as_wpdb( $db ) ) ), new Redactor(), static fn (): bool => false );

		self::assertSame( 0, $logger->error( 'x', 'y' ) );
	}

	public function test_enforces_cap_every_batch(): void {
		$db = self::mock_wpdb();
		$db->shouldReceive( 'insert' )->andReturnUsing(
			static function () use ( $db ) {
				self::as_wpdb( $db )->insert_id = 1000;
				return 1;
			}
		);
		$db->shouldReceive( 'get_var' )->once()->andReturn( null );
		$logger = new Logger( 'core', new Repository( self::as_wpdb( $db ), new Schema( self::as_wpdb( $db ) ) ), new Redactor(), static fn (): bool => false );

		self::assertSame( 1000, $logger->info( 'x', 'y' ) );
	}

	public function test_mirrors_to_woocommerce_logger_with_source(): void {
		$wc = Mockery::mock();
		$wc->shouldReceive( 'log' )->once()->with(
			'warning',
			'x.code: hello [email]',
			Mockery::on(
				static function ( $context ): bool {
					return 'dextora-ua-b2b' === $context['source'] && 5 === $context['order_id'];
				}
			)
		);
		Functions\when( 'wc_get_logger' )->justReturn( $wc );

		$this->logger()->warning( 'x.code', 'hello a@b.cd', array( 'order_id' => 5 ) );
	}
}
