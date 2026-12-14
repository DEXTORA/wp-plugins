<?php
/**
 * Secrets store of one module (MODULE-API.md §7, SECURITY.md G4).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Security;

use Dextora\Core\Support\Ids;

defined( 'ABSPATH' ) || exit;

/**
 * Keeps encrypted secrets in the option dextora_<id>_secrets (autoload off).
 *
 * A wp-config constant DEXTORA_<ID>_<KEY> wins over the stored value.
 * Values leave the store only through get(); status() never returns a value (SR-CORE-07).
 *
 * @security-critical
 */
final class SecretStore {

	/**
	 * Min length of a secret before status() shows its last 4 characters.
	 */
	public const LAST4_MIN_LENGTH = 8;

	/**
	 * Module id.
	 *
	 * @var string
	 */
	private string $module;

	/**
	 * Cipher.
	 *
	 * @var Crypto
	 */
	private Crypto $crypto;

	/**
	 * Constructor.
	 *
	 * @param string $module Module id.
	 * @param Crypto $crypto Cipher.
	 */
	public function __construct( string $module, Crypto $crypto ) {
		$this->module = $module;
		$this->crypto = $crypto;
	}

	/**
	 * Module id.
	 */
	public function module(): string {
		return $this->module;
	}

	/**
	 * Returns a secret: the wp-config constant, else the decrypted stored value, else null.
	 *
	 * @param string $key Secret key.
	 */
	public function get( string $key ): ?string {
		if ( ! Ids::is_key( $key ) ) {
			return null;
		}

		$constant = $this->constant_value( $key );
		if ( null !== $constant ) {
			return $constant;
		}

		$stored = $this->stored();

		if ( ! isset( $stored[ $key ] ) ) {
			return null;
		}

		return $this->crypto->decrypt( $stored[ $key ] );
	}

	/**
	 * Tells whether a secret is set and readable.
	 *
	 * @param string $key Secret key.
	 */
	public function has( string $key ): bool {
		$value = $this->get( $key );

		return null !== $value && '' !== $value;
	}

	/**
	 * Tells whether a wp-config constant sets the secret.
	 *
	 * @param string $key Secret key.
	 */
	public function is_locked( string $key ): bool {
		return Ids::is_key( $key ) && null !== $this->constant_value( $key );
	}

	/**
	 * Status for the UI: never the value (MODULE-API.md §7, SR-CORE-07).
	 *
	 * @param string $key Secret key.
	 * @return array{set: bool, last4: string|null, locked: bool, readable: bool}
	 */
	public function status( string $key ): array {
		$locked = $this->is_locked( $key );
		$stored = $this->stored();
		$exists = $locked || isset( $stored[ $key ] );
		$value  = $exists ? $this->get( $key ) : null;

		$last4 = null;
		if ( null !== $value && strlen( $value ) >= self::LAST4_MIN_LENGTH ) {
			$last4 = (string) substr( $value, -4 );
		}

		return array(
			'set'      => null !== $value && '' !== $value,
			'last4'    => $last4,
			'locked'   => $locked,
			'readable' => ! $exists || null !== $value,
		);
	}

	/**
	 * Last 4 characters of the current value, for the audit line of MODULE-API.md §6.1 only.
	 *
	 * @param string $key Secret key.
	 */
	public function last4( string $key ): string {
		$value = $this->get( $key );

		return null === $value ? '' : (string) substr( $value, -4 );
	}

	/**
	 * Stores a secret. Fails when a wp-config constant locks the key.
	 *
	 * @param string $key   Secret key.
	 * @param string $value Plain value, not empty.
	 */
	public function set( string $key, string $value ): bool {
		if ( ! Ids::is_key( $key ) || '' === $value || $this->is_locked( $key ) || ! Crypto::available() ) {
			return false;
		}

		$stored         = $this->stored();
		$stored[ $key ] = $this->crypto->encrypt( $value );

		return update_option( Ids::secrets_option( $this->module ), $stored, false );
	}

	/**
	 * Removes a stored secret. The wp-config constant, if any, stays in force.
	 *
	 * @param string $key Secret key.
	 */
	public function remove( string $key ): bool {
		$stored = $this->stored();

		if ( ! isset( $stored[ $key ] ) ) {
			return false;
		}

		unset( $stored[ $key ] );

		if ( array() === $stored ) {
			return delete_option( Ids::secrets_option( $this->module ) );
		}

		return update_option( Ids::secrets_option( $this->module ), $stored, false );
	}

	/**
	 * Keys of stored secrets that cannot be decrypted (salts changed, data changed).
	 *
	 * @return list<string>
	 */
	public function unreadable_keys(): array {
		$out = array();

		foreach ( $this->stored() as $key => $cipher ) {
			if ( null === $this->constant_value( $key ) && null === $this->crypto->decrypt( $cipher ) ) {
				$out[] = $key;
			}
		}

		return $out;
	}

	/**
	 * Stored ciphertexts by key.
	 *
	 * @return array<string, string>
	 */
	private function stored(): array {
		$raw = get_option( Ids::secrets_option( $this->module ), array() );
		$out = array();

		if ( is_array( $raw ) ) {
			foreach ( $raw as $key => $value ) {
				if ( is_string( $key ) && is_string( $value ) && Ids::is_key( $key ) ) {
					$out[ $key ] = $value;
				}
			}
		}

		return $out;
	}

	/**
	 * Value of the wp-config constant of a key, or null.
	 *
	 * @param string $key Secret key.
	 */
	private function constant_value( string $key ): ?string {
		$name = Ids::secret_constant( $this->module, $key );

		if ( ! defined( $name ) ) {
			return null;
		}

		$value = constant( $name );

		return is_string( $value ) && '' !== $value ? $value : null;
	}
}
