<?php
/**
 * Typed reads of WooCommerce object meta.
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Meta values are untyped in WooCommerce; the module reads them as strings only.
 */
final class Meta {

	/**
	 * One meta value as a string ("" when missing or not a string).
	 *
	 * @param \WC_Data $data Order or customer.
	 * @param string   $key  Meta key.
	 */
	public static function text( \WC_Data $data, string $key ): string {
		$value = $data->get_meta( $key, true );

		return is_string( $value ) ? $value : '';
	}

	/**
	 * All meta of an object: key → value (last value wins).
	 *
	 * @param \WC_Data $data Order or customer.
	 * @return array<string, mixed>
	 */
	public static function all( \WC_Data $data ): array {
		$out = array();
		foreach ( $data->get_meta_data() as $entry ) {
			if ( ! $entry instanceof \WC_Meta_Data ) {
				continue;
			}
			$row = $entry->get_data();
			if ( isset( $row['key'] ) && is_string( $row['key'] ) ) {
				$out[ $row['key'] ] = $row['value'] ?? null;
			}
		}

		return $out;
	}
}
