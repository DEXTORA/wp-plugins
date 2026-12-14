<?php
/**
 * Read access to the settings of one owner (MODULE-API.md §6).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Settings;

use Dextora\Core\Support\Ids;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the option dextora_<id>_settings with the schema defaults. Never returns secrets.
 */
final class Settings {

	/**
	 * Settings owner.
	 *
	 * @var Owner
	 */
	private Owner $owner;

	/**
	 * Constructor.
	 *
	 * @param Owner $owner Settings owner.
	 */
	public function __construct( Owner $owner ) {
		$this->owner = $owner;
	}

	/**
	 * Returns one value, or the default.
	 *
	 * @param string $key      Field id.
	 * @param mixed  $fallback Value when the field is unknown or is a secret.
	 * @return mixed
	 */
	public function get( string $key, $fallback = null ) {
		$all = $this->all();

		return array_key_exists( $key, $all ) ? $all[ $key ] : $fallback;
	}

	/**
	 * Returns all non-secret values merged with the defaults.
	 *
	 * @return array<string, mixed>
	 */
	public function all(): array {
		$schema   = $this->owner->schema();
		$defaults = null === $schema ? array() : $schema->defaults();
		$stored   = $this->stored();

		$out = array();
		foreach ( $defaults as $key => $default ) {
			$out[ $key ] = array_key_exists( $key, $stored ) ? $stored[ $key ] : $default;
		}

		return $out;
	}

	/**
	 * Raw stored values (non-secret only).
	 *
	 * @return array<string, mixed>
	 */
	public function stored(): array {
		$raw = get_option( Ids::settings_option( $this->owner->id() ), array() );
		$out = array();

		if ( is_array( $raw ) ) {
			foreach ( $raw as $key => $value ) {
				if ( is_string( $key ) && ! in_array( $key, $this->owner->secret_keys(), true ) ) {
					$out[ $key ] = $value;
				}
			}
		}

		return $out;
	}

	/**
	 * Writes the values (autoload off, ARCHITECTURE.md §9).
	 *
	 * @param array<string, mixed> $values Values.
	 */
	public function write( array $values ): bool {
		return update_option( Ids::settings_option( $this->owner->id() ), $values, false );
	}
}
