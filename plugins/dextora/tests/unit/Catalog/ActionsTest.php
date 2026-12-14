<?php
/**
 * Tests of the catalog actions (AC-CORE-01, AC-CORE-02, AC-CORE-03, SR-CORE-16, SR-CORE-18, SR-CORE-39).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Catalog;

use Brain\Monkey\Functions;
use Dextora\Core\Catalog\Actions;
use Dextora\Core\Catalog\Catalog;

/**
 * @covers \Dextora\Core\Catalog\Actions
 */
final class ActionsTest extends CatalogTestCase {

	/**
	 * Calls of the upgrader runner: list of [action, target].
	 *
	 * @var array<int, array{0: string, 1: string}>
	 */
	private array $runs = array();

	/**
	 * Result that the fake upgrader returns.
	 *
	 * @var mixed
	 */
	private $run_result = true;

	/**
	 * Download link that plugins_api returns.
	 *
	 * @var string
	 */
	private string $download_link = 'https://downloads.wordpress.org/plugin/dextora-ua-one.1.0.0.zip';

	/**
	 * Calls of activate_plugin: list of [file, network].
	 *
	 * @var array<int, array{0: string, 1: bool}>
	 */
	private array $activations = array();

	protected function setUp(): void {
		parent::setUp();

		$this->runs        = array();
		$this->activations = array();
		$this->run_result  = true;

		Functions\when( 'plugins_api' )->alias(
			function ( $action, $args ) {
				return (object) array(
					'slug'          => $args['slug'],
					'download_link' => $this->download_link,
				);
			}
		);
		Functions\when( 'activate_plugin' )->alias(
			function ( $file, $redirect = '', $network = false ) {
				$this->activations[] = array( $file, $network );
				return null;
			}
		);
		Functions\when( 'request_filesystem_credentials' )->justReturn( true );
		Functions\when( 'show_message' )->justReturn( null );
	}

	private function actions(): Actions {
		return new Actions(
			$this->catalog(),
			$this->logger(),
			function ( string $action, string $target ): array {
				$this->runs[] = array( $action, $target );
				return array( $this->run_result, null );
			}
		);
	}

	public function test_install_runs_upgrader_with_wporg_package_and_logs(): void {
		$result = $this->actions()->install( 'dextora-ua-one' );

		self::assertSame(
			array(
				'slug'   => 'dextora-ua-one',
				'action' => 'install',
				'result' => 'ok',
			),
			$result
		);
		self::assertSame( array( array( 'install', $this->download_link ) ), $this->runs );

		$rows = $this->rows_with( 'core.catalog.action' );
		self::assertCount( 1, $rows );
		$context = self::context( $rows[0] );
		self::assertSame( 'dextora-ua-one', $context['slug'] );
		self::assertSame( 'install', $context['action'] );
		self::assertSame( 'ok', $context['result'] );
		self::assertSame( 1, $context['user_id'] );
		self::assertArrayNotHasKey( 'dextora_catalog_lock_dextora-ua-one', $this->options, 'Lock released.' );
	}

	/**
	 * @dataProvider unknown_slugs
	 *
	 * @param string $slug Slug.
	 */
	public function test_unknown_slug_is_refused_with_400( string $slug ): void {
		$actions = $this->actions();

		foreach ( array( 'install', 'activate' ) as $method ) {
			$result = $actions->$method( $slug );
			self::assertInstanceOf( \WP_Error::class, $result );
			self::assertSame( 'dextora_unknown_module', self::error( $result )->get_error_code() );
			self::assertSame( 400, self::status( $result ) );
		}

		self::assertSame( array(), $this->runs );
		self::assertSame( array(), $this->activations );
	}

	/**
	 * @return array<string, array{string}>
	 */
	public function unknown_slugs(): array {
		return array(
			'other plugin' => array( 'hello-dolly' ),
			'path'         => array( '../x' ),
			'path in slug' => array( 'dextora-../../x' ),
			'url'          => array( 'https://evil.example/x.zip' ),
			'not catalog'  => array( 'dextora-unknown' ),
			'core install' => array( 'dextora' ),
			'empty'        => array( '' ),
		);
	}

