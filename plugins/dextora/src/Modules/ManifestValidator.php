<?php
/**
 * Manifest schema check (MODULE-API.md §4, SR-CORE-12, SR-CORE-13, SR-CORE-15).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Modules;

use Dextora\Core\Support\Ids;

defined( 'ABSPATH' ) || exit;

/**
 * Checks the fields and types of a manifest and drops unsafe optional values.
 *
 * @security-critical
 */
final class ManifestValidator {

	/**
	 * Required fields (MODULE-API.md §4).
	 */
	public const REQUIRED = array( 'id', 'markets', 'plugin_file', 'name', 'version', 'core_api', 'service_url', 'boot' );

	/**
	 * Optional fields of core API 1.0 (MODULE-API.md §4 and ADR 0013).
	 */
	public const OPTIONAL = array( 'languages', 'requires', 'capability', 'settings', 'secrets', 'diagnostics', 'privacy', 'docs_url', 'error_codes', 'icon', 'external_services', 'upgrade' );

	/**
	 * Module ids that no module may use.
	 */
	public const RESERVED_IDS = array( 'core', 'dextora' );

	/**
	 * Optional fields dropped from the last checked manifest, with the reason.
	 *
	 * @var array<string, string>
	 */
	private array $dropped = array();

	/**
	 * Checks a manifest.
	 *
	 * @param array<mixed> $manifest Raw manifest.
	 * @return array<string, mixed>|string Normalised manifest, or a reason code.
	 */
	public function validate( array $manifest ) {
		$this->dropped = array();

		$id = isset( $manifest['id'] ) && is_string( $manifest['id'] ) ? $manifest['id'] : '';
		if ( ! Ids::is_module_id( $id ) || in_array( $id, self::RESERVED_IDS, true ) ) {
			return 'invalid_id';
		}

		foreach ( self::REQUIRED as $field ) {
			if ( ! array_key_exists( $field, $manifest ) ) {
				return 'missing_field:' . $field;
			}
		}

		foreach ( array_keys( $manifest ) as $field ) {
			if ( ! in_array( $field, self::REQUIRED, true ) && ! in_array( $field, self::OPTIONAL, true ) ) {
				return 'unknown_field:' . (string) $field;
			}
		}

		$checks = array(
			'markets'     => $this->markets( $manifest['markets'] ),
			'plugin_file' => is_string( $manifest['plugin_file'] ) && 1 === preg_match( '#^dextora-' . preg_quote( $id, '#' ) . '/[a-z0-9\-]{1,64}\.php$#D', $manifest['plugin_file'] ),
			'name'        => ( is_string( $manifest['name'] ) && '' !== $manifest['name'] ) || is_callable( $manifest['name'] ),
			'version'     => is_string( $manifest['version'] ) && 1 === preg_match( '/^\d{1,4}\.\d{1,4}\.\d{1,4}(-[0-9A-Za-z.\-]{1,32})?$/D', $manifest['version'] ),
			'core_api'    => is_string( $manifest['core_api'] ) && 1 === preg_match( '/^\d{1,3}\.\d{1,3}$/D', $manifest['core_api'] ),
			'service_url' => is_string( $manifest['service_url'] ) && null !== self::https_url( $manifest['service_url'] ),
			'boot'        => is_callable( $manifest['boot'] ),
		);

		foreach ( $checks as $field => $ok ) {
			if ( ! $ok ) {
				return 'invalid_field:' . $field;
			}
		}

		$out = array(
			'id'          => $id,
			'markets'     => array_values( (array) $manifest['markets'] ),
			'plugin_file' => $manifest['plugin_file'],
			'name'        => $manifest['name'],
			'version'     => $manifest['version'],
			'core_api'    => $manifest['core_api'],
			'service_url' => is_string( $manifest['service_url'] ) ? self::https_url( $manifest['service_url'] ) : null,
			'boot'        => $manifest['boot'],
		);

		$optional = $this->optional( $manifest );
		if ( is_string( $optional ) ) {
			return $optional;
		}

		return $out + $optional;
	}

	/**
	 * Optional fields dropped by the last validate() call (field → reason).
	 *
	 * @return array<string, string>
	 */
	public function dropped(): array {
		return $this->dropped;
	}

	/**
	 * Returns a clean https URL, or null (SR-CORE-15).
	 *
	 * @param string $url URL.
	 */
	public static function https_url( string $url ): ?string {
		$clean = esc_url_raw( $url, array( 'https' ) );
		$host  = wp_parse_url( $clean, PHP_URL_HOST );

		if ( '' === $clean || 0 !== strpos( $clean, 'https://' ) || ! is_string( $host ) || '' === $host ) {
			return null;
		}

		return $clean;
	}

