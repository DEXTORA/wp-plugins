<?php
/**
 * Shared setup of the catalog tests: a recording log, a fixture catalog and WordPress stubs.
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Catalog;

use Brain\Monkey\Functions;
use Dextora\Core\Catalog\Catalog;
use Dextora\Core\Catalog\WporgClient;
use Dextora\Core\Log\Logger;
use Dextora\Core\Log\Redactor;
use Dextora\Core\Log\Repository;
use Dextora\Core\Log\Schema;
use Dextora\Core\ModuleRegistry;
use Dextora\Core\Onboarding\Onboarding;
use Dextora\Core\Tests\Unit\Support\TestCase;

/**
 * Base class of the catalog tests.
 */
abstract class CatalogTestCase extends TestCase {

	/**
	 * Log rows written through the recording database.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	protected array $rows = array();

	/**
	 * Installed plugins: file → version.
	 *
	 * @var array<string, string>
	 */
	protected array $installed = array();

	/**
	 * Active plugin files.
	 *
	 * @var array<int, string>
	 */
	protected array $active = array();

	/**
	 * Unreadable secret keys per module id.
	 *
	 * @var array<string, array<int, string>>
	 */
	protected array $unreadable = array();

	/**
	 * Calls of wp_safe_remote_get: list of [url, args].
	 *
	 * @var array<int, array{0: string, 1: array<string, mixed>}>
	 */
	protected array $requests = array();

	/**
	 * Body that the fake wordpress.org answer returns.
	 *
	 * @var string|null
	 */
	protected ?string $remote_body = null;

	/**
	 * HTTP status of the fake answer.
	 *
	 * @var int
	 */
	protected int $remote_status = 200;

	/**
	 * Module registry.
	 *
	 * @var ModuleRegistry
	 */
	protected ModuleRegistry $registry;

	protected function setUp(): void {
		parent::setUp();

		$this->rows       = array();
		$this->installed  = array();
		$this->active     = array();
		$this->unreadable = array();
		$this->requests   = array();
		$this->caps       = array( 'manage_options', 'install_plugins', 'activate_plugins', 'update_plugins' );
		$this->registry   = new ModuleRegistry( '1.0', '1.0.0' );

		Functions\when( 'wp_json_file_decode' )->alias(
			static function ( $file ) {
				return json_decode( (string) file_get_contents( $file ), true );
			}
		);
		Functions\when( 'is_super_admin' )->justReturn( false );
		Functions\when( 'home_url' )->justReturn( 'https://shop.example.org' );
		Functions\when( 'is_wp_error' )->alias(
			static function ( $thing ) {
				return $thing instanceof \WP_Error;
			}
		);
		Functions\when( 'wp_kses' )->alias(
			static function ( $text, $allowed ) {
				// Model of wp_kses(): keep allowed tags without attributes, drop the rest.
				$tags = '<' . implode( '><', array_keys( $allowed ) ) . '>';
				$text = strip_tags( (string) $text, $tags );
				return (string) preg_replace( '/<(\w+)\s[^>]*>/', '<$1>', $text );
			}
		);
		Functions\when( 'wp_safe_remote_get' )->alias(
			function ( $url, $args = array() ) {
				$this->requests[] = array( $url, $args );
				if ( null === $this->remote_body ) {
					return new \WP_Error( 'http_request_failed', 'timeout' );
				}
				return array(
					'code' => $this->remote_status,
					'body' => $this->remote_body,
				);
			}
		);
		Functions\when( 'wp_remote_retrieve_response_code' )->alias(
			static function ( $response ) {
				return is_array( $response ) ? $response['code'] : '';
			}
		);
		Functions\when( 'wp_remote_retrieve_body' )->alias(
			static function ( $response ) {
				return is_array( $response ) ? $response['body'] : '';
			}
		);
	}