	public function test_core_slug_is_allowed_for_update_only(): void {
		$result = $this->actions()->update( 'dextora' );

		self::assertSame( 'ok', self::ok( $result )['result'] );
		self::assertSame( array( array( 'update', 'dextora/dextora.php' ) ), $this->runs );
	}

	public function test_wrong_capability_gives_403_and_no_action(): void {
		$this->caps = array( 'manage_options', 'activate_plugins' );

		$result = $this->actions()->install( 'dextora-ua-one' );

		self::assertInstanceOf( \WP_Error::class, $result );
		self::assertSame( 403, self::status( $result ) );
		self::assertSame( array(), $this->runs );
	}

	public function test_multisite_sub_site_admin_gets_403(): void {
		Functions\when( 'is_multisite' )->justReturn( true );

		$actions         = $this->actions();
		$this->installed = array( 'dextora-ua-one/dextora-ua-one.php' => '1.0.0' );

		foreach ( array(
			'install'  => 'dextora-pl-one',
			'activate' => 'dextora-ua-one',
			'update'   => 'dextora',
		) as $method => $slug ) {
			$result = $actions->$method( $slug );
			self::assertInstanceOf( \WP_Error::class, $result );
			self::assertSame( 'dextora_network_only', self::error( $result )->get_error_code() );
			self::assertSame( 403, self::status( $result ) );
		}

		self::assertSame( array(), $this->runs );
		self::assertSame( array(), $this->activations );
	}

	public function test_super_admin_can_activate_network_wide(): void {
		Functions\when( 'is_multisite' )->justReturn( true );
		Functions\when( 'is_super_admin' )->justReturn( true );
		$this->installed = array( 'dextora-ua-one/dextora-ua-one.php' => '1.0.0' );

		$result = $this->actions()->activate( 'dextora-ua-one', true );

		self::assertSame( 'ok', self::ok( $result )['result'] );
		self::assertSame( array( array( 'dextora-ua-one/dextora-ua-one.php', true ) ), $this->activations );
	}

	public function test_activate_without_network_flag_on_single_site(): void {
		$this->installed = array( 'dextora-ua-one/dextora-ua-one.php' => '1.0.0' );

		$this->actions()->activate( 'dextora-ua-one', true );

		self::assertSame( array( array( 'dextora-ua-one/dextora-ua-one.php', false ) ), $this->activations, 'No network flag outside multisite.' );
	}

	public function test_activate_needs_installed_plugin_and_install_needs_missing_one(): void {
		$actions = $this->actions();

		self::assertSame( 409, self::status( $actions->activate( 'dextora-ua-one' ) ) );

		$this->installed = array( 'dextora-ua-one/dextora-ua-one.php' => '1.0.0' );
		self::assertSame( 409, self::status( $actions->install( 'dextora-ua-one' ) ) );
	}

	public function test_second_action_on_locked_slug_gets_409_and_keeps_the_lock(): void {
		$this->options['dextora_catalog_lock_dextora-ua-one'] = time();

		$result = $this->actions()->install( 'dextora-ua-one' );

		self::assertSame( 'dextora_busy', self::error( $result )->get_error_code() );
		self::assertSame( 409, self::status( $result ) );
		self::assertSame( array(), $this->runs );
		self::assertArrayHasKey( 'dextora_catalog_lock_dextora-ua-one', $this->options, 'The lock of the other request stays.' );
	}

	public function test_stale_lock_is_taken_over_and_released(): void {
		$this->options['dextora_catalog_lock_dextora-ua-one'] = time() - Actions::LOCK_TTL - 1;

		$result = $this->actions()->install( 'dextora-ua-one' );

		self::assertSame( 'ok', self::ok( $result )['result'] );
		self::assertArrayNotHasKey( 'dextora_catalog_lock_dextora-ua-one', $this->options );
	}

