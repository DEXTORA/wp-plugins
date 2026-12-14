<?php
/**
 * Orders list: column "Tax code" and filter "Business orders" (spec §5; SR-B2B-22).
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B\Admin;

use Dextora\B2B\Support\Keys;

defined( 'ABSPATH' ) || exit;

/**
 * The filter uses the WooCommerce order query arguments (meta_query), never raw SQL.
 * HPOS list table and the posts list table.
 */
final class OrdersList {

	public const COLUMN = 'dextora_ua_b2b_tax_code';
	public const FILTER = 'dextora_ua_b2b_business';

	/**
	 * Query argument of the meta filter. The filter runs only when the admin selects it
	 * ("Business orders"), on one indexed meta key.
	 */
	private const META_QUERY = 'meta_query';

	/**
	 * Adds the hooks.
	 */
	public function register(): void {
		// HPOS list table.
		add_filter( 'manage_woocommerce_page_wc-orders_columns', array( $this, 'columns' ), 20, 1 );
		add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( $this, 'column_hpos' ), 10, 2 );
		add_action( 'woocommerce_order_list_table_restrict_manage_orders', array( $this, 'filter_select' ), 20, 0 );
		add_filter( 'woocommerce_order_list_table_prepare_items_query_args', array( $this, 'query_args' ), 10, 1 );

		// Posts list table.
		add_filter( 'manage_edit-shop_order_columns', array( $this, 'columns' ), 20, 1 );
		add_action( 'manage_shop_order_posts_custom_column', array( $this, 'column_posts' ), 10, 2 );
		add_action( 'restrict_manage_posts', array( $this, 'filter_select_posts' ), 20, 1 );
		add_action( 'pre_get_posts', array( $this, 'posts_query' ), 10, 1 );
	}

	/**
	 * Adds the column.
	 *
	 * @param mixed $columns Columns.
	 * @return mixed
	 */
	public function columns( $columns ) {
		if ( is_array( $columns ) ) {
			$columns[ self::COLUMN ] = __( 'Tax code', 'dextora-ua-b2b' );
		}

		return $columns;
	}

	/**
	 * Column cell (HPOS).
	 *
	 * @param mixed $column Column id.
	 * @param mixed $order  Order.
	 */
	public function column_hpos( $column, $order ): void {
		if ( self::COLUMN === $column && $order instanceof \WC_Order ) {
			self::cell( $order );
		}
	}

	/**
	 * Column cell (posts).
	 *
	 * @param mixed $column  Column id.
	 * @param mixed $post_id Post id.
	 */
	public function column_posts( $column, $post_id ): void {
		if ( self::COLUMN !== $column ) {
			return;
		}
		$order = wc_get_order( is_numeric( $post_id ) ? (int) $post_id : 0 );
		if ( $order instanceof \WC_Order ) {
			self::cell( $order );
		}
	}

	/**
	 * Filter select (HPOS).
	 */
	public function filter_select(): void {
		$current = self::current();
		echo '<select name="' . esc_attr( self::FILTER ) . '">';
		echo '<option value="">' . esc_html__( 'All customers', 'dextora-ua-b2b' ) . '</option>';
		echo '<option value="yes"' . selected( $current, 'yes', false ) . '>' . esc_html__( 'Business orders', 'dextora-ua-b2b' ) . '</option>';
		echo '</select>';
	}

	/**
	 * Filter select (posts list).
	 *
	 * @param mixed $post_type Post type.
	 */
	public function filter_select_posts( $post_type ): void {
		if ( 'shop_order' === $post_type ) {
			$this->filter_select();
		}
	}

	/**
	 * HPOS query arguments.
	 *
	 * @param mixed $args Query arguments.
	 * @return mixed
	 */
	public function query_args( $args ) {
		if ( ! is_array( $args ) || 'yes' !== self::current() ) {
			return $args;
		}

		return self::apply( $args );
	}

	/**
	 * Adds the "Business orders" clause to WooCommerce order query arguments.
	 *
	 * @param array<mixed> $args Query arguments.
	 * @return array<mixed>
	 */
	public static function apply( array $args ): array {
		$meta   = isset( $args[ self::META_QUERY ] ) && is_array( $args[ self::META_QUERY ] ) ? $args[ self::META_QUERY ] : array();
		$meta[] = self::meta_clause();

		$args[ self::META_QUERY ] = $meta;

		return $args;
	}

	/**
	 * Posts list query.
	 *
	 * @param mixed $query WP_Query.
	 */
	public function posts_query( $query ): void {
		if ( ! $query instanceof \WP_Query || ! is_admin() || ! $query->is_main_query() || 'shop_order' !== $query->get( 'post_type' ) || 'yes' !== self::current() ) {
			return;
		}

		$meta   = $query->get( self::META_QUERY );
		$meta   = is_array( $meta ) ? $meta : array();
		$meta[] = self::meta_clause();
		$query->set( self::META_QUERY, $meta );
	}

	/**
	 * Meta clause of the filter.
	 *
	 * @return array<string, string>
	 */
	public static function meta_clause(): array {
		return array(
			'key'   => Keys::META_IS_BUSINESS,
			'value' => 'yes',
		);
	}

	/**
	 * Current filter value: "yes" or "". A read-only list filter: no state change, no nonce.
	 */
	private static function current(): string {
		$value = filter_input( INPUT_GET, self::FILTER, FILTER_UNSAFE_RAW );

		return 'yes' === $value ? 'yes' : '';
	}

	/**
	 * Escaped cell.
	 *
	 * @param \WC_Order $order Order.
	 */
	private static function cell( \WC_Order $order ): void {
		if ( 'yes' !== $order->get_meta( Keys::META_IS_BUSINESS, true ) ) {
			echo '&ndash;';
			return;
		}

		echo esc_html( (string) $order->get_meta( Keys::META_TAX_CODE, true ) );
	}
}
