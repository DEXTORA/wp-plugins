<?php
/**
 * Builds the invoice data from the stored order (SR-B2B-08).
 *
 * @package Dextora\B2B
 * @security-critical
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Invoice;

use Dextora\B2B\Support\Keys;

defined( 'ABSPATH' ) || exit;

/**
 * Amounts come only from the stored order in minor units, never from the request (T-B2B-07).
 * Buyer values come from the canonical meta keys and the billing address.
 */
final class InvoiceBuilder {

	/**
	 * Default unit (spec §7.5).
	 */
	public const DEFAULT_UNIT = 'шт.';

	/**
	 * Builds the data.
	 *
	 * @param \WC_Order            $order    Order.
	 * @param array<string, mixed> $settings Module settings (SettingsSchema::values()).
	 * @param string               $number   Invoice number with prefix.
	 * @param string               $date     Invoice date, Y-m-d.
	 */
	public function build( \WC_Order $order, array $settings, string $number, string $date ): InvoiceData {
		$vat_payer = 'payer' === ( $settings['supplier_vat_status'] ?? '' );
		$total     = Money::to_minor( $order->get_total( 'edit' ) ) ?? 0;
		$vat       = $vat_payer ? ( Money::to_minor( $order->get_total_tax( 'edit' ) ) ?? 0 ) : 0;
		$days      = isset( $settings['invoice_valid_days'] ) && is_int( $settings['invoice_valid_days'] ) ? max( 1, $settings['invoice_valid_days'] ) : 3;
		$valid     = gmdate( 'Y-m-d', (int) strtotime( $date . ' +' . $days . ' days' ) );
		$template  = isset( $settings['payment_purpose'] ) && is_string( $settings['payment_purpose'] ) ? $settings['payment_purpose'] : '';

		$purpose = Purpose::expand( $template, $number, InvoiceData::display_date( $date ), Purpose::vat_text( $vat_payer, $vat ) );

		return new InvoiceData(
			array(
				'number'      => $number,
				'date'        => $date,
				'valid_until' => $valid,
				'supplier'    => array(
					'name'       => self::setting( $settings, 'supplier_name', 140 ),
					'code'       => self::setting( $settings, 'supplier_code', 10 ),
					'iban'       => self::setting( $settings, 'supplier_iban', 34 ),
					'bank'       => self::setting( $settings, 'supplier_bank', 140 ),
					'address'    => self::setting( $settings, 'supplier_address', 300 ),
					'vat_number' => $vat_payer ? self::setting( $settings, 'supplier_vat_number', 12 ) : '',
					'phone'      => self::setting( $settings, 'supplier_phone', 40 ),
					'email'      => self::setting( $settings, 'supplier_email', 100 ),
				),
				'vat_payer'   => $vat_payer,
				'buyer'       => $this->buyer( $order ),
				'lines'       => $this->lines( $order ),
				'total'       => $total,
				'vat'         => $vat,
				'currency'    => strtoupper( (string) $order->get_currency( 'edit' ) ),
				'purpose'     => $purpose,
				'signatory'   => self::setting( $settings, 'signatory', 140 ),
				'credit'      => isset( $settings['credit_footer'] ) && true === $settings['credit_footer'],
			)
		);
	}

	/**
	 * Hash of the order content that the invoice shows (items, totals, currency, buyer).
	 * A change marks the invoice "outdated" (spec §12).
	 *
	 * @param InvoiceData $data Invoice data.
	 */
	public static function content_hash( InvoiceData $data ): string {
		$json = wp_json_encode( array( $data->buyer, $data->lines, $data->total, $data->vat, $data->currency ) );

		return hash( 'sha256', is_string( $json ) ? $json : '' );
	}

	/**
	 * Hash of the payee details (SR-B2B-20 snapshot).
	 *
	 * @param array<string, mixed> $settings Settings.
	 */
	public static function payee_hash( array $settings ): string {
		$parts = array();
		foreach ( array( 'supplier_name', 'supplier_code', 'supplier_iban', 'supplier_bank' ) as $key ) {
			$parts[] = isset( $settings[ $key ] ) && is_string( $settings[ $key ] ) ? $settings[ $key ] : '';
		}

		return hash( 'sha256', implode( "\n", $parts ) );
	}

