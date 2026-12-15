<?php
/**
 * Canonical storage of the business values (spec §9; SR-B2B-05, SR-B2B-06).
 *
 * @package Dextora\B2B
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Checkout;

use Dextora\B2B\Support\Keys;

defined( 'ABSPATH' ) || exit;

/**
 * Writes only through WC_Order CRUD (HPOS and posts storage). All module code reads the
 * canonical keys, never the WooCommerce copies of the block field values.
 */
final class OrderData {

	/**
	 * Writes the canonical order meta. Does not save the order.
	 *
	 * @param \WC_Order                                                                       $order  Order.
	 * @param array{is_business: bool, company: string, tax_code: string, vat_number: string} $values Checked values.
	 */
	public static function store( \WC_Order $order, array $values ): void {
		if ( ! $values['is_business'] ) {
			$order->update_meta_data( Keys::META_IS_BUSINESS, 'no' );
			$order->delete_meta_data( Keys::META_TAX_CODE );
			$order->delete_meta_data( Keys::META_VAT_NUMBER );
			return;
		}

		$order->update_meta_data( Keys::META_IS_BUSINESS, 'yes' );
		$order->update_meta_data( Keys::META_TAX_CODE, $values['tax_code'] );
		if ( '' !== $values['vat_number'] ) {
			$order->update_meta_data( Keys::META_VAT_NUMBER, $values['vat_number'] );
		} else {
			$order->delete_meta_data( Keys::META_VAT_NUMBER );
		}
	}

	/**
	 * Removes the WooCommerce copies of the block field values (switch off: nothing stored).
	 *
	 * @param \WC_Order $order Order.
	 */
	public static function clear_block_copies( \WC_Order $order ): void {
		$order->delete_meta_data( Keys::WC_FIELD_PREFIX . Keys::FIELD_TAX_CODE );
		$order->delete_meta_data( Keys::WC_FIELD_PREFIX . Keys::FIELD_VAT_NUMBER );
	}

	/**
	 * Saves the last used values for the pre-fill of the same logged-in customer.
	 *
	 * @param \WC_Order                                                                       $order  Order.
	 * @param array{is_business: bool, company: string, tax_code: string, vat_number: string} $values Checked values.
	 */
	public static function remember( \WC_Order $order, array $values ): void {
		$user_id = get_current_user_id();
		if ( $user_id <= 0 || $order->get_customer_id() !== $user_id ) {
			return;
		}

		update_user_meta( $user_id, Keys::META_IS_BUSINESS, $values['is_business'] ? 'yes' : 'no' );
		if ( $values['is_business'] ) {
			update_user_meta( $user_id, Keys::META_TAX_CODE, $values['tax_code'] );
			update_user_meta( $user_id, Keys::META_VAT_NUMBER, $values['vat_number'] );
		}
	}

	/**
	 * Pre-fill values: only from the customer meta of the logged-in user (SR-B2B-06, AC-B2B-20).
	 *
	 * @return array{is_business: bool, tax_code: string, vat_number: string}
	 */
	public static function prefill(): array {
		$out = array(
			'is_business' => false,
			'tax_code'    => '',
			'vat_number'  => '',
		);

		$user_id = get_current_user_id();
		if ( $user_id <= 0 ) {
			return $out;
		}

		$is_business = get_user_meta( $user_id, Keys::META_IS_BUSINESS, true );
		$tax_code    = get_user_meta( $user_id, Keys::META_TAX_CODE, true );
		$vat_number  = get_user_meta( $user_id, Keys::META_VAT_NUMBER, true );

		$out['is_business'] = 'yes' === $is_business;
		$out['tax_code']    = is_string( $tax_code ) && 1 === preg_match( '/^\d{8}(\d{2})?$/D', $tax_code ) ? $tax_code : '';
		$out['vat_number']  = is_string( $vat_number ) && 1 === preg_match( '/^\d{12}$/D', $vat_number ) ? $vat_number : '';

		return $out;
	}
}
