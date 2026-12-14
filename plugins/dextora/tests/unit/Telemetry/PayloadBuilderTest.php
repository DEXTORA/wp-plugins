<?php
/**
 * Tests of the telemetry payload (TELEMETRY.md §3, §6; SR-CORE-27, SR-CORE-28).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Telemetry;

use Brain\Monkey\Functions;
use Dextora\Core\Log\Repository;
use Dextora\Core\Log\Schema;
use Dextora\Core\Telemetry\PayloadBuilder;
use Dextora\Core\Telemetry\Telemetry;
use Dextora\Core\Tests\Unit\Support\JsonSchema;
use Dextora\Core\Tests\Unit\Support\TestCase;

/**
 * @covers \Dextora\Core\Telemetry\PayloadBuilder
 */
final class PayloadBuilderTest extends TestCase {

	use TelemetryFixtures;

	private const SITE_ID = '3f0c9a1e-1b2c-4d3e-8f4a-5b6c7d8e9f00';

	protected function setUp(): void {
		parent::setUp();
		$this->stub_site();
	}

	private function json(): string {
		$builder = new PayloadBuilder( $this->registry, new Repository( $this->wpdb(), new Schema( $this->wpdb() ) ), '1.0.0' );
		$json    = PayloadBuilder::encode( $builder->build( self::SITE_ID ) );
		self::assertIsString( $json );

		return $json;
	}

	public function test_payload_passes_schema_with_modules_and_errors(): void {
		$this->register_module();
		$this->db->shouldReceive( 'get_var' )->andReturn( '3' );

		$json    = $this->json();
		$decoded = json_decode( $json, false );

		self::assertSame( array(), JsonSchema::errors( $decoded, JsonSchema::telemetry() ) );
		self::assertSame( 'dextora.telemetry.v1', $decoded->schema );
		self::assertSame( 'uk', $decoded->locale );
		self::assertSame( PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION, $decoded->php_version );
		self::assertSame( 'ua-b2b', $decoded->modules[0]->id );
		self::assertTrue( $decoded->modules[0]->enabled );
		self::assertSame(
			array(
				'b2b.invoice.failed' => 3,
				'b2b.qr.too_long'    => 3,
			),
			get_object_vars( $decoded->errors )
		);
	}

	public function test_empty_error_map_is_a_json_object(): void {
		$decoded = json_decode( $this->json(), false );

		self::assertSame( array(), JsonSchema::errors( $decoded, JsonSchema::telemetry() ) );
		self::assertIsObject( $decoded->errors );
		self::assertSame( array(), $decoded->modules );
	}

	public function test_schema_rejects_an_extra_field_at_any_level(): void {
		$this->register_module();
		$schema = JsonSchema::telemetry();

		$top         = json_decode( $this->json(), false );
		$top->domain = 'secret-shop-domain.test';
		self::assertContains( '$.domain: additionalProperties', JsonSchema::errors( $top, $schema ) );

		$nested                   = json_decode( $this->json(), false );
		$nested->modules[0]->path = '/var/www';
		self::assertContains( '$.modules.0.path: additionalProperties', str_replace( '[0]', '.0', JsonSchema::errors( $nested, $schema ) ) );
	}

	public function test_schema_rejects_bad_error_keys_and_non_integer_counts(): void {
		$schema = JsonSchema::telemetry();

		$bad_key         = json_decode( $this->json(), false );
		$bad_key->errors = (object) array( 'Bad Code!' => 1 );
		self::assertNotSame( array(), JsonSchema::errors( $bad_key, $schema ) );

		$bad_value         = json_decode( $this->json(), false );
		$bad_value->errors = (object) array( 'b2b.x' => 'many' );
		self::assertNotSame( array(), JsonSchema::errors( $bad_value, $schema ) );
	}

	public function test_schema_requires_every_field(): void {
		$decoded = json_decode( $this->json(), false );
		unset( $decoded->site_id );

		self::assertContains( '$.site_id: required', JsonSchema::errors( $decoded, JsonSchema::telemetry() ) );
	}

	public function test_payload_has_no_domain_email_or_secret(): void {
		$this->register_module();
		$this->db->shouldReceive( 'get_var' )->andReturn( '2' );

		$json = $this->json();

		foreach ( array( 'secret-shop-domain', 'owner@', 'SECRETNONCE', 'SECRETCIPHER', 'http', '@' ) as $needle ) {
			self::assertStringNotContainsString( $needle, $json );
		}
	}

	public function test_error_map_keeps_only_valid_codes_with_counts(): void {
		$this->register_module();
		$this->db->shouldReceive( 'get_var' )->andReturn( '0' );

		$decoded = json_decode( $this->json(), false );

		self::assertSame( array(), get_object_vars( $decoded->errors ), 'Zero counts are left out.' );
	}

	public function test_language_takes_the_language_part(): void {
		self::assertSame( 'uk', PayloadBuilder::language( 'uk' ) );
		self::assertSame( 'en', PayloadBuilder::language( 'en_US' ) );
		self::assertSame( 'de', PayloadBuilder::language( 'de_DE_formal' ) );
		self::assertSame( '', PayloadBuilder::language( '<script>' ) );
	}

	public function test_sent_body_is_the_schema_valid_payload(): void {
		$this->register_module();
		$telemetry = $this->enabled_telemetry();
		$telemetry->allow( 1 );
		$body = '';

		Functions\expect( 'wp_safe_remote_post' )->once()->andReturnUsing(
			static function ( $url, $args ) use ( &$body ) {
				$body = $args['body'];
				return array();
			}
		);

		$telemetry->send();

		$decoded = json_decode( $body, false );
		self::assertSame( array(), JsonSchema::errors( $decoded, JsonSchema::telemetry() ) );
		self::assertSame( $telemetry->state()['site_id'], $decoded->site_id );
		self::assertArrayNotHasKey( 'consent_by', get_object_vars( $decoded ) );
		self::assertSame( Telemetry::HOOK, 'dextora_telemetry_send' );
	}
}
