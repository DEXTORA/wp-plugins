<?php
/**
 * Tests of the core bootstrap and the REST route inventory (SR-CORE-01, T-CORE-01).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit;

use Brain\Monkey\Actions;
use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use Dextora\Core\Log\Cleanup;
use Dextora\Core\ModuleRegistry;
use Dextora\Core\Plugin;
use Dextora\Core\Telemetry\Telemetry;
use Dextora\Core\Tests\Unit\Support\TestCase;

/**
 * @covers \Dextora\Core\Plugin
 */
final class PluginTest extends TestCase {

	private function plugin(): Plugin {
		return new Plugin( '/plugins/dextora/dextora.php', '0.1.0', '1.0', new ModuleRegistry( '1.0', '0.1.0' ) );
	}

	public function test_start_adds_hooks_once(): void {
		$plugin = $this->plugin();

		Functions\expect( 'register_activation_hook' )->once();
		Functions\expect( 'register_deactivation_hook' )->once();
		Actions\expectAdded( 'plugins_loaded' )->once()->with( array( $plugin, 'on_plugins_loaded' ), 5, 0 );
		Actions\expectAdded( 'before_woocommerce_init' )->once()->with( array( $plugin, 'declare_woocommerce_compatibility' ), 10, 0 );
		Actions\expectAdded( 'rest_api_init' )->once()->with( array( $plugin, 'register_rest_routes' ), 10, 0 );
		Actions\expectAdded( Cleanup::HOOK )->once();
		Actions\expectAdded( Telemetry::HOOK )->once();
		Actions\expectAdded( 'admin_post_dextora_log_export' )->once();
		Filters\expectAdded( 'site_status_tests' )->once();

		$plugin->start();
		$plugin->start();
	}

	public function test_fires_core_hooks_in_order(): void {
		$plugin = $this->plugin();
		$order  = array();

		foreach ( array( 'dextora_loaded', 'dextora_register_modules', 'dextora_modules_booted' ) as $hook ) {
			Actions\expectDone( $hook )->once()->whenHappen(
				static function () use ( &$order, $hook ): void {
					$order[] = $hook;
				}
			);
		}

		$plugin->on_plugins_loaded();

		self::assertSame( array( 'dextora_loaded', 'dextora_register_modules', 'dextora_modules_booted' ), $order );
	}

	public function test_every_route_has_a_real_permission_callback(): void {
		$routes = array();
		Functions\when( 'register_rest_route' )->alias(
			static function ( string $namespace_name, string $route, array $args ) use ( &$routes ): bool {
				$routes[ $namespace_name . $route ] = $args;
				return true;
			}
		);

		$this->plugin()->register_rest_routes();

		self::assertGreaterThanOrEqual( 12, count( $routes ) );
		foreach ( $routes as $route => $endpoints ) {
			self::assertStringStartsWith( 'dextora/v1/', $route );
			$list = isset( $endpoints['methods'] ) ? array( $endpoints ) : $endpoints;
			foreach ( $list as $endpoint ) {
				if ( ! is_array( $endpoint ) || ! isset( $endpoint['methods'] ) ) {
					continue;
				}
				self::assertArrayHasKey( 'permission_callback', $endpoint, $route );
				self::assertIsCallable( $endpoint['permission_callback'], $route );
				self::assertNotSame( '__return_true', $endpoint['permission_callback'], $route );
			}
		}
	}

	public function test_every_route_denies_logged_out_users(): void {
		$routes = array();
		Functions\when( 'register_rest_route' )->alias(
			static function ( string $namespace_name, string $route, array $args ) use ( &$routes ): bool {
				$routes[ $route ] = $args;
				return true;
			}
		);
		Functions\when( 'is_user_logged_in' )->justReturn( false );
		Functions\when( 'get_current_user_id' )->justReturn( 0 );
		Functions\when( 'current_user_can' )->justReturn( false );
		Functions\when( 'wp_verify_nonce' )->justReturn( false );

		$this->plugin()->register_rest_routes();

		$checked = 0;
		foreach ( $routes as $route => $endpoints ) {
			$list = isset( $endpoints['methods'] ) ? array( $endpoints ) : $endpoints;
			foreach ( $list as $endpoint ) {
				if ( ! is_array( $endpoint ) || ! isset( $endpoint['permission_callback'] ) ) {
					continue;
				}
				$request = new \WP_REST_Request( 'GET', '/dextora/v1' . $route );
				$request->set_param( 'id', 'ua-b2b' );
				$request->set_param( 'slug', 'dextora-ua-b2b' );
				$result = call_user_func( $endpoint['permission_callback'], $request );
				self::assertInstanceOf( \WP_Error::class, $result, $route );
				++$checked;
			}
		}
		self::assertGreaterThan( 12, $checked );
	}

	public function test_services_are_shared_and_loggers_are_per_module(): void {
		Functions\when( 'wp_salt' )->justReturn( 'salt' );
		$plugin = $this->plugin();

		self::assertSame( $plugin->crypto(), $plugin->crypto() );
		self::assertSame( $plugin->log( 'ua-b2b' ), $plugin->log( 'ua-b2b' ) );
		self::assertNotSame( $plugin->log( 'ua-b2b' ), $plugin->log( 'core' ) );
		self::assertSame( 'ua-b2b', $plugin->log( 'ua-b2b' )->module() );
		self::assertSame( '0.1.0', $plugin->version() );
		self::assertSame( '1.0', $plugin->core_api() );
		self::assertSame( '/plugins/dextora/dextora.php', $plugin->file() );
	}

	public function test_invalid_module_id_for_services_throws(): void {
		$this->expectException( \InvalidArgumentException::class );

		$this->plugin()->log( '../evil' );
	}

	public function test_woocommerce_compatibility_is_safe_without_woocommerce(): void {
		$this->plugin()->declare_woocommerce_compatibility();

		self::assertFalse( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class, false ) );
	}
}
