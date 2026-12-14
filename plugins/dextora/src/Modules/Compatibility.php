<?php
/**
 * Core API and "requires" checks (MODULE-API.md §4, §5).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Modules;

defined( 'ABSPATH' ) || exit;

/**
 * Decides whether a module can boot on this core and this site.
 */
final class Compatibility {

	public const OK                = 'ok';
	public const NEEDS_CORE_UPDATE = 'needs_core_update';
	public const INCOMPATIBLE_API  = 'incompatible_api';

	/**
	 * Compares the module "core_api" with the core API version (MODULE-API.md §5 table).
	 *
	 * @param string $core     Core API "MAJOR.MINOR".
	 * @param string $required Module "core_api" "MAJOR.MINOR".
	 */
	public static function core_api( string $core, string $required ): string {
		$c = self::parse( $core );
		$r = self::parse( $required );

		if ( null === $c || null === $r || $c[0] !== $r[0] ) {
			return self::INCOMPATIBLE_API;
		}

		return $c[1] >= $r[1] ? self::OK : self::NEEDS_CORE_UPDATE;
	}

	/**
	 * Returns the slugs from "requires" whose version is missing or too old.
	 *
	 * @param array<string, string>     $requires Slug → min version.
	 * @param callable(string): ?string $version  Returns the installed active version of a slug, or null.
	 * @return array<int, string>
	 */
	public static function missing( array $requires, callable $version ): array {
		$missing = array();

		foreach ( $requires as $slug => $min ) {
			$have = $version( $slug );
			if ( null === $have || version_compare( $have, $min, '<' ) ) {
				$missing[] = $slug;
			}
		}

		return $missing;
	}

	/**
	 * Default version lookup: WordPress, PHP, WooCommerce, DEXTORA, else an active plugin "<slug>/<slug>.php".
	 *
	 * @param string $slug        Slug.
	 * @param string $core_version DEXTORA core plugin version.
	 */
	public static function installed_version( string $slug, string $core_version ): ?string {
		switch ( $slug ) {
			case 'WordPress':
				$wp = get_bloginfo( 'version' );
				return '' === $wp ? null : $wp;
			case 'php':
				return PHP_VERSION;
			case 'dextora':
				return $core_version;
			case 'woocommerce':
				return defined( 'WC_VERSION' ) && is_string( constant( 'WC_VERSION' ) ) ? constant( 'WC_VERSION' ) : null;
		}

		$file   = $slug . '/' . $slug . '.php';
		$active = (array) get_option( 'active_plugins', array() );
		if ( is_multisite() ) {
			$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}

		if ( ! in_array( $file, $active, true ) || ! defined( 'WP_PLUGIN_DIR' ) ) {
			return null;
		}

		$data = get_file_data( WP_PLUGIN_DIR . '/' . $file, array( 'Version' => 'Version' ) );

		return isset( $data['Version'] ) && '' !== $data['Version'] ? $data['Version'] : null;
	}

	/**
	 * Parses "MAJOR.MINOR".
	 *
	 * @param string $version Version.
	 * @return array{0: int, 1: int}|null
	 */
	private static function parse( string $version ): ?array {
		if ( 1 !== preg_match( '/^(\d{1,3})\.(\d{1,3})$/D', $version, $m ) ) {
			return null;
		}

		return array( (int) $m[1], (int) $m[2] );
	}
}
