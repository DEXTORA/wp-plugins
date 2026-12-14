<?php
/**
 * Minimal wpdb class for unit tests. Tests mock it with Mockery.
 *
 * @package Dextora
 */

declare( strict_types = 1 );

if ( class_exists( 'wpdb' ) ) {
	return;
}

/**
 * Test double of wpdb: the methods the core uses.
 */
class wpdb {

	/**
	 * Table prefix.
	 *
	 * @var string
	 */
	public $prefix = 'wp_';

	/**
	 * Last insert id.
	 *
	 * @var int
	 */
	public $insert_id = 0;

	/**
	 * Prepare: a simple version of the WordPress placeholder replacement.
	 *
	 * @param string $query   Query.
	 * @param mixed  ...$args Args.
	 */
	public function prepare( $query, ...$args ) {
		if ( isset( $args[0] ) && is_array( $args[0] ) && 1 === count( $args ) ) {
			$args = $args[0];
		}
		$i = 0;
		return preg_replace_callback(
			'/%[sdi]/',
			static function ( $m ) use ( &$i, $args ) {
				$value = $args[ $i++ ] ?? '';
				if ( '%d' === $m[0] ) {
					return (string) (int) $value;
				}
				if ( '%i' === $m[0] ) {
					return '`' . str_replace( '`', '``', (string) $value ) . '`';
				}
				return "'" . addslashes( (string) $value ) . "'";
			},
			$query
		);
	}

	/**
	 * Query.
	 *
	 * @param string $query Query.
	 * @return int|bool
	 */
	public function query( $query ) {
		return 0;
	}

	/**
	 * Insert.
	 *
	 * @param string       $table  Table.
	 * @param array<mixed> $data   Data.
	 * @param mixed        $format Format.
	 * @return int|false
	 */
	public function insert( $table, $data, $format = null ) {
		return 1;
	}

	/**
	 * Get results.
	 *
	 * @param string $query  Query.
	 * @param string $output Output.
	 * @return array<mixed>|null
	 */
	public function get_results( $query = null, $output = 'OBJECT' ) {
		return array();
	}

	/**
	 * Get var.
	 *
	 * @param string $query Query.
	 * @return string|null
	 */
	public function get_var( $query = null, $x = 0, $y = 0 ) {
		return null;
	}

	/**
	 * Escape LIKE.
	 *
	 * @param string $text Text.
	 */
	public function esc_like( $text ) {
		return addcslashes( $text, '_%\\' );
	}

	/**
	 * Charset collate.
	 */
	public function get_charset_collate() {
		return 'DEFAULT CHARSET=utf8mb4';
	}
}
