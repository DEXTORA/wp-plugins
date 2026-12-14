<?php
/**
 * Tests of the module registry.
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Tests\Unit;

use Dextora\Core\ModuleRegistry;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Dextora\Core\ModuleRegistry
 */
final class ModuleRegistryTest extends TestCase {

	/**
	 * A valid manifest with only the required fields.
	 *
	 * @return array<string, mixed>
	 */
	private function manifest( string $id = 'ua-b2b' ): array {
		return array(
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

	public function test_accepts_valid_manifest(): void {
		$registry = new ModuleRegistry();

		self::assertTrue( $registry->register( $this->manifest() ) );
		self::assertSame( 'ua-b2b', $registry->get( 'ua-b2b' )['id'] ?? null );
		self::assertSame( array( 'ua-b2b' ), array_keys( $registry->all() ) );
		self::assertSame( array(), $registry->rejected() );
	}

	/**
	 * @dataProvider required_fields
	 */
	public function test_rejects_manifest_without_required_field( string $field ): void {
		$registry = new ModuleRegistry();
		$manifest = $this->manifest();

		if ( 'id' === $field ) {
			// A missing id is reported as an invalid id.
			unset( $manifest['id'] );
			self::assertFalse( $registry->register( $manifest ) );
			self::assertSame( array( '' => 'invalid_id' ), $registry->rejected() );
			return;
		}

		unset( $manifest[ $field ] );

		self::assertFalse( $registry->register( $manifest ) );
		self::assertNull( $registry->get( 'ua-b2b' ) );
		self::assertSame( array( 'ua-b2b' => 'missing_field:' . $field ), $registry->rejected() );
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
	public function test_rejects_invalid_id( $id ): void {
		$registry       = new ModuleRegistry();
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
			'too short'  => array( 'a' ),
			'too long'   => array( str_repeat( 'a', 33 ) ),
			'upper case' => array( 'UA-B2B' ),
			'underscore' => array( 'ua_b2b' ),
			'path'       => array( '../core' ),
			'not string' => array( 42 ),
		);
	}

	public function test_rejects_duplicate_id(): void {
		$registry = new ModuleRegistry();

		self::assertTrue( $registry->register( $this->manifest() ) );
		self::assertFalse( $registry->register( $this->manifest() ) );
		self::assertSame( array( 'ua-b2b' => 'duplicate_id' ), $registry->rejected() );
		self::assertCount( 1, $registry->all() );
	}
}
