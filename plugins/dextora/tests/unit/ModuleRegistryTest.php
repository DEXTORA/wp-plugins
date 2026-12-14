<?php
/**
 * Tests of the module registry (SR-CORE-12, SR-CORE-13, SR-CORE-14, SR-CORE-15, T-CORE-12..16).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit;

use Brain\Monkey\Actions;
use Dextora\Core\Log\Logger;
use Dextora\Core\Log\Redactor;
use Dextora\Core\Log\Repository;
use Dextora\Core\Log\Schema;
use Dextora\Core\ModuleRegistry;
use Dextora\Core\Tests\Unit\Support\TestCase;
use Mockery;

/**
 * @covers \Dextora\Core\ModuleRegistry
 * @covers \Dextora\Core\Modules\ManifestValidator
 * @covers \Dextora\Core\Modules\Compatibility
 */
final class ModuleRegistryTest extends TestCase {

	/**
	 * Log rows written by the registry.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $rows = array();

	/**
	 * Installed versions for "requires".
	 *
	 * @var array<string, string>
	 */
	private array $versions = array( 'woocommerce' => '10.0.0' );

	protected function setUp(): void {
		parent::setUp();
		$this->rows = array();
	}

	private function registry( string $core_api = '1.0' ): ModuleRegistry {
		$db = self::mock_wpdb();
		$db->shouldReceive( 'insert' )->andReturnUsing(
			function ( $table, $row ) {
				$this->rows[] = $row;
				return 1;
			}
		);
		$log = new Logger( 'core', new Repository( self::as_wpdb( $db ), new Schema( self::as_wpdb( $db ) ) ), new Redactor(), static fn (): bool => false );

		return new ModuleRegistry(
			$core_api,
			'1.0.0',
			$log,
			function ( string $slug ): ?string {
				return $this->versions[ $slug ] ?? null;
			}
		);
	}

	/**
	 * A valid manifest with only the required fields.
	 *
	 * @param string               $id   Module id.
	 * @param array<string, mixed> $more Extra fields.
	 * @return array<string, mixed>
	 */
	private function manifest( string $id = 'ua-b2b', array $more = array() ): array {
		return $more + array(
			'id'          => $id,
			'markets'     => array( 'ua' ),
			'plugin_file' => 'dextora-' . $id . '/dextora-' . $id . '.php',
			'name'        => 'Test module',
			'version'     => '1.0.0',
			'core_api'    => '1.0',
			'service_url' => 'https://dextora.agency/',
			'boot'        => static function (): void {},
		);
	}

	/**
	 * Codes of the written log rows.
	 *
	 * @return array<int, string>
	 */
	private function codes(): array {
		return array_column( $this->rows, 'code' );
	}

	public function test_accepts_valid_manifest_with_defaults(): void {
		$registry = $this->registry();

		Actions\expectDone( 'dextora_module_registered' )->once();

		self::assertTrue( $registry->register( $this->manifest() ) );
		$manifest = $registry->get( 'ua-b2b' );
		self::assertIsArray( $manifest );
		self::assertSame( 'manage_options', $manifest['capability'] );
		self::assertSame( array( 'ua-b2b' ), array_keys( $registry->all() ) );
		self::assertSame( array(), $registry->rejected() );
		self::assertSame( ModuleRegistry::STATUS_REGISTERED, $registry->status( 'ua-b2b' ) );
		self::assertSame( 'ua-b2b', $registry->id_for_plugin_file( 'dextora-ua-b2b/dextora-ua-b2b.php' ) );
		self::assertNull( $registry->id_for_plugin_file( 'x/x.php' ) );
	}

	public function test_shop_module_defaults_to_manage_woocommerce(): void {
		$registry = $this->registry();
		$registry->register( $this->manifest( 'ua-b2b', array( 'requires' => array( 'woocommerce' => '9.9' ) ) ) );

		self::assertSame( 'manage_woocommerce', $registry->get( 'ua-b2b' )['capability'] ?? '' );
	}

	/**
	 * @dataProvider required_fields
	 */
	public function test_rejects_manifest_without_required_field( string $field ): void {
		$registry = $this->registry();
		$manifest = $this->manifest();
		unset( $manifest[ $field ] );

		self::assertFalse( $registry->register( $manifest ) );
		self::assertSame( array(), $registry->all() );
		$expected = 'id' === $field ? array( '' => 'invalid_id' ) : array( 'ua-b2b' => 'missing_field:' . $field );
		self::assertSame( $expected, $registry->rejected() );
		self::assertContains( 'core.module.rejected', $this->codes() );
	}

