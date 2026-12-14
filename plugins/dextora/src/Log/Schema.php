<?php
/**
 * Log table schema: create, check and drop (ARCHITECTURE.md §9, §12).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Log;

use Dextora\Core\Support\WpFiles;

defined( 'ABSPATH' ) || exit;

/**
 * Owns the table {prefix}dextora_log of the current site.
 */
final class Schema {

	/**
	 * Table name without the site prefix.
	 */
	public const TABLE = 'dextora_log';

	/**
	 * Option with the installed schema version (per site, autoload off).
	 */
	public const VERSION_OPTION = 'dextora_db_version';

	/**
	 * Current schema version.
	 */
	public const VERSION = '1';

	/**
	 * Database access.
	 *
	 * @var \wpdb
	 */
	private \wpdb $db;

	/**
	 * Constructor.
	 *
	 * @param \wpdb $db Database access.
	 */
	public function __construct( \wpdb $db ) {
		$this->db = $db;
	}

	/**
	 * Full table name of the current site.
	 */
	public function table(): string {
		return $this->db->prefix . self::TABLE;
	}

	/**
	 * Creates or updates the table when the stored schema version differs.
	 */
	public function maybe_install(): void {
		if ( self::VERSION === get_option( self::VERSION_OPTION ) ) {
			return;
		}

		$this->install();
	}

	/**
	 * Creates or updates the table with dbDelta().
	 */
	public function install(): void {
		if ( ! function_exists( 'dbDelta' ) ) {
			WpFiles::load( 'wp-admin/includes/upgrade.php' );
		}

		$table   = $this->table();
		$collate = $this->db->get_charset_collate();

		// dbDelta() needs two spaces after PRIMARY KEY and one field per line.
		$sql = "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  created_at datetime NOT NULL,
  level varchar(10) NOT NULL,
  module varchar(32) NOT NULL,
  code varchar(64) NOT NULL,
  message text NOT NULL,
  context text NULL,
  order_id bigint(20) unsigned NOT NULL DEFAULT 0,
  request_id char(16) NOT NULL DEFAULT '',
  PRIMARY KEY  (id),
  KEY created_at (created_at),
  KEY module_level (module, level),
  KEY order_id (order_id),
  KEY request_id (request_id)
) {$collate};";

		dbDelta( $sql );

		update_option( self::VERSION_OPTION, self::VERSION, false );
	}

	/**
	 * Tells whether the table exists.
	 */
	public function exists(): bool {
		$table = $this->table();
		$found = $this->db->get_var( $this->db->prepare( 'SHOW TABLES LIKE %s', $this->db->esc_like( $table ) ) );

		return $found === $table;
	}

	/**
	 * Drops the table of the current site (uninstall only, SR-CORE-33).
	 */
	public function drop(): void {
		$sql = $this->db->prepare( 'DROP TABLE IF EXISTS %i', $this->table() );
		if ( null !== $sql ) {
			$this->db->query( $sql );
		}
		delete_option( self::VERSION_OPTION );
	}
}
