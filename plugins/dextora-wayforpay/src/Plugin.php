<?php
/**
 * Module boot and services (called by the core, MODULE-API.md §3).
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay;

use Dextora\WayForPay\Admin\Notices;
use Dextora\WayForPay\Admin\OrderBox;
use Dextora\WayForPay\Front\CallbackEndpoint;
use Dextora\WayForPay\Front\PayPage;
use Dextora\WayForPay\Front\ReturnPage;
use Dextora\WayForPay\Gateway\BlocksSupport;
use Dextora\WayForPay\Gateway\WayForPayGateway;
use Dextora\WayForPay\Payments\CallbackProcessor;
use Dextora\WayForPay\Payments\Http;
use Dextora\WayForPay\Payments\PaymentStarter;
use Dextora\WayForPay\Payments\RefundService;
use Dextora\WayForPay\Payments\StatusApplier;
use Dextora\WayForPay\Payments\StatusChecker;
use Dextora\WayForPay\Privacy\Privacy;
use Dextora\WayForPay\Support\Config;
use Dextora\WayForPay\Support\Keys;
use Dextora\WayForPay\Support\OrderLock;
use Dextora\WayForPay\Support\RateLimiter;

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
	 * Config cache for one request (reset after a settings save).
	 *
	 * @var Config|null
	 */
	private ?Config $config = null;

	/**
	 * HTTP client (tests replace it).
	 *
	 * @var Http|null
	 */
	private ?Http $http = null;

	/**
	 * Booted.
	 *
	 * @var bool
	 */
	private bool $booted = false;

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
	 * Config.
	 */
	public function config(): Config {
		if ( null === $this->config ) {
			$this->config = Config::load();
		}

		return $this->config;
	}

	/**
	 * Drops the config cache.
	 */
	public function forget_config(): void {
		$this->config = null;
	}

	/**
	 * HTTP client.
	 */
	public function http(): Http {
		if ( null === $this->http ) {
			$this->http = new Http();
		}

		return $this->http;
	}

	/**
	 * Replaces the HTTP client (integration tests).
	 *
	 * @param Http|null $http Client.
	 */
	public function set_http( ?Http $http ): void {
		$this->http = $http;
	}

	/**
	 * Status applier.
	 */
	public function applier(): StatusApplier {
		return new StatusApplier( OrderLock::from_globals(), array( StatusChecker::class, 'schedule' ) );
	}

	/**
	 * Callback processor.
	 */
	public function callbacks(): CallbackProcessor {
		return new CallbackProcessor( $this->config(), new RateLimiter(), $this->applier() );
	}

	/**
	 * Status checker.
	 */
	public function checker(): StatusChecker {
		return new StatusChecker( $this->config(), $this->http(), $this->applier() );
	}

	/**
	 * Payment starter.
	 */
	public function starter(): PaymentStarter {
		return new PaymentStarter( $this->config(), $this->http() );
	}

	/**
	 * Refund service.
	 */
	public function refunds(): RefundService {
		return new RefundService( $this->config(), $this->http(), OrderLock::from_globals() );
	}

	/**
	 * Adds the hooks.
	 */
	private function hooks(): void {
		if ( $this->booted ) {
			return;
		}
		$this->booted = true;

		add_filter( 'woocommerce_payment_gateways', array( $this, 'add_gateway' ), 10, 1 );
		add_action( 'woocommerce_blocks_payment_method_type_registration', array( $this, 'register_block_gateway' ), 10, 1 );
		add_filter( 'woocommerce_payment_complete_order_status', array( $this, 'paid_status' ), 10, 3 );

		( new CallbackEndpoint( $this->callbacks() ) )->register();
		( new PayPage() )->register();
		( new ReturnPage() )->register();
		( new OrderBox() )->register();
		( new Notices() )->register();
		( new Privacy() )->register();

		add_action( Keys::HOOK_CHECK, array( $this, 'run_check' ), 10, 1 );
		add_action( 'dextora_settings_saved', array( $this, 'on_settings_saved' ), 10, 1 );
	}

	/**
	 * Adds the gateway class.
	 *
	 * @param mixed $gateways Gateway classes.
	 * @return mixed
	 */
	public function add_gateway( $gateways ) {
		if ( is_array( $gateways ) ) {
			$gateways[] = WayForPayGateway::class;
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
	 * Order status after payment for orders of this gateway ("completed" when set).
	 *
	 * @param mixed $status   Status.
	 * @param mixed $order_id Order id.
	 * @param mixed $order    Order.
	 * @return mixed
	 */
	public function paid_status( $status, $order_id, $order = null ) {
		unset( $order_id );
		if ( $order instanceof \WC_Order && Keys::GATEWAY_ID === $order->get_payment_method() && 'completed' === $this->config()->status_after_payment() ) {
			return 'completed';
		}

		return $status;
	}

	/**
	 * Scheduled CHECK_STATUS job.
	 *
	 * @param mixed $order_id Order id.
	 */
	public function run_check( $order_id ): void {
		$this->checker()->run_scheduled( $order_id );
	}

	/**
	 * After a settings save of this module: drop the config cache.
	 *
	 * @param mixed $owner_id Owner id.
	 */
	public function on_settings_saved( $owner_id ): void {
		if ( Keys::MODULE_ID === $owner_id ) {
			$this->forget_config();
		}
	}
}
