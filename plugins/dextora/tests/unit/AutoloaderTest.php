<?php
/**
 * Tests of the core autoloader.
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit;

use Dextora\Core\Autoloader;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Dextora\Core\Autoloader
 */
final class AutoloaderTest extends TestCase {

	public function test_maps_class_in_prefix_to_file(): void {
		$loader = new Autoloader( 'Dextora\\Core\\', '/base/src/' );

		self::assertSame( '/base/src/Plugin.php', $loader->path_for( 'Dextora\\Core\\Plugin' ) );
		self::assertSame( '/base/src/Http/Client.php', $loader->path_for( '\\Dextora\\Core\\Http\\Client' ) );
	}

	public function test_ignores_class_outside_prefix(): void {
		$loader = new Autoloader( 'Dextora\\Core', '/base/src' );

		self::assertNull( $loader->path_for( 'Dextora\\CoreExtra\\Plugin' ) );
		self::assertNull( $loader->path_for( 'Other\\Plugin' ) );
	}

	public function test_rejects_names_that_are_not_identifiers(): void {
		$loader = new Autoloader( 'Dextora\\Core\\', '/base/src' );

		self::assertNull( $loader->path_for( 'Dextora\\Core\\..\\..\\etc\\passwd' ) );
		self::assertNull( $loader->path_for( 'Dextora\\Core\\' ) );
	}

	public function test_registers_on_spl_stack(): void {
		$loader = new Autoloader( 'Dextora\\Core\\', dirname( __DIR__, 2 ) . '/src' );

		self::assertTrue( $loader->register() );
		$functions = spl_autoload_functions();
		self::assertIsArray( $functions );
		self::assertContains( array( $loader, 'load' ), $functions );

		spl_autoload_unregister( array( $loader, 'load' ) );
	}
}
