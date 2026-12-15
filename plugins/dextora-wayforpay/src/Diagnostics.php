<?php
/**
 * Diagnostic checks of the module (MODULE-API.md §10, SR-WFP-34).
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay;

use Dextora\Core\Diagnostics\Check;
use Dextora\WayForPay\Payments\PurchaseBuilder;
use Dextora\WayForPay\Payments\Reference;
use Dextora\WayForPay\Support\Keys;
use Dextora\WayForPay\Support\Stats;

defined( 'ABSPATH' ) || exit;

/**
 * Local checks, and two remote checks that run only when the admin clicks "Run remote checks":
 * the credentials (CHECK_STATUS for a reference that does not exist) and the callback cache probe.
 * No check shows the secret.
 */
final class Diagnostics {

	/**
	 * Checks.
	 *
	 * @return list<Check>
	 */
	public static function checks(): array {
		return array(
			new Check( 'credentials', __( 'Merchant account and secret key are set', 'dextora-wayforpay' ), array( self::class, 'credentials' ) ),
			new Check( 'mode', __( 'Live mode is on', 'dextora-wayforpay' ), array( self::class, 'mode' ) ),
			new Check( 'currency', __( 'Store currency is supported', 'dextora-wayforpay' ), array( self::class, 'currency' ) ),
			new Check( 'signatures', __( 'Callback signatures in the last 24 hours', 'dextora-wayforpay' ), array( self::class, 'signatures' ) ),
			new Check( 'credentials-remote', __( 'WayForPay accepts the signature of this shop', 'dextora-wayforpay' ), array( self::class, 'credentials_remote' ), true ),
			new Check( 'callback-probe', __( 'The callback URL is not cached', 'dextora-wayforpay' ), array( self::class, 'callback_probe' ), true ),
		);
	}

	/**
	 * Credentials of the current mode.
	 *
	 * @return array{status: string, text: string}
	 */
	public static function credentials(): array {
		$config = Plugin::instance()->config();
		$ok     = $config->has_credentials( $config->mode() );

		return array(
			'status' => $ok ? 'pass' : 'fail',
			'text'   => $ok ? '' : __( 'Enter the merchant login and the secret key of the current mode. Until then the payment method is hidden at checkout.', 'dextora-wayforpay' ),
		);
	}

	/**
	 * Test mode warning.
	 *
	 * @return array{status: string, text: string}
	 */
	public static function mode(): array {
		$test = Plugin::instance()->config()->is_test();

		return array(
			'status' => $test ? 'warn' : 'pass',
			'text'   => $test ? __( 'Test mode is on. Customers do not see the payment method. Turn off test mode before you take real orders.', 'dextora-wayforpay' ) : '',
		);
	}

	/**
	 * Store currency in the supported list.
	 *
	 * @return array{status: string, text: string}
	 */
	public static function currency(): array {
		$currency = function_exists( 'get_woocommerce_currency' ) ? (string) get_woocommerce_currency() : '';
		$ok       = Plugin::instance()->config()->supports_currency( $currency );

		return array(
			'status' => $ok ? 'pass' : 'warn',
			'text'   => $ok ? '' : __( 'The store currency is not in the list "Currencies" of the module. The payment method is hidden at checkout.', 'dextora-wayforpay' ),
		);
	}

	/**
	 * Signature failures in 24 h and the last callback.
	 *
	 * @return array{status: string, text: string}
	 */
	public static function signatures(): array {
		$fails = Stats::failures_24h();
		$list  = Stats::callbacks();
		$last  = array() === $list ? null : $list[ count( $list ) - 1 ];

		$text = null === $last
			? __( 'No callbacks yet.', 'dextora-wayforpay' )
			/* translators: %s: date and time. */
			: (string) sprintf( __( 'Last callback: %s.', 'dextora-wayforpay' ), (string) wp_date( 'Y-m-d H:i:s', $last['time'] ) );

		if ( $fails > 0 ) {
			/* translators: %d: count. */
			$text .= ' ' . sprintf( __( 'Signature failures: %d. Check that the secret key in the module is the same as in the WayForPay merchant cabinet.', 'dextora-wayforpay' ), $fails );
		}

		return array(
			'status' => $fails > 0 ? 'warn' : 'pass',
			'text'   => $text,
		);
	}

	/**
	 * Remote: CHECK_STATUS for a reference that does not exist. "Order Not Found" (1127) with a
	 * valid answer signature = the key is right; "Invalid signature" (1113) = wrong key.
	 *
	 * @return array{status: string, text: string}
	 */
	public static function credentials_remote(): array {
		$config = Plugin::instance()->config();
		$mode   = $config->mode();
		if ( ! $config->has_credentials( $mode ) ) {
			return array(
				'status' => 'fail',
				'text'   => __( 'Credentials are missing.', 'dextora-wayforpay' ),
			);
		}

		$answer = Plugin::instance()->checker()->call( Reference::build( 1, time() ), $mode );
		$ok     = null !== $answer && '1127' === \Dextora\WayForPay\Payments\Signature::scalar( $answer['reasonCode'] ?? '' );

		return array(
			'status' => $ok ? 'pass' : 'fail',
			'text'   => $ok ? '' : __( 'WayForPay did not accept the signature, or did not answer. Check the merchant login and the secret key. See DEXTORA > Log and diagnostics.', 'dextora-wayforpay' ),
		);
	}

	/**
	 * Remote: posts a random probe to the callback URL; a cached answer has another value.
	 *
	 * @return array{status: string, text: string}
	 */
	public static function callback_probe(): array {
		$token    = bin2hex( random_bytes( 16 ) );
		$response = wp_safe_remote_post(
			PurchaseBuilder::callback_url(),
			array(
				'timeout'     => 10,
				'redirection' => 0,
				'headers'     => array( 'Content-Type' => 'application/json' ),
				'body'        => '{"dextora_probe":"' . $token . '"}',
			)
		);
		$body     = is_array( $response ) ? json_decode( (string) wp_remote_retrieve_body( $response ), true, 4 ) : null;
		$ok       = is_array( $body ) && ( $body['probe'] ?? '' ) === $token;

		return array(
			'status' => $ok ? 'pass' : 'fail',
			'text'   => $ok ? '' : __( 'The callback URL did not answer with the module answer. Exclude the URL with "wc-api=dextora_wayforpay" from page caches, CDN caches and firewall rules.', 'dextora-wayforpay' ),
		);
	}
}
