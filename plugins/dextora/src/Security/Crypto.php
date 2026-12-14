<?php
/**
 * Secret encryption with libsodium crypto_secretbox (ARCHITECTURE.md §9, SR-CORE-08).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Security;

use Dextora\Core\Support\WpFiles;

defined( 'ABSPATH' ) || exit;

/**
 * Encrypts and decrypts secrets. Stored format: "v1:<base64 nonce>:<base64 ciphertext>".
 *
 * Key: HKDF-SHA256 of DEXTORA_ENCRYPTION_KEY (wp-config.php) when it is defined, else of
 * wp_salt( 'auth' ), with the label "dextora/secrets/v1" (ADR 0011).
 *
 * @security-critical
 */
final class Crypto {

	/**
	 * Version prefix of the stored format.
	 */
	public const PREFIX = 'v1';

	/**
	 * HKDF info label.
	 */
	public const LABEL = 'dextora/secrets/v1';

	/**
	 * Name of the wp-config constant with the key material.
	 */
	public const KEY_CONSTANT = 'DEXTORA_ENCRYPTION_KEY';

	/**
	 * Recommended min length of the key constant.
	 */
	public const MIN_KEY_LENGTH = 32;

	/**
	 * Key size of crypto_secretbox.
	 */
	private const KEY_BYTES = 32;

	/**
	 * Nonce size of crypto_secretbox.
	 */
	private const NONCE_BYTES = 24;

	/**
	 * Derived 32-byte key.
	 *
	 * @var string
	 */
	private string $key;

	/**
	 * Constructor.
	 *
	 * @param string $key_material Key material; HKDF makes the 32-byte key from it.
	 * @throws \InvalidArgumentException When the key material is empty or the derivation fails.
	 */
	public function __construct( string $key_material ) {
		if ( '' === $key_material ) {
			throw new \InvalidArgumentException( 'Empty key material.' );
		}

		$key = hash_hkdf( 'sha256', $key_material, self::KEY_BYTES, self::LABEL );
		if ( ! is_string( $key ) || self::KEY_BYTES !== strlen( $key ) ) {
			throw new \InvalidArgumentException( 'Key derivation failed.' );
		}

		$this->key = $key;
	}

	/**
	 * Makes the instance from wp-config.php: the constant, else the auth salt.
	 */
	public static function from_environment(): self {
		return new self( self::key_material() );
	}

	/**
	 * Tells whether the wp-config constant is defined (SR-CORE-10). Never returns the key.
	 */
	public static function has_key_constant(): bool {
		return defined( self::KEY_CONSTANT ) && is_string( constant( self::KEY_CONSTANT ) ) && '' !== constant( self::KEY_CONSTANT );
	}

	/**
	 * Tells whether the wp-config constant is long enough. False when it is not defined.
	 */
	public static function key_constant_is_strong(): bool {
		if ( ! self::has_key_constant() ) {
			return false;
		}

		$value = constant( self::KEY_CONSTANT );

		return is_string( $value ) && strlen( $value ) >= self::MIN_KEY_LENGTH;
	}

	/**
	 * Tells whether crypto_secretbox can run (ext-sodium or the sodium_compat copy of WordPress).
	 */
	public static function available(): bool {
		if ( function_exists( 'sodium_crypto_secretbox' ) && function_exists( 'sodium_crypto_secretbox_open' ) ) {
			return true;
		}

		WpFiles::load( 'wp-includes/sodium_compat/autoload.php' );

		return function_exists( 'sodium_crypto_secretbox' ) && function_exists( 'sodium_crypto_secretbox_open' );
	}

	/**
	 * Encrypts a value with a new random nonce.
	 *
	 * @param string $plain Plain text.
	 * @throws \RuntimeException When libsodium is not available.
	 */
	public function encrypt( string $plain ): string {
		if ( ! self::available() ) {
			throw new \RuntimeException( 'libsodium is not available.' );
		}

		$nonce  = random_bytes( self::NONCE_BYTES );
		$cipher = sodium_crypto_secretbox( $plain, $nonce, $this->key );

		return self::PREFIX . ':' . sodium_bin2base64( $nonce, SODIUM_BASE64_VARIANT_ORIGINAL ) . ':' . sodium_bin2base64( $cipher, SODIUM_BASE64_VARIANT_ORIGINAL );
	}

	/**
	 * Decrypts a stored value. Returns null for a wrong format, a changed ciphertext or a wrong key.
	 *
	 * @param string $stored Stored value.
	 */
	public function decrypt( string $stored ): ?string {
		$parts = explode( ':', $stored );

		if ( 3 !== count( $parts ) || self::PREFIX !== $parts[0] || ! self::available() ) {
			return null;
		}

		try {
			$nonce  = sodium_base642bin( $parts[1], SODIUM_BASE64_VARIANT_ORIGINAL );
			$cipher = sodium_base642bin( $parts[2], SODIUM_BASE64_VARIANT_ORIGINAL );

			if ( self::NONCE_BYTES !== strlen( $nonce ) || strlen( $cipher ) < 16 ) {
				return null;
			}

			$plain = sodium_crypto_secretbox_open( $cipher, $nonce, $this->key );
		} catch ( \Throwable $e ) {
			return null;
		}

		return is_string( $plain ) ? $plain : null;
	}

	/**
	 * Key material from wp-config.php.
	 */
	private static function key_material(): string {
		if ( self::has_key_constant() ) {
			$value = constant( self::KEY_CONSTANT );
			if ( is_string( $value ) ) {
				return $value;
			}
		}

		return wp_salt( 'auth' );
	}
}
