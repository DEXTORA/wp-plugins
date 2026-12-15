<?php
/**
 * Invoice lifecycle: number, build, file, "outdated" flag (spec §6, §9; SR-B2B-15, SR-B2B-27).
 *
 * @package Dextora\B2B
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Invoice;

use Dextora\B2B\Support\Keys;
use Dextora\B2B\Support\Log;
use Dextora\B2B\Support\Meta;

defined( 'ABSPATH' ) || exit;

/**
 * One build per order: a lock per order blocks parallel builds; the file is reused until an
 * admin regenerates it. The number is assigned once, at the first build, and kept.
 */
final class InvoiceService {

	/**
	 * Lock lifetime in seconds.
	 */
	public const LOCK_TTL = 120;

	/**
	 * Settings provider.
	 *
	 * @var callable(): array<string, mixed>
	 */
	private $settings;

	/**
	 * Number sequence.
	 *
	 * @var Sequence
	 */
	private Sequence $sequence;

	/**
	 * Data builder.
	 *
	 * @var InvoiceBuilder
	 */
	private InvoiceBuilder $builder;

	/**
	 * QR factory.
	 *
	 * @var QrFactory
	 */
	private QrFactory $qr;

	/**
	 * PDF renderer.
	 *
	 * @var PdfRenderer
	 */
	private PdfRenderer $renderer;

	/**
	 * File storage.
	 *
	 * @var Storage
	 */
	private Storage $storage;

	/**
	 * Constructor.
	 *
	 * @param callable       $settings Settings provider.
	 * @param Sequence       $sequence Sequence.
	 * @param InvoiceBuilder $builder  Builder.
	 * @param QrFactory      $qr       QR factory.
	 * @param PdfRenderer    $renderer Renderer.
	 * @param Storage        $storage  Storage.
	 * @phpstan-param callable(): array<string, mixed> $settings
	 */
	public function __construct( callable $settings, Sequence $sequence, InvoiceBuilder $builder, QrFactory $qr, PdfRenderer $renderer, Storage $storage ) {
		$this->settings = $settings;
		$this->sequence = $sequence;
		$this->builder  = $builder;
		$this->qr       = $qr;
		$this->renderer = $renderer;
		$this->storage  = $storage;
	}

	/**
	 * Storage of the files.
	 */
	public function storage(): Storage {
		return $this->storage;
	}

	/**
	 * True when the order is an invoice order (paid with the module gateway).
	 *
	 * @param \WC_Order $order Order.
	 */
	public static function is_invoice_order( \WC_Order $order ): bool {
		return Keys::GATEWAY_ID === $order->get_payment_method();
	}

	/**
	 * Invoice number of the order, or "" when none is assigned.
	 *
	 * @param \WC_Order $order Order.
	 */
	public static function number( \WC_Order $order ): string {
		$number = $order->get_meta( Keys::META_INVOICE_NUMBER, true );

		return is_string( $number ) ? $number : '';
	}

	/**
	 * Assigns the number once (spec §6). Returns the number, or "" on failure.
	 *
	 * @param \WC_Order $order Order.
	 */
	public function assign_number( \WC_Order $order ): string {
		$number = self::number( $order );
		if ( '' !== $number ) {
			return $number;
		}

		if ( ! $this->lock( $order->get_id() ) ) {
			return '';
		}

		try {
			return $this->assign_locked( $order );
		} finally {
			$this->unlock( $order->get_id() );
		}
	}

