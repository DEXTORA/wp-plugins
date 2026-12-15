<?php
/**
 * CHECK_STATUS on admin click and by scheduled jobs (spec §7.3, SR-WFP-26, SR-WFP-28) [S43].
 *
 * @package Dextora\WayForPay
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Payments;

use Dextora\WayForPay\Support\Config;
use Dextora\WayForPay\Support\Keys;
use Dextora\WayForPay\Support\Log;

defined( 'ABSPATH' ) || exit;

/**
 * The answer must carry a valid signature (callback field order, confirmed in the sandbox
 * 2026-12-15). Then it goes through the same status map as a callback.
 *
 * Scheduled checks (threat model 9-D proposal, accepted 2026-12-15): one Action Scheduler job per
 * order; the first after the setting "status check after" (default 30 min), then 2 h and 24 h;
 * at most 3; none for orders older than 7 days. Action Scheduler runs the jobs in batches.
 */
class StatusChecker {

	public const MAX_CHECKS = 3;
	public const MAX_AGE    = 7 * DAY_IN_SECONDS;

	/**
	 * Result: answer applied.
	 */
	public const OK = 'ok';

	/**
	 * Result: the provider does not know the reference (reason code 1127, sandbox 2026-12-15).
	 */
	public const NOT_FOUND = 'not_found';

	/**
	 * Result: network error, bad answer, bad signature or no credentials.
	 */
	public const ERROR = 'error';

	/**
	 * Config.
	 *
	 * @var Config
	 */
	private Config $config;

	/**
	 * HTTP client.
	 *
	 * @var Http
	 */
	private Http $http;

	/**
	 * Applier.
	 *
	 * @var StatusApplier
	 */
	private StatusApplier $applier;

	/**
	 * Constructor.
	 *
	 * @param Config        $config  Config.
	 * @param Http          $http    HTTP client.
	 * @param StatusApplier $applier Applier.
	 */
	public function __construct( Config $config, Http $http, StatusApplier $applier ) {
		$this->config  = $config;
		$this->http    = $http;
		$this->applier = $applier;
	}

	/**
	 * Calls CHECK_STATUS for the current reference of an order and applies the answer.
	 *
	 * @param \WC_Order $order Order.
	 * @return string OK, NOT_FOUND or ERROR.
	 */
	public function check( \WC_Order $order ): string {
		$reference = OrderState::reference( $order );
		$mode      = OrderState::mode( $order );
		if ( '' === $reference || '' === $mode ) {
			return self::ERROR;
		}

		$answer = $this->call( $reference, $mode );
		if ( null === $answer ) {
			return self::ERROR;
		}

		if ( '1127' === Signature::scalar( $answer['reasonCode'] ?? '' ) ) {
			return self::NOT_FOUND;
		}

		$event  = PaymentEvent::from_verified( $answer, $mode, PaymentEvent::SOURCE_CHECK );
		$result = $this->applier->apply( $order->get_id(), $event );

		return StatusApplier::LOCKED === $result ? self::ERROR : self::OK;
	}

	/**
	 * Calls CHECK_STATUS and verifies the answer.
	 *
	 * @param string $reference Reference.
	 * @param string $mode      Mode.
	 * @return array<string, mixed>|null Verified answer, or null.
	 */
	public function call( string $reference, string $mode ): ?array {
		$key     = $this->config->secret( $mode );
		$account = $this->config->account( $mode );
		if ( null === $key || '' === $account ) {
			return null;
		}

		$request                      = array(
			'transactionType' => 'CHECK_STATUS',
			'merchantAccount' => $account,
			'orderReference'  => $reference,
			'apiVersion'      => 1,
		);
		$request['merchantSignature'] = Signature::sign( $request, Signature::CHECK, $key );

		$response = $this->http->post_json( Keys::URL_API, $request );
		$answer   = $response['json'];
		if ( ! $response['ok'] || null === $answer ) {
			return null;
		}

		if ( ( $answer['orderReference'] ?? null ) !== $reference || ! is_string( $answer['merchantAccount'] ?? null ) || ! hash_equals( $account, $answer['merchantAccount'] ) ) {
			Log::warning( 'wayforpay.check.answer', 'CHECK_STATUS answer without the expected account or reference.', array( 'reason_code' => Text::cut( Text::display( $answer['reasonCode'] ?? '' ), 10 ) ) );
			return null;
		}

		$valid = false;
		foreach ( CallbackProcessor::amount_variants( $answer ) as $variant ) {
			if ( Signature::equals( Signature::sign( $variant, Signature::CALLBACK, $key ), $answer['merchantSignature'] ?? null ) ) {
				$valid = true;
				break;
			}
		}
		if ( ! $valid ) {
			Log::error( 'wayforpay.check.signature', 'CHECK_STATUS answer has no valid signature. Ignored.', array() );
			return null;
		}

		return $answer;
	}

	/**
	 * Schedules the first check after a payment start.
	 *
	 * @param int $order_id Order id.
	 * @param int $delay    Delay in seconds.
	 */
	public static function schedule( int $order_id, int $delay ): void {
		if ( ! function_exists( 'as_schedule_single_action' ) ) {
			return;
		}

		$args = array( $order_id );
		if ( function_exists( 'as_has_scheduled_action' ) && as_has_scheduled_action( Keys::HOOK_CHECK, $args, Keys::AS_GROUP ) ) {
			if ( function_exists( 'as_unschedule_all_actions' ) && $delay <= MINUTE_IN_SECONDS ) {
				as_unschedule_all_actions( Keys::HOOK_CHECK, $args, Keys::AS_GROUP );
			} else {
				return;
			}
		}

		as_schedule_single_action( time() + max( 1, $delay ), Keys::HOOK_CHECK, $args, Keys::AS_GROUP );
	}

	/**
	 * Scheduled job.
	 *
	 * @param mixed $order_id Order id.
	 */
	public function run_scheduled( $order_id ): void {
		$order = is_numeric( $order_id ) ? wc_get_order( (int) $order_id ) : false;
		if ( ! $order instanceof \WC_Order || Keys::GATEWAY_ID !== $order->get_payment_method() ) {
			return;
		}

		$created = $order->get_date_created();
		if ( null === $created || $created->getTimestamp() < time() - self::MAX_AGE ) {
			return;
		}

		$refund_open = '' !== OrderState::meta( $order, Keys::META_REFUND_UNKNOWN );
		if ( ! $refund_open && ! $order->has_status( array( 'pending', 'on-hold', 'failed' ) ) && ! $order->is_paid() ) {
			return;
		}

		$count = (int) OrderState::meta( $order, Keys::META_CHECKS ) + 1;
		$order->update_meta_data( Keys::META_CHECKS, (string) $count );
		$order->save();

		$this->check( $order );

		$fresh = OrderState::fresh( $order->get_id() );
		if ( null === $fresh || $count >= self::MAX_CHECKS || ! $fresh->has_status( array( 'pending', 'on-hold' ) ) ) {
			return;
		}

		self::schedule( $fresh->get_id(), 1 === $count ? 2 * HOUR_IN_SECONDS : DAY_IN_SECONDS );
	}
}
