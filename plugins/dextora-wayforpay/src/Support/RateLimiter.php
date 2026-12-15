<?php
/**
 * Failure counters per IP for the public endpoints (SECURITY.md §9 rule 11, SR-WFP-07, SR-WFP-19).
 *
 * @package Dextora\WayForPay
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Fixed window counter in a transient (object cache when present). The key holds a hash of the IP.
 *
 * Limits (threat model proposals, accepted by the owner on 2026-12-15):
 * - "callback": 30 invalid callbacks in 10 minutes;
 * - "checkout": 10 failed payment starts in 10 minutes (1-D);
 * - "public": 20 failed order key checks in 10 minutes (fallback page, status endpoint).
 */
final class RateLimiter {

	public const WINDOW = 600;

	public const LIMITS = array(
		'callback' => 30,
		'checkout' => 10,
		'public'   => 20,
	);

	/**
	 * Tells whether the IP reached the limit of a bucket.
	 *
	 * @param string $bucket Bucket.
	 * @param string $ip     Client IP.
	 */
	public function blocked( string $bucket, string $ip ): bool {
		return $this->count( $bucket, $ip ) >= ( self::LIMITS[ $bucket ] ?? 10 );
	}

	/**
	 * Counts one failure. Returns the new count.
	 *
	 * @param string $bucket Bucket.
	 * @param string $ip     Client IP.
	 */
	public function hit( string $bucket, string $ip ): int {
		$key   = self::key( $bucket, $ip );
		$state = get_transient( $key );
		$n     = 0;
		$start = time();
		if ( is_array( $state ) && isset( $state['n'], $state['t'] ) && is_int( $state['n'] ) && is_int( $state['t'] ) ) {
			$n     = $state['n'];
			$start = $state['t'];
		}

		++$n;
		set_transient(
			$key,
			array(
				'n' => $n,
				't' => $start,
			),
			max( 1, self::WINDOW - ( time() - $start ) )
		);

		return $n;
	}

	/**
	 * Current count.
	 *
	 * @param string $bucket Bucket.
	 * @param string $ip     Client IP.
	 */
	public function count( string $bucket, string $ip ): int {
		$state = get_transient( self::key( $bucket, $ip ) );

		return is_array( $state ) && isset( $state['n'] ) && is_int( $state['n'] ) ? $state['n'] : 0;
	}

	/**
	 * Transient key.
	 *
	 * @param string $bucket Bucket.
	 * @param string $ip     Client IP.
	 */
	private static function key( string $bucket, string $ip ): string {
		return Keys::RATE_PREFIX . md5( $bucket . '|' . $ip );
	}

	/**
	 * Client IP: REMOTE_ADDR only (proxy headers can be forged, SR-CORE-34).
	 */
	public static function client_ip(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? filter_var( wp_unslash( $_SERVER['REMOTE_ADDR'] ), FILTER_VALIDATE_IP ) : false;

		return is_string( $ip ) ? $ip : '0.0.0.0';
	}
}
