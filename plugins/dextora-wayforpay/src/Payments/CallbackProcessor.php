<?php
/**
 * Callback (serviceUrl) logic (spec §8): parse, verify, apply, answer. No output here.
 *
 * @package Dextora\WayForPay
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Payments;

use Dextora\WayForPay\Support\Config;
use Dextora\WayForPay\Support\Log;
use Dextora\WayForPay\Support\RateLimiter;
use Dextora\WayForPay\Support\Stats;

defined( 'ABSPATH' ) || exit;

/**
 * Order of checks (SR-WFP-09, SR-WFP-10, SR-WFP-19):
 * 1. body size ≤ 64 KB, JSON object with a depth limit (raw body; never unserialize);
 * 2. merchantAccount equals the live or the test account;
 * 3. HMAC-MD5 over the 8 callback fields with hash_equals, before any database query;
 * 4. reference format, then the order by the id in the reference (exact match of a stored reference
 *    happens under the lock in StatusApplier);
 * 5. the status map; then the signed answer "accept".
 *
 * An IP over the limit of invalid callbacks gets HTTP 429 only for an invalid request: a valid
 * signed callback is never blocked. Unknown references get "accept" (owner default of open question 6).
 */
class CallbackProcessor {

	public const MAX_BODY = 65536;

	/**
	 * Diagnostics probe body pattern.
	 */
	private const PROBE = '/^\{"dextora_probe":"([a-f0-9]{32})"\}$/D';

	/**
	 * Config.
	 *
	 * @var Config
	 */
	private Config $config;

	/**
	 * Rate limiter.
	 *
	 * @var RateLimiter
	 */
	private RateLimiter $limiter;

	/**
	 * Status applier.
	 *
	 * @var StatusApplier
	 */
	private StatusApplier $applier;

	/**
	 * Constructor.
	 *
	 * @param Config        $config  Config.
	 * @param RateLimiter   $limiter Rate limiter.
	 * @param StatusApplier $applier Applier.
	 */
	public function __construct( Config $config, RateLimiter $limiter, StatusApplier $applier ) {
		$this->config  = $config;
		$this->limiter = $limiter;
		$this->applier = $applier;
	}

	/**
	 * Handles one callback.
	 *
	 * @param string $method HTTP method.
	 * @param string $body   Raw body (the caller reads at most MAX_BODY + 1 bytes).
	 * @param string $ip     Client IP.
	 * @return array{status: int, body: array<string, mixed>}
	 */
	public function handle( string $method, string $body, string $ip ): array {
		if ( 'POST' !== $method ) {
			return $this->invalid( $ip, 405, 'method', '' );
		}

		if ( strlen( $body ) > self::MAX_BODY ) {
			return $this->invalid( $ip, 400, 'size', '' );
		}

		if ( 1 === preg_match( self::PROBE, $body, $m ) ) {
			return array(
				'status' => 200,
				'body'   => array( 'probe' => $m[1] ),
			);
		}

		$data = json_decode( $body, true, 8 );
		if ( ! is_array( $data ) || array() === $data || array_keys( $data ) === range( 0, count( $data ) - 1 ) ) {
			return $this->invalid( $ip, 400, 'parse', '' );
		}

		/**
		 * Decoded JSON object.
		 *
		 * @var array<string, mixed> $data
		 */
		$verified = $this->verify( $data );
		if ( null === $verified ) {
			return $this->invalid( $ip, 400, 'signature', StatusMap::canonical( $data['transactionStatus'] ?? null ) );
		}

		$mode      = $verified['mode'];
		$key       = $verified['key'];
		$reference = is_string( $data['orderReference'] ) ? $data['orderReference'] : '';
		$event     = PaymentEvent::from_verified( $data, $mode, PaymentEvent::SOURCE_CALLBACK );
		$order_id  = Reference::order_id( $reference );

		if ( 0 === $order_id ) {
			Log::warning( 'wayforpay.callback.unknown', 'Signed callback for a reference that is not of this shop. Answered accept.', array() );
			Stats::callback( 0, $event->status, true );
			return $this->accept( $reference, $key );
		}

		$result = $this->applier->apply( $order_id, $event );
		Stats::callback( $order_id, $event->status, true );

		if ( StatusApplier::LOCKED === $result ) {
			Log::warning( 'wayforpay.callback.locked', 'Order is locked by another request. No accept: WayForPay retries.', array( 'order_id' => $order_id ) );
			return array(
				'status' => 503,
				'body'   => array( 'status' => 'retry' ),
			);
		}

		if ( StatusApplier::IGNORED === $result ) {
			Log::warning( 'wayforpay.callback.ignored', 'Signed callback for an unknown order, reference or mode. Answered accept.', array( 'order_id' => $order_id ) );
		} else {
			Log::info(
				'wayforpay.callback',
				'Callback processed.',
				array(
					'order_id' => $order_id,
					'result'   => $result,
					'status'   => $event->status,
				)
			);
		}

		return $this->accept( $reference, $key );
	}

