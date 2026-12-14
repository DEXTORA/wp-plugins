<?php
/**
 * Tests of the settings save flow (SR-CORE-05, SR-CORE-06, SR-CORE-07, SR-CORE-45, T-CORE-05, T-CORE-06, T-CORE-53).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Settings;

use Brain\Monkey\Actions;
use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use Dextora\Core\Log\Logger;
use Dextora\Core\Log\Redactor;
use Dextora\Core\Log\Repository;
use Dextora\Core\Log\Schema as LogSchema;
use Dextora\Core\Security\Crypto;
use Dextora\Core\Security\SecretStore;
use Dextora\Core\Settings\FieldSanitizer;
use Dextora\Core\Settings\Owner;
use Dextora\Core\Settings\SettingsService;
use Dextora\Core\Tests\Unit\Support\TestCase;
use Mockery;

/**
 * @covers \Dextora\Core\Settings\SettingsService
 * @covers \Dextora\Core\Settings\Settings
 * @covers \Dextora\Core\Settings\Owner
 */
final class SettingsServiceTest extends TestCase {

	/**
	 * Log rows.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $rows = array();

	/**
	 * Sent e-mails.
	 *
	 * @var array<int, array{to: string, subject: string, body: string}>
	 */
	private array $mails = array();

	protected function setUp(): void {
		parent::setUp();
		$this->rows                   = array();
		$this->mails                  = array();
		$this->caps                   = array( 'manage_options', 'manage_woocommerce' );
		$this->options['admin_email'] = 'owner@example.com';
		Functions\when( 'admin_url' )->alias( static fn ( $path = '' ) => 'https://shop.test/wp-admin/' . $path );
		Functions\when( 'wp_mail' )->alias(
			function ( $to, $subject, $body ) {
				$this->mails[] = array(
					'to'      => $to,
					'subject' => $subject,
					'body'    => $body,
				);
				return true;
			}
		);
	}

	private function service(): SettingsService {
		$db = self::mock_wpdb();
		$db->shouldReceive( 'insert' )->andReturnUsing(
			function ( $table, $row ) {
				$this->rows[] = $row;
				return 1;
			}
		);
		$log = new Logger( 'core', new Repository( self::as_wpdb( $db ), new LogSchema( self::as_wpdb( $db ) ) ), new Redactor(), static fn (): bool => false );

		return new SettingsService(
			new FieldSanitizer(),
			static fn ( string $id ): SecretStore => new SecretStore( $id, new Crypto( 'test-key' ) ),
			$log
		);
	}

	private function owner(): Owner {
		return new Owner( 'ua-b2b', 'B2B', 'manage_woocommerce', static fn (): array => SchemaTest::raw(), array( 'api_token' ) );
	}

	/**
	 * Log row by code.
	 *
	 * @return array<string, mixed>|null
	 */
	private function row( string $code ): ?array {
		foreach ( $this->rows as $row ) {
			if ( $code === $row['code'] ) {
				return $row;
			}
		}
		return null;
	}

	public function test_read_never_contains_secret_values(): void {
		( new SecretStore( 'ua-b2b', new Crypto( 'test-key' ) ) )->set( 'secret_key', 'fake_secret_VALUE_9876' );

		$payload = $this->service()->read( $this->owner() );

		self::assertIsArray( $payload );
		$json = (string) wp_json_encode( $payload );
		self::assertStringNotContainsString( 'fake_secret_VALUE', $json );
		self::assertSame( '9876', $payload['secrets']['secret_key']['last4'] );
		self::assertArrayNotHasKey( 'secret_key', $payload['values'] );
		self::assertArrayNotHasKey( 'api_token', $payload['values'] );
		self::assertSame( 'secret', $payload['sections'][0]['fields'][1]['type'] );
		self::assertFalse( $payload['sections'][1]['locked'] );
	}

	public function test_save_valid_values_logs_change_and_fires_hook(): void {
		Actions\expectDone( 'dextora_settings_saved' )->once();

		$result = $this->service()->save( $this->owner(), array( 'merchant' => 'shop_1' ) );

		self::assertIsArray( $result );
		self::assertSame( 'shop_1', $this->options['dextora_ua_b2b_settings']['merchant'] );
		self::assertFalse( $this->autoload['dextora_ua_b2b_settings'] );
		$row = $this->row( 'core.settings.changed' );
		self::assertNotNull( $row );
		self::assertStringContainsString( '"fields":["merchant"]', (string) $row['context'] );
		self::assertSame( array(), $this->mails );
	}

