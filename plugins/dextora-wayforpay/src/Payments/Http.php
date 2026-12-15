<?php
/**
 * Outbound calls to WayForPay (SR-WFP-33): fixed URLs, HTTPS with certificate check, timeout,
 * size limit, no redirects, no automatic retry (REFUND is not idempotent [S42]).
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Payments;

use Dextora\WayForPay\Support\Keys;
use Dextora\WayForPay\Support\Log;

defined( 'ABSPATH' ) || exit;

/**
 * Thin client over wp_safe_remote_post(). The core HTTP service of MODULE-API.md §8 is not in
 * core API 1.0, so the module uses the WordPress function with the same defaults.
 */
class Http {

	public const TIMEOUT  = 15;
	public const MAX_BODY = 65536;

	/**
	 * URLs the client may call.
	 */
	private const ALLOWED = array( Keys::URL_PAY_OFFLINE, Keys::URL_API );

	/**
	 * POST form fields (Purchase).
	 *
	 * @param string               $url  Fixed provider URL.
	 * @param array<string, mixed> $body Fields.
	 * @return array{ok: bool, network_error: bool, code: int, json: array<string, mixed>|null}
	 */
	public function post_form( string $url, array $body ): array {
		return $this->post( $url, $body, false );
	}

	/**
	 * POST a JSON body (REFUND, CHECK_STATUS).
	 *
	 * @param string               $url  Fixed provider URL.
	 * @param array<string, mixed> $body Fields.
	 * @return array{ok: bool, network_error: bool, code: int, json: array<string, mixed>|null}
	 */
	public function post_json( string $url, array $body ): array {
		return $this->post( $url, $body, true );
	}

	/**
	 * Sends the request.
	 *
	 * @param string               $url  URL.
	 * @param array<string, mixed> $body Fields.
	 * @param bool                 $json JSON body.
	 * @return array{ok: bool, network_error: bool, code: int, json: array<string, mixed>|null}
	 */
	private function post( string $url, array $body, bool $json ): array {
		$fail = array(
			'ok'            => false,
			'network_error' => true,
			'code'          => 0,
			'json'          => null,
		);

		if ( ! in_array( $url, self::ALLOWED, true ) ) {
			return $fail;
		}

		$payload = $json ? wp_json_encode( $body ) : $body;
		if ( false === $payload ) {
			return $fail;
		}

		$start    = microtime( true );
		$response = wp_safe_remote_post(
			$url,
			array(
				'timeout'             => self::TIMEOUT,
				'redirection'         => 0,
				'sslverify'           => true,
				'limit_response_size' => self::MAX_BODY,
				'user-agent'          => $this->user_agent(),
				'headers'             => $json ? array( 'Content-Type' => 'application/json' ) : array(),
				'body'                => $payload,
			)
		);
		$ms       = (int) round( ( microtime( true ) - $start ) * 1000.0 );
		$path     = (string) wp_parse_url( $url, PHP_URL_PATH );

		if ( is_wp_error( $response ) ) {
			Log::warning(
				'wayforpay.http.error',
				'WayForPay request failed (network).',
				array(
					'path' => $path,
					'ms'   => $ms,
				)
			);
			return $fail;
		}

		$code   = (int) wp_remote_retrieve_response_code( $response );
		$raw    = (string) wp_remote_retrieve_body( $response );
		$parsed = json_decode( $raw, true, 8 );
		$data   = is_array( $parsed ) ? $parsed : null;

		Log::info(
			'wayforpay.http',
			'WayForPay request done.',
			array(
				'path'   => $path,
				'status' => $code,
				'ms'     => $ms,
			)
		);

		/**
		 * Decoded JSON object.
		 *
		 * @var array<string, mixed>|null $data
		 */
		return array(
			'ok'            => 200 === $code && null !== $data,
			'network_error' => $code < 200 || $code >= 500,
			'code'          => $code,
			'json'          => $data,
		);
	}

	/**
	 * User agent without the site URL (MODULE-API.md §8).
	 */
	private function user_agent(): string {
		$core = defined( 'DEXTORA_VERSION' ) ? (string) constant( 'DEXTORA_VERSION' ) : '';

		return 'DEXTORA/' . $core . ' wayforpay/' . \Dextora\WayForPay\VERSION . '; WordPress/' . get_bloginfo( 'version' );
	}
}
