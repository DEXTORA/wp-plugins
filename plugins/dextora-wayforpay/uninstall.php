<?php
/**
 * Uninstall of DEXTORA WayForPay for WooCommerce (MODULE-API.md §13; SR-WFP-35).
 *
 * Removes on every site: the module settings, the encrypted secrets, the gateway settings, the
 * callback list, locks, rate-limit transients and the scheduled status checks. Keeps the order
 * meta and the order notes (accounting records). Runs without the core plugin.
 *
 * @package Dextora\WayForPay
 */

declare( strict_types = 1 );

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( ! function_exists( 'dextora_wayforpay_uninstall_site' ) ) {
	/**
	 * Deletes the data of the module on the current site.
	 */
	function dextora_wayforpay_uninstall_site(): void {
		global $wpdb;

		foreach ( array( 'dextora_wayforpay_settings', 'dextora_wayforpay_secrets', 'woocommerce_dextora_wayforpay_settings', 'dextora_wayforpay_callbacks', 'dextora_wayforpay_sig_fails' ) as $option ) {
			delete_option( $option );
		}

		// Locks and rate-limit transients: fixed prefixes, prepared LIKE patterns.
		$db = $wpdb;
		foreach ( array( 'dextora_wayforpay_lock_', '_transient_dextora_wayforpay_rl_', '_transient_timeout_dextora_wayforpay_rl_' ) as $prefix ) {
			$sql   = $db->prepare( 'SELECT option_name FROM %i WHERE option_name LIKE %s', $db->options, $db->esc_like( $prefix ) . '%' );
			$names = null === $sql ? array() : $db->get_col( $sql );
			foreach ( is_array( $names ) ? $names : array() as $option ) {
				delete_option( (string) $option );
			}
		}

		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( 'dextora_wayforpay_check_status', array(), 'dextora-wayforpay' );
		}
	}
}

if ( is_multisite() ) {
	$dextora_wayforpay_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $dextora_wayforpay_sites as $dextora_wayforpay_site ) {
		switch_to_blog( (int) $dextora_wayforpay_site );
		dextora_wayforpay_uninstall_site();
		restore_current_blog();
	}
} else {
	dextora_wayforpay_uninstall_site();
}