	/**
	 * Buyer block.
	 *
	 * @param \WC_Order $order Order.
	 * @return array<string, string>
	 */
	private function buyer( \WC_Order $order ): array {
		$business = 'yes' === $order->get_meta( Keys::META_IS_BUSINESS, true );
		$company  = (string) $order->get_billing_company( 'edit' );
		$person   = trim( $order->get_billing_first_name( 'edit' ) . ' ' . $order->get_billing_last_name( 'edit' ) );

		$address = array();
		foreach ( array( $order->get_billing_postcode( 'edit' ), $order->get_billing_city( 'edit' ), $order->get_billing_address_1( 'edit' ), $order->get_billing_address_2( 'edit' ) ) as $part ) {
			$part = self::clean( (string) $part, 200 );
			if ( '' !== $part ) {
				$address[] = $part;
			}
		}

		return array(
			'name'       => self::clean( $business && '' !== $company ? $company : $person, 255 ),
			'code'       => $business ? self::digits( $order->get_meta( Keys::META_TAX_CODE, true ) ) : '',
			'vat_number' => $business ? self::digits( $order->get_meta( Keys::META_VAT_NUMBER, true ) ) : '',
			'address'    => implode( ', ', $address ),
			'phone'      => self::clean( (string) $order->get_billing_phone( 'edit' ), 40 ),
		);
	}

	/**
	 * Lines: items (after discounts), fees and shipping, taxes included.
	 *
	 * @param \WC_Order $order Order.
	 * @return list<array{name: string, unit: string, qty: string, price: int, sum: int}>
	 */
	private function lines( \WC_Order $order ): array {
		$lines = array();

		foreach ( $order->get_items( 'line_item' ) as $item ) {
			if ( ! $item instanceof \WC_Order_Item_Product ) {
				continue;
			}
			$qty  = max( 1, (int) $item->get_quantity() );
			$sum  = ( Money::to_minor( $item->get_total() ) ?? 0 ) + ( Money::to_minor( $item->get_total_tax() ) ?? 0 );
			$unit = self::DEFAULT_UNIT;

			$product = $item->get_product();
			if ( $product instanceof \WC_Product ) {
				$attr = trim( (string) $product->get_attribute( 'unit' ) );
				if ( '' !== $attr ) {
					$unit = $attr;
				}
			}

			/**
			 * Filters the unit of an invoice line (default "шт.", or the product attribute "unit").
			 *
			 * @param string                 $unit Unit text.
			 * @param \WC_Order_Item_Product $item Order item.
			 */
			$unit = apply_filters( 'dextora_ua_b2b_invoice_unit', $unit, $item );

			$lines[] = array(
				'name'  => self::clean( (string) $item->get_name(), 255 ),
				'unit'  => self::clean( self::text_or( $unit, self::DEFAULT_UNIT ), 20 ),
				'qty'   => (string) $qty,
				'price' => (int) round( $sum / $qty ),
				'sum'   => $sum,
			);
		}

		foreach ( $order->get_items( 'fee' ) as $fee ) {
			if ( ! $fee instanceof \WC_Order_Item_Fee ) {
				continue;
			}
			$sum     = ( Money::to_minor( $fee->get_total() ) ?? 0 ) + ( Money::to_minor( $fee->get_total_tax() ) ?? 0 );
			$lines[] = array(
				'name'  => self::clean( (string) $fee->get_name(), 255 ),
				'unit'  => 'посл.',
				'qty'   => '1',
				'price' => $sum,
				'sum'   => $sum,
			);
		}

		$shipping = ( Money::to_minor( $order->get_shipping_total( 'edit' ) ) ?? 0 ) + ( Money::to_minor( $order->get_shipping_tax( 'edit' ) ) ?? 0 );
		if ( 0 !== $shipping ) {
			$lines[] = array(
				'name'  => 'Доставка',
				'unit'  => 'посл.',
				'qty'   => '1',
				'price' => $shipping,
				'sum'   => $shipping,
			);
		}

		return $lines;
	}

	/**
	 * Setting text.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @param string               $key      Key.
	 * @param int                  $max      Max characters.
	 */
	private static function setting( array $settings, string $key, int $max ): string {
		return isset( $settings[ $key ] ) && is_string( $settings[ $key ] ) ? self::clean( $settings[ $key ], $max ) : '';
	}

	/**
	 * Text without control characters, trimmed and limited. HTML stays text: the template escapes it.
	 *
	 * @param string $text Text.
	 * @param int    $max  Max characters.
	 */
	public static function clean( string $text, int $max ): string {
		$text = (string) preg_replace( '/[\x00-\x1F\x7F]+/u', ' ', $text );
		$text = trim( (string) preg_replace( '/\s{2,}/u', ' ', $text ) );

		return mb_substr( $text, 0, $max, 'UTF-8' );
	}

	/**
	 * A string value, or the fallback (filter results are untyped).
	 *
	 * @param mixed  $value    Value.
	 * @param string $fallback Fallback.
	 */
	private static function text_or( $value, string $fallback ): string {
		return is_string( $value ) ? $value : $fallback;
	}

	/**
	 * Digits only.
	 *
	 * @param mixed $value Value.
	 */
	private static function digits( $value ): string {
		return is_string( $value ) && 1 === preg_match( '/^\d{1,12}$/D', $value ) ? $value : '';
	}
}
