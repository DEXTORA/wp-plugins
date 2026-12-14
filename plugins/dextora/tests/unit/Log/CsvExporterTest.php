<?php
/**
 * Tests of the CSV export (SR-CORE-23, AC-CORE-05, T-CORE-30, T-CORE-31).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Log;

use Dextora\Core\Log\CsvExporter;
use Dextora\Core\Log\Redactor;
use Dextora\Core\Log\Repository;
use Dextora\Core\Log\Schema;
use Dextora\Core\Tests\Unit\Support\TestCase;
use Mockery;

/**
 * @covers \Dextora\Core\Log\CsvExporter
 */
final class CsvExporterTest extends TestCase {

	/**
	 * @dataProvider formula_cells
	 */
	public function test_escapes_formula_prefixes( string $cell, string $expected ): void {
		self::assertSame( $expected, CsvExporter::escape_cell( $cell ) );
	}

	/**
	 * @return array<string, array{string, string}>
	 */
	public function formula_cells(): array {
		return array(
			'equals' => array( '=HYPERLINK("http://x","y")', '\'=HYPERLINK("http://x","y")' ),
			'plus'   => array( '+1+1', "'+1+1" ),
			'minus'  => array( '-2', "'-2" ),
			'at'     => array( '@SUM(A1)', "'@SUM(A1)" ),
			'tab'    => array( "\tx", "'\tx" ),
			'cr'     => array( "\rx", "'\rx" ),
			'plain'  => array( 'hello', 'hello' ),
			'empty'  => array( '', '' ),
		);
	}

	public function test_streams_pages_with_redaction_and_escaping(): void {
		$row  = static function ( int $id, string $message ): array {
			return array(
				'id'         => $id,
				'created_at' => '2026-12-14 10:00:00',
				'level'      => 'error',
				'module'     => 'core',
				'code'       => 'x',
				'message'    => $message,
				'context'    => '{"note":"buyer@example.com"}',
				'order_id'   => 0,
				'request_id' => 'abcdef0123456789',
			);
		};
		$page = array();
		for ( $i = 1; $i <= CsvExporter::PAGE; $i++ ) {
			$page[] = $row( $i, 'ok' );
		}

		$db = self::mock_wpdb();
		$db->shouldReceive( 'get_results' )->with( Mockery::pattern( '/LIMIT 500 OFFSET 0$/' ), ARRAY_A )->once()->andReturn( $page );
		$db->shouldReceive( 'get_results' )->with( Mockery::pattern( '/LIMIT 500 OFFSET 500$/' ), ARRAY_A )->once()->andReturn(
			array(
				$row( 501, '=HYPERLINK("http://evil","x")' ),
				$row( 502, '<img src=x onerror=alert(1)>' ),
			)
		);
		$repo = new Repository( self::as_wpdb( $db ), new Schema( self::as_wpdb( $db ) ) );

		$stream = fopen( 'php://memory', 'w+b' );
		self::assertIsResource( $stream );
		$written = ( new CsvExporter( $repo, new Redactor() ) )->write( $stream, array() );
		rewind( $stream );
		$csv = (string) stream_get_contents( $stream );

		self::assertSame( 502, $written );
		self::assertStringStartsWith( 'id,created_at,level,module,code,message,context,order_id,request_id', $csv );
		self::assertStringContainsString( '"\'=HYPERLINK(""http://evil"",""x"")"', $csv );
		self::assertStringContainsString( '<img src=x onerror=alert(1)>', $csv );
		self::assertStringNotContainsString( 'buyer@example.com', $csv );
	}
}
