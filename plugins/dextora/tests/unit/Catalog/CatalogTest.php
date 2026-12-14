<?php
/**
 * Tests of the catalog: static file, market order, status, wordpress.org merge (T-CORE-56).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Catalog;

use Brain\Monkey\Functions;
use Dextora\Core\Catalog\Catalog;
use Dextora\Core\Catalog\Markets;

/**
 * @covers \Dextora\Core\Catalog\Catalog
 * @covers \Dextora\Core\Catalog\Markets
 */
final class CatalogTest extends CatalogTestCase {

	public function test_invalid_static_entries_are_skipped_with_log_lines(): void {
		$entries = $this->catalog()->entries();

		self::assertSame( array( 'dextora-ua-one', 'dextora-eu-one', 'dextora-pl-one', 'dextora-all-one' ), self::slugs( $entries ) );

		$reasons = array_map( static fn ( array $row ): string => (string) self::context( $row )['reason'], $this->rows_with( 'core.catalog.invalid_entry' ) );
		self::assertSame(
			array( 'invalid_slug', 'invalid_id', 'invalid_markets', 'invalid_markets', 'invalid_service_url', 'duplicate_slug', 'not_object' ),
			$reasons
		);
	}

	public function test_missing_file_gives_empty_catalog_and_log_line(): void {
		$catalog = $this->catalog( __DIR__ . '/fixtures/missing.json' );

		self::assertSame( array(), $catalog->entries() );
		self::assertCount( 1, $this->rows_with( 'core.catalog.file_invalid' ) );
	}

	public function test_store_view_for_ua_shows_ua_modules_then_all_markets_only(): void {
		$this->set_country( 'ua' );

		$view = $this->catalog()->list();

		self::assertSame( 'ua', $view['store_market'] );
		self::assertSame( 'ua', $view['market'] );
		self::assertSame( array( 'dextora-ua-one', 'dextora-all-one' ), self::slugs( $view['modules'] ) );
		self::assertSame( Catalog::REMOTE_OFF, $view['remote'] );
	}

	public function test_eu_member_sees_eu_modules_first(): void {
		$this->set_country( 'pl' );

		$view = $this->catalog()->list();

		self::assertSame( array( 'dextora-eu-one', 'dextora-pl-one', 'dextora-all-one' ), self::slugs( $view['modules'] ) );
	}

	public function test_non_member_does_not_see_eu_modules_in_store_view(): void {
		$this->set_country( 'ua' );

		self::assertNotContains( 'dextora-eu-one', self::slugs( $this->catalog()->list()['modules'] ) );
		self::assertFalse( Markets::matches( array( 'eu' ), 'ua' ) );
		self::assertTrue( Markets::matches( array( 'eu' ), 'de' ) );
		self::assertFalse( Markets::matches( array( 'ua' ), '' ) );
	}

	public function test_no_country_shows_all_markets(): void {
		$view = $this->catalog()->list();

		self::assertSame( '', $view['store_market'] );
		self::assertSame( 'all', $view['market'] );
		self::assertSame( array( 'dextora-all-one', 'dextora-ua-one', 'dextora-eu-one', 'dextora-pl-one' ), self::slugs( $view['modules'] ) );
	}

	public function test_all_filter_orders_store_market_first_and_counts_markets(): void {
		$this->set_country( 'ua' );

		$view = $this->catalog()->list( 'all' );

		self::assertSame( array( 'dextora-ua-one', 'dextora-all-one', 'dextora-eu-one', 'dextora-pl-one' ), self::slugs( $view['modules'] ) );
		self::assertSame(
			array(
				'*'  => 1,
				'eu' => 1,
				'pl' => 1,
				'ua' => 1,
			),
			$view['markets']
		);
	}

	public function test_market_code_filter_and_invalid_filter(): void {
		$this->set_country( 'ua' );
		$catalog = $this->catalog();

		self::assertSame( array( 'dextora-eu-one', 'dextora-pl-one' ), self::slugs( $catalog->list( 'pl' )['modules'] ) );
		self::assertSame( array( 'dextora-eu-one' ), self::slugs( $catalog->list( 'eu' )['modules'] ) );
		self::assertSame( array( 'dextora-all-one' ), self::slugs( $catalog->list( '*' )['modules'] ) );
		// An invalid filter falls back to the store view.
		self::assertSame( array( 'dextora-ua-one', 'dextora-all-one' ), self::slugs( $catalog->list( '<script>' )['modules'] ) );
	}

