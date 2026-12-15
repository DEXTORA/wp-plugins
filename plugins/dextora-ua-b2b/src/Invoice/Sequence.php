<?php
/**
 * Invoice number sequence (spec §9, SR-B2B-15).
 *
 * @package Dextora\B2B
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Invoice;

use Dextora\B2B\Support\Keys;

defined( 'ABSPATH' ) || exit;

/**
 * Atomic counter in one options row.
 *
 * The row holds the last issued number. next() runs one UPDATE with LAST_INSERT_ID( value + 1 ):
 * MySQL and MariaDB lock the row for the UPDATE, and LAST_INSERT_ID() returns the value of this
 * connection only. Thus parallel checkouts never get the same number (T-B2B-13).
 */
final class Sequence {

	/**
	 * Database.
	 *
	 * @var \wpdb
	 */
	private \wpdb $db;

	/**
	 * Constructor.
	 *
	 * @param \wpdb $db Database.
	 */
	public function __construct( \wpdb $db ) {
		$this->db = $db;
	}

	/**
	 * Instance with the global database object.
	 *
	 * @throws \LogicException When the database object is missing.
	 */
	public static function from_globals(): self {
		$db = $GLOBALS['wpdb'] ?? null;

		if ( ! $db instanceof \wpdb ) {
			throw new \LogicException( 'The WordPress database is not ready.' );
		}

		return new self( $db );
	}

	/**
	 * Takes the next number. Returns 0 when the database fails.
	 *
	 * @param int $first First number when the counter does not exist yet (setting invoice_next_number).
	 */
	public function next( int $first = 1 ): int {
		$this->ensure_row( max( 0, $first - 1 ) );

		$sql     = $this->db->prepare(
			'UPDATE %i SET option_value = LAST_INSERT_ID( CAST( option_value AS UNSIGNED ) + 1 ) WHERE option_name = %s',
			$this->db->options,
			Keys::OPTION_SEQUENCE
		);
		$updated = null === $sql ? false : $this->db->query( $sql );

		if ( 1 !== $updated ) {
			return 0;
		}

		$number = (int) $this->db->get_var( 'SELECT LAST_INSERT_ID()' );
		$this->forget_cache();

		return $number > 0 ? $number : 0;
	}

	/**
	 * Last issued number (0 when none).
	 */
	public function last_issued(): int {
		$value = $this->db->get_var(
			$this->db->prepare( 'SELECT option_value FROM %i WHERE option_name = %s', $this->db->options, Keys::OPTION_SEQUENCE )
		);

		return is_string( $value ) && 1 === preg_match( '/^\d{1,18}$/D', $value ) ? (int) $value : 0;
	}

	/**
	 * Moves the counter so that the next number is $next. Never moves it back (SR-B2B-15).
	 *
	 * @param int $next Next number.
	 * @return bool True when the counter now gives $next or a higher number.
	 */
	public function start_at( int $next ): bool {
		if ( $next < 1 ) {
			return false;
		}

		$this->ensure_row( $next - 1 );

		$sql = $this->db->prepare(
			'UPDATE %i SET option_value = %d WHERE option_name = %s AND CAST( option_value AS UNSIGNED ) < %d',
			$this->db->options,
			$next - 1,
			Keys::OPTION_SEQUENCE,
			$next - 1
		);
		if ( null !== $sql ) {
			$this->db->query( $sql );
		}
		$this->forget_cache();

		return $this->last_issued() >= $next - 1;
	}

	/**
	 * Creates the row when it is missing. INSERT IGNORE never overwrites a parallel insert.
	 *
	 * @param int $value Start value (last issued number).
	 */
	private function ensure_row( int $value ): void {
		$sql = $this->db->prepare(
			"INSERT IGNORE INTO %i ( option_name, option_value, autoload ) VALUES ( %s, %s, 'off' )",
			$this->db->options,
			Keys::OPTION_SEQUENCE,
			(string) $value
		);
		if ( null !== $sql ) {
			$this->db->query( $sql );
		}
	}

	/**
	 * Drops the cached option, so get_option() never returns an old number.
	 */
	private function forget_cache(): void {
		wp_cache_delete( Keys::OPTION_SEQUENCE, 'options' );
		wp_cache_delete( 'notoptions', 'options' );
	}
}
