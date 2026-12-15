<?php
/**
 * Starts a payment: new attempt, Purchase with behavior=offline, safe redirect (spec §4.1).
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
 * Result: a redirect URL (the hosted payment page or the fallback page), or null on failure.
 */
class PaymentStarter {

	/**
	 * Reason code "Duplicate Order ID" (sandbox 2026-12-15): the module makes one new attempt.
	 */
	private const DUPLICATE = '1112';

	/**
	 * Internal result: try once more with a new reference.
	 */
	private const RETRY = 'retry';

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
	 * Constructor.
	 *
	 * @param Config $config Config.
	 * @param Http   $http   HTTP client.
	 */
	public function __construct( Config $config, Http $http ) {
		$this->config = $config;
		$this->http   = $http;
	}

	/**
	 * Starts the payment and returns the redirect URL, or null.
	 *
	 * @param \WC_Order $order Order (stored; this method saves it).
	 */
	public function start( \WC_Order $order ): ?string {
		$mode     = $this->config->mode();
		$language = PurchaseBuilder::language( $order, $this->config->language_mode() );
		$builder  = new PurchaseBuilder( $this->config );

		$result = $this->attempt( $order, $mode, $language, $builder, true );
		if ( self::RETRY === $result ) {
			$result = $this->attempt( $order, $mode, $language, $builder, false );
		}

		return '' === $result || self::RETRY === $result ? null : $result;
	}

	/**
	 * One attempt: new reference, Purchase call, answer check.
	 *
	 * @param \WC_Order       $order     Order.
	 * @param string          $mode      Mode.
	 * @param string          $language  Language.
	 * @param PurchaseBuilder $builder   Builder.
	 * @param bool            $can_retry A duplicate reference may get one more attempt.
	 * @return string Redirect URL, "" on failure, or RETRY.
	 */
	private function attempt( \WC_Order $order, string $mode, string $language, PurchaseBuilder $builder, bool $can_retry ): string {
		$reference = OrderState::new_attempt( $order, $mode, time() );
		$fields    = $builder->build( $order, $reference, $mode, $language );
		if ( null === $fields ) {
			$order->save();
			Log::error( 'wayforpay.purchase.build', 'Purchase request cannot be built (credentials or amount).', array( 'order_id' => $order->get_id() ) );
			return '';
		}

		$order->add_order_note( $this->attempt_note( $mode, $reference ) );
		$order->save();

		$response = $this->http->post_form( Keys::URL_PAY_OFFLINE, $fields );
		$answer   = $response['json'];

		if ( null === $answer ) {
			// Network error or no JSON: the fallback page posts a new signed attempt from the browser.
			Log::warning(
				'wayforpay.purchase.fallback',
				'No JSON answer from WayForPay. The fallback page is used.',
				array(
					'order_id' => $order->get_id(),
					'status'   => $response['code'],
				)
			);
			return self::fallback_url( $order );
		}

		$url = $answer['url'] ?? null;
		if ( is_string( $url ) ) {
			if ( self::is_allowed_redirect( $url ) ) {
				return $url;
			}
			Log::error( 'wayforpay.purchase.redirect', 'Purchase answer URL is not a WayForPay HTTPS URL. The fallback page is used.', array( 'order_id' => $order->get_id() ) );
			return self::fallback_url( $order );
		}

		$code = Text::cut( Text::display( $answer['reasonCode'] ?? '' ), 10 );
		if ( self::DUPLICATE === $code && $can_retry ) {
			return self::RETRY;
		}

		Log::error(
			'wayforpay.purchase.declined',
			'WayForPay declined the Purchase request.',
			array(
				'order_id'    => $order->get_id(),
				'reason_code' => $code,
			)
		);
		/* translators: 1: reason code, 2: reason text from WayForPay. */
		$order->add_order_note( (string) sprintf( __( 'WayForPay declined the payment request: code %1$s %2$s.', 'dextora-wayforpay' ), $code, Text::display( $answer['reason'] ?? '' ) ) );
		$order->save();

		return '';
	}

	/**
	 * Signed form fields for the fallback page: a new attempt with the current order values
	 * (threat model 3-T). Null when the fields cannot be built.
	 *
	 * @param \WC_Order $order Order.
	 * @return array<string, mixed>|null
	 */
	public function fallback_fields( \WC_Order $order ): ?array {
		$mode      = $this->config->mode();
		$reference = OrderState::new_attempt( $order, $mode, time() );
		$fields    = ( new PurchaseBuilder( $this->config ) )->build( $order, $reference, $mode, PurchaseBuilder::language( $order, $this->config->language_mode() ) );
		if ( null !== $fields ) {
			$order->add_order_note( $this->attempt_note( $mode, $reference ) );
		}
		$order->save();

		return $fields;
	}

	/**
	 * SR-WFP-06: https and a host of the allowlist (W-2 default: secure.wayforpay.com only).
	 *
	 * @param string $url URL.
	 */
	public static function is_allowed_redirect( string $url ): bool {
		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || 'https' !== strtolower( $parts['scheme'] ?? '' ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['port'] ) ) {
			return false;
		}

		return in_array( strtolower( $parts['host'] ?? '' ), Keys::REDIRECT_HOSTS, true );
	}

	/**
	 * Fallback page URL "/?dextora-wayforpay-pay=<order key>".
	 *
	 * @param \WC_Order $order Order.
	 */
	public static function fallback_url( \WC_Order $order ): string {
		return add_query_arg( Keys::QUERY_PAY, rawurlencode( $order->get_order_key() ), home_url( '/' ) );
	}

	/**
	 * Note of a payment attempt (threat model 2-R).
	 *
	 * @param string $mode      Mode.
	 * @param string $reference Reference.
	 */
	private function attempt_note( string $mode, string $reference ): string {
		/* translators: %s: payment reference. */
		$text = (string) sprintf( __( 'WayForPay payment started. Reference %s.', 'dextora-wayforpay' ), $reference );

		return Keys::MODE_TEST === $mode ? __( 'TEST', 'dextora-wayforpay' ) . ': ' . $text : $text;
	}
}