	public function test_status_and_actions_per_install_state(): void {
		$this->set_country( 'ua' );
		$this->registry->register( $this->manifest( 'all-one' ) );
		$this->registry->boot_all();
		$this->installed = array(
			'dextora-ua-one/dextora-ua-one.php'   => '1.0.0',
			'dextora-all-one/dextora-all-one.php' => '1.0.0',
		);
		$this->active    = array( 'dextora-all-one/dextora-all-one.php' );

		$by = $this->by_slug( $this->catalog()->list( 'all' )['modules'] );

		self::assertSame( Catalog::STATUS_INACTIVE, $by['dextora-ua-one']['status'] );
		self::assertSame( 'activate', $by['dextora-ua-one']['actions'][0]['action'] );
		self::assertTrue( $by['dextora-ua-one']['actions'][0]['can'] );
		self::assertSame( Catalog::STATUS_READY, $by['dextora-all-one']['status'] );
		self::assertSame( 'settings', $by['dextora-all-one']['actions'][0]['action'] );
		self::assertSame( Catalog::STATUS_NOT_INSTALLED, $by['dextora-pl-one']['status'] );
		self::assertSame( 'install', $by['dextora-pl-one']['actions'][0]['action'] );
		self::assertNull( $by['dextora-pl-one']['on_wporg'] );
	}

	public function test_active_module_states(): void {
		$this->registry->register( $this->manifest( 'all-one' ) );
		$this->registry->register( $this->manifest( 'ua-one', '1.9' ) );
		$this->registry->boot_all();
		$this->installed  = array(
			'dextora-all-one/dextora-all-one.php' => '1.0.0',
			'dextora-ua-one/dextora-ua-one.php'   => '1.0.0',
			'dextora-pl-one/dextora-pl-one.php'   => '1.0.0',
		);
		$this->active     = array_keys( $this->installed );
		$this->unreadable = array( 'all-one' => array( 'api_key' ) );

		$by = $this->by_slug( $this->catalog()->list( 'all' )['modules'] );

		self::assertSame( Catalog::STATUS_NEEDS_SETUP, $by['dextora-all-one']['status'] );
		self::assertSame( Catalog::STATUS_NEEDS_CORE_UPDATE, $by['dextora-ua-one']['status'] );
		self::assertSame(
			array(
				'action'     => 'update',
				'target'     => 'dextora',
				'capability' => 'update_plugins',
				'can'        => true,
			),
			$by['dextora-ua-one']['actions'][0]
		);
		self::assertSame( Catalog::STATUS_NOT_CONNECTED, $by['dextora-pl-one']['status'] );
	}

	public function test_can_flags_follow_capabilities_and_multisite_rule(): void {
		$this->caps = array( 'manage_options' );
		$module     = $this->by_slug( $this->catalog()->list( 'all' )['modules'] )['dextora-pl-one'];
		self::assertFalse( $module['actions'][0]['can'] );

		$this->caps = array( 'manage_options', 'install_plugins' );
		Functions\when( 'is_multisite' )->justReturn( true );
		$module = $this->by_slug( $this->catalog()->list( 'all' )['modules'] )['dextora-pl-one'];
		self::assertFalse( $module['actions'][0]['can'], 'Sub-site admin must not install.' );

		Functions\when( 'is_super_admin' )->justReturn( true );
		$module = $this->by_slug( $this->catalog()->list( 'all' )['modules'] )['dextora-pl-one'];
		self::assertTrue( $module['actions'][0]['can'] );
	}

	public function test_remote_merge_adds_wporg_plugins_and_marks_static_only_as_planned(): void {
		$this->set_country( 'ua' );
		$this->remote(
			array(
				$this->wporg( 'dextora-ua-one', '1.2.0' ),
				$this->wporg( 'dextora-new-one', '0.9.0', array( 'dextora-market-ua' => 'dextora-market-ua' ) ),
				$this->wporg( 'dextora-unknown-market', '0.1.0' ),
				$this->wporg( 'dextora', '1.0.0' ),
				$this->wporg( 'akismet', '5.0' ),
				$this->wporg( 'dextoraevil', '5.0' ),
			)
		);

		$view = $this->catalog()->list( '', true );
		$by   = $this->by_slug( $view['modules'] );

		self::assertSame( Catalog::REMOTE_FRESH, $view['remote'] );
		self::assertSame( array( 'dextora-ua-one', 'dextora-new-one', 'dextora-all-one' ), self::slugs( $view['modules'] ) );
		self::assertSame( Catalog::STATUS_NOT_INSTALLED, $by['dextora-ua-one']['status'] );
		self::assertSame( '1.2.0', $by['dextora-ua-one']['wporg_version'] );
		self::assertTrue( $by['dextora-ua-one']['on_wporg'] );
		self::assertSame( 'wporg', $by['dextora-new-one']['source'] );
		self::assertSame( Catalog::STATUS_PLANNED, $by['dextora-all-one']['status'] );
		self::assertSame( array(), $by['dextora-all-one']['actions'], 'Planned modules have no install action.' );

		$all = self::slugs( $this->catalog()->list( 'all' )['modules'] );
		self::assertContains( 'dextora-unknown-market', $all, 'Unknown market shows under "All markets".' );
		self::assertNotContains( 'akismet', $all );
		self::assertNotContains( 'dextoraevil', $all );
		self::assertNotContains( 'dextora', $all, 'The core is not a catalog module.' );
	}

