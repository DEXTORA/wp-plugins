<?php
/**
 * Log table access. All queries use $wpdb->prepare() (SECURITY.md §9 rule 3, SR-CORE-20).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Log;

defined( 'ABSPATH' ) || exit;

/**
 * Reads and writes rows of {prefix}dextora_log.
 */
final class Repository {

	/**
	 * Rows per delete batch (ARCHITECTURE.md §10).
	 */
	public const BATCH = 1000;

	/**
	 * Max rows in the table (ARCHITECTURE.md §10).
	 */
	public const CAP = 50000;

	/**
	 * Max delete batches in one cleanup run.
	 */
	public const MAX_BATCHES = 100;

	/**
	 * Lowest date for an open date range.
	 */
	private const MIN_DATE = '1970-01-01 00:00:00';

	/**
	 * Highest date for an open date range.
	 */
	private const MAX_DATE = '9999-12-31 23:59:59';

	/**
	 * Database access.
	 *
	 * @var \wpdb
	 */
	private \wpdb $db;

	/**
	 * Table schema.
	 *
	 * @var Schema
	 */
	private Schema $schema;

	/**
	 * Constructor.
	 *
	 * @param \wpdb  $db     Database access.
	 * @param Schema $schema Table schema.
	 */
	public function __construct( \wpdb $db, Schema $schema ) {
		$this->db     = $db;
		$this->schema = $schema;
	}

	/**
	 * Inserts one row. The values are already redacted.
	 *
	 * @param array{created_at: string, level: string, module: string, code: string, message: string, context: string, order_id: int, request_id: string} $row Row.
	 * @return int Row id, or 0 on failure.
	 */
	public function insert( array $row ): int {
		$ok = $this->db->insert(
			$this->schema->table(),
			$row,
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s' )
		);

		return false === $ok ? 0 : (int) $this->db->insert_id;
	}

	/**
	 * Returns one page of rows, newest first.
	 *
	 * @param array<string, mixed> $filter   Filter (already validated by the caller).
	 * @param int                  $page     Page number, from 1.
	 * @param int                  $per_page Rows per page, 1-500.
	 * @return list<array<string, mixed>>
	 */
	public function find( array $filter, int $page, int $per_page ): array {
		$f        = $this->normalise( $filter );
		$per_page = max( 1, min( 500, $per_page ) );
		$offset   = ( max( 1, $page ) - 1 ) * $per_page;

		$rows = $this->db->get_results(
			$this->db->prepare(
				'SELECT id, created_at, level, module, code, message, context, order_id, request_id FROM %i
				WHERE ( %s = \'\' OR module = %s ) AND ( %s = \'\' OR level = %s ) AND ( %s = \'\' OR code = %s )
				AND ( %d = 0 OR order_id = %d ) AND ( %s = \'\' OR request_id = %s )
				AND created_at >= %s AND created_at <= %s
				ORDER BY id DESC LIMIT %d OFFSET %d',
				$this->schema->table(),
				$f['module'],
				$f['module'],
				$f['level'],
				$f['level'],
				$f['code'],
				$f['code'],
				$f['order_id'],
				$f['order_id'],
				$f['request_id'],
				$f['request_id'],
				$f['from'],
				$f['to'],
				$per_page,
				$offset
			),
			ARRAY_A
		);

		$out = array();

		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				// ARRAY_A gives arrays; an object row (other output type) is read the same way.
				$out[] = $this->cast( is_object( $row ) ? get_object_vars( $row ) : (array) $row );
			}
		}

		return $out;
	}

