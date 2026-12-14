<?php
/**
 * Invoice download endpoint: ?dextora-ua-b2b-invoice=<id>&exp=<time>&sig=<hmac> (spec §4.3).
 *
 * @package Dextora\B2B
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Download;

use Dextora\B2B\Invoice\InvoiceService;
use Dextora\B2B\Support\Keys;
use Dextora\B2B\Support\Log;

defined( 'ABSPATH' ) || exit;

/**
 * Access (SR-B2B-11): the logged-in order customer, a user with edit_shop_orders, or a valid
 * signed link. Failed checks count per IP; after the limit the answer is 429 (SR-B2B-14).
 * The file path comes only from the order meta through Storage::resolve() (SR-B2B-12).
 */
final class DownloadController {

	/**
	 * Invoice service.
	 *
	 * @var InvoiceService
	 */
	private InvoiceService $invoices;

	/**
	 * Signer factory.
	 *
	 * @var callable(): (LinkSigner|null)
	 */
	private $signer;

	/**
	 * Rate limiter.
	 *
	 * @var RateLimiter
	 */
	private RateLimiter $limiter;

	/**
	 * Constructor.
	 *
	 * @param InvoiceService                $invoices Invoice service.
	 * @param callable(): (LinkSigner|null) $signer   Signer factory.
	 * @param RateLimiter                   $limiter  Rate limiter.
	 */
	public function __construct( InvoiceService $invoices, callable $signer, RateLimiter $limiter ) {
		$this->invoices = $invoices;
		$this->signer   = $signer;
		$this->limiter  = $limiter;
	}

	/**
	 * Hook "template_redirect": serves the file when the query argument is present.
	 */
	public function maybe_serve(): void {
		$order = filter_input( INPUT_GET, Keys::QUERY_ORDER, FILTER_UNSAFE_RAW );
		if ( ! is_string( $order ) ) {
			return;
		}

		$params = array(
			'order' => $order,
			'exp'   => self::query( Keys::QUERY_EXP ),
			'sig'   => self::query( Keys::QUERY_SIG ),
		);

		$result = $this->decide( $params, get_current_user_id(), RateLimiter::client_ip() );
		$this->send( $result );
	}

	/**
	 * Decides the answer. No output, no exit: unit and integration tests call it.
	 *
	 * @param array<string, string> $params  Keys order, exp, sig (raw strings).
	 * @param int                   $user_id Current user id.
	 * @param string                $ip      Client IP.
	 * @return array{status: int, path: string, name: string}
	 */
	public function decide( array $params, int $user_id, string $ip ): array {
		$raw_id   = $params['order'] ?? '';
		$order_id = 1 === preg_match( '/^\d{1,18}$/D', $raw_id ) ? (int) $raw_id : 0;
		$order    = $order_id > 0 ? wc_get_order( $order_id ) : false;

		$allowed = false;
		if ( $order instanceof \WC_Order && InvoiceService::is_invoice_order( $order ) ) {
			$allowed = $this->owner_or_staff( $order, $user_id ) || $this->signed( $order, $params );
		}

		if ( ! $allowed ) {
			$blocked = $this->limiter->blocked( $ip );
			$this->limiter->hit( $ip );
			Log::public_event( $blocked ? 'download.rate_limited' : 'download.denied', 'Invoice download refused.', array( 'order_id' => $order_id ), $ip );

			return self::result( $blocked ? 429 : 403 );
		}

		/**
		 * The order is valid here.
		 *
		 * @var \WC_Order $order
		 */
		$path = $this->invoices->file( $order, true, 'download' );
		if ( null === $path ) {
			return self::result( 404 );
		}

		$number = InvoiceService::number( $order );
		$name   = sanitize_file_name( 'invoice-' . ( '' !== $number ? $number : (string) $order->get_id() ) . '.pdf' );

		return array(
			'status' => 200,
			'path'   => $path,
			'name'   => '' !== $name ? $name : 'invoice.pdf',
		);
	}