	public function test_remote_fields_are_cleaned(): void {
		$plugin                      = $this->wporg(
			'dextora-new-one',
			'1.0.0',
			array(
				'dextora-market-all' => 'x',
				'dextora-market-pl'  => 'y',
			)
		);
		$plugin['name']              = '<img src=x onerror=alert(1)>New <b>one</b>';
		$plugin['short_description'] = '<script>alert(1)</script><strong onclick="x()">Fast</strong> <a href="javascript:alert(1)">link</a>';
		$plugin['homepage']          = 'javascript:alert(1)';
		$plugin['version']           = '1.0.0"><script>';
		$this->remote( array( $plugin, $this->wporg( 'dextora-ok-one', '1.0.0' ) ) );

		$by = $this->by_slug( $this->catalog()->list( 'all', true )['modules'] );

		self::assertArrayNotHasKey( 'dextora-new-one', $by, 'A bad version rejects the entry.' );

		$plugin['version'] = '1.0.0';
		$this->transients  = array();
		$this->remote( array( $plugin ) );
		$entry = $this->by_slug( $this->catalog()->list( 'all', true )['modules'] )['dextora-new-one'];

		self::assertSame( 'New one', $entry['name'] );
		self::assertStringNotContainsString( '<script', $entry['description'] );
		self::assertStringNotContainsString( 'onclick', $entry['description'] );
		self::assertStringNotContainsString( 'javascript:', $entry['description'] );
		self::assertStringContainsString( '<strong>Fast</strong>', $entry['description'] );
		self::assertSame( array( '*' ), $entry['markets'], 'dextora-market-all wins over country tags.' );
	}

	public function test_remote_answer_is_cached_for_12_hours(): void {
		$this->remote( array( $this->wporg( 'dextora-ua-one', '1.0.0' ) ) );

		$ttl = array();
		Functions\when( 'set_transient' )->alias(
			function ( $name, $value, $expiration = 0 ) use ( &$ttl ) {
				$this->transients[ $name ] = $value;
				$ttl[ $name ]              = $expiration;
				return true;
			}
		);

		$catalog = $this->catalog();
		self::assertSame( Catalog::REMOTE_FRESH, $catalog->list( '', true )['remote'] );
		self::assertSame( Catalog::REMOTE_CACHED, $catalog->list( '', true )['remote'] );
		self::assertCount( 1, $this->requests, 'The second view uses the cache.' );
		self::assertSame( array( Catalog::CACHE_KEY => 12 * HOUR_IN_SECONDS ), $ttl );
	}

	public function test_expired_cache_queries_again(): void {
		$this->remote( array( $this->wporg( 'dextora-ua-one', '1.0.0' ) ) );
		$catalog = $this->catalog();

		$catalog->list( '', true );
		$this->transients = array();
		$catalog->list( '', true );

		self::assertCount( 2, $this->requests );
	}

	public function test_no_request_without_the_remote_flag(): void {
		$catalog = $this->catalog();

		$catalog->list();
		$catalog->list( 'all' );
		$catalog->find( 'dextora-ua-one' );

		self::assertSame( array(), $this->requests, 'No wordpress.org request on other screens (SR-CORE-19).' );
	}

	public function test_failure_falls_back_to_static_list_with_log_line(): void {
		$this->remote_body = null;
		$this->set_country( 'ua' );

		$view = $this->catalog()->list( '', true );

		self::assertSame( Catalog::REMOTE_FAILED, $view['remote'] );
		self::assertSame( array( 'dextora-ua-one', 'dextora-all-one' ), self::slugs( $view['modules'] ) );
		self::assertSame( Catalog::STATUS_NOT_INSTALLED, $view['modules'][0]['status'], 'Failure does not mark modules as planned.' );
		self::assertCount( 1, $this->rows_with( 'core.catalog.remote_failed' ) );
		self::assertArrayNotHasKey( Catalog::CACHE_KEY, $this->transients, 'A failure is not cached.' );
	}

	/**
	 * @dataProvider bad_answers
	 *
	 * @param int    $status HTTP status.
	 * @param string $body   Body.
	 */
	public function test_bad_answers_fall_back( int $status, string $body ): void {
		$this->remote_status = $status;
		$this->remote_body   = $body;

		self::assertSame( Catalog::REMOTE_FAILED, $this->catalog()->list( '', true )['remote'] );
		self::assertCount( 1, $this->rows_with( 'core.catalog.remote_failed' ) );
	}