	/**
	 * @return array<string, array{string}>
	 */
	public function required_fields(): array {
		$cases = array();
		foreach ( ModuleRegistry::REQUIRED_FIELDS as $field ) {
			$cases[ $field ] = array( $field );
		}
		return $cases;
	}

	/**
	 * @dataProvider invalid_ids
	 *
	 * @param mixed $id Invalid id value.
	 */
	public function test_rejects_invalid_or_reserved_id( $id ): void {
		$registry       = $this->registry();
		$manifest       = $this->manifest();
		$manifest['id'] = $id;

		self::assertFalse( $registry->register( $manifest ) );
		self::assertSame( array(), $registry->all() );
	}

	/**
	 * @return array<string, array{mixed}>
	 */
	public function invalid_ids(): array {
		return array(
			'too short'   => array( 'a' ),
			'too long'    => array( str_repeat( 'a', 33 ) ),
			'upper case'  => array( 'UA-B2B' ),
			'underscore'  => array( 'ua_b2b' ),
			'path'        => array( '../core' ),
			'trailing LF' => array( "ua-b2b\n" ),
			'not string'  => array( 42 ),
			'reserved'    => array( 'core' ),
			'reserved 2'  => array( 'dextora' ),
		);
	}

	/**
	 * @dataProvider wrong_types
	 *
	 * @param mixed $value Wrong value.
	 */
	public function test_rejects_wrong_types( string $field, $value ): void {
		$registry = $this->registry();

		self::assertFalse( $registry->register( $this->manifest( 'ua-b2b', array( $field => $value ) ) ) );
		self::assertSame( 'invalid_field:' . $field, $registry->rejected()['ua-b2b'] ?? '' );
	}

	/**
	 * @return array<string, array{string, mixed}>
	 */
	public function wrong_types(): array {
		return array(
			'markets string'     => array( 'markets', 'ua' ),
			'markets empty'      => array( 'markets', array() ),
			'markets upper'      => array( 'markets', array( 'UA' ) ),
			'markets star mixed' => array( 'markets', array( '*', 'ua' ) ),
			'plugin file folder' => array( 'plugin_file', 'dextora-wayforpay/dextora-ua-b2b.php' ),
			'plugin file path'   => array( 'plugin_file', 'dextora-ua-b2b/../../x.php' ),
			'name empty'         => array( 'name', '' ),
			'name array'         => array( 'name', array( 'x' ) ),
			'version'            => array( 'version', '1.0' ),
			'core api'           => array( 'core_api', '1' ),
			'service url http'   => array( 'service_url', 'http://dextora.agency/' ),
			'service url js'     => array( 'service_url', 'javascript:alert(1)' ),
			'boot'               => array( 'boot', 'not_a_function_xyz' ),
			'requires'           => array( 'requires', array( 'woocommerce' => 'latest' ) ),
			'capability'         => array( 'capability', 'manage options' ),
			'settings'           => array( 'settings', 'no_such_fn' ),
			'secrets'            => array( 'secrets', array( 'Bad Key' ) ),
			'error codes'        => array( 'error_codes', array( 'Bad Code' ) ),
			'languages'          => array( 'languages', array( 'ukrainian' ) ),
			'upgrade'            => array( 'upgrade', 42 ),
		);
	}

	public function test_rejects_unknown_field(): void {
		$registry = $this->registry();

		self::assertFalse( $registry->register( $this->manifest( 'ua-b2b', array( 'evil' => 1 ) ) ) );
		self::assertSame( 'unknown_field:evil', $registry->rejected()['ua-b2b'] ?? '' );
	}

	public function test_rejects_duplicate_id_and_keeps_first(): void {
		$registry = $this->registry();
		$first    = $this->manifest( 'ua-b2b', array( 'name' => 'Original' ) );

		self::assertTrue( $registry->register( $first ) );
		self::assertFalse( $registry->register( $this->manifest( 'ua-b2b', array( 'name' => 'Impostor' ) ) ) );
		self::assertSame( array( 'ua-b2b' => 'duplicate_id' ), $registry->rejected() );
		self::assertSame( 'Original', $registry->name( 'ua-b2b' ) );
		self::assertCount( 1, $registry->all() );
	}

