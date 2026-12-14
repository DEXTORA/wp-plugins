<?php
/**
 * Tests of the "Update DEXTORA" notice (SR-CORE-14, UI.md notices rule).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Admin;

use Brain\Monkey\Functions;
use Dextora\Core\Admin\Notices;
use Dextora\Core\ModuleRegistry;
use Dextora\Core\Tests\Unit\Support\TestCase;

/**
 * @covers \Dextora\Core\Admin\Notices
 */
final class NoticesTest extends TestCase {

	private function registry(): ModuleRegistry {
		$registry = new ModuleRegistry( '1.0', '1.0.0' );
		$registry->register(
			array(
				'id'          => 'ua-b2b',
				'markets'     => array( 'ua' ),
				'plugin_file' => 'dextora-ua-b2b/dextora-ua-b2b.php',
				'name'        => '<b>B2B</b>',
				'version'     => '1.0.0',
				'core_api'    => '1.5',
				'service_url' => 'https://dextora.agency/',
				'boot'        => static function (): void {},
			)
		);
		$registry->boot_all();
		return $registry;
	}

	/**
	 * @dataProvider screens
	 */
	public function test_allowed_screens( string $screen, bool $allowed ): void {
		self::assertSame( $allowed, Notices::allowed_screen( $screen ) );
	}

	/**
	 * @return array<string, array{string, bool}>
	 */
	public function screens(): array {
		return array(
			'plugins'   => array( 'plugins', true ),
			'network'   => array( 'plugins-network', true ),
			'top'       => array( 'toplevel_page_dextora', true ),
			'sub'       => array( 'dextora_page_logs', true ),
			'dashboard' => array( 'dashboard', false ),
			'orders'    => array( 'woocommerce_page_wc-orders', false ),
		);
	}

	public function test_renders_escaped_notice_on_allowed_screen(): void {
		$this->caps = array( 'activate_plugins' );
		Functions\when( 'get_current_screen' )->justReturn( (object) array( 'id' => 'plugins' ) );

		ob_start();
		( new Notices( $this->registry() ) )->render();
		$html = (string) ob_get_clean();

		self::assertStringContainsString( 'Update DEXTORA to use these modules: B2B.', $html );
		self::assertStringNotContainsString( '<b>', $html );
	}

	public function test_silent_on_other_screens_and_without_capability(): void {
		Functions\when( 'get_current_screen' )->justReturn( (object) array( 'id' => 'dashboard' ) );
		$this->caps = array( 'activate_plugins' );

		ob_start();
		( new Notices( $this->registry() ) )->render();
		$this->caps = array();
		( new Notices( $this->registry() ) )->render();

		self::assertSame( '', ob_get_clean() );
	}
}
