<?php
/**
 * Order lock for payment state changes (SR-WFP-16, SR-WFP-25).
 *
 * @package Dextora\WayForPay
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Support;

defined( 'ABSPATH' ) || exit;

/**
 * One row per order in the options table, created with INSERT IGNORE: only one request wins.
 * The row holds the expiry time; an expired row is removed by compare-and-delete, so a crashed
 * request never blocks the order for longer than the TTL. The core lock helper of MODULE-API.md §8
 * is not in core API 1.0, so the module has its own.
 */
class OrderLock {

	public const TTL = 60;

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
	 * Lock with the global database object.
	 *
	 * @throws \RuntimeException When WordPress has no database object.
	 */
	public static function from_globals(): self {
		$db = $GLOBALS['wpdb'] ?? null;
		if ( ! $db instanceof \wpdb ) {
			throw new \RuntimeException( 'wpdb' );
		}

		return new self( $db );
	}

	/**
	 * Tries to take the lock. Waits up to $wait_ms in steps of 100 ms.
	 *
	 * @param int $order_id Order id.
	 * @param int $wait_ms  Max wait in milliseconds.
	 */
	public function acquire( int $order_id, int $wait_ms = 2000 ): bool {
		$name  = Keys::LOCK_PREFIX . $order_id;
		$tries = max( 1, intdiv( $wait_ms, 100 ) + 1 );

		for ( $i = 0; $i < $tries; $i++ ) {
			if ( $this->insert( $name ) ) {
				return true;
			}
			$this->drop_expired( $name );
			if ( $this->insert( $name ) ) {
				return true;
			}
			if ( $i + 1 < $tries ) {
				usleep( 100000 );
			}
		}

		return false;
	}

	/**
	 * Releases the lock.
	 *
	 * @param int $order_id Order id.
	 */
	public function release( int $order_id ): void {
		$sql = $this->db->prepare( 'DELETE FROM %i WHERE option_name = %s', $this->db->options, Keys::LOCK_PREFIX . $order_id );
		if ( is_string( $sql ) ) {
			$this->db->query( $sql );
		}
	}

	/**
	 * Inserts the lock row.
	 *
	 * @param string $name Option name.
	 */
	private function insert( string $name ): bool {
		$sql = $this->db->prepare(
			'INSERT IGNORE INTO %i (option_name, option_value, autoload) VALUES (%s, %s, %s)',
			$this->db->options,
			$name,
			(string) ( time() + self::TTL ),
			'off'
		);

		return is_string( $sql ) && 1 === $this->db->query( $sql );
	}

	/**
	 * Deletes the row when it is expired (compare-and-delete on the stored expiry).
	 *
	 * @param string $name Option name.
	 */
	private function drop_expired( string $name ): void {
		$sql = $this->db->prepare( 'SELECT option_value FROM %i WHERE option_name = %s', $this->db->options, $name );
		if ( ! is_string( $sql ) ) {
			return;
		}

		$expiry = $this->db->get_var( $sql );
		if ( ! is_string( $expiry ) || (int) $expiry >= time() ) {
			return;
		}

		$delete = $this->db->prepare( 'DELETE FROM %i WHERE option_name = %s AND option_value = %s', $this->db->options, $name, $expiry );
		if ( is_string( $delete ) ) {
			$this->db->query( $delete );
		}
	}
}
