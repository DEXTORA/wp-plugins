<?php
/**
 * Market codes of the catalog (ARCHITECTURE.md §7, ADR 0010).
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

namespace Dextora\Core\Catalog;

defined( 'ABSPATH' ) || exit;

/**
 * Static list of EU member states and the market match rule.
 */
final class Markets {

	/**
	 * EU member states, ISO 3166-1 alpha-2, lower case.
	 */
	public const EU = array( 'at', 'be', 'bg', 'cy', 'cz', 'de', 'dk', 'ee', 'es', 'fi', 'fr', 'gr', 'hr', 'hu', 'ie', 'it', 'lt', 'lu', 'lv', 'mt', 'nl', 'pl', 'pt', 'ro', 'se', 'si', 'sk' );

	/**
	 * Market value of market-agnostic modules.
	 */
	public const ALL = '*';

	/**
	 * Market value of EU-wide modules.
	 */
	public const EU_WIDE = 'eu';

	/**
	 * Tells whether a country is an EU member state.
	 *
	 * @param string $cc Country code, lower case.
	 */
	public static function is_eu( string $cc ): bool {
		return in_array( $cc, self::EU, true );
	}

	/**
	 * Tells whether a module market list matches a country: the country itself, or "eu" for EU members.
	 *
	 * @param array<int, string> $markets Module markets.
	 * @param string             $cc      Country code, lower case.
	 */
	public static function matches( array $markets, string $cc ): bool {
		if ( '' === $cc ) {
			return false;
		}

		if ( in_array( $cc, $markets, true ) ) {
			return true;
		}

		return self::is_eu( $cc ) && in_array( self::EU_WIDE, $markets, true );
	}

	/**
	 * Tells whether a value is a valid market code: a country code, "eu" or "*".
	 *
	 * @param string $market Market code.
	 */
	public static function is_valid( string $market ): bool {
		return self::ALL === $market || 1 === preg_match( '/^[a-z]{2}$/', $market );
	}
}