	public function test_unknown_key_returns_400_and_saves_nothing(): void {
		$result = $this->service()->save(
			$this->owner(),
			array(
				'merchant' => 'shop_1',
				'is_admin' => true,
			)
		);

		self::assertInstanceOf( \WP_Error::class, $result );
		self::assertSame( 'dextora_invalid_settings', $result->get_error_code() );
		self::assertSame( 400, $result->get_error_data()['status'] );
		self::assertSame( array( 'is_admin' => 'unknown_field' ), $result->get_error_data()['fields'] );
		self::assertArrayNotHasKey( 'dextora_ua_b2b_settings', $this->options );
	}

	public function test_one_invalid_field_fails_the_whole_save(): void {
		$result = $this->service()->save(
			$this->owner(),
			array(
				'merchant'      => 'shop_1',
				'supplier_iban' => 'UA213223130000026007233566002',
			)
		);

		self::assertInstanceOf( \WP_Error::class, $result );
		self::assertSame( array( 'supplier_iban' => 'iban' ), $result->get_error_data()['fields'] );
		self::assertArrayNotHasKey( 'dextora_ua_b2b_settings', $this->options );
	}

	public function test_shop_manager_cannot_change_admin_section_and_nothing_is_saved(): void {
		$this->caps = array( 'manage_woocommerce' );

		$result = $this->service()->save(
			$this->owner(),
			array(
				'merchant'      => 'shop_1',
				'supplier_iban' => 'UA213223130000026007233566001',
			)
		);

		self::assertInstanceOf( \WP_Error::class, $result );
		self::assertSame( 'dextora_section_forbidden', $result->get_error_code() );
		self::assertSame( 403, $result->get_error_data()['status'] );
		self::assertArrayNotHasKey( 'dextora_ua_b2b_settings', $this->options );
		self::assertNotNull( $this->row( 'core.settings.denied' ) );
	}

	public function test_shop_manager_can_save_own_section_with_unchanged_locked_values(): void {
		$this->options['dextora_ua_b2b_settings'] = array(
			'merchant'      => 'old',
			'supplier_iban' => 'UA213223130000026007233566001',
			'mode'          => 'a',
		);
		$this->caps                               = array( 'manage_woocommerce' );

		$result = $this->service()->save(
			$this->owner(),
			array(
				'merchant'      => 'new',
				'supplier_iban' => 'UA213223130000026007233566001',
			)
		);

		self::assertIsArray( $result );
		self::assertTrue( $result['sections'][1]['locked'] );
		self::assertSame( 'new', $this->options['dextora_ua_b2b_settings']['merchant'] );
	}

	public function test_audited_section_writes_log_line_and_mail_with_last4_only(): void {
		$this->options['dextora_ua_b2b_settings'] = array(
			'merchant'      => 'shop',
			'supplier_iban' => 'UA213223130000026007233566001',
			'mode'          => 'a',
		);

		$result = $this->service()->save( $this->owner(), array( 'supplier_iban' => 'DE89370400440532013000' ) );

		self::assertInstanceOf( \WP_Error::class, $result, 'Country UA is required by the schema.' );

		$result = $this->service()->save( $this->owner(), array( 'supplier_iban' => 'UA903052992990004149123456789' ) );
		self::assertIsArray( $result );

		$row = $this->row( 'core.settings.audit' );
		self::assertNotNull( $row );
		self::assertSame( 'warning', $row['level'] );
		self::assertStringContainsString( '"section":"supplier"', (string) $row['context'] );
		self::assertStringContainsString( '"old":"6001","new":"6789"', (string) $row['context'] );
		self::assertStringNotContainsString( '3052992990004149', (string) $row['context'] );

		self::assertCount( 1, $this->mails );
		$mail = $this->mails[0];
		self::assertSame( 'owner@example.com', $mail['to'] );
		self::assertSame( 'DEXTORA: B2B — Supplier changed', $mail['subject'] );
		self::assertStringContainsString( 'supplier_iban: …6001 → …6789', $mail['body'] );
		self::assertStringContainsString( 'User id: 1', $mail['body'] );
		self::assertStringContainsString( 'https://shop.test/wp-admin/admin.php?page=dextora#/modules/ua-b2b', $mail['body'] );
		self::assertStringNotContainsString( 'UA903052992990004149123456789', $mail['body'] );
	}

