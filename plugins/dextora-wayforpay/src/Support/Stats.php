<?php
/**
 * Last 10 callbacks and signature failures in 24 hours (spec §5, SR-WFP-34).
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Two small options with autoload off. The list holds no personal data, no signature value
 * and no amount: time, order id, status and the signature result only (SR-WFP-31).
 */
final class Stats {

	public const MAX_CALLBACKS = 10;

	/**
	 * Adds a callback to the list.
	 *
	 * @param int    $order_id  Order id (0 = unknown).
	 * @param string $status    Status (cleaned, max 40 characters).
	 * @param bool   $signature Signature valid.
	 */
	public static function callback( int $order_id, string $status, bool $signature ): void {
		$list   = self::callbacks();
		$list[] = array(
			'time'      => time(),
			'order'     => max( 0, $order_id ),
			'status'    => substr( $status, 0, 40 ),
			'signature' => $signature,
		);
		update_option( Keys::OPTION_CALLBACKS, array_slice( $list, -self::MAX_CALLBACKS ), false );

		if ( ! $signature ) {
			$fails   = self::failure_times();
			$fails[] = time();
			update_option( Keys::OPTION_SIG_FAILS, array_slice( $fails, -1000 ), false );
		}
	}

	/**
	 * Last callbacks (newest last).
	 *
	 * @return list<array{time: int, order: int, status: string, signature: bool}>
	 */
	public static function callbacks(): array {
		$value = get_option( Keys::OPTION_CALLBACKS, array() );
		$out   = array();
		foreach ( is_array( $value ) ? $value : array() as $row ) {
			if ( is_array( $row ) && is_int( $row['time'] ?? null ) && is_int( $row['order'] ?? null ) && is_string( $row['status'] ?? null ) && is_bool( $row['signature'] ?? null ) ) {
				$out[] = array(
					'time'      => $row['time'],
					'order'     => $row['order'],
					'status'    => $row['status'],
					'signature' => $row['signature'],
				);
			}
		}

		return $out;
	}

	/**
	 * Count of signature failures in the last 24 hours.
	 */
	public static function failures_24h(): int {
		$since = time() - DAY_IN_SECONDS;

		return count(
			array_filter(
				self::failure_times(),
				static function ( int $t ) use ( $since ): bool {
					return $t >= $since;
				}
			)
		);
	}

	/**
	 * Failure times.
	 *
	 * @return list<int>
	 */
	private static function failure_times(): array {
		$value = get_option( Keys::OPTION_SIG_FAILS, array() );
		$out   = array();
		$since = time() - DAY_IN_SECONDS;
		foreach ( is_array( $value ) ? $value : array() as $t ) {
			if ( is_int( $t ) && $t >= $since ) {
				$out[] = $t;
			}
		}

		return $out;
	}
}