	public function test_drops_unsafe_docs_url_and_icon(): void {
		$registry = $this->registry();

		self::assertTrue(
			$registry->register(
				$this->manifest(
					'ua-b2b',
					array(
						'docs_url' => 'javascript:alert(1)',
						'icon'     => '../../../../wp-config.php',
					)
				)
			)
		);
		$manifest = $registry->get( 'ua-b2b' );
		self::assertIsArray( $manifest );
		self::assertArrayNotHasKey( 'docs_url', $manifest );
		self::assertArrayNotHasKey( 'icon', $manifest );
		self::assertSame( array( 'core.module.field_dropped', 'core.module.field_dropped' ), $this->codes() );
	}

	public function test_keeps_https_docs_url(): void {
		$registry = $this->registry();
		$registry->register( $this->manifest( 'ua-b2b', array( 'docs_url' => 'https://dextora.agency/docs/' ) ) );

		self::assertSame( 'https://dextora.agency/docs/', $registry->get( 'ua-b2b' )['docs_url'] ?? null );
	}

	public function test_lazy_name_callable(): void {
		$registry = $this->registry();
		$registry->register(
			$this->manifest(
				'ua-b2b',
				array(
					'name' => static function (): string {
						return '<b>B2B Invoices</b> for WooCommerce';
					},
				)
			)
		);

		self::assertSame( 'B2B Invoices for WooCommerce', $registry->name( 'ua-b2b' ) );
		self::assertSame( 'nope', $registry->name( 'nope' ) );
	}

	/**
	 * @dataProvider api_cases
	 */
	public function test_core_api_compatibility( string $core, string $module, string $status ): void {
		$registry = $this->registry( $core );
		$booted   = false;
		$registry->register(
			$this->manifest(
				'ua-b2b',
				array(
					'core_api' => $module,
					'boot'     => static function () use ( &$booted ): void {
						$booted = true;
					},
				)
			)
		);

		$registry->boot_all();

		self::assertSame( $status, $registry->status( 'ua-b2b' ) );
		self::assertSame( ModuleRegistry::STATUS_ACTIVE === $status, $booted );
	}

	/**
	 * @return array<string, array{string, string, string}>
	 */
	public function api_cases(): array {
		return array(
			'same'         => array( '1.2', '1.2', ModuleRegistry::STATUS_ACTIVE ),
			'older module' => array( '1.3', '1.0', ModuleRegistry::STATUS_ACTIVE ),
			'newer module' => array( '1.0', '1.2', ModuleRegistry::STATUS_NEEDS_CORE_UPDATE ),
			'other major'  => array( '1.9', '2.0', ModuleRegistry::STATUS_INCOMPATIBLE_API ),
			'older major'  => array( '2.0', '1.9', ModuleRegistry::STATUS_INCOMPATIBLE_API ),
		);
	}

	public function test_requires_missing_blocks_boot(): void {
		$registry = $this->registry();
		$registry->register( $this->manifest( 'ua-b2b', array( 'requires' => array( 'woocommerce' => '11.0' ) ) ) );
		$registry->register( $this->manifest( 'wayforpay', array( 'requires' => array( 'some-plugin' => '1.0' ) ) ) );
		$registry->register( $this->manifest( 'ua-delivery', array( 'requires' => array( 'woocommerce' => '9.9' ) ) ) );

		$registry->boot_all();

		self::assertSame( ModuleRegistry::STATUS_REQUIRES_MISSING, $registry->status( 'ua-b2b' ) );
		self::assertSame( array( 'woocommerce' ), $registry->detail( 'ua-b2b' ) );
		self::assertSame( ModuleRegistry::STATUS_REQUIRES_MISSING, $registry->status( 'wayforpay' ) );
		self::assertSame( ModuleRegistry::STATUS_ACTIVE, $registry->status( 'ua-delivery' ) );
	}