	/**
	 * Headers of a PDF answer (SR-B2B-13).
	 *
	 * @param string $name File name.
	 * @return array<string, string>
	 */
	public static function headers( string $name ): array {
		return array(
			'Content-Type'           => 'application/pdf',
			'Content-Disposition'    => 'attachment; filename="' . str_replace( array( '"', '\\', "\r", "\n" ), '', $name ) . '"',
			'X-Content-Type-Options' => 'nosniff',
			'Cache-Control'          => 'private, no-store, max-age=0',
			'X-Robots-Tag'           => 'noindex, nofollow',
		);
	}

	/**
	 * Sends the answer and ends the request.
	 *
	 * @param array{status: int, path: string, name: string} $result Decision.
	 */
	public function send( array $result ): void {
		self::no_cache();

		if ( 200 !== $result['status'] ) {
			status_header( $result['status'] );
			header( 'X-Robots-Tag: noindex, nofollow' );
			wp_die(
				esc_html( 429 === $result['status'] ? __( 'Too many attempts. Try again later.', 'dextora-ua-b2b' ) : __( 'The invoice is not available. Open the link from your order page again.', 'dextora-ua-b2b' ) ),
				esc_html__( 'Invoice', 'dextora-ua-b2b' ),
				array( 'response' => (int) $result['status'] )
			);
		}

		self::stream( $result['path'], $result['name'] );
		exit;
	}

	/**
	 * Streams a PDF file with the headers of SR-B2B-13.
	 *
	 * @param string $path Absolute path (resolved by Storage).
	 * @param string $name File name.
	 */
	public static function stream( string $path, string $name ): void {
		self::no_cache();
		status_header( 200 );
		foreach ( self::headers( $name ) as $header => $value ) {
			header( $header . ': ' . $value );
		}
		$size = filesize( $path );
		if ( false !== $size ) {
			header( 'Content-Length: ' . $size );
		}

		while ( ob_get_level() > 0 ) {
			ob_end_clean();
		}

		$file = new \SplFileObject( $path, 'rb' );
		$file->fpassthru();
	}

	/**
	 * Tells caches not to store this answer: the WordPress no-cache headers (Cache-Control
	 * no-store, private) and the LiteSpeed response header "X-LiteSpeed-Cache-Control: no-cache".
	 */
	private static function no_cache(): void {
		nocache_headers();
		if ( ! headers_sent() ) {
			header( 'X-LiteSpeed-Cache-Control: no-cache' );
		}
	}

	/**
	 * Logged-in order customer or staff with edit_shop_orders.
	 *
	 * @param \WC_Order $order   Order.
	 * @param int       $user_id User id.
	 */
	private function owner_or_staff( \WC_Order $order, int $user_id ): bool {
		if ( $user_id <= 0 ) {
			return false;
		}

		return $order->get_customer_id() === $user_id || user_can( $user_id, 'edit_shop_orders' );
	}

	/**
	 * Valid signed link.
	 *
	 * @param \WC_Order             $order  Order.
	 * @param array<string, string> $params Request values.
	 */
	private function signed( \WC_Order $order, array $params ): bool {
		$signer = ( $this->signer )();

		return null !== $signer && $signer->verify( $order->get_id(), (string) $order->get_order_key(), $params['exp'] ?? '', $params['sig'] ?? '' );
	}

	/**
	 * Error result.
	 *
	 * @param int $status HTTP status.
	 * @return array{status: int, path: string, name: string}
	 */
	private static function result( int $status ): array {
		return array(
			'status' => $status,
			'path'   => '',
			'name'   => '',
		);
	}

	/**
	 * One query value as a string (validated later by format).
	 *
	 * @param string $name Query key.
	 */
	private static function query( string $name ): string {
		$value = filter_input( INPUT_GET, $name, FILTER_UNSAFE_RAW );

		return is_string( $value ) ? $value : '';
	}
}
