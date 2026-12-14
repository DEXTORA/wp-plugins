<?php
/**
 * CSV export of the log (UI.md §3, SR-CORE-23).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Log;

defined( 'ABSPATH' ) || exit;

/**
 * Streams redacted log rows as CSV in pages, with formula escape (SECURITY.md §9 rule 17).
 *
 * @security-critical
 */
final class CsvExporter {

	/**
	 * Rows per page.
	 */
	public const PAGE = 500;

	/**
	 * Max rows per export.
	 */
	public const MAX_ROWS = Repository::CAP;

	/**
	 * Columns in order.
	 */
	public const COLUMNS = array( 'id', 'created_at', 'level', 'module', 'code', 'message', 'context', 'order_id', 'request_id' );

	/**
	 * Log table access.
	 *
	 * @var Repository
	 */
	private Repository $repository;

	/**
	 * Redactor for a second pass over stored rows.
	 *
	 * @var Redactor
	 */
	private Redactor $redactor;

	/**
	 * Constructor.
	 *
	 * @param Repository $repository Log table access.
	 * @param Redactor   $redactor   Redactor.
	 */
	public function __construct( Repository $repository, Redactor $redactor ) {
		$this->repository = $repository;
		$this->redactor   = $redactor;
	}

	/**
	 * Escapes a cell that a spreadsheet would read as a formula.
	 *
	 * @param string $value Cell value.
	 */
	public static function escape_cell( string $value ): string {
		if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			return "'" . $value;
		}

		return $value;
	}

	/**
	 * Writes the CSV to a stream.
	 *
	 * @param resource             $stream Writable stream.
	 * @param array<string, mixed> $filter Validated filter.
	 * @return int Written rows.
	 */
	public function write( $stream, array $filter ): int {
		fputcsv( $stream, self::COLUMNS, ',', '"', '\\' );

		$written = 0;
		$pages   = (int) ceil( self::MAX_ROWS / self::PAGE );

		for ( $page = 1; $page <= $pages; $page++ ) {
			$rows = $this->repository->find( $filter, $page, self::PAGE );

			foreach ( $rows as $row ) {
				$cells = array();
				foreach ( self::COLUMNS as $column ) {
					$value = isset( $row[ $column ] ) && is_scalar( $row[ $column ] ) ? (string) $row[ $column ] : '';
					if ( 'message' === $column ) {
						$value = $this->redactor->message( $value );
					} elseif ( 'context' === $column ) {
						$value = $this->redactor->redact_text( $value );
					}
					$cells[] = self::escape_cell( $value );
				}
				fputcsv( $stream, $cells, ',', '"', '\\' );
				++$written;
			}

			if ( count( $rows ) < self::PAGE ) {
				break;
			}
		}

		return $written;
	}
}