	/**
	 * @return array<string, array{int, string}>
	 */
	public function bad_answers(): array {
		return array(
			'status 500'     => array( 500, '{"plugins":[]}' ),
			'not json'       => array( 200, '<html>' ),
			'no plugins key' => array( 200, '{"info":{}}' ),
			'plugins string' => array( 200, '{"plugins":"x"}' ),
			'empty body'     => array( 200, '' ),
		);
	}

	public function test_tampered_cache_is_checked_again(): void {
		$this->transients[ Catalog::CACHE_KEY ] = array(
			'plugins' => array(
				array(
					'slug'    => 'evil-plugin',
					'name'    => 'Evil',
					'version' => '1.0',
				),
				$this->wporg( 'dextora-ua-one', '2.0.0' ),
			),
		);

		$view = $this->catalog()->list( 'all' );

		self::assertSame( Catalog::REMOTE_CACHED, $view['remote'] );
		self::assertNotContains( 'evil-plugin', self::slugs( $view['modules'] ) );
		self::assertSame( array(), $this->requests );
	}

	public function test_request_carries_no_site_data(): void {
		$this->remote( array() );

		$this->catalog()->list( '', true );

		self::assertCount( 1, $this->requests );
		list( $url, $args ) = $this->requests[0];

		self::assertSame( 'https', parse_url( $url, PHP_URL_SCHEME ) );
		self::assertSame( 'api.wordpress.org', parse_url( $url, PHP_URL_HOST ) );
		self::assertSame( 'DEXTORA-Catalog/1.0', $args['user-agent'] );
		self::assertSame( 0, $args['redirection'] );
		self::assertTrue( $args['sslverify'] );
		self::assertSame( 1048576, $args['limit_response_size'] );
		self::assertArrayNotHasKey( 'body', $args );
		self::assertArrayNotHasKey( 'cookies', $args );

		$sent = $url . (string) json_encode( $args );
		self::assertStringNotContainsString( 'shop.example.org', $sent );
		self::assertStringContainsString( 'author%5D=dextora', $url );
	}

	public function test_find_returns_decorated_entry_or_null(): void {
		$catalog = $this->catalog();

		self::assertSame( 'dextora-ua-one', $catalog->find( 'dextora-ua-one' )['slug'] ?? null );
		self::assertNull( $catalog->find( 'hello-dolly' ) );
		self::assertNull( $catalog->find( '../x' ) );
		self::assertNull( $catalog->find( 'dextora-unknown' ) );
	}

	public function test_bundled_catalog_file_is_valid(): void {
		$catalog = $this->catalog( dirname( __DIR__, 3 ) . '/catalog/modules.json' );

		self::assertCount( 10, $catalog->entries() );
		self::assertSame( array(), $this->rows, 'No entry of the bundled file is skipped.' );
	}

	/**
	 * Modules by slug.
	 *
	 * @param array<int, array<string, mixed>> $modules Modules.
	 * @return array<string, array<string, mixed>>
	 */
	private function by_slug( array $modules ): array {
		$out = array();
		foreach ( $modules as $module ) {
			$out[ (string) $module['slug'] ] = $module;
		}
		return $out;
	}

	/**
	 * Fake wordpress.org entry.
	 *
	 * @param string               $slug    Slug.
	 * @param string               $version Version.
	 * @param array<string, mixed> $tags    Tags.
	 * @return array<string, mixed>
	 */
	private function wporg( string $slug, string $version, array $tags = array() ): array {
		return array(
			'slug'              => $slug,
			'name'              => 'Plugin ' . $slug,
			'version'           => $version,
			'short_description' => 'Short text.',
			'tags'              => $tags,
			'homepage'          => 'https://dextora.agency/',
			'requires'          => '6.5',
			'requires_php'      => '7.4',
		);
	}

	/**
	 * Valid manifest for a fixture module.
	 *
	 * @param string $id       Module id.
	 * @param string $core_api Core API.
	 * @return array<string, mixed>
	 */
	private function manifest( string $id, string $core_api = '1.0' ): array {
		return array(
			'id'          => $id,
			'markets'     => array( 'ua' ),
			'plugin_file' => 'dextora-' . $id . '/dextora-' . $id . '.php',
			'name'        => 'Module ' . $id,
			'version'     => '1.0.0',
			'core_api'    => $core_api,
			'service_url' => 'https://dextora.agency/',
			'capability'  => 'manage_options',
			'boot'        => static function (): void {},
		);
	}
}
