<?php
/**
 * Settings schema of the module (spec §3, MODULE-API.md §6).
 *
 * @package Dextora\WayForPay
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\WayForPay;

use Dextora\WayForPay\Payments\PurchaseBuilder;
use Dextora\WayForPay\Support\Config;
use Dextora\WayForPay\Support\Keys;

defined( 'ABSPATH' ) || exit;

/**
 * The section "credentials" (accounts, keys, test mode, domain) needs manage_options and is
 * audited: each change writes a log line and e-mails the site admin (SR-WFP-29).
 */
final class SettingsSchema {

	/**
	 * Merchant account pattern.
	 */
	public const ACCOUNT_PATTERN = '^[A-Za-z0-9_.@-]{1,64}$';

	/**
	 * Schema callable of the manifest.
	 *
	 * @return array<string, mixed>
	 */
	public static function build(): array {
		$d = Config::DEFAULTS;

		return array(
			'sections' => array(
				array(
					'id'         => 'credentials',
					'title'      => __( 'Merchant account', 'dextora-wayforpay' ),
					'capability' => 'manage_options',
					'audit'      => true,
					'fields'     => array(
						array(
							'id'      => 'test_mode',
							'type'    => 'toggle',
							'label'   => __( 'Test mode', 'dextora-wayforpay' ),
							'help'    => __( 'Payments use the test merchant. Only shop staff (manage_woocommerce) see the payment method at checkout.', 'dextora-wayforpay' ),
							'default' => $d['test_mode'],
						),
						array(
							'id'      => 'merchant_account',
							'type'    => 'text',
							'label'   => __( 'Merchant login (live)', 'dextora-wayforpay' ),
							'help'    => __( 'The "Merchant login" from the WayForPay merchant cabinet (Store settings).', 'dextora-wayforpay' ),
							'pattern' => self::ACCOUNT_PATTERN,
						),
						array(
							'id'    => Keys::SECRET_LIVE,
							'type'  => 'secret',
							'label' => __( 'Secret key (live)', 'dextora-wayforpay' ),
							'help'  => __( 'The "Merchant secret key" from the WayForPay merchant cabinet. You can also set DEXTORA_WAYFORPAY_SECRET_KEY in wp-config.php.', 'dextora-wayforpay' ),
						),
						array(
							'id'      => 'test_merchant_account',
							'type'    => 'text',
							'label'   => __( 'Merchant login (test)', 'dextora-wayforpay' ),
							'help'    => __( 'Use the public test merchant from the WayForPay documentation (wiki.wayforpay.com, page "Test details"), or your own test store.', 'dextora-wayforpay' ),
							'pattern' => self::ACCOUNT_PATTERN,
						),
						array(
							'id'    => Keys::SECRET_TEST,
							'type'  => 'secret',
							'label' => __( 'Secret key (test)', 'dextora-wayforpay' ),
							'help'  => __( 'The secret key of the test merchant. The public test key is not secret: never use it for real orders.', 'dextora-wayforpay' ),
						),
						array(
							'id'         => 'merchant_domain',
							'type'       => 'text',
							'label'      => __( 'Merchant domain', 'dextora-wayforpay' ),
							'help'       => __( 'The domain of the store as in the WayForPay merchant cabinet. Empty: the domain of this site.', 'dextora-wayforpay' ),
							'pattern'    => '^[A-Za-z0-9.-]{0,253}$',
							'max_length' => 253,
						),
					),
				),
				array(
					'id'     => 'payment',
					'title'  => __( 'Payment', 'dextora-wayforpay' ),
					'fields' => array(
						array(
							'id'      => 'currencies',
							'type'    => 'multiselect',
							'label'   => __( 'Currencies', 'dextora-wayforpay' ),
							'help'    => __( 'The payment method shows only for orders in these currencies. Select only the currencies that your WayForPay account accepts.', 'dextora-wayforpay' ),
							'options' => array(
								'UAH' => 'UAH',
								'USD' => 'USD',
								'EUR' => 'EUR',
							),
							'default' => $d['currencies'],
						),
						array(
							'id'       => 'status_after_payment',
							'type'     => 'order_status',
							'label'    => __( 'Order status after payment', 'dextora-wayforpay' ),
							'help'     => __( '"Processing" or "Completed". WooCommerce can complete orders with only virtual products by itself.', 'dextora-wayforpay' ),
							'default'  => $d['status_after_payment'],
							'validate' => array( self::class, 'validate_status' ),
						),
						array(
							'id'      => 'send_items',
							'type'    => 'toggle',
							'label'   => __( 'Send the order items to WayForPay', 'dextora-wayforpay' ),
							'help'    => __( 'The payment page shows the items. When the items do not add up to the order total (discounts, rounding), the module sends one line "Order #N".', 'dextora-wayforpay' ),
							'default' => $d['send_items'],
						),
						array(
							'id'      => 'language_mode',
							'type'    => 'select',
							'label'   => __( 'Payment page language', 'dextora-wayforpay' ),
							'options' => array(
								'site' => __( 'Same as the site (Ukrainian or English, else automatic)', 'dextora-wayforpay' ),
								'UA'   => __( 'Ukrainian', 'dextora-wayforpay' ),
								'EN'   => __( 'English', 'dextora-wayforpay' ),
								'AUTO' => __( 'Automatic (browser language)', 'dextora-wayforpay' ),
							),
							'default' => $d['language_mode'],
						),
						array(
							'id'      => 'order_lifetime',
							'type'    => 'number',
							'label'   => __( 'Payment link lifetime (seconds)', 'dextora-wayforpay' ),
							'help'    => __( '0: the WayForPay default.', 'dextora-wayforpay' ),
							'min'     => 0,
							'max'     => 2592000,
							'default' => $d['order_lifetime'],
						),
						array(
							'id'      => 'status_check_after',
							'type'    => 'number',
							'label'   => __( 'Check unpaid orders after (minutes)', 'dextora-wayforpay' ),
							'help'    => __( 'When no callback came, the module asks WayForPay for the status after this time, then after 2 and 24 hours.', 'dextora-wayforpay' ),
							'min'     => 5,
							'max'     => 1440,
							'default' => $d['status_check_after'],
						),
					),
				),
				array(
					'id'     => 'refunds',
					'title'  => __( 'Refunds', 'dextora-wayforpay' ),
					'fields' => array(
						array(
							'id'      => 'refunds_admin_only',
							'type'    => 'toggle',
							'label'   => __( 'Only administrators can refund through WayForPay', 'dextora-wayforpay' ),
							'help'    => __( 'Off: shop managers can refund too.', 'dextora-wayforpay' ),
							'default' => $d['refunds_admin_only'],
						),
					),
				),
				array(
					'id'     => 'callback',
					'title'  => __( 'Callback', 'dextora-wayforpay' ),
					'fields' => array(
						array(
							'id'      => 'callback_url',
							'type'    => 'readonly',
							'label'   => __( 'Callback URL (serviceUrl)', 'dextora-wayforpay' ),
							'help'    => __( 'The module sends this URL with each payment. Exclude it from page caches and firewalls.', 'dextora-wayforpay' ),
							'default' => PurchaseBuilder::callback_url(),
						),
					),
				),
			),
		);
	}

	/**
	 * Order status after payment: processing or completed only.
	 *
	 * @param mixed $value Sanitised value.
	 * @return true|\WP_Error
	 */
	public static function validate_status( $value ) {
		$value = is_string( $value ) ? preg_replace( '/^wc-/', '', $value ) : '';

		return in_array( $value, array( 'processing', 'completed' ), true ) ? true : new \WP_Error( 'dextora_invalid_field', __( 'This value is not valid.', 'dextora-wayforpay' ), array( 'reason' => 'status' ) );
	}
}
