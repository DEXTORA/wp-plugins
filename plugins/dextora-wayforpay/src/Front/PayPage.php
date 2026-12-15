<?php
/**
 * Fallback payment page "/?dextora-wayforpay-pay=<order key>" (spec §4.1 step 3, SR-WFP-07).
 *
 * @package Dextora\WayForPay
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Front;

use Dextora\WayForPay\Plugin;
use Dextora\WayForPay\Support\Keys;
use Dextora\WayForPay\Support\Log;
use Dextora\WayForPay\Support\RateLimiter;

defined( 'ABSPATH' ) || exit;

/**
 * A minimal page with a signed form that posts to https://secure.wayforpay.com/pay. The page
 * loads no theme and no third-party script; it holds the signature, never the key (spec §11).
 * Each visit makes a new attempt with the current order values (threat model 3-T).
 */
final class PayPage {

	/**
	 * Adds the hook.
	 */
	public function register(): void {
		add_filter( 'query_vars', array( $this, 'query_vars' ), 10, 1 );
		add_action( 'template_redirect', array( $this, 'maybe_render' ), 1, 0 );
	}

	/**
	 * Public query variable of the page.
	 *
	 * @param mixed $vars Query variables.
	 * @return mixed
	 */
	public function query_vars( $vars ) {
		if ( is_array( $vars ) ) {
			$vars[] = Keys::QUERY_PAY;
		}

		return $vars;
	}

	/**
	 * Renders the page when the query argument is present.
	 */
	public function maybe_render(): void {
		$raw = get_query_var( Keys::QUERY_PAY, '' );
		if ( ! is_string( $raw ) || '' === $raw ) {
			return;
		}

		// The order key is the access check of this public page (no nonce: guests open it after checkout).
		$order = self::order_for_key( sanitize_text_field( $raw ) );

		self::headers();

		if ( null === $order ) {
			$ip = RateLimiter::client_ip();
			$rl = new RateLimiter();
			$rl->hit( 'public', $ip );
			Log::public_event( 'wayforpay.pay_page.denied', 'Fallback payment page: unknown order key.', array(), $ip );
			status_header( $rl->blocked( 'public', $ip ) ? 429 : 404 );
			wp_die( esc_html__( 'This payment link is not valid.', 'dextora-wayforpay' ), '', array( 'response' => $rl->blocked( 'public', $ip ) ? 429 : 404 ) );
		}

		$fields = Plugin::instance()->starter()->fallback_fields( $order );
		if ( null === $fields ) {
			wp_die( esc_html__( 'The payment cannot start now. Try again later.', 'dextora-wayforpay' ), '', array( 'response' => 503 ) );
		}

		$this->render( $fields );
		exit;
	}

	/**
	 * Order for a key: this gateway, status pending or failed; compare with hash_equals.
	 *
	 * @param string $key Order key.
	 */
	public static function order_for_key( string $key ): ?\WC_Order {
		if ( 1 !== preg_match( '/^wc_order_[A-Za-z0-9]{1,40}$/D', $key ) ) {
			return null;
		}

		$order = wc_get_order( wc_get_order_id_by_order_key( $key ) );
		if ( ! $order instanceof \WC_Order || ! hash_equals( $order->get_order_key(), $key ) ) {
			return null;
		}

		if ( Keys::GATEWAY_ID !== $order->get_payment_method() || ! $order->has_status( array( 'pending', 'failed' ) ) ) {
			return null;
		}

		return $order;
	}

	/**
	 * Private, no-store, no-referrer, noindex (threat model 3-I).
	 */
	public static function headers(): void {
		if ( headers_sent() ) {
			return;
		}
		nocache_headers();
		header( 'Cache-Control: no-store, no-cache, must-revalidate, private' );
		header( 'Referrer-Policy: no-referrer' );
		header( 'X-Robots-Tag: noindex, nofollow' );
		header( 'X-Content-Type-Options: nosniff' );
		if ( function_exists( 'wc_maybe_define_constant' ) ) {
			wc_maybe_define_constant( 'DONOTCACHEPAGE', true );
		}
	}

	/**
	 * Prints the page. Every value is escaped; no request value is printed (threat model 3-E).
	 *
	 * @param array<string, mixed> $fields Signed fields.
	 */
	private function render( array $fields ): void {
		$lang = get_bloginfo( 'language' );
		echo '<!DOCTYPE html><html lang="' . esc_attr( $lang ) . '"><head><meta charset="utf-8"><meta name="robots" content="noindex,nofollow"><meta name="referrer" content="no-referrer"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . esc_html__( 'Payment', 'dextora-wayforpay' ) . '</title></head><body>';
		echo '<form id="dextora-wayforpay-form" method="post" action="' . esc_url( Keys::URL_PAY ) . '" accept-charset="utf-8">';
		foreach ( $fields as $name => $value ) {
			foreach ( is_array( $value ) ? $value : array( $value ) as $item ) {
				$input = is_array( $value ) ? $name . '[]' : $name;
				echo '<input type="hidden" name="' . esc_attr( $input ) . '" value="' . esc_attr( is_scalar( $item ) ? (string) $item : '' ) . '">';
			}
		}
		echo '<p>' . esc_html__( 'You are going to the WayForPay payment page.', 'dextora-wayforpay' ) . '</p>';
		echo '<button type="submit">' . esc_html__( 'Continue to payment', 'dextora-wayforpay' ) . '</button></form>';
		wp_print_script_tag(
			array(
				'src' => esc_url( plugins_url( 'assets/js/pay-page.js', \Dextora\WayForPay\FILE ) . '?ver=' . \Dextora\WayForPay\VERSION ),
				'id'  => 'dextora-wayforpay-pay-page',
			)
		);
		echo '</body></html>';
	}
}
