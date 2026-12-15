<?php
/**
 * T-B2B-34 (settings validation), T-B2B-35 (next number), T-B2B-37 (stamp warning), SR-B2B-20.
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Tests\Unit;

use Dextora\B2B\SettingsSchema;
use Dextora\Core\Lib\Validate\Validators;

/**
 * @covers \Dextora\B2B\SettingsSchema
 */
final class SettingsSchemaTest extends TestCase {

	/**
	 * Schema under test.
	 *
	 * @var SettingsSchema
	 */
	private SettingsSchema $schema;

	protected function setUp(): void {
		parent::setUp();
		$this->schema = new SettingsSchema(
			new Validators(),
			static function (): int {
				return 41;
			}
		);
	}

	/**
	 * Section by id.
	 *
	 * @param string $id Id.
	 * @return array<string, mixed>
	 */
	private function section( string $id ): array {
		foreach ( $this->schema->schema()['sections'] as $section ) {
			if ( $id === $section['id'] ) {
				return $section;
			}
		}
		self::fail( 'No section ' . $id );
	}

	/**
	 * Field by id.
	 *
	 * @param string $id Id.
	 * @return array<string, mixed>
	 */
	private function field( string $id ): array {
		foreach ( $this->schema->schema()['sections'] as $section ) {
			foreach ( $section['fields'] as $field ) {
				if ( $id === $field['id'] ) {
					return $field;
				}
			}
		}
		self::fail( 'No field ' . $id );
	}

	public function test_payee_section_needs_manage_options_and_audit(): void {
		$section = $this->section( 'supplier' );
		$ids     = array_column( $section['fields'], 'id' );

		self::assertSame( 'manage_options', $section['capability'] );
		self::assertTrue( $section['audit'] );
		self::assertSame( array( 'supplier_name', 'supplier_code', 'supplier_iban', 'supplier_bank' ), $ids );
		self::assertSame( 'iban', $this->field( 'supplier_iban' )['type'] );
	}

	public function test_core_schema_accepts_it(): void {
		$schema = \Dextora\Core\Settings\Schema::from_array( $this->schema->schema(), 'manage_woocommerce' );

		$payee = $schema->section_of( 'supplier_iban' );
		$other = $schema->section_of( 'logo' );
		self::assertNotNull( $payee );
		self::assertNotNull( $other );
		self::assertSame( 'manage_options', $payee['capability'] );
		self::assertSame( 'manage_woocommerce', $other['capability'] );
		self::assertEqualsCanonicalizing( array_keys( SettingsSchema::DEFAULTS ), array_keys( $schema->defaults() ) );
		foreach ( $schema->defaults() as $key => $value ) {
			self::assertSame( SettingsSchema::DEFAULTS[ $key ], $value, $key );
		}
	}

	public function test_supplier_name(): void {
		self::assertTrue( $this->schema->validate_supplier_name( 'ТОВ "Тест"' ) );
		self::assertInstanceOf( \WP_Error::class, $this->schema->validate_supplier_name( str_repeat( 'я', 141 ) ) );
		self::assertInstanceOf( \WP_Error::class, $this->schema->validate_supplier_name( "ТОВ\nТест" ) );
		self::assertSame( 140, $this->field( 'supplier_name' )['max_length'] );
	}

	public function test_supplier_code_and_iban(): void {
		self::assertTrue( $this->schema->validate_tax_code( '00032106' ) );
		self::assertTrue( $this->schema->validate_tax_code( '1759013776' ) );
		self::assertTrue( $this->schema->validate_tax_code( '' ) );
		self::assertInstanceOf( \WP_Error::class, $this->schema->validate_tax_code( '00032107' ) );
		self::assertInstanceOf( \WP_Error::class, $this->schema->validate_tax_code( '0003 2106' ) );
		self::assertTrue( $this->schema->validate_iban( 'UA213223130000026007233566001' ) );
		self::assertInstanceOf( \WP_Error::class, $this->schema->validate_iban( 'UA213223130000026007233566002' ) );
		self::assertInstanceOf( \WP_Error::class, $this->schema->validate_iban( 'DE89370400440532013000' ) );
	}

	public function test_prefix_pattern(): void {
		$regex = \Dextora\Core\Settings\Schema::regex( $this->field( 'invoice_prefix' )['pattern'] );

		self::assertSame( 1, preg_match( $regex, 'INV-26' ) );
		self::assertSame( 1, preg_match( $regex, '' ) );
		self::assertSame( 0, preg_match( $regex, 'inv' ) );
		self::assertSame( 0, preg_match( $regex, 'ABCDEFGHIJK' ) );
		self::assertSame( 0, preg_match( $regex, "A\nB" ) );
	}

	public function test_next_number_must_exceed_the_highest_issued(): void {
		self::assertTrue( $this->schema->validate_next_number( 42 ) );
		self::assertInstanceOf( \WP_Error::class, $this->schema->validate_next_number( 41 ) );
		self::assertInstanceOf( \WP_Error::class, $this->schema->validate_next_number( 1 ) );
	}

	public function test_purpose_limit_after_expansion(): void {
		self::assertTrue(
			$this->schema->validate_purpose(
				SettingsSchema::DEFAULT_PURPOSE,
				array(
					'supplier_vat_status' => 'payer',
					'invoice_prefix'      => 'ABCDEFGHIJ',
				)
			)
		);
		self::assertInstanceOf( \WP_Error::class, $this->schema->validate_purpose( str_repeat( 'x', 110 ) . ' {number} {date} {vat}', array( 'supplier_vat_status' => 'payer' ) ) );
		self::assertInstanceOf( \WP_Error::class, $this->schema->validate_purpose( 'Оплата {buyer}' ) );
		self::assertInstanceOf( \WP_Error::class, $this->schema->validate_purpose( '' ) );
	}

	public function test_stamp_field_warns_that_the_image_is_public(): void {
		self::assertStringContainsString( 'This image is public on your site', $this->field( 'signature_image' )['help'] );
		self::assertSame( 'media', $this->field( 'signature_image' )['type'] );
		self::assertSame( 'media', $this->field( 'logo' )['type'] );
	}

	public function test_defaults_of_open_decisions(): void {
		self::assertSame( '002', SettingsSchema::DEFAULTS['qr_format'] );
		self::assertSame( array( false, false ), array( SettingsSchema::DEFAULTS['credit_footer'], SettingsSchema::DEFAULTS['delete_documents'] ) );
	}
}
