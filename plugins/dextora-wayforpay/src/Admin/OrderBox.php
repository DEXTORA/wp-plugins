<?php
/**
 * Order screen box "WayForPay" and the "Check status" action (spec §5, SR-WFP-23, SR-WFP-32).
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Admin;

use Dextora\WayForPay\Payments\OrderState;
use Dextora\WayForPay\Payments\StatusChecker;
use Dextora\WayForPay\Plugin;
use Dextora\WayForPay\Support\Keys;
use Dextora\WayForPay\Support\Log;

defined( 'ABSPATH' ) || exit;

/**
 * HPOS and posts screens. Stored provider text is printed escaped.
 */
final class OrderBox {

	/**
	 * Adds the hooks.
	 */
	public function register(): void {
		add_action( 'add_meta_boxes', array( $this, 'add' ), 30, 0 );
		add_action( 'admin_post_' . Keys::ACTION_CHECK, array( $this, 'check' ), 10, 0 );
		add_action( 'admin_notices', array( $this, 'result_notice' ), 10, 0 );
	}

	/**
	 * Adds the box to the order screen.
	 */
	public function add(): void {
		$screens = array( 'shop_order' );
		if ( function_exists( 'wc_get_page_screen_id' ) ) {
			$screens[] = wc_get_page_screen_id( 'shop-order' );
		}

		foreach ( array_unique( $screens ) as $screen ) {
			add_meta_box( 'dextora-wayforpay', __( 'WayForPay', 'dextora-wayforpay' ), array( $this, 'render' ), $screen, 'side', 'default' );
		}
	}

	/**
	 * Renders the box.
	 *
	 * @param mixed $post_or_order Post (posts storage) or order (HPOS).
	 */
	public function render( $post_or_order ): void {
		$order = $post_or_order instanceof \WC_Order ? $post_or_order : ( $post_or_order instanceof \WP_Post ? wc_get_order( $post_or_order->ID ) : false );
		if ( ! $order instanceof \WC_Order || Keys::GATEWAY_ID !== $order->get_payment_method() ) {
			echo '<p>' . esc_html__( 'This order is not paid with WayForPay.', 'dextora-wayforpay' ) . '</p>';
			return;
		}

		$rows = array(
			__( 'Reference', 'dextora-wayforpay' )      => OrderState::reference( $order ),
			__( 'Mode', 'dextora-wayforpay' )           => Keys::MODE_TEST === OrderState::mode( $order ) ? __( 'Test', 'dextora-wayforpay' ) : __( 'Live', 'dextora-wayforpay' ),
			__( 'Status', 'dextora-wayforpay' )         => OrderState::meta( $order, Keys::META_STATUS ),
			__( 'Reason code', 'dextora-wayforpay' )    => OrderState::meta( $order, Keys::META_REASON_CODE ),
			__( 'Card', 'dextora-wayforpay' )           => OrderState::meta( $order, Keys::META_CARD_MASK ),
			__( 'Payment system', 'dextora-wayforpay' ) => OrderState::meta( $order, Keys::META_PAYMENT_SYSTEM ),
			__( 'Fee', 'dextora-wayforpay' )            => OrderState::meta( $order, Keys::META_FEE ),
		);

		echo '<dl class="dextora-wayforpay-box">';
		foreach ( $rows as $label => $value ) {
			if ( '' === $value ) {
				continue;
			}
			echo '<dt><strong>' . esc_html( $label ) . '</strong></dt><dd>' . esc_html( $value ) . '</dd>';
		}
		echo '</dl>';

		if ( '' !== OrderState::meta( $order, Keys::META_REFUND_UNKNOWN ) ) {
			echo '<p><strong>' . esc_html__( 'The result of a refund is unknown. Click "Check status" before you refund again.', 'dextora-wayforpay' ) . '</strong></p>';
		}

		$history = array_reverse( array_slice( OrderState::history( $order ), -5 ) );
		if ( array() !== $history ) {
			echo '<p><strong>' . esc_html__( 'Last events', 'dextora-wayforpay' ) . '</strong></p><ul>';
			foreach ( $history as $entry ) {
				$time = is_int( $entry['time'] ?? null ) ? (string) wp_date( 'Y-m-d H:i', $entry['time'] ) : '';
				$line = trim( $time . ' ' . self::text( $entry['source'] ?? '' ) . ' ' . self::text( $entry['status'] ?? '' ) . ' ' . self::text( $entry['reason_code'] ?? '' ) );
				echo '<li>' . esc_html( $line ) . '</li>';
			}
			echo '</ul>';
		}

		if ( current_user_can( 'edit_shop_orders' ) && '' !== OrderState::reference( $order ) ) {
			echo '<p><a class="button" href="' . esc_url( self::check_url( $order->get_id() ) ) . '">' . esc_html__( 'Check status', 'dextora-wayforpay' ) . '</a> ';
			echo '<a href="' . esc_url( admin_url( 'admin.php?page=dextora#/logs' ) ) . '">' . esc_html__( 'Open log', 'dextora-wayforpay' ) . '</a></p>';
		}
	}

