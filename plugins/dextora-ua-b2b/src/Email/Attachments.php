<?php
/**
 * Invoice PDF as an e-mail attachment (spec §4.3; SR-B2B-23).
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Email;

use Dextora\B2B\Invoice\InvoiceService;
use Dextora\B2B\Plugin;
use Dextora\B2B\Support\Keys;

defined( 'ABSPATH' ) || exit;

/**
 * Attaches only for the allowlisted e-mail ids and only the invoice of the e-mail's own order.
 * A build failure sends the e-mail without the attachment; InvoiceService adds the note.
 */
final class Attachments {

	/**
	 * Module.
	 *
	 * @var Plugin
	 */
	private Plugin $plugin;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Module.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Adds the hook.
	 */
	public function register(): void {
		add_filter( 'woocommerce_email_attachments', array( $this, 'attach' ), 10, 3 );
	}

	/**
	 * E-mail ids → setting that switches the attachment.
	 *
	 * @return array<string, string>
	 */
	public static function allowlist(): array {
		return array(
			Keys::EMAIL_ON_HOLD => 'email_attach_on_hold',
			Keys::EMAIL_INVOICE => 'email_attach_invoice',
		);
	}

	/**
	 * Filter callback.
	 *
	 * @param mixed $attachments Attachments.
	 * @param mixed $email_id    E-mail id.
	 * @param mixed $wc_object   E-mail object (the order for order e-mails).
	 * @return mixed
	 */
	public function attach( $attachments, $email_id, $wc_object = null ) {
		if ( ! is_array( $attachments ) || ! is_string( $email_id ) || ! $wc_object instanceof \WC_Order ) {
			return $attachments;
		}

		$allow = self::allowlist();
		if ( ! isset( $allow[ $email_id ] ) || ! InvoiceService::is_invoice_order( $wc_object ) ) {
			return $attachments;
		}

		$settings = $this->plugin->settings();
		if ( true !== ( $settings[ $allow[ $email_id ] ] ?? false ) ) {
			return $attachments;
		}

		$path = $this->plugin->invoices()->file( $wc_object, true, 'email' );
		if ( null !== $path ) {
			$attachments[] = $path;
		}

		return $attachments;
	}
}