	public function test_boot_exception_does_not_stop_other_modules(): void {
		$registry = $this->registry();
		$other    = false;
		$registry->register(
			$this->manifest(
				'ua-b2b',
				array(
					'boot' => static function (): void {
						throw new \RuntimeException( 'Fatal in /var/www/secret/path.php' );
					},
				)
			)
		);
		$registry->register(
			$this->manifest(
				'wayforpay',
				array(
					'boot' => static function () use ( &$other ): void {
						$other = true;
					},
				)
			)
		);

		Actions\expectDone( 'dextora_module_boot_failed' )->once()->with( 'ua-b2b', 'exception' );
		Actions\expectDone( 'dextora_module_booted' )->once()->with( 'wayforpay' );

		$registry->boot_all();

		self::assertSame( ModuleRegistry::STATUS_ERROR, $registry->status( 'ua-b2b' ) );
		self::assertTrue( $other );
		self::assertContains( 'core.module.boot_failed', $this->codes() );
	}

	public function test_upgrade_runs_on_version_change_and_stores_version(): void {
		$this->options[ ModuleRegistry::OPTION ] = array(
			'ua-b2b' => array(
				'enabled' => true,
				'version' => '0.9.0',
			),
		);
		$calls                                   = array();
		$registry                                = $this->registry();
		$registry->register(
			$this->manifest(
				'ua-b2b',
				array(
					'upgrade' => static function ( string $from, string $to ) use ( &$calls ): void {
						$calls[] = $from . '>' . $to;
					},
				)
			)
		);

		Actions\expectDone( 'dextora_module_upgraded' )->once()->with( 'ua-b2b', '0.9.0', '1.0.0' );

		$registry->boot_all();

		self::assertSame( array( '0.9.0>1.0.0' ), $calls );
		self::assertSame( '1.0.0', $this->options[ ModuleRegistry::OPTION ]['ua-b2b']['version'] );
		// The registry option is the only autoloaded core option (ARCHITECTURE.md §9).
		self::assertTrue( $this->autoload[ ModuleRegistry::OPTION ] );
	}

	public function test_no_write_when_version_is_unchanged(): void {
		$this->options[ ModuleRegistry::OPTION ] = array(
			'ua-b2b' => array(
				'enabled' => true,
				'version' => '1.0.0',
			),
		);
		$registry                                = $this->registry();
		$registry->register( $this->manifest() );
		$registry->boot_all();

		self::assertSame( array(), $this->autoload );
		self::assertSame( ModuleRegistry::STATUS_ACTIVE, $registry->status( 'ua-b2b' ) );
	}

	public function test_disabled_module_does_not_boot_and_toggle_is_logged(): void {
		$registry = $this->registry();
		$registry->register( $this->manifest() );

		Actions\expectDone( 'dextora_module_enabled_changed' )->once()->with( 'ua-b2b', false );

		self::assertTrue( $registry->set_enabled( 'ua-b2b', false ) );
		self::assertTrue( $registry->set_enabled( 'ua-b2b', false ) );
		self::assertFalse( $registry->set_enabled( 'unknown', true ) );
		$registry->boot_all();

		self::assertSame( ModuleRegistry::STATUS_DISABLED, $registry->status( 'ua-b2b' ) );
		self::assertSame( array( 'core.module.disabled' ), $this->codes() );
		self::assertSame( 1, json_decode( (string) $this->rows[0]['context'], true )['user_id'] );
	}

	public function test_owner_carries_capability_and_secret_keys(): void {
		$registry = $this->registry();
		$registry->register(
			$this->manifest(
				'ua-b2b',
				array(
					'capability' => 'manage_woocommerce',
					'secrets'    => array( 'api_token' ),
				)
			)
		);

		$owner = $registry->owner( 'ua-b2b' );
		self::assertNotNull( $owner );
		self::assertSame( 'manage_woocommerce', $owner->capability() );
		self::assertSame( array( 'api_token' ), $owner->secret_keys() );
		self::assertNull( $registry->owner( 'nope' ) );
		self::assertNull( $registry->status( 'nope' ) );
	}

	public function test_state_ignores_garbage(): void {
		$this->options[ ModuleRegistry::OPTION ] = array(
			'ok'  => array(
				'enabled' => false,
				'version' => 5,
			),
			7     => array(),
			'bad' => 'x',
		);

		self::assertSame(
			array(
				'ok' => array(
					'enabled' => false,
					'version' => '',
				),
			),
			$this->registry()->state()
		);
	}
}
