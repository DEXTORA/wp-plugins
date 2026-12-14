<?php
/**
 * The wordpress.org Plugins API client for the DEXTORA author query (ADR 0012, SR-CORE-47).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Catalog;

use Dextora\Core\Modules\ManifestValidator;
use Dextora\Core\Support\Json;

defined( 'ABSPATH' ) || exit;

/**
 * Lists the plugins of the wordpress.org author "dextora".
 *
 * The request goes to a fixed host over HTTPS with a fixed user agent and carries no site data.
 * The answer is untrusted: every field is checked and cleaned.
 *
 * @security-critical
 */
final class WporgClient {

	/**
	 * Fixed endpoint (Plugins API 1.2, action query_plugins).
	 */
	public const ENDPOINT = 'https://api.wordpress.org/plugins/info/1.2/';

	/**
	 * Fixed host.
	 */
	public const HOST = 'api.wordpress.org';

	/**
	 * The wordpress.org author of the DEXTORA plugins.
	 */
	public const AUTHOR = 'dextora';

	/**
	 * Fixed user agent without a site URL or domain (SR-CORE-40 pattern).
	 */
	public const USER_AGENT = 'DEXTORA-Catalog/1.0';

	/**
	 * Timeout in seconds.
	 */
	public const TIMEOUT = 10;

	/**
	 * Max response size in bytes.
	 */
	public const MAX_BYTES = 1048576;

	/**
	 * Max plugins taken from one answer.
	 */
	public const MAX_PLUGINS = 100;

	/**
	 * Accepted slug format: the core or a "dextora-" plugin.
	 */
	public const SLUG_PATTERN = '/^dextora(-[a-z0-9-]{2,32})?$/';

	/**
	 * Tag convention for markets: dextora-market-<cc>, dextora-market-eu, dextora-market-all.
	 */
	public const MARKET_TAG_PATTERN = '/^dextora-market-([a-z]{2}|all)$/';

	/**
	 * HTML tags allowed in the short description.
	 */
	public const ALLOWED_HTML = array(
		'strong' => array(),
		'em'     => array(),
	);

	/**
	 * Full request URL. Only fixed values: no site data.
	 */
	public static function url(): string {
		$query = http_build_query(
			array(
				'action'  => 'query_plugins',
				'request' => array(
					'author'   => self::AUTHOR,
					'per_page' => self::MAX_PLUGINS,
					'fields'   => array(
						'short_description' => 1,
						'tags'              => 1,
						'description'       => 0,
						'sections'          => 0,
						'icons'             => 0,
						'banners'           => 0,
						'ratings'           => 0,
						'downloadlink'      => 0,
					),
				),
			),
			'',
			'&'
		);

		return self::ENDPOINT . '?' . $query;
	}

	/**
	 * Request arguments.
	 *
	 * @return array{timeout: int, redirection: int, limit_response_size: int, user-agent: string, sslverify: bool, headers: array<string, string>}
	 */
	public static function args(): array {
		return array(
			'timeout'             => self::TIMEOUT,
			'redirection'         => 0,
			'limit_response_size' => self::MAX_BYTES,
			'user-agent'          => self::USER_AGENT,
			'sslverify'           => true,
			'headers'             => array( 'Accept' => 'application/json' ),
		);
	}

	/**
	 * Queries the plugins of the author.
	 *
	 * @return array<int, array{slug: string, name: string, version: string, short_description: string, markets: array<int, string>, homepage: string|null, requires: string|null, requires_php: string|null, tested: string|null}>|\WP_Error Clean entries, or an error with a reason code.
	 */
	public function query() {
		$response = wp_safe_remote_get( self::url(), self::args() );

		if ( is_wp_error( $response ) ) {
			return new \WP_Error( 'dextora_wporg_http', 'http_error' );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			return new \WP_Error( 'dextora_wporg_status', 'status_' . $code );
		}

		$body = wp_remote_retrieve_body( $response );
		if ( '' === $body || strlen( $body ) > self::MAX_BYTES ) {
			return new \WP_Error( 'dextora_wporg_size', 'body_size' );
		}

		$data = Json::decode_array( $body );
		if ( null === $data ) {
			return new \WP_Error( 'dextora_wporg_json', 'json' );
		}

		return self::parse( $data );
	}

