<?php
/**
 * Tests of the settings schema normaliser (MODULE-API.md §6, §6.1).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit\Settings;

use Dextora\Core\Settings\Schema;
use Dextora\Core\Tests\Unit\Support\TestCase;

/**
 * @covers \Dextora\Core\Settings\Schema
 */
final class SchemaTest extends TestCase {

	/**
	 * A valid raw schema.
	 *
	 * @return array<string, mixed>
	 */
	public static function raw(): array {
		return array(
			'sections' => array(
				array(
					'id'     => 'account',
					'title'  => 'Account',
					'fields' => array(
						array(
							'id'       => 'merchant',
							'type'     => 'text',
							'label'    => 'Merchant',
							'required' => true,
						),
						array(
							'id'   => 'secret_key',
							'type' => 'secret',
						),
						array(
							'id'   => 'api_token',
							'type' => 'text',
						),
					),
				),
				array(
					'id'         => 'supplier',
					'title'      => 'Supplier',
					'capability' => 'manage_options',
					'audit'      => true,
					'fields'     => array(
						array(
							'id'      => 'supplier_iban',
							'type'    => 'iban',
							'country' => 'ua',
						),
						array(
							'id'      => 'mode',
							'type'    => 'select',
							'options' => array(
								'a' => 'A',
								'b' => 'B',
							),
							'default' => 'a',
						),
					),
				),
			),
		);
	}

	public function test_normalises_sections_and_defaults(): void {
		$schema = Schema::from_array( self::raw(), 'manage_woocommerce', array( 'api_token' ) );

		$sections = $schema->sections();
		self::assertSame( 'manage_woocommerce', $sections[0]['capability'] );
		self::assertFalse( $sections[0]['audit'] );
		self::assertSame( 'manage_options', $sections[1]['capability'] );
		self::assertTrue( $sections[1]['audit'] );
		self::assertTrue( $schema->field( 'secret_key' )['secret'] ?? false );
		self::assertTrue( $schema->field( 'api_token' )['secret'] ?? false );
		self::assertSame( 'UA', $schema->field( 'supplier_iban' )['country'] ?? '' );
		self::assertSame( 'supplier', $schema->section_of( 'mode' )['id'] ?? '' );
		self::assertNull( $schema->field( 'nope' ) );
		self::assertNull( $schema->section_of( 'nope' ) );
		self::assertSame(
			array(
				'merchant'      => '',
				'supplier_iban' => '',
				'mode'          => 'a',
			),
			$schema->defaults()
		);
	}

	/**
	 * @dataProvider invalid_schemas
	 *
	 * @param array<string, mixed> $raw Raw schema.
	 */
	public function test_rejects_invalid_schema( array $raw, string $reason ): void {
		$this->expectException( \InvalidArgumentException::class );
		$this->expectExceptionMessage( $reason );

		Schema::from_array( $raw, 'manage_options' );
	}

	/**
	 * @return array<string, array{array<string, mixed>, string}>
	 */
	public function invalid_schemas(): array {
		$field = static function ( array $f ): array {
			return array(
				'sections' => array(
					array(
						'id'     => 's',
						'fields' => array( $f ),
					),
				),
			);
		};

		return array(
			'no sections'     => array( array(), 'schema.sections' ),
			'section scalar'  => array( array( 'sections' => array( 'x' ) ), 'schema.section' ),
			'bad section id'  => array( array( 'sections' => array( array( 'id' => 'Bad Id' ) ) ), 'schema.section.id' ),
			'dup section'     => array( array( 'sections' => array( array( 'id' => 'a' ), array( 'id' => 'a' ) ) ), 'schema.section.id' ),
			'bad capability'  => array(
				array(
					'sections' => array(
						array(
							'id'         => 'a',
							'capability' => 'x; DROP',
						),
					),
				),
				'schema.section.capability',
			),
			'bad field id'    => array(
				$field(
					array(
						'id'   => '../x',
						'type' => 'text',
					)
				),
				'schema.field.id',
			),
			'unknown type'    => array(
				$field(
					array(
						'id'   => 'x',
						'type' => 'html',
					)
				),
				'schema.field.type',
			),
			'select no opts'  => array(
				$field(
					array(
						'id'   => 'x',
						'type' => 'select',
					)
				),
				'schema.field.options',
			),
			'field scalar'    => array(
				array(
					'sections' => array(
						array(
							'id'     => 's',
							'fields' => array( 'x' ),
						),
					),
				),
				'schema.field',
			),
			'duplicate field' => array(
				array(
					'sections' => array(
						array(
							'id'     => 'a',
							'fields' => array(
								array(
									'id'   => 'x',
									'type' => 'text',
								),
							),
						),
						array(
							'id'     => 'b',
							'fields' => array(
								array(
									'id'   => 'x',
									'type' => 'text',
								),
							),
						),
					),
				),
				'schema.field.duplicate',
			),
		);
	}

	public function test_regex_escapes_delimiter(): void {
		self::assertSame( 1, preg_match( Schema::regex( '^a~b$' ), 'a~b' ) );
	}
}