	public function test_lock_is_taken_without_autoload_and_released_after_failure(): void {
		$this->run_result = new \WP_Error( 'folder_exists', 'Destination folder already exists. /var/www/secret/path' );

		$result = $this->actions()->install( 'dextora-ua-one' );

		self::assertSame( 'dextora_action_failed', self::error( $result )->get_error_code() );
		self::assertSame( 500, self::status( $result ) );
		self::assertStringNotContainsString( '/var/www', self::error( $result )->get_error_message(), 'No upgrader detail to the browser (SR-CORE-36).' );
		self::assertArrayHasKey( 'request_id', self::data( $result ) );
		self::assertFalse( $this->autoload['dextora_catalog_lock_dextora-ua-one'] );
		self::assertArrayNotHasKey( 'dextora_catalog_lock_dextora-ua-one', $this->options );
		self::assertSame( 'folder_exists', self::context( $this->rows_with( 'core.catalog.action' )[0] )['detail'] );
	}

	public function test_exception_releases_lock_and_gives_generic_error(): void {
		$actions = new Actions(
			$this->catalog(),
			$this->logger(),
			static function (): array {
				throw new \RuntimeException( 'Disk /srv/x full' );
			}
		);

		$result = $actions->install( 'dextora-ua-one' );

		self::assertSame( 'dextora_error', self::error( $result )->get_error_code() );
		self::assertArrayNotHasKey( 'dextora_catalog_lock_dextora-ua-one', $this->options );
		self::assertCount( 1, $this->rows_with( 'core.catalog.exception' ) );
	}

	/**
	 * @dataProvider bad_links
	 *
	 * @param string $link Download link.
	 */
	public function test_download_from_other_host_is_refused( string $link ): void {
		$this->download_link = $link;

		$result = $this->actions()->install( 'dextora-ua-one' );

		self::assertSame( 'dextora_package_refused', self::error( $result )->get_error_code() );
		self::assertSame( array(), $this->runs );
	}

	/**
	 * @return array<string, array{string}>
	 */
	public function bad_links(): array {
		return array(
			'http'        => array( 'http://downloads.wordpress.org/plugin/x.zip' ),
			'other host'  => array( 'https://evil.example/x.zip' ),
			'host suffix' => array( 'https://downloads.wordpress.org.evil.example/x.zip' ),
			'user info'   => array( 'https://downloads.wordpress.org@evil.example/x.zip' ),
			'port'        => array( 'https://downloads.wordpress.org:8443/x.zip' ),
			'empty'       => array( '' ),
			'file scheme' => array( 'file:///etc/passwd' ),
		);
	}

	public function test_guard_download_filter(): void {
		$actions = $this->actions();

		self::assertFalse( $actions->guard_download( false, 'https://downloads.wordpress.org/plugin/x.zip' ) );
		self::assertInstanceOf( \WP_Error::class, $actions->guard_download( false, 'https://evil.example/x.zip' ) );
		self::assertInstanceOf( \WP_Error::class, $actions->guard_download( false, null ) );
	}

	public function test_planned_module_cannot_be_installed(): void {
		$this->transients[ Catalog::CACHE_KEY ] = array( 'plugins' => array() );

		$result = $this->actions()->install( 'dextora-ua-one' );

		self::assertSame( 'dextora_not_available', self::error( $result )->get_error_code() );
		self::assertSame( 409, self::status( $result ) );
	}

	public function test_plugins_api_error_gives_409(): void {
		Functions\when( 'plugins_api' )->justReturn( new \WP_Error( 'plugins_api_failed', 'not found' ) );

		$result = $this->actions()->install( 'dextora-ua-one' );

		self::assertSame( 'dextora_not_available', self::error( $result )->get_error_code() );
		self::assertSame( array(), $this->runs );
	}
}
