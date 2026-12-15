<?php
/**
 * Order-received page text and the status endpoint (spec §4.3, SR-WFP-07, SR-WFP-22).
 *
 * @package Dextora\WayForPay
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Front;

use Dextora\WayForPay\Support\Keys;
use Dextora\WayForPay\Support\Log;
use Dextora\WayForPay\Support\RateLimiter;

defined( 'ABSPATH' ) || exit;

/**
 * The return from WayForPay is not signed. This page never changes the order status and reads
 * no posted field. For a pending order it shows "Payment is processing" and a small script polls
 * the status endpoint every 3 seconds for up to 60 seconds (threat model 7-D proposal).
 */
final class ReturnPage {

	/**
	 * Adds the hooks.
	 */
	public function register(): void {
		add_action( 'woocommerce_thankyou_' . Keys::GATEWAY_ID, array( $this, 'thankyou' ), 10, 1 );
		add_action( 'rest_api_init', array( $this, 'routes' ), 10, 0 );
	}

	/**
	 * Thank-you text for a pending order and the polling script.
	 *
	 * @param mixed $order_id Order id.
	 */
	public function thankyou( $order_id ): void {
		$order = is_numeric( $order_id ) ? wc_get_order( (int) $order_id ) : false;
		if ( ! $order instanceof \WC_Order || ! $order->has_status( array( 'pending', 'on-hold' ) ) ) {
			return;
		}

		wp_enqueue_script( 'dextora-wayforpay-return', plugins_url( 'assets/js/return-status.js', \Dextora\WayForPay\FILE ), array(), \Dextora\WayForPay\VERSION, true );
		wp_localize_script(
			'dextora-wayforpay-return',
			'dextoraWayForPayReturn',
			array(
				'url'     => esc_url_raw( rest_url( Keys::REST_NS . '/order-status' ) ),
				'order'   => $order->get_id(),
				'key'     => $order->get_order_key(),
				'paid'    => __( 'Payment confirmed. Thank you!', 'dextora-wayforpay' ),
				'failed'  => __( 'The payment did not go through. You can try again from your account or choose another payment method.', 'dextora-wayforpay' ),
				'timeout' => __( 'We have not received the payment confirmation yet. We will confirm your order by e-mail.', 'dextora-wayforpay' ),
			)
		);

		echo '<p class="dextora-wayforpay-status" role="status" aria-live="polite">' . esc_html__( 'Payment is processing. This page updates in a few seconds.', 'dextora-wayforpay' ) . '</p>';
	}

	/**
	 * Registers the status route.
	 */
	public function routes(): void {
		register_rest_route(
			Keys::REST_NS,
			'/order-status',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'status' ),
				'permission_callback' => array( $this, 'permission' ),
				'args'                => array(
					'order' => array(
						'type'     => 'integer',
						'required' => true,
						'minimum'  => 1,
					),
					'key'   => array(
						'type'      => 'string',
						'required'  => true,
						'maxLength' => 64,
					),
				),
			)
		);
	}

	/**
	 * Access check: order id + order key (hash_equals), this gateway only. Failures count per IP.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function permission( \WP_REST_Request $request ) {
		$ip = RateLimiter::client_ip();
		$rl = new RateLimiter();
		if ( $rl->blocked( 'public', $ip ) ) {
			return new \WP_Error( 'dextora_wayforpay_rate', __( 'Too many requests.', 'dextora-wayforpay' ), array( 'status' => 429 ) );
		}

		if ( null !== self::order( $request ) ) {
			return true;
		}

		$rl->hit( 'public', $ip );
		Log::public_event( 'wayforpay.status.denied', 'Status endpoint: wrong order or key.', array(), $ip );

		return new \WP_Error( 'dextora_wayforpay_not_found', __( 'Not found.', 'dextora-wayforpay' ), array( 'status' => 404 ) );
	}

	/**
	 * Status enum only: pending, paid or failed. No personal data; no outbound call.
	 *
	 * @param \WP_REST_Request $request Request.
	 */
	public function status( \WP_REST_Request $request ): \WP_REST_Response {
		$order  = self::order( $request );
		$status = 'pending';
		if ( null !== $order && $order->is_paid() ) {
			$status = 'paid';
		} elseif ( null !== $order && $order->has_status( array( 'failed', 'cancelled' ) ) ) {
			$status = 'failed';
		}

		$response = new \WP_REST_Response( array( 'status' => $status ), 200 );
		$response->header( 'Cache-Control', 'no-store, private' );
		$response->header( 'X-Robots-Tag', 'noindex' );

		return $response;
	}

	/**
	 * Order of the request, or null.
	 *
	 * @param \WP_REST_Request $request Request.
	 */
	private static function order( \WP_REST_Request $request ): ?\WC_Order {
		$id  = $request->get_param( 'order' );
		$key = $request->get_param( 'key' );
		if ( ! is_numeric( $id ) || ! is_string( $key ) || '' === $key ) {
			return null;
		}

		$order = wc_get_order( (int) $id );
		if ( ! $order instanceof \WC_Order || Keys::GATEWAY_ID !== $order->get_payment_method() || ! hash_equals( $order->get_order_key(), $key ) ) {
			return null;
		}

		return $order;
	}
}