	public function test_unchanged_audited_section_sends_no_mail(): void {
		$this->options['dextora_ua_b2b_settings'] = array(
			'merchant'      => 'shop',
			'supplier_iban' => 'UA213223130000026007233566001',
			'mode'          => 'a',
		);

		$this->service()->save( $this->owner(), array( 'merchant' => 'shop2' ) );

		self::assertSame( array(), $this->mails );
		self::assertNull( $this->row( 'core.settings.audit' ) );
	}

	public function test_secret_empty_submit_keeps_value_and_new_value_is_encrypted(): void {
		$service = $this->service();
		$owner   = $this->owner();

		$service->save(
			$owner,
			array(
				'merchant'   => 'shop',
				'secret_key' => 'fake_secret_FIRST_1111',
			)
		);
		$service->save( $owner, array( 'secret_key' => '' ) );

		$store = new SecretStore( 'ua-b2b', new Crypto( 'test-key' ) );
		self::assertSame( 'fake_secret_FIRST_1111', $store->get( 'secret_key' ) );
		self::assertStringNotContainsString( 'fake_secret', (string) wp_json_encode( $this->options ) );
		self::assertArrayNotHasKey( 'secret_key', $this->options['dextora_ua_b2b_settings'] );

		$row = $this->row( 'core.secret.changed' );
		self::assertNotNull( $row );
		self::assertStringNotContainsString( '1111', (string) $row['context'] );
	}

	public function test_required_field_missing(): void {
		$result = $this->service()->save( $this->owner(), array( 'mode' => 'b' ) );

		self::assertInstanceOf( \WP_Error::class, $result );
		self::assertSame( array( 'merchant' => 'required' ), $result->get_error_data()['fields'] );
	}

	public function test_module_validate_callable_and_filter_keeps_only_known_keys(): void {
		$raw = SchemaTest::raw();
		$raw['sections'][0]['fields'][0]['validate'] = static fn ( $value ) => 'bad' === $value ? new \WP_Error( 'x', 'y', array( 'reason' => 'custom' ) ) : true;
		$owner                                       = new Owner( 'ua-b2b', 'B2B', 'manage_woocommerce', static fn (): array => $raw );

		$result = $this->service()->save( $owner, array( 'merchant' => 'bad' ) );
		self::assertInstanceOf( \WP_Error::class, $result );
		self::assertSame( array( 'merchant' => 'custom' ), $result->get_error_data()['fields'] );

		Filters\expectApplied( 'dextora_ua_b2b_settings_before_save' )->once()->andReturnUsing(
			static function ( array $values ): array {
				$values['injected'] = 'x';
				$values['merchant'] = 'filtered';
				return $values;
			}
		);
		$this->service()->save( $owner, array( 'merchant' => 'good' ) );

		self::assertSame( 'filtered', $this->options['dextora_ua_b2b_settings']['merchant'] );
		self::assertArrayNotHasKey( 'injected', $this->options['dextora_ua_b2b_settings'] );
	}

	public function test_broken_schema_returns_error(): void {
		$owner  = new Owner( 'ua-b2b', 'B2B', 'manage_woocommerce', static fn (): array => array( 'sections' => 'x' ) );
		$result = $this->service()->read( $owner );

		self::assertInstanceOf( \WP_Error::class, $result );
		self::assertSame( 'schema.sections', $owner->schema_error() );
	}

	public function test_remove_secret(): void {
		$store = new SecretStore( 'ua-b2b', new Crypto( 'test-key' ) );
		$store->set( 'secret_key', 'value-12345678' );

		$result = $this->service()->remove_secret( $this->owner(), 'secret_key' );
		self::assertIsArray( $result );
		self::assertNull( $store->get( 'secret_key' ) );

		$bad = $this->service()->remove_secret( $this->owner(), 'merchant' );
		self::assertInstanceOf( \WP_Error::class, $bad );
	}
}
