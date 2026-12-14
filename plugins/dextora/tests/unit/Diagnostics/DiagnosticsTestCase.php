<?php
/**
 * Shared setup for the diagnostics tests.
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Diagnostics;

use Brain\Monkey\Functions;
use Dextora\Core\Diagnostics\Check;
use Dextora\Core\ModuleRegistry;
use Dextora\Core\Plugin;
use Dextora\Core\Tests\Unit\Support\TestCase;

/**
 * Builds a core plugin with a mocked database and the WordPress stubs the checks use.
 */
abstract class DiagnosticsTestCase extends TestCase {

	/**
	 * Database double.
	 *
	 * @var \Mockery\MockInterface
	 */
	protected $db;

	/**
	 * Log rows that the database returns.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	protected array $rows = array();

	protected function setUp(): void {
		parent::setUp();

		$this->rows = array();
		$this->db   = \Mockery::mock( \wpdb::class )->makePartial();
		$this->db->shouldReceive( 'get_var' )->andReturn( 'wp_dextora_log' )->byDefault();
		$this->db->shouldReceive( 'get_results' )->andReturnUsing(
			function () {
				return $this->rows;
			}
		)->byDefault();
		$this->set_global( 'wpdb', $this->db );

		Functions\when( 'get_bloginfo' )->justReturn( '7.2' );
		Functions\when( 'home_url' )->justReturn( 'https://shop.example.com' );
		Functions\when( 'site_url' )->justReturn( 'https://www.shop.example.com/wp' );
		Functions\when( 'admin_url' )->justReturn( 'http://shop.example.com/wp-admin/' );
		Functions\when( 'wp_next_scheduled' )->justReturn( false );
		Functions\when( 'wp_salt' )->justReturn( 'unit-test-salt-value-0123456789abcdef' );
	}

	/**
	 * Sets or removes a global variable (the plugin reads $wpdb from the globals).
	 *
	 * @param string $name  Global name.
	 * @param mixed  $value Value; null removes it.
	 */
	protected function set_global( string $name, $value ): void {
		if ( null === $value ) {
			unset( $GLOBALS[ $name ] );
			return;
		}
		$GLOBALS[ $name ] = $value;
	}

	/**
	 * Defines a WordPress constant for a test that runs in a separate process.
	 *
	 * @param string $name  Constant name.
	 * @param mixed  $value Value.
	 */
	protected function define_constant( string $name, $value ): void {
		if ( ! defined( $name ) ) {
			define( $name, $value );
		}
	}

	/**
	 * A core plugin with an empty registry.
	 */
	protected function plugin(): Plugin {
		return new Plugin( '/x/dextora/dextora.php', '1.0.0', '1.0', new ModuleRegistry( '1.0', '1.0.0' ) );
	}

	/**
	 * A valid module manifest.
	 *
	 * @param string               $id    Module id.
	 * @param array<string, mixed> $extra Extra fields.
	 * @return array<string, mixed>
	 */
	protected function manifest( string $id, array $extra = array() ): array {
		return $extra + array(
			'id'          => $id,
			'markets'     => array( 'ua' ),
			'plugin_file' => 'dextora-' . $id . '/dextora-' . $id . '.php',
			'name'        => 'Module ' . $id,
			'version'     => '1.0.0',
			'core_api'    => '1.0',
			'service_url' => 'https://dextora.agency/',
			'boot'        => static function (): void {},
		);
	}

	/**
	 * Finds a result by id.
	 *
	 * @param array<int, array<string, mixed>> $results Results.
	 * @param string                           $id      Check id.
	 * @return array<string, mixed>|null
	 */
	protected function result( array $results, string $id ): ?array {
		foreach ( $results as $result ) {
			if ( $id === $result['id'] ) {
				return $result;
			}
		}
		return null;
	}

	/**
	 * A module check.
	 *
	 * @param string   $id     Id.
	 * @param callable $run    Callable.
	 * @param bool     $remote Remote flag.
	 */
	protected function check( string $id, callable $run, bool $remote = false ): Check {
		return new Check( $id, 'Check ' . $id, $run, $remote );
	}
}
