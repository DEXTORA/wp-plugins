<?php
/**
 * Tests of the library facade on the core instance (MODULE-API.md §8).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Lib;

use Dextora\Core\Lib\Qr\NbuQr;
use Dextora\Core\Lib\Validate\Validators;
use Dextora\Core\ModuleRegistry;
use Dextora\Core\Plugin;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Dextora\Core\Plugin
 */
final class FacadeTest extends TestCase {

	public function test_facade_returns_one_instance_per_service(): void {
		$plugin = new Plugin( '/plugins/dextora/dextora.php', '0.1.0', '1.0', new ModuleRegistry( '1.0', '0.1.0' ) );

		self::assertInstanceOf( Validators::class, $plugin->validate() );
		self::assertSame( $plugin->validate(), $plugin->validate() );
		self::assertInstanceOf( NbuQr::class, $plugin->nbu_qr() );
		self::assertSame( $plugin->nbu_qr(), $plugin->nbu_qr() );
	}

	public function test_facade_methods_match_module_api(): void {
		$plugin = new Plugin( '/plugins/dextora/dextora.php', '0.1.0', '1.0', new ModuleRegistry( '1.0', '0.1.0' ) );

		self::assertSame( '20413572', $plugin->validate()->edrpou( '20413572' ) );
		self::assertSame( '1234567899', $plugin->validate()->rnokpp( '1234567899' ) );
		self::assertSame( 'UA469999990000026001234567890', $plugin->validate()->iban_ua( 'UA46 9999 9900 0002 6001 2345 6789 0' ) );
		self::assertSame( '+380501234567', $plugin->validate()->phone_ua( '050 123 45 67' ) );
	}
}