	/**
	 * Builds the PDF and stores it. Returns the absolute path, or null on failure.
	 *
	 * @param \WC_Order $order   Order.
	 * @param string    $reason  "checkout", "email", "download", "background" or "regenerate".
	 * @param int       $user_id User who asked (0 = system).
	 * @throws \RuntimeException Never to the caller: caught inside, logged, noted on the order.
	 */
	public function generate( \WC_Order $order, string $reason, int $user_id = 0 ): ?string {
		$order_id = $order->get_id();

		if ( ! $this->lock( $order_id ) ) {
			// Another request builds this invoice now (SR-B2B-27): use its file when ready.
			return $this->storage->resolve( $order->get_meta( Keys::META_INVOICE_FILE, true ) );
		}

		try {
			$number = $this->assign_locked( $order );
			if ( '' === $number ) {
				throw new \RuntimeException( 'number' );
			}

			$settings = ( $this->settings )();
			$date     = Meta::text( $order, Keys::META_INVOICE_DATE );
			$data     = $this->builder->build( $order, $settings, $number, $date );

			list( $payload, $qr_error ) = $this->qr->build( $data, $settings );
			$image                      = null === $payload ? null : $this->qr->image( $payload );
			if ( null !== $payload && null === $image ) {
				$qr_error = 'render';
			}

			$pdf = $this->renderer->render(
				$data,
				$image,
				is_int( $settings['logo'] ?? null ) ? $settings['logo'] : 0,
				is_int( $settings['signature_image'] ?? null ) ? $settings['signature_image'] : 0
			);

			$name = $this->storage->write( $pdf );
			if ( null === $name ) {
				throw new \RuntimeException( 'storage' );
			}

			$old = $order->get_meta( Keys::META_INVOICE_FILE, true );
			$order->update_meta_data( Keys::META_INVOICE_FILE, $name );
			$order->update_meta_data( Keys::META_PAYEE_HASH, InvoiceBuilder::payee_hash( $settings ) );
			$order->update_meta_data( Keys::META_ORDER_HASH, InvoiceBuilder::content_hash( $data ) );
			$order->update_meta_data( Keys::META_QR_ERROR, ( '' === $qr_error || QrFactory::ERROR_DISABLED === $qr_error ) ? '' : $qr_error );
			$order->save();

			if ( is_string( $old ) && '' !== $old && $old !== $name ) {
				$this->storage->delete( $old );
			}

			$this->notes( $order, $number, $reason, $user_id, $qr_error );

			Log::info(
				'invoice.generated',
				'Invoice generated.',
				array(
					'order_id' => $order_id,
					'reason'   => $reason,
					'user_id'  => $user_id,
					'qr'       => '' === $qr_error ? 'yes' : $qr_error,
				)
			);

			$path = $this->storage->resolve( $name );

			if ( null !== $path ) {
				/**
				 * Fires after an invoice PDF is generated.
				 *
				 * @param \WC_Order $order Order.
				 * @param string    $path  Absolute path of the PDF (private folder; never link it).
				 */
				do_action( 'dextora_ua_b2b_invoice_generated', $order, $path );
			}

			return $path;
		} catch ( \Throwable $e ) {
			Log::error(
				'invoice.failed',
				'Invoice generation failed.',
				array(
					'order_id' => $order_id,
					'reason'   => $reason,
					'error'    => self::error_code( $e ),
				)
			);
			$order->add_order_note( __( 'The invoice could not be generated. See the DEXTORA log for details.', 'dextora-ua-b2b' ) );

			return null;
		} finally {
			$this->unlock( $order_id );
		}
	}

	/**
	 * Path of the stored PDF; builds it when it is missing and $build is true.
	 *
	 * @param \WC_Order $order  Order.
	 * @param bool      $build  Build when missing.
	 * @param string    $reason Reason for a build.
	 */
	public function file( \WC_Order $order, bool $build = true, string $reason = 'download' ): ?string {
		$path = $this->storage->resolve( $order->get_meta( Keys::META_INVOICE_FILE, true ) );
		if ( null !== $path || ! $build ) {
			return $path;
		}

		return $this->generate( $order, $reason );
	}

	/**
	 * True when the payee details or the order content differ from the snapshot at generation.
	 *
	 * @param \WC_Order $order Order.
	 */
	public function is_outdated( \WC_Order $order ): bool {
		$number = self::number( $order );
		if ( '' === $number || '' === Meta::text( $order, Keys::META_INVOICE_FILE ) ) {
			return false;
		}

		$settings = ( $this->settings )();
		if ( InvoiceBuilder::payee_hash( $settings ) !== $order->get_meta( Keys::META_PAYEE_HASH, true ) ) {
			return true;
		}

		$data = $this->builder->build( $order, $settings, $number, Meta::text( $order, Keys::META_INVOICE_DATE ) );

		return InvoiceBuilder::content_hash( $data ) !== $order->get_meta( Keys::META_ORDER_HASH, true );
	}

	/**
	 * Schedules a background build (no e-mail waits for it, SR-B2B-27).
	 *
	 * @param int $order_id Order id.
	 */
	public static function schedule( int $order_id ): void {
		if ( function_exists( 'as_enqueue_async_action' ) ) {
			as_enqueue_async_action( Keys::HOOK_BUILD, array( $order_id ), Keys::AS_GROUP, true );
			return;
		}

		wp_schedule_single_event( time(), Keys::HOOK_BUILD, array( $order_id ) );
	}