	/**
	 * Checks the account and the signature. Returns the mode and key, or null.
	 *
	 * @param array<string, mixed> $data Callback data.
	 * @return array{mode: string, key: string}|null
	 */
	public function verify( array $data ): ?array {
		foreach ( array( 'merchantAccount', 'orderReference', 'merchantSignature', 'transactionStatus' ) as $field ) {
			if ( ! isset( $data[ $field ] ) || ! is_string( $data[ $field ] ) || '' === $data[ $field ] ) {
				return null;
			}
		}

		foreach ( $this->config->modes_for_account( $data['merchantAccount'] ) as $mode ) {
			$key = $this->config->secret( $mode );
			if ( null === $key ) {
				continue;
			}
			foreach ( self::amount_variants( $data ) as $variant ) {
				if ( Signature::equals( Signature::sign( $variant, Signature::CALLBACK, $key ), $data['merchantSignature'] ) ) {
					return array(
						'mode' => $mode,
						'key'  => $key,
					);
				}
			}
		}

		return null;
	}

	/**
	 * The data as received, plus one copy with a numeric amount written with 2 decimals
	 * (JSON 100.00 decodes to the float 100; W-4 keeps the provider text form open).
	 *
	 * @param array<string, mixed> $data Data.
	 * @return list<array<string, mixed>>
	 */
	public static function amount_variants( array $data ): array {
		$out = array( $data );
		if ( is_int( $data['amount'] ?? null ) || is_float( $data['amount'] ?? null ) ) {
			$minor = Amount::to_minor( $data['amount'] );
			if ( null !== $minor ) {
				$copy           = $data;
				$copy['amount'] = Amount::format( $minor );
				$out[]          = $copy;
			}
		}

		return $out;
	}

	/**
	 * Signed answer (SR-WFP-18) [S40]: time = Unix seconds of this server.
	 *
	 * @param string $reference Reference as received.
	 * @param string $key       Key of the mode.
	 * @return array{status: int, body: array<string, mixed>}
	 */
	public function accept( string $reference, string $key ): array {
		$answer              = array(
			'orderReference' => $reference,
			'status'         => 'accept',
			'time'           => time(),
		);
		$answer['signature'] = (string) Signature::sign( $answer, Signature::ANSWER, $key );

		return array(
			'status' => 200,
			'body'   => $answer,
		);
	}

	/**
	 * Invalid request: count it, log (throttled), answer 400 or 429. Never "accept".
	 *
	 * @param string $ip     Client IP.
	 * @param int    $status HTTP status.
	 * @param string $reason Reason code.
	 * @param string $tx     Claimed status (cleaned) for the callback list.
	 * @return array{status: int, body: array<string, mixed>}
	 */
	private function invalid( string $ip, int $status, string $reason, string $tx ): array {
		$blocked = $this->limiter->blocked( 'callback', $ip );
		$this->limiter->hit( 'callback', $ip );

		if ( 'signature' === $reason ) {
			Stats::callback( 0, '' === $tx ? 'unknown' : $tx, false );
		}

		Log::public_event( 'wayforpay.callback.invalid', 'Invalid callback rejected.', array( 'reason' => $reason ), $ip );

		return array(
			'status' => $blocked ? 429 : $status,
			'body'   => array( 'status' => 'error' ),
		);
	}
}
