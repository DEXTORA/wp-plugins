<?php
/**
 * Tests of the admin menu and the app loader (UI.md §2, SR-CORE-03, SR-CORE-07, SR-CORE-37).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Admin;

use Brain\Monkey\Functions;
use Dextora\Core\Admin\Menu;
use Dextora\Core\ModuleRegistry;
use Dextora\Core\Plugin;
use Dextora\Core\Tests\Unit\Support\TestCase;

/**
 * @covers \Dextora\Core\Admin\Menu
 */
final class MenuTest extends TestCase {

	/**
	 * Registered menu pages: slug → capability.
	 *
	 * @var array<string, string>
	 */
	private array $menu = array();

	protected function setUp(): void {
		parent::setUp();
		$this->menu = array();

		Functions\when( 'add_menu_page' )->alias(
			function ( $page_title, $menu_title, $capability, $slug ) {
				$this->menu[ $slug ] = $capability;
				return 'toplevel_page_' . $slug;
			}
		);
		Functions\when( 'add_submenu_page' )->alias(
			function ( $parent_slug, $page_title, $menu_title, $capability, $slug ) {
				$this->menu[ $slug ] = $capability;
				return 'dextora_page_' . $slug;
			}
		);
		Functions\when( 'admin_url' )->alias(
			static function ( $path = '' ) {
				return 'https://shop.test/wp-admin/' . $path;
			}
		);
		Functions\when( 'wp_create_nonce' )->justReturn( 'nonce123' );
		Functions\when( 'is_super_admin' )->justReturn( false );
	}

	private function menu(): Menu {
		return new Menu( new Plugin( '/plugins/dextora/dextora.php', '0.1.0', '1.0', new ModuleRegistry( '1.0', '0.1.0' ) ) );
	}

	public function test_one_top_level_menu_with_all_screens_for_administrators(): void {
		$menu = $this->menu();
		$menu->register();

		self::assertSame( array_keys( Menu::pages() ), array_keys( $this->menu ) );
		self::assertSame( array( 'manage_options' ), array_values( array_unique( $this->menu ) ) );
		self::assertTrue( $menu->is_screen( 'toplevel_page_dextora' ) );
		self::assertTrue( $menu->is_screen( 'dextora_page_dextora-logs' ) );
		self::assertFalse( $menu->is_screen( 'dashboard' ) );
		self::assertFalse( $menu->is_screen( 'woocommerce_page_wc-settings' ) );
	}

	public function test_enqueue_does_nothing_on_other_screens(): void {
		Functions\expect( 'wp_enqueue_script' )->never();
		Functions\expect( 'wp_add_inline_script' )->never();

		$menu = $this->menu();
		$menu->register();
		$menu->enqueue( 'index.php' );
		$menu->enqueue( null );

		self::assertFalse( $menu->is_screen( 'index.php' ) );
	}

	public function test_config_has_local_urls_and_no_secret(): void {
		$this->caps = array( 'manage_options', 'install_plugins' );

		$config = $this->menu()->config( 'logs' );
		$json   = (string) json_encode( $config );

		self::assertSame( 'logs', $config['page'] );
		self::assertSame( '0.1.0', $config['version'] );
		self::assertSame( 'https://shop.test/wp-admin/admin.php?page=dextora-modules', $config['urls']['modules'] );
		self::assertSame( 'dextora_log_export', $config['exportAction'] );
		self::assertSame( 'nonce123', $config['exportNonce'] );
		self::assertTrue( $config['canInstall'] );
		self::assertSame( '', $config['orderUrl'] );

		// No key, salt or password in the printed data (SR-CORE-07).
		self::assertDoesNotMatchRegularExpression( '/secret|password|salt|AUTH_KEY/i', $json );

		// Only https links to the docs and the service page; no remote asset (SR-CORE-37).
		self::assertStringStartsWith( 'https://', $config['docsUrl'] );
		self::assertStringStartsWith( 'https://dextora.agency/', $config['serviceUrl'] );
	}

	public function test_install_flag_follows_capability(): void {
		$this->caps = array( 'manage_options' );

		self::assertFalse( $this->menu()->config( 'modules' )['canInstall'] );
	}

	public function test_menu_icon_is_a_local_svg(): void {
		$icon = Menu::menu_icon();

		self::assertStringStartsWith( 'data:image/svg+xml;base64,', $icon );
		// "<svg xmlns=" in base64; the data is a local inline SVG, not a URL.
		self::assertStringStartsWith( 'PHN2ZyB4bWxucz0i', substr( $icon, strlen( 'data:image/svg+xml;base64,' ) ) );
		self::assertMatchesRegularExpression( '#^data:image/svg\+xml;base64,[A-Za-z0-9+/=]+$#', $icon );
	}
}