	/**
	 * Counts the rows that match a filter.
	 *
	 * @param array<string, mixed> $filter Filter.
	 */
	public function count( array $filter = array() ): int {
		$f = $this->normalise( $filter );

		return (int) $this->db->get_var(
			$this->db->prepare(
				'SELECT COUNT(*) FROM %i
				WHERE ( %s = \'\' OR module = %s ) AND ( %s = \'\' OR level = %s ) AND ( %s = \'\' OR code = %s )
				AND ( %d = 0 OR order_id = %d ) AND ( %s = \'\' OR request_id = %s )
				AND created_at >= %s AND created_at <= %s',
				$this->schema->table(),
				$f['module'],
				$f['module'],
				$f['level'],
				$f['level'],
				$f['code'],
				$f['code'],
				$f['order_id'],
				$f['order_id'],
				$f['request_id'],
				$f['request_id'],
				$f['from'],
				$f['to']
			)
		);
	}

	/**
	 * Counts rows per code for a list of codes since a date (telemetry error map).
	 *
	 * @param string             $module Module id.
	 * @param array<int, string> $codes  Codes.
	 * @param string             $since  UTC date "Y-m-d H:i:s".
	 * @return array<string, int>
	 */
	public function count_codes( string $module, array $codes, string $since ): array {
		$out = array();

		foreach ( $codes as $code ) {
			$count = $this->count(
				array(
					'module' => $module,
					'code'   => $code,
					'from'   => $since,
				)
			);
			if ( $count > 0 ) {
				$out[ $code ] = $count;
			}
		}

		return $out;
	}

	/**
	 * Deletes rows in batches. Empty module = all modules.
	 *
	 * @param string $module Module id or ''.
	 * @return int Deleted rows.
	 */
	public function clear( string $module = '' ): int {
		$total = 0;

		for ( $i = 0; $i < self::MAX_BATCHES * 50; $i++ ) {
			$deleted = $this->execute(
				$this->db->prepare(
					'DELETE FROM %i WHERE ( %s = \'\' OR module = %s ) ORDER BY id LIMIT %d',
					$this->schema->table(),
					$module,
					$module,
					self::BATCH
				)
			);
			$total  += $deleted;

			if ( $deleted < self::BATCH ) {
				break;
			}
		}

		return $total;
	}

	/**
	 * Deletes rows older than a date, in batches.
	 *
	 * @param string $before UTC date "Y-m-d H:i:s".
	 * @return int Deleted rows.
	 */
	public function delete_older_than( string $before ): int {
		$total = 0;

		for ( $i = 0; $i < self::MAX_BATCHES; $i++ ) {
			$deleted = $this->execute(
				$this->db->prepare(
					'DELETE FROM %i WHERE created_at < %s ORDER BY id LIMIT %d',
					$this->schema->table(),
					$before,
					self::BATCH
				)
			);
			$total  += $deleted;

			if ( $deleted < self::BATCH ) {
				break;
			}
		}

		return $total;
	}

	/**
	 * Keeps the newest $cap rows and deletes the rest, in batches.
	 *
	 * @param int $cap Max rows.
	 * @return int Deleted rows.
	 */
	public function enforce_cap( int $cap = self::CAP ): int {
		$cap = max( 1, $cap );

		$threshold = (int) $this->db->get_var(
			$this->db->prepare(
				'SELECT id FROM %i ORDER BY id DESC LIMIT 1 OFFSET %d',
				$this->schema->table(),
				$cap - 1
			)
		);

		if ( $threshold <= 0 ) {
			return 0;
		}

		$total = 0;

		for ( $i = 0; $i < self::MAX_BATCHES; $i++ ) {
			$deleted = $this->execute(
				$this->db->prepare(
					'DELETE FROM %i WHERE id < %d ORDER BY id LIMIT %d',
					$this->schema->table(),
					$threshold,
					self::BATCH
				)
			);
			$total  += $deleted;

			if ( $deleted < self::BATCH ) {
				break;
			}
		}

		return $total;
	}

	/**
	 * Runs a prepared write query and returns the affected rows.
	 *
	 * @param string|null $sql Prepared query.
	 */
	private function execute( ?string $sql ): int {
		if ( null === $sql ) {
			return 0;
		}

		$result = $this->db->query( $sql );

		return is_int( $result ) ? $result : 0;
	}

	/**
	 * Fills the missing filter keys with "match all" values.
	 *
	 * @param array<string, mixed> $filter Filter.
	 * @return array{module: string, level: string, code: string, order_id: int, request_id: string, from: string, to: string}
	 */
	private function normalise( array $filter ): array {
		$text = static function ( string $key ) use ( $filter ): string {
			return isset( $filter[ $key ] ) && is_string( $filter[ $key ] ) ? $filter[ $key ] : '';
		};

		$from = $text( 'from' );
		$to   = $text( 'to' );

		return array(
			'module'     => $text( 'module' ),
			'level'      => $text( 'level' ),
			'code'       => $text( 'code' ),
			'order_id'   => isset( $filter['order_id'] ) && is_int( $filter['order_id'] ) ? max( 0, $filter['order_id'] ) : 0,
			'request_id' => $text( 'request_id' ),
			'from'       => '' === $from ? self::MIN_DATE : $from,
			'to'         => '' === $to ? self::MAX_DATE : $to,
		);
	}

	/**
	 * Casts a database row to typed values.
	 *
	 * @param array<mixed> $row Row.
	 * @return array<string, mixed>
	 */
	private function cast( array $row ): array {
		$text = static function ( string $key ) use ( $row ): string {
			return isset( $row[ $key ] ) && is_scalar( $row[ $key ] ) ? (string) $row[ $key ] : '';
		};

		return array(
			'id'         => (int) $text( 'id' ),
			'created_at' => $text( 'created_at' ),
			'level'      => $text( 'level' ),
			'module'     => $text( 'module' ),
			'code'       => $text( 'code' ),
			'message'    => $text( 'message' ),
			'context'    => $text( 'context' ),
			'order_id'   => (int) $text( 'order_id' ),
			'request_id' => $text( 'request_id' ),
		);
	}
}
