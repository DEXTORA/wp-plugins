<?php
/**
 * Telemetry payload from the allowlist of TELEMETRY.md §3 (SR-CORE-27, SR-CORE-28).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Telemetry;

use Dextora\Core\Log\Repository;
use Dextora\Core\ModuleRegistry;
use Dextora\Core\Support\Json;
use Dextora\Core\Support\Shop;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the anonymous payload. It has no filter: no code can add a field.
 *
 * Never in the payload: domain, URL, IP, e-mails, user names, order data, secrets, log messages.
 *
 * @security-critical
 */
final class PayloadBuilder {

	/**
	 * Payload schema id.
	 */
	public const SCHEMA = 'dextora.telemetry.v1';

	/**
	 * Allowed error code format (TELEMETRY.md §6).
	 */
	public const ERROR_CODE_PATTERN = '/^[a-z0-9_.]+$/';

	/**
	 * Days of error counts.
	 */
	public const ERROR_DAYS = 7;

	/**
	 * Module registry.
	 *
	 * @var ModuleRegistry
	 */
	private ModuleRegistry $modules;

	/**
	 * Log table access.
	 *
	 * @var Repository
	 */
	private Repository $log_repository;

	/**
	 * Core plugin version.
	 *
	 * @var string
	 */
	private string $core_version;

	/**
	 * Constructor.
	 *
	 * @param ModuleRegistry $modules        Module registry.
	 * @param Repository     $log_repository Log table access.
	 * @param string         $core_version   Core plugin version.
	 */
	public function __construct( ModuleRegistry $modules, Repository $log_repository, string $core_version ) {
		$this->modules        = $modules;
		$this->log_repository = $log_repository;
		$this->core_version   = $core_version;
	}

	/**
	 * Builds the payload.
	 *
	 * @param string $site_id Random site id (UUID v4).
	 * @return array{schema: string, site_id: string, wp_version: string, wc_version: string|null, php_version: string, core_version: string, modules: list<array{id: string, version: string, enabled: bool}>, hpos: bool, block_checkout: bool, locale: string, errors: array<string, int>}
	 */
	public function build( string $site_id ): array {
		$wp_version = get_bloginfo( 'version' );

		return array(
			'schema'         => self::SCHEMA,
			'site_id'        => $site_id,
			'wp_version'     => is_string( $wp_version ) ? $wp_version : '',
			'wc_version'     => Shop::wc_version(),
			'php_version'    => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
			'core_version'   => $this->core_version,
			'modules'        => $this->modules(),
			'hpos'           => true === Shop::hpos_enabled(),
			'block_checkout' => Shop::CHECKOUT_BLOCKS === Shop::checkout_type(),
			'locale'         => self::language( get_locale() ),
			'errors'         => $this->errors(),
		);
	}

	/**
	 * Encodes a payload as JSON. The error map is always a JSON object, also when empty.
	 *
	 * @param array<string, mixed> $payload Payload from build().
	 */
	public static function encode( array $payload ): ?string {
		$errors            = isset( $payload['errors'] ) && is_array( $payload['errors'] ) ? $payload['errors'] : array();
		$payload['errors'] = (object) $errors;

		return Json::encode( $payload );
	}

	/**
	 * Language part of a locale: "uk_UA" → "uk".
	 *
	 * @param string $locale Locale.
	 */
	public static function language( string $locale ): string {
		$language = strtolower( explode( '_', $locale )[0] );

		return 1 === preg_match( '/^[a-z]{2,3}$/', $language ) ? $language : '';
	}

	/**
	 * Modules: id, version, enabled flag.
	 *
	 * @return list<array{id: string, version: string, enabled: bool}>
	 */
	private function modules(): array {
		$state = $this->modules->state();
		$out   = array();

		foreach ( $this->modules->all() as $id => $manifest ) {
			$version = $manifest['version'] ?? '';
			$out[]   = array(
				'id'      => $id,
				'version' => is_string( $version ) ? $version : '',
				'enabled' => $state[ $id ]['enabled'] ?? true,
			);
		}

		return $out;
	}

	/**
	 * Error counts of the last 7 days for the codes that modules declare in "error_codes".
	 *
	 * @return array<string, int>
	 */
	private function errors(): array {
		$since = gmdate( 'Y-m-d H:i:s', time() - self::ERROR_DAYS * DAY_IN_SECONDS );
		$out   = array();

		foreach ( $this->modules->all() as $id => $manifest ) {
			$codes = array();
			if ( isset( $manifest['error_codes'] ) && is_array( $manifest['error_codes'] ) ) {
				foreach ( $manifest['error_codes'] as $code ) {
					if ( is_string( $code ) && 1 === preg_match( self::ERROR_CODE_PATTERN, $code ) ) {
						$codes[] = $code;
					}
				}
			}

			if ( array() === $codes ) {
				continue;
			}

			foreach ( $this->log_repository->count_codes( $id, $codes, $since ) as $code => $count ) {
				if ( 1 === preg_match( self::ERROR_CODE_PATTERN, $code ) && $count > 0 ) {
					$out[ $code ] = ( $out[ $code ] ?? 0 ) + $count;
				}
			}
		}

		return $out;
	}
}
