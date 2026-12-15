<?php
/**
 * Module log through the core logger (MODULE-API.md §8). Never throws.
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Context carries order ids and codes only: never a secret, a signature value, recToken,
 * a full e-mail, phone or card number (SR-WFP-31).
 */
final class Log {

	/**
	 * Debug line (written only while the core debug mode is on).
	 *
	 * @param string       $code    Event code.
	 * @param string       $message Message.
	 * @param array<mixed> $context Context.
	 */
	public static function debug( string $code, string $message, array $context = array() ): void {
		self::write( 'debug', $code, $message, $context );
	}

	/**
	 * Info line.
	 *
	 * @param string       $code    Event code.
	 * @param string       $message Message.
	 * @param array<mixed> $context Context.
	 */
	public static function info( string $code, string $message, array $context = array() ): void {
		self::write( 'info', $code, $message, $context );
	}

	/**
	 * Warning line.
	 *
	 * @param string       $code    Event code.
	 * @param string       $message Message.
	 * @param array<mixed> $context Context.
	 */
	public static function warning( string $code, string $message, array $context = array() ): void {
		self::write( 'warning', $code, $message, $context );
	}

	/**
	 * Error line.
	 *
	 * @param string       $code    Event code.
	 * @param string       $message Message.
	 * @param array<mixed> $context Context.
	 */
	public static function error( string $code, string $message, array $context = array() ): void {
		self::write( 'error', $code, $message, $context );
	}

	/**
	 * Line for an event that anonymous visitors cause (one line per IP and code per minute).
	 *
	 * @param string       $code    Event code.
	 * @param string       $message Message.
	 * @param array<mixed> $context Context.
	 * @param string       $ip      Client IP.
	 */
	public static function public_event( string $code, string $message, array $context, string $ip ): void {
		if ( ! class_exists( \Dextora\Core\Plugin::class ) ) {
			return;
		}

		try {
			\Dextora\Core\Plugin::instance()->log( Keys::MODULE_ID )->public_event( 'warning', $code, $message, $context, $ip );
		} catch ( \Throwable $e ) {
			unset( $e );
		}
	}

	/**
	 * Writes a line.
	 *
	 * @param string       $level   Level.
	 * @param string       $code    Event code.
	 * @param string       $message Message.
	 * @param array<mixed> $context Context.
	 */
	private static function write( string $level, string $code, string $message, array $context ): void {
		if ( ! class_exists( \Dextora\Core\Plugin::class ) ) {
			return;
		}

		try {
			\Dextora\Core\Plugin::instance()->log( Keys::MODULE_ID )->log( $level, $code, $message, $context );
		} catch ( \Throwable $e ) {
			unset( $e );
		}
	}
}