	/**
	 * Checks the answer schema and cleans the entries.
	 *
	 * @param array<mixed> $data Decoded answer.
	 * @return array<int, array{slug: string, name: string, version: string, short_description: string, markets: array<int, string>, homepage: string|null, requires: string|null, requires_php: string|null, tested: string|null}>|\WP_Error
	 */
	public static function parse( array $data ) {
		if ( ! isset( $data['plugins'] ) || ! is_array( $data['plugins'] ) ) {
			return new \WP_Error( 'dextora_wporg_schema', 'schema' );
		}

		$out   = array();
		$slugs = array();

		foreach ( array_slice( $data['plugins'], 0, self::MAX_PLUGINS ) as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$entry = self::entry( $item );
			if ( null === $entry || isset( $slugs[ $entry['slug'] ] ) ) {
				continue;
			}

			$slugs[ $entry['slug'] ] = true;
			$out[]                   = $entry;
		}

		return $out;
	}

	/**
	 * Cleans one plugin entry. Null when a required field is missing or not valid.
	 *
	 * @param array<mixed> $item Raw entry.
	 * @return array{slug: string, name: string, version: string, short_description: string, markets: array<int, string>, homepage: string|null, requires: string|null, requires_php: string|null, tested: string|null}|null
	 */
	public static function entry( array $item ): ?array {
		$slug    = isset( $item['slug'] ) && is_string( $item['slug'] ) ? $item['slug'] : '';
		$name    = isset( $item['name'] ) && is_string( $item['name'] ) ? $item['name'] : '';
		$version = isset( $item['version'] ) && is_string( $item['version'] ) ? $item['version'] : '';

		if ( 1 !== preg_match( self::SLUG_PATTERN, $slug ) || '' === $name || ! self::is_version( $version ) ) {
			return null;
		}

		$name = self::limit( sanitize_text_field( wp_strip_all_tags( $name ) ), 120 );
		if ( '' === $name ) {
			return null;
		}

		$short = isset( $item['short_description'] ) && is_string( $item['short_description'] ) ? $item['short_description'] : '';
		$short = wp_kses( $short, self::ALLOWED_HTML );
		if ( self::length( $short ) > 300 ) {
			$short = self::limit( wp_strip_all_tags( $short ), 300 );
		}

		$homepage = isset( $item['homepage'] ) && is_string( $item['homepage'] ) ? ManifestValidator::https_url( $item['homepage'] ) : null;

		return array(
			'slug'              => $slug,
			'name'              => $name,
			'version'           => $version,
			'short_description' => $short,
			'markets'           => self::markets( $item['tags'] ?? null ),
			'homepage'          => $homepage,
			'requires'          => self::optional_version( $item['requires'] ?? null ),
			'requires_php'      => self::optional_version( $item['requires_php'] ?? null ),
			'tested'            => self::optional_version( $item['tested'] ?? null ),
		);
	}

	/**
	 * Markets from the tag convention. An empty list means "unknown".
	 *
	 * @param mixed $tags Raw tags: object slug → name, or a list.
	 * @return array<int, string>
	 */
	public static function markets( $tags ): array {
		if ( ! is_array( $tags ) ) {
			return array();
		}

		$markets = array();
		foreach ( $tags as $key => $value ) {
			$tag = is_string( $key ) ? $key : ( is_string( $value ) ? $value : '' );
			if ( 1 === preg_match( self::MARKET_TAG_PATTERN, $tag, $m ) ) {
				$markets[ 'all' === $m[1] ? Markets::ALL : $m[1] ] = true;
			}
		}

		if ( isset( $markets[ Markets::ALL ] ) ) {
			return array( Markets::ALL );
		}

		return array_keys( $markets );
	}

	/**
	 * Checks a semantic or WordPress version string.
	 *
	 * @param string $version Version.
	 */
	private static function is_version( string $version ): bool {
		return 1 === preg_match( '/^\d{1,4}(\.\d{1,4}){0,3}(-[0-9A-Za-z.\-]{1,32})?$/', $version );
	}

	/**
	 * Version or null.
	 *
	 * @param mixed $value Raw value.
	 */
	private static function optional_version( $value ): ?string {
		return is_string( $value ) && self::is_version( $value ) ? $value : null;
	}

	/**
	 * Cuts text to a max length in characters.
	 *
	 * @param string $text Text.
	 * @param int    $max  Max characters.
	 */
	private static function limit( string $text, int $max ): string {
		return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $max, 'UTF-8' ) : (string) substr( $text, 0, $max );
	}

	/**
	 * Length in characters.
	 *
	 * @param string $text Text.
	 */
	private static function length( string $text ): int {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) : strlen( $text );
	}
}
