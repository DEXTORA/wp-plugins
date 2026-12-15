<?php
/**
 * Personal data export and erase (MODULE-API.md §12; SR-B2B-24).
 *
 * @package Dextora\B2B
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Privacy;

use Dextora\B2B\Manifest;
use Dextora\B2B\Plugin;
use Dextora\B2B\Support\Keys;
use Dextora\B2B\Support\Meta;

defined( 'ABSPATH' ) || exit;

/**
 * Exporter: customer meta, canonical order meta and the WooCommerce copies of the block field
 * values. Eraser: customer meta always; order meta and the invoice PDF only when the WooCommerce
 * setting "Remove personal data from orders on request" is on (accounting retention, RR-B2B-1).
 */
final class Privacy {

	/**
	 * Orders per export or erase page.
	 */
	public const PAGE_SIZE = 20;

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
	 * Adds the hooks.
	 */
	public function register(): void {
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'add_exporter' ), 20, 1 );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'add_eraser' ), 20, 1 );
		// WooCommerce anonymises orders on erase requests and by its retention settings.
		add_action( 'woocommerce_privacy_remove_order_personal_data', array( $this, 'on_wc_erase' ), 10, 1 );
		add_action( 'admin_init', array( $this, 'policy_text' ), 20, 0 );
	}

	/**
	 * Registers the exporter.
	 *
	 * @param mixed $exporters Exporters.
	 * @return mixed
	 */
	public function add_exporter( $exporters ) {
		if ( is_array( $exporters ) ) {
			$exporters['dextora-ua-b2b'] = array(
				'exporter_friendly_name' => __( 'DEXTORA B2B Invoices for WooCommerce', 'dextora-ua-b2b' ),
				'callback'               => array( $this, 'export' ),
			);
		}

		return $exporters;
	}

	/**
	 * Registers the eraser.
	 *
	 * @param mixed $erasers Erasers.
	 * @return mixed
	 */
	public function add_eraser( $erasers ) {
		if ( is_array( $erasers ) ) {
			$erasers['dextora-ua-b2b'] = array(
				'eraser_friendly_name' => __( 'DEXTORA B2B Invoices for WooCommerce', 'dextora-ua-b2b' ),
				'callback'             => array( $this, 'erase' ),
			);
		}

		return $erasers;
	}

	/**
	 * Exporter callback.
	 *
	 * @param mixed $email E-mail address.
	 * @param mixed $page  Page, from 1.
	 * @return array{data: array<int, array<string, mixed>>, done: bool}
	 */
	public function export( $email, $page = 1 ): array {
		$email = is_string( $email ) ? $email : '';
		$page  = is_numeric( $page ) ? max( 1, (int) $page ) : 1;
		$data  = array();

		if ( 1 === $page ) {
			$user = get_user_by( 'email', $email );
			if ( $user instanceof \WP_User ) {
				$items = array();
				foreach ( Keys::CUSTOMER_META as $key ) {
					$value = get_user_meta( $user->ID, $key, true );
					if ( is_string( $value ) && '' !== $value ) {
						$items[] = array(
							'name'  => self::label( $key ),
							'value' => $value,
						);
					}
				}
				$items = array_merge( $items, self::wc_copies( (array) get_user_meta( $user->ID ) ) );
				if ( array() !== $items ) {
					$data[] = array(
						'group_id'    => 'dextora-ua-b2b-customer',
						'group_label' => __( 'Business buyer details', 'dextora-ua-b2b' ),
						'item_id'     => 'dextora-ua-b2b-customer-' . $user->ID,
						'data'        => $items,
					);
				}
			}
		}

		$orders = $this->orders( $email, $page );
		foreach ( $orders as $order ) {
			$items = array();
			foreach ( array( Keys::META_IS_BUSINESS, Keys::META_TAX_CODE, Keys::META_VAT_NUMBER, Keys::META_INVOICE_NUMBER ) as $key ) {
				$value = $order->get_meta( $key, true );
				if ( is_string( $value ) && '' !== $value ) {
					$items[] = array(
						'name'  => self::label( $key ),
						'value' => $value,
					);
				}
			}

			$meta  = Meta::all( $order );
			$items = array_merge( $items, self::wc_copies( $meta ) );

			if ( array() !== $items ) {
				$data[] = array(
					'group_id'    => 'dextora-ua-b2b-orders',
					'group_label' => __( 'Business details of orders', 'dextora-ua-b2b' ),
					'item_id'     => 'dextora-ua-b2b-order-' . $order->get_id(),
					'data'        => $items,
				);
			}
		}

		return array(
			'data' => $data,
			'done' => count( $orders ) < self::PAGE_SIZE,
		);
	}

	/**
	 * Eraser callback.
	 *
	 * @param mixed $email E-mail address.
	 * @param mixed $page  Page, from 1.
	 * @return array{items_removed: bool, items_retained: bool, messages: array<int, string>, done: bool}
	 */
	public function erase( $email, $page = 1 ): array {
		$email    = is_string( $email ) ? $email : '';
		$page     = is_numeric( $page ) ? max( 1, (int) $page ) : 1;
		$removed  = false;
		$retained = false;
		$messages = array();

		if ( 1 === $page ) {
			$user = get_user_by( 'email', $email );
			if ( $user instanceof \WP_User && $user->ID > 0 ) {
				foreach ( Keys::CUSTOMER_META as $key ) {
					$removed = delete_user_meta( $user->ID, $key ) || $removed;
				}
				foreach ( array_keys( self::wc_copy_keys( (array) get_user_meta( $user->ID ) ) ) as $key ) {
					$removed = delete_user_meta( $user->ID, $key ) || $removed;
				}
			}
		}

		$orders = $this->orders( $email, $page );
		if ( array() !== $orders ) {
			if ( 'yes' === get_option( 'woocommerce_erasure_request_removes_order_data', 'no' ) ) {
				foreach ( $orders as $order ) {
					$removed = $this->erase_order( $order ) || $removed;
				}
			} else {
				$retained   = true;
				$messages[] = __( 'Business details of orders were kept: the store keeps order data for accounting (WooCommerce privacy setting).', 'dextora-ua-b2b' );
			}
		}

		return array(
			'items_removed'  => $removed,
			'items_retained' => $retained,
			'messages'       => $messages,
			'done'           => count( $orders ) < self::PAGE_SIZE,
		);
	}

	/**
	 * WooCommerce anonymises an order: remove the module data of it too.
	 *
	 * @param mixed $order Order.
	 */
	public function on_wc_erase( $order ): void {
		$this->erase_order( $order );
	}

	/**
	 * Removes the personal business data of one order and its invoice file. The invoice number stays.
	 *
	 * @param mixed $order Order.
	 */
	public function erase_order( $order ): bool {
		if ( ! $order instanceof \WC_Order ) {
			return false;
		}

		$changed = false;
		foreach ( array( Keys::META_TAX_CODE, Keys::META_VAT_NUMBER ) as $key ) {
			if ( '' !== Meta::text( $order, $key ) ) {
				$order->delete_meta_data( $key );
				$changed = true;
			}
		}

		$meta = Meta::all( $order );
		foreach ( array_keys( self::wc_copy_keys( $meta ) ) as $key ) {
			if ( Keys::WC_FIELD_PREFIX . Keys::FIELD_IS_BUSINESS !== $key ) {
				$order->delete_meta_data( $key );
				$changed = true;
			}
		}

		$file = $order->get_meta( Keys::META_INVOICE_FILE, true );
		if ( is_string( $file ) && '' !== $file ) {
			$this->plugin->invoices()->storage()->delete( $file );
			$order->delete_meta_data( Keys::META_INVOICE_FILE );
			$changed = true;
		}

		if ( $changed ) {
			$order->save();
		}

		return $changed;
	}

	/**
	 * Privacy policy guide text.
	 */
	public function policy_text(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		wp_add_privacy_policy_content(
			__( 'DEXTORA B2B Invoices for WooCommerce', 'dextora-ua-b2b' ),
			wp_kses_post( wpautop( Manifest::policy_text() ) )
		);
	}

	/**
	 * Orders of an e-mail address, one page.
	 *
	 * @param string $email E-mail.
	 * @param int    $page  Page.
	 * @return list<\WC_Order>
	 */
	private function orders( string $email, int $page ): array {
		if ( '' === $email || ! function_exists( 'wc_get_orders' ) ) {
			return array();
		}

		$found = wc_get_orders(
			array(
				'billing_email' => $email,
				'limit'         => self::PAGE_SIZE,
				'page'          => $page,
				'orderby'       => 'ID',
				'order'         => 'ASC',
				'type'          => 'shop_order',
			)
		);

		$out = array();
		foreach ( is_array( $found ) ? $found : array() as $order ) {
			if ( $order instanceof \WC_Order ) {
				$out[] = $order;
			}
		}

		return $out;
	}

	/**
	 * Export rows of the WooCommerce copies of the block field values.
	 *
	 * @param array<mixed> $meta Meta key → value.
	 * @return list<array{name: string, value: string}>
	 */
	private static function wc_copies( array $meta ): array {
		$out = array();
		foreach ( self::wc_copy_keys( $meta ) as $key => $value ) {
			$out[] = array(
				'name'  => $key,
				'value' => $value,
			);
		}

		return $out;
	}

	/**
	 * WooCommerce copies of our block fields (any group prefix, for example "_wc_other/dextora-ua-b2b/…").
	 *
	 * @param array<mixed> $meta Meta key → value (user meta values are lists).
	 * @return array<string, string>
	 */
	private static function wc_copy_keys( array $meta ): array {
		$out = array();
		foreach ( $meta as $key => $value ) {
			if ( ! is_string( $key ) || 0 !== strpos( $key, '_wc_' ) || false === strpos( $key, '/dextora-ua-b2b/' ) ) {
				continue;
			}
			if ( is_array( $value ) ) {
				$value = reset( $value );
			}
			$out[ $key ] = is_scalar( $value ) ? (string) $value : '';
		}

		return $out;
	}

	/**
	 * Export label of a meta key.
	 *
	 * @param string $key Meta key.
	 */
	private static function label( string $key ): string {
		switch ( $key ) {
			case Keys::META_IS_BUSINESS:
				return __( 'Buys as a business', 'dextora-ua-b2b' );
			case Keys::META_TAX_CODE:
				return __( 'EDRPOU or RNOKPP', 'dextora-ua-b2b' );
			case Keys::META_VAT_NUMBER:
				return __( 'VAT payer number', 'dextora-ua-b2b' );
			default:
				return __( 'Invoice number', 'dextora-ua-b2b' );
		}
	}
}
