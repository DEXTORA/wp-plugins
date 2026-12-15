<?php
/**
 * T-B2B-13 (unit part: one atomic statement per number), T-B2B-35 (never moves back); SR-B2B-15.
 * The parallel test with a real database is in tests/integration/InvoiceSequenceTest.php.
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Tests\Unit\Invoice;

use Brain\Monkey\Functions;
use Dextora\B2B\Invoice\Sequence;
use Dextora\B2B\Tests\Unit\TestCase;

/**
 * @covers \Dextora\B2B\Invoice\Sequence
 */
final class SequenceTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Functions\when( 'wp_cache_delete' )->justReturn( true );
	}

	public function test_numbers_start_at_the_setting_and_increase(): void {
		$db  = new SequenceDb( '', '', '', '' );
		$seq = new Sequence( $db );

		self::assertSame( 0, $seq->last_issued() );
		self::assertSame( 100, $seq->next( 100 ) );
		self::assertSame( 101, $seq->next( 100 ) );
		self::assertSame( 101, $seq->last_issued() );
	}

	public function test_each_number_is_one_atomic_update(): void {
		$db = new SequenceDb( '', '', '', '' );
		( new Sequence( $db ) )->next();

		$updates = array_values( array_filter( $db->log, static fn ( $q ) => 0 === strpos( $q, 'UPDATE' ) ) );
		self::assertCount( 1, $updates );
		self::assertStringContainsString( 'SET option_value = LAST_INSERT_ID( CAST( option_value AS UNSIGNED ) + 1 ) WHERE option_name = \'dextora_ua_b2b_invoice_seq\'', $updates[0] );
		foreach ( $db->log as $sql ) {
			self::assertStringNotContainsString( 'REPLACE', $sql );
			self::assertStringNotContainsString( 'ON DUPLICATE KEY', $sql, 'A parallel insert must never overwrite the counter.' );
		}
	}

	public function test_start_at_never_moves_back(): void {
		$db  = new SequenceDb( '', '', '', '' );
		$seq = new Sequence( $db );
		$seq->next( 50 );

		self::assertTrue( $seq->start_at( 200 ) );
		self::assertSame( 200, $seq->next() );
		$seq->start_at( 10 );
		self::assertSame( 201, $seq->next() );
		self::assertFalse( $seq->start_at( 0 ) );
	}

	public function test_database_failure_gives_zero(): void {
		$db = new class( '', '', '', '' ) extends \wpdb {
			/**
			 * Options table.
			 *
			 * @var string
			 */
			public $options = 'wp_options';

			public function query( $query ) {
				return false;
			}
		};

		self::assertSame( 0, ( new Sequence( $db ) )->next() );
	}
}
