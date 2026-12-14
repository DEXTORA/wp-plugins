<?php
/**
 * Request id: one random id per PHP request (ARCHITECTURE.md §10).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Gives the request id that log lines, order notes and error responses share.
 */
final class RequestId {

	/**
	 * Allowed format: 16 lower-case hex characters.
	 */
	public const PATTERN = '/^[a-f0-9]{16}$/D';

	/**
	 * The id of the current request.
	 *
	 * @var string|null
	 */
	private static ?string $current = null;

	/**
	 * Returns the id of the current request. Makes it on the first call.
	 */
	public static function get(): string {
		if ( null === self::$current ) {
			self::$current = bin2hex( random_bytes( 8 ) );
		}

		return self::$current;
	}

	/**
	 * Starts a new id. For long-running processes (WP-CLI, queue workers) and tests.
	 */
	public static function reset(): void {
		self::$current = null;
	}

	/**
	 * Checks the format of a request id that comes from outside (a filter value).
	 *
	 * @param string $id Request id.
	 */
	public static function is_valid( string $id ): bool {
		return 1 === preg_match( self::PATTERN, $id );
	}
}