	/**
	 * Logger that writes into $this->rows.
	 */
	protected function logger(): Logger {
		$rows = &$this->rows;
		$db   = new class( $rows ) extends \wpdb {

			/**
			 * Recorded rows.
			 *
			 * @var array<int, array<string, mixed>>
			 */
			private array $rows;

			/**
			 * Constructor.
			 *
			 * @param array<int, array<string, mixed>> $rows Rows (by reference).
			 */
			public function __construct( array &$rows ) {
				$this->rows = &$rows;
			}

			/**
			 * Records the row.
			 *
			 * @param string       $table  Table.
			 * @param array<mixed> $data   Data.
			 * @param mixed        $format Format.
			 * @return int
			 */
			public function insert( $table, $data, $format = null ) {
				$this->rows[]    = $data;
				$this->insert_id = count( $this->rows );
				return 1;
			}
		};

		return new Logger( 'core', new Repository( $db, new Schema( $db ) ), new Redactor(), static fn (): bool => false );
	}

	/**
	 * Catalog with the fixture file and the injected plugin environment.
	 *
	 * @param string $file Catalog file.
	 */
	protected function catalog( string $file = '' ): Catalog {
		return new Catalog(
			'' === $file ? __DIR__ . '/fixtures/catalog.json' : $file,
			$this->registry,
			$this->logger(),
			new Onboarding(),
			new WporgClient(),
			fn (): array => $this->installed,
			fn ( string $file ): bool => in_array( $file, $this->active, true ),
			fn ( string $id ): array => $this->unreadable[ $id ] ?? array()
		);
	}

	/**
	 * Sets the wizard country (the store country without WooCommerce).
	 *
	 * @param string $cc Country code.
	 */
	protected function set_country( string $cc ): void {
		$this->options['dextora_onboarding'] = array( 'country' => $cc );
	}

	/**
	 * Fake wordpress.org answer.
	 *
	 * @param array<int, array<string, mixed>> $plugins Plugins.
	 */
	protected function remote( array $plugins ): void {
		$this->remote_body = (string) json_encode( array( 'plugins' => $plugins ) );
	}

	/**
	 * Slugs of a module list.
	 *
	 * @param array<int, array<string, mixed>> $modules Modules.
	 * @return array<int, string>
	 */
	protected static function slugs( array $modules ): array {
		return array_map( static fn ( array $m ): string => (string) $m['slug'], $modules );
	}

	/**
	 * Log rows with a code.
	 *
	 * @param string $code Code.
	 * @return array<int, array<string, mixed>>
	 */
	protected function rows_with( string $code ): array {
		return array_values( array_filter( $this->rows, static fn ( array $row ): bool => $code === $row['code'] ) );
	}

	/**
	 * Returns the error, or fails the test.
	 *
	 * @param mixed $result Result.
	 */
	protected static function error( $result ): \WP_Error {
		if ( ! $result instanceof \WP_Error ) {
			self::fail( 'Expected a WP_Error.' );
		}
		return $result;
	}

	/**
	 * HTTP status of an error result.
	 *
	 * @param mixed $result Result.
	 */
	protected static function status( $result ): int {
		$data = self::error( $result )->get_error_data();
		return is_array( $data ) && isset( $data['status'] ) && is_int( $data['status'] ) ? $data['status'] : 0;
	}

	/**
	 * Data of an error result.
	 *
	 * @param mixed $result Result.
	 * @return array<mixed>
	 */
	protected static function data( $result ): array {
		$data = self::error( $result )->get_error_data();
		return is_array( $data ) ? $data : array();
	}

	/**
	 * Returns a success array, or fails the test.
	 *
	 * @param mixed $result Result.
	 * @return array<mixed>
	 */
	protected static function ok( $result ): array {
		if ( ! is_array( $result ) ) {
			self::fail( 'Expected a success array.' );
		}
		return $result;
	}

	/**
	 * Decoded context of a log row.
	 *
	 * @param array<string, mixed> $row Row.
	 * @return array<string, mixed>
	 */
	protected static function context( array $row ): array {
		$data = json_decode( (string) $row['context'], true );
		return is_array( $data ) ? $data : array();
	}
}
