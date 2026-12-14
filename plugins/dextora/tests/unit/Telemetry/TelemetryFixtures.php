<?php
/**
 * Shared fixtures of the telemetry tests.
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Telemetry;

use Brain\Monkey\Functions;
use Dextora\Core\Log\Logger;
use Dextora\Core\Log\Redactor;
use Dextora\Core\Log\Repository;
use Dextora\Core\Log\Schema;
use Dextora\Core\ModuleRegistry;
use Dextora\Core\Telemetry\Telemetry;

/**
 * Builds telemetry objects with a fake database and a scheduler in memory.
 */
trait TelemetryFixtures {

	/**
	 * Scheduled events: hook → timestamp.
	 *
	 * @var array<string, int>
	 */
	protected array $events = array();

	/**
	 * Database double.
	 *
	 * @var \Mockery\MockInterface
	 */
	protected $db;

	/**
	 * Module registry.
	 *
	 * @var ModuleRegistry
	 */
	protected ModuleRegistry $registry;

	/**
	 * Stubs the scheduler and site facts.
	 */
	protected function stub_site(): void {
		$this->events = array();

		Functions\when( 'wp_next_scheduled' )->alias(
			function ( $hook ) {
				return $this->events[ $hook ] ?? false;
			}
		);
		Functions\when( 'wp_schedule_event' )->alias(
			function ( $time, $recurrence, $hook ) {
				$this->events[ $hook ] = (int) $time;
				return true;
			}
		);
		Functions\when( 'wp_clear_scheduled_hook' )->alias(
			function ( $hook ) {
				unset( $this->events[ $hook ] );
				return 1;
			}
		);
		Functions\when( 'get_bloginfo' )->justReturn( '7.2' );
		Functions\when( 'get_locale' )->justReturn( 'uk' );
		Functions\when( 'home_url' )->justReturn( 'https://secret-shop-domain.test' );
		Functions\when( 'site_url' )->justReturn( 'https://secret-shop-domain.test' );
		Functions\when( 'wp_generate_uuid4' )->alias(
			static function () {
				$bytes    = random_bytes( 16 );
				$bytes[6] = chr( ord( $bytes[6] ) & 0x0f | 0x40 );
				$bytes[8] = chr( ord( $bytes[8] ) & 0x3f | 0x80 );
				return vsprintf( '%s%s-%s-%s-%s-%s%s%s', str_split( bin2hex( $bytes ), 4 ) );
			}
		);

		$this->options['admin_email']            = 'owner@secret-shop-domain.test';
		$this->options['dextora_ua_b2b_secrets'] = array( 'secret_key' => 'v1:SECRETNONCE:SECRETCIPHER' );

		$this->db = \Mockery::mock( \wpdb::class )->makePartial();
		$this->db->shouldReceive( 'get_var' )->andReturn( '0' )->byDefault();

		$this->registry = new ModuleRegistry( '1.0', '1.0.0' );
	}

	/**
	 * The database double as a wpdb.
	 */
	protected function wpdb(): \wpdb {
		self::assertInstanceOf( \wpdb::class, $this->db );

		return $this->db;
	}

	/**
	 * Registers a module that declares error codes.
	 */
	protected function register_module(): void {
		$this->registry->register(
			array(
				'id'          => 'ua-b2b',
				'markets'     => array( 'ua' ),
				'plugin_file' => 'dextora-ua-b2b/dextora-ua-b2b.php',
				'name'        => 'B2B',
				'version'     => '1.0.0',
				'core_api'    => '1.0',
				'service_url' => 'https://dextora.agency/en/services/',
				'boot'        => static function (): void {},
				'error_codes' => array( 'b2b.invoice.failed', 'b2b.qr.too_long' ),
			)
		);
	}

	/**
	 * Builds a telemetry instance.
	 *
	 * @param bool   $build_enabled Build switch.
	 * @param string $endpoint      Endpoint.
	 */
	protected function telemetry( bool $build_enabled = false, string $endpoint = '' ): Telemetry {
		$repository = new Repository( $this->wpdb(), new Schema( $this->wpdb() ) );
		$logger     = new Logger(
			'core',
			$repository,
			new Redactor(),
			static function (): bool {
				return false;
			}
		);

		return new Telemetry( $this->registry, $repository, $logger, '1.0.0', $build_enabled, $endpoint );
	}

	/**
	 * A telemetry instance that can send (endpoint and switch only exist in tests).
	 */
	protected function enabled_telemetry(): Telemetry {
		return $this->telemetry( true, 'https://telemetry.example.test/v1' );
	}
}
