<?php
/**
 * Module registry: keeps the module manifests in memory (ARCHITECTURE.md §5).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Accepts module manifests through dextora_register_module() (MODULE-API.md §4).
 *
 * Phase 0 skeleton: it checks the required fields and the id format only.
 * The core API check, the "requires" check and boot() come in phase 1.
 */
final class ModuleRegistry {

	/**
	 * Manifest fields that every module must give (MODULE-API.md §4).
	 */
	public const REQUIRED_FIELDS = array(
		'id',
		'markets',
		'plugin_file',
		'name',
		'version',
		'core_api',
		'service_url',
		'boot',
	);

	/**
	 * Allowed module id format.
	 */
	public const ID_PATTERN = '/^[a-z0-9-]{2,32}$/';

	/**
	 * Accepted manifests by module id.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private array $modules = array();

	/**
	 * Reason codes of rejected manifests by module id (or "" when the id is invalid).
	 *
	 * @var array<string, string>
	 */
	private array $rejected = array();

	/**
	 * Registers a module manifest.
	 *
	 * @param array<string, mixed> $manifest Module manifest.
	 * @return bool True when the manifest is accepted.
	 */
	public function register( array $manifest ): bool {
		$id = isset( $manifest['id'] ) && is_string( $manifest['id'] ) ? $manifest['id'] : '';

		if ( 1 !== preg_match( self::ID_PATTERN, $id ) ) {
			$this->rejected[''] = 'invalid_id';
			return false;
		}

		foreach ( self::REQUIRED_FIELDS as $field ) {
			if ( ! array_key_exists( $field, $manifest ) ) {
				$this->rejected[ $id ] = 'missing_field:' . $field;
				return false;
			}
		}

		if ( isset( $this->modules[ $id ] ) ) {
			$this->rejected[ $id ] = 'duplicate_id';
			return false;
		}

		$this->modules[ $id ] = $manifest;
		unset( $this->rejected[ $id ] );

		return true;
	}

	/**
	 * Returns one manifest.
	 *
	 * @param string $id Module id.
	 * @return array<string, mixed>|null
	 */
	public function get( string $id ): ?array {
		return $this->modules[ $id ] ?? null;
	}

	/**
	 * Returns all accepted manifests.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function all(): array {
		return $this->modules;
	}

	/**
	 * Returns the reason codes of rejected manifests.
	 *
	 * @return array<string, string>
	 */
	public function rejected(): array {
		return $this->rejected;
	}
}