	/**
	 * Background build callback.
	 *
	 * @param mixed $order_id Order id.
	 */
	public function run_scheduled( $order_id ): void {
		$order = wc_get_order( is_numeric( $order_id ) ? (int) $order_id : 0 );
		if ( $order instanceof \WC_Order && self::is_invoice_order( $order ) ) {
			$this->file( $order, true, 'background' );
		}
	}

	/**
	 * Assigns the number while the caller holds the lock.
	 *
	 * @param \WC_Order $order Order.
	 */
	private function assign_locked( \WC_Order $order ): string {
		// Re-read from the database: another request may have assigned it.
		$fresh = wc_get_order( $order->get_id() );
		if ( $fresh instanceof \WC_Order ) {
			$stored = self::number( $fresh );
			if ( '' !== $stored ) {
				$order->update_meta_data( Keys::META_INVOICE_NUMBER, $stored );
				$order->update_meta_data( Keys::META_INVOICE_DATE, Meta::text( $fresh, Keys::META_INVOICE_DATE ) );
				return $stored;
			}
		}

		$settings = ( $this->settings )();
		$first    = isset( $settings['invoice_next_number'] ) && is_int( $settings['invoice_next_number'] ) ? $settings['invoice_next_number'] : 1;
		$next     = $this->sequence->next( $first );
		if ( $next <= 0 ) {
			return '';
		}

		$prefix = isset( $settings['invoice_prefix'] ) && is_string( $settings['invoice_prefix'] ) ? $settings['invoice_prefix'] : '';
		$number = $prefix . $next;

		$order->update_meta_data( Keys::META_INVOICE_NUMBER, $number );
		$order->update_meta_data( Keys::META_INVOICE_DATE, (string) wp_date( 'Y-m-d' ) );
		$order->save();

		return $number;
	}

	/**
	 * Order notes of a build.
	 *
	 * @param \WC_Order $order    Order.
	 * @param string    $number   Invoice number.
	 * @param string    $reason   Reason.
	 * @param int       $user_id  User id.
	 * @param string    $qr_error QR error code.
	 */
	private function notes( \WC_Order $order, string $number, string $reason, int $user_id, string $qr_error ): void {
		if ( 'regenerate' === $reason ) {
			/* translators: 1: invoice number, 2: user id. */
			$order->add_order_note( sprintf( __( 'Invoice №%1$s regenerated by user #%2$d.', 'dextora-ua-b2b' ), $number, $user_id ) );
		} else {
			/* translators: %s: invoice number. */
			$order->add_order_note( (string) sprintf( __( 'Invoice №%s generated.', 'dextora-ua-b2b' ), $number ) );
		}

		if ( '' !== $qr_error && QrFactory::ERROR_DISABLED !== $qr_error ) {
			$text = QrFactory::ERROR_CURRENCY === $qr_error
				? __( 'The invoice has no payment QR code: the NBU QR code supports only UAH.', 'dextora-ua-b2b' )
				/* translators: %s: error code. */
				: sprintf( __( 'The invoice has no payment QR code (error: %s). Check the supplier details and the payment purpose.', 'dextora-ua-b2b' ), $qr_error );
			$order->add_order_note( (string) $text );
			Log::warning(
				'invoice.qr_missing',
				'Invoice built without the QR code.',
				array(
					'order_id' => $order->get_id(),
					'error'    => $qr_error,
				)
			);
		}
	}

	/**
	 * Short error code of an exception (no message text: it may hold data).
	 *
	 * @param \Throwable $e Exception.
	 */
	private static function error_code( \Throwable $e ): string {
		$message = $e->getMessage();

		return $e instanceof \RuntimeException && 1 === preg_match( '/^[a-z_]{1,32}$/D', $message ) ? $message : get_class( $e );
	}

	/**
	 * Takes the per-order lock. add_option() is atomic: the option name is unique.
	 *
	 * @param int $order_id Order id.
	 */
	private function lock( int $order_id ): bool {
		$name = Keys::LOCK_PREFIX . $order_id;

		if ( add_option( $name, (string) ( time() + self::LOCK_TTL ), '', false ) ) {
			return true;
		}

		$until = get_option( $name );
		if ( is_string( $until ) && (int) $until < time() ) {
			delete_option( $name );
			return add_option( $name, (string) ( time() + self::LOCK_TTL ), '', false );
		}

		return false;
	}

	/**
	 * Releases the per-order lock.
	 *
	 * @param int $order_id Order id.
	 */
	private function unlock( int $order_id ): void {
		delete_option( Keys::LOCK_PREFIX . $order_id );
	}
}
