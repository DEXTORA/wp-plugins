<?php
/**
 * WayForPay signatures: HMAC-MD5 with the merchant SecretKey over fields joined with ";" (spec §7) [S40][S42][S43].
 *
 * Field orders (SR-WFP-03). Confirmed against the public WayForPay sandbox with the test merchant
 * [S44] on 2026-12-15: Purchase (behavior=offline), CHECK_STATUS request and answer, REFUND answer.
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Payments;

defined( 'ABSPATH' ) || exit;

/**
 * Pure functions, no WordPress calls.
 */
final class Signature {

	/**
	 * Purchase request fields, in order. The three product arrays follow one after the other.
	 */
	public const PURCHASE = array( 'merchantAccount', 'merchantDomainName', 'orderReference', 'orderDate', 'amount', 'currency', 'productName', 'productCount', 'productPrice' );

	/**
	 * Callback and CHECK_STATUS answer fields, in order.
	 */
	public const CALLBACK = array( 'merchantAccount', 'orderReference', 'amount', 'currency', 'authCode', 'cardPan', 'transactionStatus', 'reasonCode' );

	/**
	 * Merchant answer to the callback, in order.
	 */
	public const ANSWER = array( 'orderReference', 'status', 'time' );

	/**
	 * REFUND request fields, in order.
	 */
	public const REFUND = array( 'merchantAccount', 'orderReference', 'amount', 'currency' );

	/**
	 * REFUND answer fields, in order.
	 */
	public const REFUND_ANSWER = array( 'merchantAccount', 'orderReference', 'transactionStatus', 'reasonCode' );

	/**
	 * CHECK_STATUS request fields, in order.
	 */
	public const CHECK = array( 'merchantAccount', 'orderReference' );

	/**
	 * Signs the listed fields of a data set.
	 *
	 * @param array<string, mixed> $data   Field values.
	 * @param array<int, string>   $fields Field names in signature order.
	 * @param string               $key    SecretKey.
	 * @return string|null Lower-case hex HMAC-MD5, or null when a field has a value that cannot be signed.
	 */
	public static function sign( array $data, array $fields, string $key ): ?string {
		$parts = self::parts( $data, $fields );
		if ( null === $parts || '' === $key ) {
			return null;
		}

		return hash_hmac( 'md5', implode( ';', $parts ), $key );
	}

	/**
	 * The ";"-joined string of the listed fields (for tests and debug only; never logged).
	 *
	 * @param array<string, mixed> $data   Field values.
	 * @param array<int, string>   $fields Field names in signature order.
	 * @return list<string>|null
	 */
	public static function parts( array $data, array $fields ): ?array {
		$parts = array();

		foreach ( $fields as $field ) {
			$value = $data[ $field ] ?? null;

			if ( is_array( $value ) ) {
				foreach ( $value as $item ) {
					$text = self::scalar( $item );
					if ( null === $text ) {
						return null;
					}
					$parts[] = $text;
				}
				continue;
			}

			$text = self::scalar( $value );
			if ( null === $text ) {
				return null;
			}
			$parts[] = $text;
		}

		return $parts;
	}

	/**
	 * Checks a received signature against the known one (timing-safe, user value second) [S88].
	 *
	 * @param string|null $known    Signature computed here.
	 * @param mixed       $received Signature from the provider.
	 */
	public static function equals( ?string $known, $received ): bool {
		if ( null === $known || ! is_string( $received ) || '' === $received ) {
			return false;
		}

		return hash_equals( $known, $received );
	}

	/**
	 * Text of one scalar value as the provider joins it. Missing or null is an empty string.
	 *
	 * @param mixed $value Value.
	 * @return string|null Null for a value that cannot be part of a signature (bool, object, nested array).
	 */
	public static function scalar( $value ): ?string {
		if ( null === $value ) {
			return '';
		}
		if ( is_string( $value ) ) {
			return $value;
		}
		if ( is_int( $value ) ) {
			return (string) $value;
		}
		if ( is_float( $value ) && is_finite( $value ) ) {
			return (string) $value;
		}

		return null;
	}
}
