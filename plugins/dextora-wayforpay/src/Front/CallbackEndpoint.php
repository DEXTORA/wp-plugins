<?php
/**
 * HTTP side of the serviceUrl callback: "?wc-api=dextora_wayforpay" (spec §8).
 *
 * @package Dextora\WayForPay
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay\Front;

use Dextora\WayForPay\Payments\CallbackProcessor;
use Dextora\WayForPay\Support\RateLimiter;

defined( 'ABSPATH' ) || exit;

/**
 * Reads at most 64 KB + 1 byte of the raw body, ignores the logged-in user (SR-WFP-21),
 * sends no-store headers (SR-WFP-20) and the JSON answer, then exits.
 */
final class CallbackEndpoint {

	/**
	 * Processor.
	 *
	 * @var CallbackProcessor
	 */
	private CallbackProcessor $processor;

	/**
	 * Constructor.
	 *
	 * @param CallbackProcessor $processor Processor.
	 */
	public function __construct( CallbackProcessor $processor ) {
		$this->processor = $processor;
	}

	/**
	 * Adds the hook.
	 */
	public function register(): void {
		add_action( 'woocommerce_api_dextora_wayforpay', array( $this, 'handle' ), 10, 0 );
	}

	/**
	 * Handles the request and exits.
	 */
	public function handle(): void {
		$result = $this->result();

		self::send( $result['status'], $result['body'] );
	}

	/**
	 * Result without output (tests call this).
	 *
	 * @return array{status: int, body: array<string, mixed>}
	 */
	public function result(): array {
		// The callback never acts as the browser user (SR-WFP-21).
		wp_set_current_user( 0 );

		if ( function_exists( 'wc_maybe_define_constant' ) ) {
			wc_maybe_define_constant( 'DONOTCACHEPAGE', true );
		}

		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : '';

		return $this->processor->handle( $method, self::raw_body(), RateLimiter::client_ip() );
	}

	/**
	 * Raw request body, at most MAX_BODY + 1 bytes (a longer body fails the size check).
	 */
	public static function raw_body(): string {
		$body = file_get_contents( 'php://input', false, null, 0, CallbackProcessor::MAX_BODY + 1 );

		return is_string( $body ) ? $body : '';
	}

	/**
	 * Sends the JSON answer with no-store headers and ends the request.
	 *
	 * @param int                  $status HTTP status.
	 * @param array<string, mixed> $body   Body.
	 */
	public static function send( int $status, array $body ): void {
		if ( ! headers_sent() ) {
			status_header( $status );
			nocache_headers();
			header( 'Cache-Control: no-store, no-cache, must-revalidate, private' );
			header( 'X-Robots-Tag: noindex' );
		}

		wp_send_json( $body, $status );
	}
}
