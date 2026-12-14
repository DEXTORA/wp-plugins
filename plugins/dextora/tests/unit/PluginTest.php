<?php
/**
 * Tests of the core bootstrap.
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Actions;
use Dextora\Core\ModuleRegistry;
use Dextora\Core\Plugin;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Dextora\Core\Plugin
 */
final class PluginTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
	}

	protected function tearDown(): void {
		// Count the Mockery expectations of Brain Monkey as assertions.
		$this->addToAssertionCount( \Mockery::getContainer()->mockery_getExpectationCount() );
		Monkey\tearDown();
		parent::tearDown();
	}

	private function plugin(): Plugin {
		return new Plugin( '/plugins/dextora/dextora.php', '0.1.0', '1.0', new ModuleRegistry() );
	}

	public function test_start_adds_hooks_once(): void {
		$plugin = $this->plugin();

		Actions\expectAdded( 'plugins_loaded' )->once()->with( array( $plugin, 'on_plugins_loaded' ), 5, 0 );
		Actions\expectAdded( 'before_woocommerce_init' )->once()->with( array( $plugin, 'declare_woocommerce_compatibility' ), 10, 0 );

		$plugin->start();
		$plugin->start();
	}

	public function test_fires_core_hooks_in_order(): void {
		$plugin = $this->plugin();
		$order  = array();

		Actions\expectDone( 'dextora_loaded' )->once()->with( $plugin )->whenHappen(
			static function () use ( &$order ): void {
				$order[] = 'dextora_loaded';
			}
		);
		Actions\expectDone( 'dextora_register_modules' )->once()->with( $plugin->modules() )->whenHappen(
			static function () use ( &$order ): void {
				$order[] = 'dextora_register_modules';
			}
		);
		Actions\expectDone( 'dextora_modules_booted' )->once()->with( $plugin->modules() )->whenHappen(
			static function () use ( &$order ): void {
				$order[] = 'dextora_modules_booted';
			}
		);

		$plugin->on_plugins_loaded();

		self::assertSame( array( 'dextora_loaded', 'dextora_register_modules', 'dextora_modules_booted' ), $order );
	}

	public function test_woocommerce_compatibility_is_safe_without_woocommerce(): void {
		$this->plugin()->declare_woocommerce_compatibility();

		// No WooCommerce class in unit tests: the method returns without an error.
		self::assertFalse( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class, false ) );
	}

	public function test_exposes_versions_and_file(): void {
		$plugin = $this->plugin();

		self::assertSame( '0.1.0', $plugin->version() );
		self::assertSame( '1.0', $plugin->core_api() );
		self::assertSame( '/plugins/dextora/dextora.php', $plugin->file() );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_instance_throws_before_create_and_returns_same_object_after(): void {
		try {
			Plugin::instance();
			self::fail( 'Expected a LogicException.' );
		} catch ( \LogicException $e ) {
			self::assertStringContainsString( 'not loaded', $e->getMessage() );
		}

		$created = Plugin::create( '/plugins/dextora/dextora.php', '0.1.0', '1.0' );

		self::assertSame( $created, Plugin::instance() );
		self::assertSame( $created, Plugin::create( '/other.php', '9.9.9', '9.9' ) );
	}
}
