<?php
/**
 * Support report for the clipboard (ARCHITECTURE.md §11, SR-CORE-17, AC-CORE-06).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Diagnostics;

use Dextora\Core\Plugin;
use Dextora\Core\Support\Shop;

defined( 'ABSPATH' ) || exit;

/**
 * Builds a plain-text report from an allowlist. Nothing is sent: the admin copies the text.
 *
 * Allowlist: versions, multisite flag, HPOS, checkout type, module ids with version and status,
 * check ids with states, the last 50 log lines (time, level, module, code, message) after a
 * second redaction pass. No option dump, no constants, no server variables, no domain, no e-mail.
 *
 * @security-critical
 */
final class SupportReport {

	/**
	 * The wp-config constants whose values never appear in the report (defence in depth).
	 */
	private const SECRET_CONSTANTS = array(
		'DEXTORA_ENCRYPTION_KEY',
		'DB_PASSWORD',
		'AUTH_KEY',
		'SECURE_AUTH_KEY',
		'LOGGED_IN_KEY',
		'NONCE_KEY',
		'AUTH_SALT',
		'SECURE_AUTH_SALT',
		'LOGGED_IN_SALT',
		'NONCE_SALT',
	);

	/**
	 * Min length of a secret value that the scrub replaces.
	 */
	private const MIN_SECRET_LENGTH = 4;

	/**
	 * Log lines in the report.
	 */
	public const LOG_LINES = 50;

	/**
	 * Core plugin.
	 *
	 * @var Plugin
	 */
	private Plugin $plugin;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Core plugin.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Builds the report text.
	 */
	public function build(): string {
		$hpos = Shop::hpos_enabled();
		$wc   = Shop::wc_version();

		$lines   = array();
		$lines[] = 'DEXTORA support report';
		$lines[] = 'Generated (UTC): ' . gmdate( 'Y-m-d H:i:s' );
		$lines[] = 'DEXTORA: ' . $this->plugin->version() . ' (core API ' . $this->plugin->core_api() . ')';
		$lines[] = 'WordPress: ' . (string) get_bloginfo( 'version' );
		$lines[] = 'WooCommerce: ' . ( null === $wc ? 'not active' : $wc );
		$lines[] = 'PHP: ' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
		$lines[] = 'Multisite: ' . ( is_multisite() ? 'yes' : 'no' );
		$lines[] = 'HPOS: ' . ( null === $hpos ? 'n/a' : ( $hpos ? 'on' : 'off' ) );
		$lines[] = 'Checkout: ' . Shop::checkout_type();

		$lines[]  = '';
		$lines[]  = 'Modules:';
		$registry = $this->plugin->modules();
		$modules  = $registry->all();
		if ( array() === $modules ) {
			$lines[] = '- none';
		}
		foreach ( $modules as $id => $manifest ) {
			$version = is_string( $manifest['version'] ?? null ) ? $manifest['version'] : '';
			$lines[] = '- ' . $id . ' ' . $version . ' ' . (string) $registry->status( (string) $id );
		}
		foreach ( $registry->rejected() as $id => $reason ) {
			$lines[] = '- ' . ( '' === $id ? '(invalid id)' : $id ) . ' rejected: ' . $reason;
		}

		$lines[] = '';
		$lines[] = 'Checks:';
		foreach ( $this->plugin->diagnostics()->run( false ) as $result ) {
			$lines[] = '- ' . $result['id'] . ': ' . $result['status'];
		}

		$lines[] = '';
		$lines[] = 'Last log lines:';
		$rows    = $this->plugin->log_repository()->find( array(), 1, self::LOG_LINES );
		if ( array() === $rows ) {
			$lines[] = '- none';
		}
		foreach ( $rows as $row ) {
			$lines[] = implode(
				' ',
				array(
					$this->field( $row, 'created_at' ),
					$this->field( $row, 'level' ),
					$this->field( $row, 'module' ),
					$this->field( $row, 'code' ) . ':',
					$this->plugin->redactor()->message( $this->field( $row, 'message' ) ),
				)
			);
		}

		return $this->scrub( implode( "\n", $lines ) ) . "\n";
	}

	/**
	 * Removes the site hosts and server paths from the text.
	 *
	 * @param string $text Text.
	 */
	public function scrub( string $text ): string {
		/**
		 * Search and replace pairs.
		 *
		 * @var array<int, array{0: string, 1: string}> $replace
		 */
		$replace = array();

		foreach ( $this->secret_values() as $value ) {
			$replace[] = array( $value, '[secret]' );
		}

		foreach ( array( home_url(), site_url() ) as $url ) {
			$host = wp_parse_url( $url, PHP_URL_HOST );
			if ( is_string( $host ) && '' !== $host ) {
				$replace[] = array( $host, '[site]' );
				if ( 0 === strpos( $host, 'www.' ) ) {
					$replace[] = array( (string) substr( $host, 4 ), '[site]' );
				}
			}
		}

		$content = defined( 'WP_CONTENT_DIR' ) ? self::text( constant( 'WP_CONTENT_DIR' ) ) : '';
		foreach ( array( $content, ABSPATH ) as $path ) {
			if ( strlen( $path ) > 1 ) {
				$replace[] = array( rtrim( $path, '/\\' ), '[path]' );
			}
		}

		// Longest first, so a path inside another path is replaced as a whole.
		usort(
			$replace,
			static function ( array $a, array $b ): int {
				return strlen( $b[0] ) - strlen( $a[0] );
			}
		);

		foreach ( $replace as $pair ) {
			if ( '' !== $pair[0] ) {
				$text = str_ireplace( $pair[0], $pair[1], $text );
			}
		}

		return $text;
	}

	/**
	 * Values of known secrets: module secrets and the secret wp-config constants.
	 *
	 * @return array<int, string>
	 */
	private function secret_values(): array {
		$values = array();

		foreach ( self::SECRET_CONSTANTS as $name ) {
			if ( defined( $name ) ) {
				$value = constant( $name );
				if ( is_string( $value ) ) {
					$values[] = $value;
				}
			}
		}

		foreach ( $this->plugin->modules()->all() as $id => $manifest ) {
			$keys = isset( $manifest['secrets'] ) && is_array( $manifest['secrets'] ) ? $manifest['secrets'] : array();
			foreach ( $keys as $key ) {
				if ( ! is_string( $key ) ) {
					continue;
				}
				try {
					$value = $this->plugin->secrets( (string) $id )->get( $key );
				} catch ( \Throwable $e ) {
					$value = null;
				}
				if ( null !== $value ) {
					$values[] = $value;
				}
			}
		}

		return array_values(
			array_filter(
				$values,
				static function ( string $value ): bool {
					return strlen( $value ) >= self::MIN_SECRET_LENGTH;
				}
			)
		);
	}

	/**
	 * A scalar value as text, else ''.
	 *
	 * @param mixed $value Value.
	 */
	private static function text( $value ): string {
		return is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * Reads a scalar field of a log row as text, on one line.
	 *
	 * @param array<string, mixed> $row Row.
	 * @param string               $key Key.
	 */
	private function field( array $row, string $key ): string {
		$value = $row[ $key ] ?? '';

		return is_scalar( $value ) ? str_replace( array( "\r", "\n" ), ' ', (string) $value ) : '';
	}
}
