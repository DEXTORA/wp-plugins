<?php
/**
 * In-memory wpdb double for the invoice sequence tests.
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Tests\Unit\Invoice;

/**
 * In-memory options row that executes the statements of Sequence.
 */
final class SequenceDb extends \wpdb {

	/**
	 * Options table name.
	 *
	 * @var string
	 */
	/**
	 * Options table.
	 *
	 * @var string
	 */
	public $options = 'wp_options';

	/**
	 * Row value or null.
	 *
	 * @var string|null
	 */
	public ?string $row = null;

	/**
	 * Last LAST_INSERT_ID( expr ) value.
	 *
	 * @var int
	 */
	public int $last = 0;

	/**
	 * Executed statements.
	 *
	 * @var array<int, string>
	 */
	public array $log = array();

	public function query( $query ) {
		$this->log[] = $query;
		if ( 0 === strpos( $query, 'INSERT IGNORE' ) ) {
			if ( null !== $this->row ) {
				return 0;
			}
			$this->row = preg_match( "/VALUES \\( '[^']+', '(\\d+)', 'off' \\)/", $query, $m ) ? $m[1] : '0';
			return 1;
		}
		if ( false !== strpos( $query, 'LAST_INSERT_ID( CAST' ) ) {
			if ( null === $this->row ) {
				return 0;
			}
			$this->last = (int) $this->row + 1;
			$this->row  = (string) $this->last;
			return 1;
		}
		if ( preg_match( '/SET option_value = (\d+) .* < (\d+)/', $query, $m ) ) {
			if ( (int) $this->row < (int) $m[2] ) {
				$this->row = $m[1];
				return 1;
			}
			return 0;
		}
		return false;
	}

	public function get_var( $query = null, $x = 0, $y = 0 ) {
		if ( 'SELECT LAST_INSERT_ID()' === $query ) {
			return (string) max( 1, $this->last );
		}
		return null === $this->row || '' === $this->row ? null : $this->row;
	}
}
