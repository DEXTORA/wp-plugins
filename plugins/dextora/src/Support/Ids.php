<?php
/**
 * Module id helpers (MODULE-API.md §4, ADR 0010).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Converts module ids to option names, constant names and hook names.
 */
final class Ids {

	/**
	 * Allowed module id format.
	 */
	public const MODULE_PATTERN = '/^[a-z0-9-]{2,32}$/D';

	/**
	 * Allowed key format for settings fields and secrets.
	 */
	public const KEY_PATTERN = '/^[a-z0-9_]{1,64}$/D';

	/**
	 * Id of the core itself in option names ("dextora_core_settings").
	 */
	public const CORE = 'core';

	/**
	 * Checks a module id.
	 *
	 * @param string $id Module id.
	 */
	public static function is_module_id( string $id ): bool {
		return 1 === preg_match( self::MODULE_PATTERN, $id );
	}

	/**
	 * Checks a settings or secret key.
	 *
	 * @param string $key Key.
	 */
	public static function is_key( string $key ): bool {
		return 1 === preg_match( self::KEY_PATTERN, $key );
	}

	/**
	 * Module id with underscores: "ua-b2b" → "ua_b2b".
	 *
	 * @param string $id Module id.
	 */
	public static function underscore( string $id ): string {
		return str_replace( '-', '_', $id );
	}

	/**
	 * Name of the settings option of a module.
	 *
	 * @param string $id Module id.
	 */
	public static function settings_option( string $id ): string {
		return 'dextora_' . self::underscore( $id ) . '_settings';
	}

	/**
	 * Name of the secrets option of a module.
	 *
	 * @param string $id Module id.
	 */
	public static function secrets_option( string $id ): string {
		return 'dextora_' . self::underscore( $id ) . '_secrets';
	}

	/**
	 * Name of the wp-config constant that overrides a secret (MODULE-API.md §7).
	 *
	 * @param string $id  Module id.
	 * @param string $key Secret key.
	 */
	public static function secret_constant( string $id, string $key ): string {
		return strtoupper( 'DEXTORA_' . self::underscore( $id ) . '_' . $key );
	}
}