	/**
	 * URL of the check action (nonce per order).
	 *
	 * @param int $order_id Order id.
	 */
	public static function check_url( int $order_id ): string {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action'   => Keys::ACTION_CHECK,
					'order_id' => $order_id,
				),
				admin_url( 'admin-post.php' )
			),
			Keys::ACTION_CHECK . '_' . $order_id
		);
	}

	/**
	 * Action "Check status": capability, then nonce; then CHECK_STATUS (SR-WFP-23).
	 */
	public function check(): void {
		$raw_id   = filter_input( INPUT_GET, 'order_id', FILTER_VALIDATE_INT );
		$order_id = is_int( $raw_id ) && $raw_id > 0 ? $raw_id : 0;

		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'dextora-wayforpay' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( Keys::ACTION_CHECK . '_' . $order_id );

		$order = wc_get_order( $order_id );
		if ( ! $order instanceof \WC_Order || Keys::GATEWAY_ID !== $order->get_payment_method() ) {
			wp_die( esc_html__( 'Order not found.', 'dextora-wayforpay' ), '', array( 'response' => 404 ) );
		}

		$result = Plugin::instance()->checker()->check( $order );
		Log::info(
			'wayforpay.check.admin',
			'Status check by an admin.',
			array(
				'order_id' => $order_id,
				'result'   => $result,
				'user'     => get_current_user_id(),
			)
		);

		wp_safe_redirect( add_query_arg( 'dextora_wfp_check', rawurlencode( $result ), $order->get_edit_order_url() ) );
		exit;
	}

	/**
	 * Result notice after the redirect (order screen only).
	 */
	public function result_notice(): void {
		// Display only: a fixed message for a fixed value.
		$raw    = filter_input( INPUT_GET, 'dextora_wfp_check', FILTER_UNSAFE_RAW );
		$result = is_string( $raw ) ? sanitize_key( $raw ) : '';

		$texts = array(
			StatusChecker::OK        => __( 'WayForPay status checked. See the order notes.', 'dextora-wayforpay' ),
			StatusChecker::NOT_FOUND => __( 'WayForPay does not know this payment reference. The customer did not open the payment page, or the payment was made in another mode.', 'dextora-wayforpay' ),
			StatusChecker::ERROR     => __( 'The status check failed. See DEXTORA > Log and diagnostics.', 'dextora-wayforpay' ),
		);
		if ( ! isset( $texts[ $result ] ) || ! current_user_can( 'edit_shop_orders' ) ) {
			return;
		}

		echo '<div class="notice notice-info is-dismissible"><p>' . esc_html( $texts[ $result ] ) . '</p></div>';
	}

	/**
	 * Text of a history value.
	 *
	 * @param mixed $value Value.
	 */
	private static function text( $value ): string {
		return is_scalar( $value ) ? (string) $value : '';
	}
}
