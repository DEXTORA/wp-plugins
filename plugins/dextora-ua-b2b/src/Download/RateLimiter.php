<?php
/**
 * Failed download checks per IP (SR-B2B-14, SECURITY.md §9 rule 11).
 *
 * @package Dextora\B2B
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Download;

defined( 'ABSPATH' ) || exit;

/**
 * Fixed window counter in a transient (object cache when present).
 * 20 failures in 10 minutes (threat model 6-D proposal; decision recorded in the spec).
 */
final class RateLimiter {

	public const LIMIT  = 20;
	public const WINDOW = 600;

	/**
	 * Tells whether the IP has reached the limit.
	 *
	 * @param string $ip Client IP.
	 */
	public function blocked( string $ip ): bool {
		return $this->count( $ip ) >= self::LIMIT;
	}

	/**
	 * Counts one failure. Returns the new count.
	 *
	 * @param string $ip Client IP.
	 */
	public function hit( string $ip ): int {
		$key   = self::key( $ip );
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
	 * @param string $ip Client IP.
	 */
	public function count( string $ip ): int {
		$state = get_transient( self::key( $ip ) );

		return is_array( $state ) && isset( $state['n'] ) && is_int( $state['n'] ) ? $state['n'] : 0;
	}

	/**
	 * Transient key: a hash, so the IP is not stored in plain text.
	 *
	 * @param string $ip Client IP.
	 */
	private static function key( string $ip ): string {
		return 'dextora_ua_b2b_rl_' . md5( $ip );
	}

	/**
	 * Client IP: REMOTE_ADDR only (proxy headers can be forged).
	 */
	public static function client_ip(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? filter_var( wp_unslash( $_SERVER['REMOTE_ADDR'] ), FILTER_VALIDATE_IP ) : false;

		return is_string( $ip ) ? $ip : '0.0.0.0';
	}
}