	/**
	 * Resolves the icon path inside the module folder (SR-CORE-15, AC-CORE-14).
	 *
	 * @param string $plugin_file Module plugin_file.
	 * @param string $icon        Relative icon path.
	 * @return string|null Absolute path, or null when refused.
	 */
	public static function icon_path( string $plugin_file, string $icon ): ?string {
		if ( ! defined( 'WP_PLUGIN_DIR' ) || 1 !== preg_match( '#^[A-Za-z0-9_\-/.]{1,128}\.svg$#D', $icon ) || false !== strpos( $icon, '..' ) ) {
			return null;
		}

		$base = realpath( WP_PLUGIN_DIR . '/' . dirname( $plugin_file ) );
		$path = realpath( WP_PLUGIN_DIR . '/' . dirname( $plugin_file ) . '/' . ltrim( $icon, '/' ) );

		if ( false === $base || false === $path || 0 !== strpos( $path, $base . DIRECTORY_SEPARATOR ) || ! is_file( $path ) ) {
			return null;
		}

		return $path;
	}

	/**
	 * Checks "markets": ISO 3166-1 alpha-2 lower case, "eu", or exactly ["*"].
	 *
	 * @param mixed $markets Value.
	 */
	private function markets( $markets ): bool {
		if ( ! is_array( $markets ) || array() === $markets || count( $markets ) > 50 ) {
			return false;
		}

		if ( in_array( '*', $markets, true ) ) {
			return array( '*' ) === array_values( $markets );
		}

		foreach ( $markets as $market ) {
			if ( ! is_string( $market ) || 1 !== preg_match( '/^[a-z]{2}$/D', $market ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Checks the optional fields. Wrong types reject the manifest; unsafe URLs and icons are dropped.
	 *
	 * @param array<mixed> $manifest Manifest.
	 * @return array<string, mixed>|string
	 */
	private function optional( array $manifest ) {
		$out = array();

		$list = static function ( $value, string $pattern ): ?array {
			if ( ! is_array( $value ) ) {
				return null;
			}
			foreach ( $value as $item ) {
				if ( ! is_string( $item ) || '' === $pattern || 1 !== preg_match( $pattern, $item ) ) {
					return null;
				}
			}
			return array_values( $value );
		};

		$lists = array(
			'languages'         => '/^[a-z]{2,3}(_[A-Z]{2})?$/D',
			'secrets'           => '/^[a-z0-9_]{1,64}$/D',
			'error_codes'       => '/^[a-z0-9_.]{1,64}$/D',
			'external_services' => '/^[a-z0-9_\-]{1,64}$/D',
		);
		foreach ( $lists as $field => $pattern ) {
			if ( array_key_exists( $field, $manifest ) ) {
				$value = $list( $manifest[ $field ], $pattern );
				if ( null === $value ) {
					return 'invalid_field:' . $field;
				}
				$out[ $field ] = $value;
			}
		}

		foreach ( array( 'settings', 'diagnostics', 'privacy', 'upgrade' ) as $field ) {
			if ( array_key_exists( $field, $manifest ) ) {
				if ( ! is_callable( $manifest[ $field ] ) ) {
					return 'invalid_field:' . $field;
				}
				$out[ $field ] = $manifest[ $field ];
			}
		}

		if ( array_key_exists( 'requires', $manifest ) ) {
			if ( ! is_array( $manifest['requires'] ) ) {
				return 'invalid_field:requires';
			}
			$requires = array();
			foreach ( $manifest['requires'] as $slug => $version ) {
				if ( ! is_string( $slug ) || 1 !== preg_match( '/^[a-z0-9\-]{1,64}$/D', $slug ) || ! is_string( $version ) || 1 !== preg_match( '/^\d{1,4}(\.\d{1,4}){0,2}$/D', $version ) ) {
					return 'invalid_field:requires';
				}
				$requires[ $slug ] = $version;
			}
			$out['requires'] = $requires;
		}

		$capability = $manifest['capability'] ?? null;
		if ( null !== $capability && ( ! is_string( $capability ) || 1 !== preg_match( '/^[a-z_]{1,64}$/D', $capability ) ) ) {
			return 'invalid_field:capability';
		}
		$out['capability'] = is_string( $capability ) ? $capability : ( isset( $out['requires']['woocommerce'] ) ? 'manage_woocommerce' : 'manage_options' );

		if ( array_key_exists( 'docs_url', $manifest ) ) {
			$url = is_string( $manifest['docs_url'] ) ? self::https_url( $manifest['docs_url'] ) : null;
			if ( null === $url ) {
				$this->dropped['docs_url'] = 'invalid_url';
			} else {
				$out['docs_url'] = $url;
			}
		}

		if ( array_key_exists( 'icon', $manifest ) ) {
			$path = is_string( $manifest['icon'] ) && is_string( $manifest['plugin_file'] ) ? self::icon_path( $manifest['plugin_file'], $manifest['icon'] ) : null;
			if ( null === $path ) {
				$this->dropped['icon'] = 'icon_refused';
			} else {
				$out['icon'] = $manifest['icon'];
			}
		}

		return $out;
	}
}
