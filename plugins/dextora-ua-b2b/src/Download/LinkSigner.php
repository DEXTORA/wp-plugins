<?php
/**
 * Signed, expiring invoice links for guests (spec §4.3, SR-B2B-11, SECURITY.md §9 rule 16).
 *
 * @package Dextora\B2B
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Download;

use Dextora\B2B\Support\Keys;

defined( 'ABSPATH' ) || exit;

/**
 * Signature: sig = HMAC-SHA256( order_id | order_key | exp ) with the module secret link_key.
 * The order key never appears in the URL.
 */
final class LinkSigner {

	/**
	 * Link lifetime: 24 hours (spec §4.3; decision recorded in the spec).
	 */
	public const TTL = 86400;

	/**
	 * Secret key (at least 32 bytes).
	 *
	 * @var string
	 */
	private string $key;

	/**
	 * Clock.
	 *
	 * @var callable(): int
	 */
	private $now;

	/**
	 * Constructor.
	 *
	 * @param string               $key Secret key.
	 * @param callable(): int|null $now Clock (tests).
	 * @throws \InvalidArgumentException When the key is too short.
	 */
	public function __construct( string $key, ?callable $now = null ) {
		if ( strlen( $key ) < 32 ) {
			throw new \InvalidArgumentException( 'link_key' );
		}

		$this->key = $key;
		$this->now = $now ?? 'time';
	}

	/**
	 * Signature of a link.
	 *
	 * @param int    $order_id  Order id.
	 * @param string $order_key Order key.
	 * @param int    $exp       Expiry (Unix time).
	 */
	public function sign( int $order_id, string $order_key, int $exp ): string {
		return hash_hmac( 'sha256', $order_id . '|' . $order_key . '|' . $exp, $this->key );
	}

	/**
	 * Query arguments of a fresh link.
	 *
	 * @param int    $order_id  Order id.
	 * @param string $order_key Order key.
	 * @return array<string, string>
	 */
	public function args( int $order_id, string $order_key ): array {
		$exp = ( $this->now )() + self::TTL;

		return array(
			Keys::QUERY_ORDER => (string) $order_id,
			Keys::QUERY_EXP   => (string) $exp,
			Keys::QUERY_SIG   => $this->sign( $order_id, $order_key, $exp ),
		);
	}

	/**
	 * Full URL of a fresh link (home URL + query).
	 *
	 * @param int    $order_id  Order id.
	 * @param string $order_key Order key.
	 */
	public function url( int $order_id, string $order_key ): string {
		return add_query_arg( $this->args( $order_id, $order_key ), home_url( '/' ) );
	}

	/**
	 * Checks a link. The known value goes first into hash_equals() [S88].
	 *
	 * @param int    $order_id  Order id.
	 * @param string $order_key Stored order key.
	 * @param mixed  $exp       Expiry from the request.
	 * @param mixed  $sig       Signature from the request.
	 */
	public function verify( int $order_id, string $order_key, $exp, $sig ): bool {
		if ( $order_id <= 0 || '' === $order_key || ! is_string( $exp ) || ! is_string( $sig ) ) {
			return false;
		}

		if ( 1 !== preg_match( '/^\d{1,12}$/D', $exp ) || 1 !== preg_match( '/^[a-f0-9]{64}$/D', $sig ) ) {
			return false;
		}

		$exp_time = (int) $exp;
		$now      = ( $this->now )();

		// Expired, or further in the future than one lifetime (a changed exp).
		if ( $exp_time < $now || $exp_time > $now + self::TTL + 60 ) {
			return false;
		}

		return hash_equals( $this->sign( $order_id, $order_key, $exp_time ), $sig );
	}

	/**
	 * Signer with the module secret; creates the secret on first use (32 random bytes, hex).
	 *
	 * @return self|null Null when the secrets store is not available.
	 */
	public static function from_secrets(): ?self {
		if ( ! class_exists( \Dextora\Core\Plugin::class ) ) {
			return null;
		}

		try {
			$store = \Dextora\Core\Plugin::instance()->secrets( Keys::MODULE_ID );
			$key   = $store->get( Keys::SECRET_LINK_KEY );
			if ( null === $key || strlen( $key ) < 32 ) {
				$store->set( Keys::SECRET_LINK_KEY, bin2hex( random_bytes( 32 ) ) );
				$key = $store->get( Keys::SECRET_LINK_KEY );
			}

			return ( null === $key || strlen( $key ) < 32 ) ? null : new self( $key );
		} catch ( \Throwable $e ) {
			return null;
		}
	}
}
