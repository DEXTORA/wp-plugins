<?php
/**
 * HTTP client double: records requests, returns queued answers.
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Tests\Unit\Support;

use Dextora\WayForPay\Payments\Http;

class FakeHttp extends Http {

	/**
	 * Requests: url, body, json flag.
	 *
	 * @var array<int, array{url: string, body: array<string, mixed>, json: bool}>
	 */
	public array $requests = array();

	/**
	 * Queued answers (null JSON = network error).
	 *
	 * @var array<int, array<string, mixed>|null>
	 */
	public array $answers = array();

	public function post_form( string $url, array $body ): array {
		return $this->answer( $url, $body, false );
	}

	public function post_json( string $url, array $body ): array {
		return $this->answer( $url, $body, true );
	}

	/**
	 * Next answer.
	 *
	 * @param string               $url  URL.
	 * @param array<string, mixed> $body Body.
	 * @param bool                 $json JSON.
	 * @return array{ok: bool, network_error: bool, code: int, json: array<string, mixed>|null}
	 */
	private function answer( string $url, array $body, bool $json ): array {
		$this->requests[] = array(
			'url'  => $url,
			'body' => $body,
			'json' => $json,
		);
		$next             = array() === $this->answers ? null : array_shift( $this->answers );

		return array(
			'ok'            => null !== $next,
			'network_error' => null === $next,
			'code'          => null === $next ? 0 : 200,
			'json'          => $next,
		);
	}
}
