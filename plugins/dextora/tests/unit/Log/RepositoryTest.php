<?php
/**
 * Tests of the log table access (SR-CORE-20, SR-CORE-21, T-CORE-27, T-CORE-28).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Log;

use Brain\Monkey\Functions;
use Dextora\Core\Log\Repository;
use Dextora\Core\Log\Schema;
use Dextora\Core\Tests\Unit\Support\TestCase;
use Mockery;

/**
 * @covers \Dextora\Core\Log\Repository
 * @covers \Dextora\Core\Log\Schema
 */
final class RepositoryTest extends TestCase {

	/**
	 * Queries sent to the database.
	 *
	 * @var array<int, string>
	 */
	private array $queries = array();

	/**
	 * Database double with real prepare().
	 *
	 * @var \Mockery\MockInterface
	 */
	private $db;

	protected function setUp(): void {
		parent::setUp();
		$this->queries = array();
		$this->db      = self::mock_wpdb();
	}

	private function repo(): Repository {
		return new Repository( self::as_wpdb( $this->db ), new Schema( self::as_wpdb( $this->db ) ) );
	}

	public function test_find_uses_prepared_query_and_identifier_placeholder(): void {
		$this->db->shouldReceive( 'get_results' )->once()->andReturnUsing(
			function ( $sql ) {
				$this->queries[] = $sql;
				return array(
					array(
						'id'         => '9',
						'created_at' => '2026-12-14 10:00:00',
						'level'      => 'error',
						'module'     => 'core',
						'code'       => 'x',
						'message'    => '<b>m</b>',
						'context'    => '',
						'order_id'   => '0',
						'request_id' => 'abcdef0123456789',
					),
				);
			}
		);

		$rows = $this->repo()->find(
			array(
				'module'   => "core' OR 1=1 -- ",
				'level'    => 'error',
				'order_id' => 5,
			),
			2,
			10
		);

		self::assertSame( 9, $rows[0]['id'] );
		self::assertSame( '<b>m</b>', $rows[0]['message'] );
		self::assertStringContainsString( 'FROM `wp_dextora_log`', $this->queries[0] );
		// The hostile value is a quoted literal, never SQL (T-CORE-28).
		self::assertStringContainsString( "module = 'core\\' OR 1=1 -- '", $this->queries[0] );
		self::assertStringContainsString( 'LIMIT 10 OFFSET 10', $this->queries[0] );
		self::assertStringContainsString( "created_at >= '1970-01-01 00:00:00'", $this->queries[0] );
	}

	public function test_find_clamps_page_size(): void {
		$this->db->shouldReceive( 'get_results' )->andReturnUsing(
			function ( $sql ) {
				$this->queries[] = $sql;
				return null;
			}
		);

		self::assertSame( array(), $this->repo()->find( array(), 0, 100000 ) );
		self::assertStringContainsString( 'LIMIT 500 OFFSET 0', $this->queries[0] );
	}

	public function test_count_and_count_codes(): void {
		$this->db->shouldReceive( 'get_var' )->andReturn( '3', '0' );

		self::assertSame( array( 'a.b' => 3 ), $this->repo()->count_codes( 'wayforpay', array( 'a.b', 'c.d' ), '2026-12-07 00:00:00' ) );
	}

	public function test_delete_older_than_runs_in_batches(): void {
		$this->db->shouldReceive( 'query' )->times( 3 )->andReturnUsing(
			function ( $sql ) {
				$this->queries[] = $sql;
				return 3 === count( $this->queries ) ? 10 : Repository::BATCH;
			}
		);

		self::assertSame( 2010, $this->repo()->delete_older_than( '2026-11-14 00:00:00' ) );
		self::assertStringContainsString( "created_at < '2026-11-14 00:00:00' ORDER BY id LIMIT 1000", $this->queries[0] );
	}

	public function test_enforce_cap_deletes_below_threshold(): void {
		$this->db->shouldReceive( 'get_var' )->once()->andReturnUsing(
			function ( $sql ) {
				$this->queries[] = $sql;
				return '120';
			}
		);
		$this->db->shouldReceive( 'query' )->once()->andReturnUsing(
			function ( $sql ) {
				$this->queries[] = $sql;
				return 19;
			}
		);

		self::assertSame( 19, $this->repo()->enforce_cap( 100 ) );
		self::assertStringContainsString( 'OFFSET 99', $this->queries[0] );
		self::assertStringContainsString( 'WHERE id < 120', $this->queries[1] );
	}

	public function test_enforce_cap_does_nothing_below_cap(): void {
		$this->db->shouldReceive( 'get_var' )->once()->andReturn( null );
		$this->db->shouldReceive( 'query' )->never();

		self::assertSame( 0, $this->repo()->enforce_cap() );
	}

	public function test_clear_one_module_or_all(): void {
		$this->db->shouldReceive( 'query' )->twice()->andReturnUsing(
			function ( $sql ) {
				$this->queries[] = $sql;
				return 4;
			}
		);

		self::assertSame( 4, $this->repo()->clear( 'ua-b2b' ) );
		self::assertSame( 4, $this->repo()->clear() );
		self::assertStringContainsString( "( 'ua-b2b' = '' OR module = 'ua-b2b' )", $this->queries[0] );
		self::assertStringContainsString( "( '' = '' OR module = '' )", $this->queries[1] );
	}

	public function test_insert_returns_zero_on_failure(): void {
		$this->db->shouldReceive( 'insert' )->once()->andReturn( false );

		self::assertSame(
			0,
			$this->repo()->insert(
				array(
					'created_at' => 'x',
					'level'      => 'info',
					'module'     => 'core',
					'code'       => 'c',
					'message'    => 'm',
					'context'    => '',
					'order_id'   => 0,
					'request_id' => 'r',
				)
			)
		);
	}

	public function test_schema_install_exists_and_drop(): void {
		Functions\expect( 'dbDelta' )->once()->with( Mockery::on( static fn ( $sql ) => false !== strpos( $sql, 'CREATE TABLE wp_dextora_log' ) && false !== strpos( $sql, 'KEY module_level (module, level)' ) ) );
		$schema = new Schema( self::as_wpdb( $this->db ) );

		$schema->maybe_install();
		self::assertSame( Schema::VERSION, $this->options[ Schema::VERSION_OPTION ] );
		self::assertFalse( $this->autoload[ Schema::VERSION_OPTION ] );
		// Second call: the version is stored, no dbDelta().
		$schema->maybe_install();

		$this->db->shouldReceive( 'get_var' )->once()->andReturn( 'wp_dextora_log' );
		self::assertTrue( $schema->exists() );

		$this->db->shouldReceive( 'query' )->once()->with( 'DROP TABLE IF EXISTS `wp_dextora_log`' );
		$schema->drop();
		self::assertArrayNotHasKey( Schema::VERSION_OPTION, $this->options );
	}
}
