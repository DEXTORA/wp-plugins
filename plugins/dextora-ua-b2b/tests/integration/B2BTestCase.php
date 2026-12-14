<?php
/**
 * Base case of the B2B integration tests (WordPress test library + WooCommerce + core + module).
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Tests\Integration;

use Automattic\WooCommerce\Internal\DataStores\Orders\DataSynchronizer;
use Automattic\WooCommerce\Utilities\OrderUtil;
use Dextora\B2B\Plugin;
use Dextora\B2B\SettingsSchema;
use Dextora\B2B\Support\Keys;

abstract class B2BTestCase extends \WP_UnitTestCase {

	/**
	 * Valid supplier details.
	 *
	 * @var array<string, mixed>
	 */
	protected const SUPPLIER = array(
		'supplier_name'  => 'ТОВ "Тест-Постачальник"',
		'supplier_code'  => '00032106',
		'supplier_iban'  => 'UA213223130000026007233566001',
		'supplier_bank'  => 'АТ "Тестбанк"',
		'invoice_prefix' => 'T-',
	);

	/**
	 * Outbound HTTP requests seen by the spy.
	 *
	 * @var array<int, string>
	 */
	protected array $requests = array();

	public static function set_up_before_class(): void {
		parent::set_up_before_class();

		// HPOS tables exist when HPOS is the order storage of this test site.
		if ( class_exists( OrderUtil::class ) && OrderUtil::custom_orders_table_usage_is_enabled() && function_exists( 'wc_get_container' ) ) {
			wc_get_container()->get( DataSynchronizer::class )->create_database_tables();
		}
	}

	public function set_up(): void {
		parent::set_up();

		$this->requests = array();
		add_filter( 'pre_http_request', array( $this, 'spy' ), 1, 3 );

		$this->settings( array() );
	}

	public function tear_down(): void {
		remove_filter( 'pre_http_request', array( $this, 'spy' ), 1 );
		Plugin::instance()->forget_settings();
		parent::tear_down();
	}

	/**
	 * HTTP spy: records and blocks every outbound request.
	 *
	 * @param mixed  $pre  Short-circuit value.
	 * @param mixed  $args Arguments.
	 * @param string $url  URL.
	 * @return \WP_Error
	 */
	public function spy( $pre, $args, $url ) {
		unset( $pre, $args );
		$this->requests[] = (string) $url;

		return new \WP_Error( 'blocked', 'Blocked by the test spy.' );
	}

	/**
	 * Writes module settings (defaults + supplier + overrides).
	 *
	 * @param array<string, mixed> $over Overrides.
	 */
	protected function settings( array $over ): void {
		update_option( Keys::OPTION_SETTINGS, array_merge( SettingsSchema::DEFAULTS, self::SUPPLIER, $over ), false );
		Plugin::instance()->forget_settings();
	}

	/**
	 * Business invoice order in UAH.
	 *
	 * @param array<string, mixed> $args Keys: customer_id, currency, company, tax_code, total.
	 */
	protected function order( array $args = array() ): \WC_Order {
		$product = new \WC_Product_Simple();
		$product->set_name( 'b2b-test товар' );
		$product->set_regular_price( (string) ( $args['price'] ?? '1547.36' ) );
		$product->save();

		$order = wc_create_order( array( 'customer_id' => (int) ( $args['customer_id'] ?? 0 ) ) );
		$this->assertInstanceOf( \WC_Order::class, $order );
		$order->add_product( $product, 1 );
		$order->set_currency( (string) ( $args['currency'] ?? 'UAH' ) );
		$order->set_billing_first_name( 'b2b-test' );
		$order->set_billing_company( (string) ( $args['company'] ?? 'ТОВ "Покупець"' ) );
		$order->set_billing_email( (string) ( $args['email'] ?? 'b2b-test-buyer@example.com' ) );
		$order->set_billing_country( 'UA' );
		$order->set_payment_method( Keys::GATEWAY_ID );
		$order->update_meta_data( Keys::META_IS_BUSINESS, 'yes' );
		$order->update_meta_data( Keys::META_TAX_CODE, (string) ( $args['tax_code'] ?? '43005393' ) );
		$order->calculate_totals( false );
		$order->save();

		return $order;
	}

	/**
	 * Fresh copy of an order from the database.
	 *
	 * @param \WC_Order $order Order.
	 */
	protected function reload( \WC_Order $order ): \WC_Order {
		$fresh = wc_get_order( $order->get_id() );
		$this->assertInstanceOf( \WC_Order::class, $fresh );

		return $fresh;
	}
}
