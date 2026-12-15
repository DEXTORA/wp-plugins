<?php
/**
 * Module boot and services (called by the core, MODULE-API.md §3).
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B;

use Dextora\B2B\Admin\OrderActions;
use Dextora\B2B\Admin\OrderBox;
use Dextora\B2B\Admin\OrdersList;
use Dextora\B2B\Admin\PaymentNote;
use Dextora\B2B\Checkout\BlockCheckout;
use Dextora\B2B\Checkout\BusinessInput;
use Dextora\B2B\Checkout\ClassicCheckout;
use Dextora\B2B\Download\DownloadController;
use Dextora\B2B\Download\LinkSigner;
use Dextora\B2B\Download\RateLimiter;
use Dextora\B2B\Email\Attachments;
use Dextora\B2B\Front\CustomerLinks;
use Dextora\B2B\Gateway\BlocksSupport;
use Dextora\B2B\Gateway\InvoiceGateway;
use Dextora\B2B\Invoice\InvoiceBuilder;
use Dextora\B2B\Invoice\InvoiceService;
use Dextora\B2B\Invoice\PdfRenderer;
use Dextora\B2B\Invoice\QrFactory;
use Dextora\B2B\Invoice\Sequence;
use Dextora\B2B\Invoice\Storage;
use Dextora\B2B\Privacy\Privacy;
use Dextora\B2B\Support\Keys;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the services lazily and adds the hooks once.
 */
final class Plugin {

	/**
	 * Instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Invoice service.
	 *
	 * @var InvoiceService|null
	 */
	private ?InvoiceService $invoices = null;

	/**
	 * Settings cache for one request.
	 *
	 * @var array<string, mixed>|null
	 */
	private ?array $settings = null;

	/**
	 * Instance.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Boot callable of the manifest.
	 */
	public static function boot(): void {
		self::instance()->hooks();
	}

	/**
	 * Settings with defaults (cached per request; reset after a save).
	 *
	 * @return array<string, mixed>
	 */
	public function settings(): array {
		if ( null === $this->settings ) {
			$this->settings = SettingsSchema::values();
		}

		return $this->settings;
	}

	/**
	 * Drops the settings cache.
	 */
	public function forget_settings(): void {
		$this->settings = null;
	}

	/**
	 * Invoice service.
	 */
	public function invoices(): InvoiceService {
		if ( null === $this->invoices ) {
			$this->invoices = new InvoiceService(
				array( $this, 'settings' ),
				Sequence::from_globals(),
				new InvoiceBuilder(),
				new QrFactory( \Dextora\Core\Plugin::instance()->nbu_qr() ),
				new PdfRenderer(),
				new Storage()
			);
		}

		return $this->invoices;
	}

	/**
	 * Adds the hooks.
	 */
	private function hooks(): void {
		$settings = array( $this, 'settings' );
		$input    = new BusinessInput( \Dextora\Core\Plugin::instance()->validate() );

		( new ClassicCheckout( $input, $settings ) )->register();
		( new BlockCheckout( $input, $settings ) )->register();

		add_filter( 'woocommerce_payment_gateways', array( $this, 'add_gateway' ), 10, 1 );
		add_action( 'woocommerce_blocks_payment_method_type_registration', array( $this, 'register_block_gateway' ), 10, 1 );

		$download = new DownloadController( $this->invoices(), array( LinkSigner::class, 'from_secrets' ), new RateLimiter() );
		add_action( 'template_redirect', array( $download, 'maybe_serve' ), 1, 0 );

		( new CustomerLinks( $this ) )->register();
		( new Attachments( $this ) )->register();
		( new OrderBox( $this ) )->register();
		( new OrderActions( $this ) )->register();
		( new OrdersList() )->register();
		( new PaymentNote() )->register();
		( new Privacy( $this ) )->register();

		add_action( Keys::HOOK_BUILD, array( $this->invoices(), 'run_scheduled' ), 10, 1 );
		add_action( 'dextora_settings_saved', array( $this, 'on_settings_saved' ), 10, 4 );
	}

	/**
	 * Adds the gateway class.
	 *
	 * @param mixed $gateways Gateway classes.
	 * @return mixed
	 */
	public function add_gateway( $gateways ) {
		if ( is_array( $gateways ) ) {
			$gateways[] = InvoiceGateway::class;
		}

		return $gateways;
	}

	/**
	 * Registers the block checkout integration.
	 *
	 * @param mixed $registry Payment method registry.
	 */
	public function register_block_gateway( $registry ): void {
		if ( is_object( $registry ) && method_exists( $registry, 'register' ) ) {
			$registry->register( new BlocksSupport() );
		}
	}

	/**
	 * After a settings save: moves the number sequence when "Next invoice number" changed.
	 *
	 * @param mixed $owner_id Owner id.
	 * @param mixed $new_values New values.
	 * @param mixed $old_values Old values.
	 * @param mixed $changed  Changed field ids.
	 */
	public function on_settings_saved( $owner_id, $new_values, $old_values, $changed ): void {
		unset( $old_values );
		if ( Keys::MODULE_ID !== $owner_id ) {
			return;
		}

		$this->forget_settings();

		if ( is_array( $changed ) && in_array( 'invoice_next_number', $changed, true ) && is_array( $new_values ) && is_int( $new_values['invoice_next_number'] ?? null ) ) {
			Sequence::from_globals()->start_at( $new_values['invoice_next_number'] );
		}
	}
}
