<?php
/**
 * Uninstall of DEXTORA B2B Invoices for WooCommerce (MODULE-API.md §13; SR-B2B-29).
 *
 * Removes the options, secrets, locks, transients and scheduled actions of the module on every
 * site. Keeps the order meta and order notes (accounting records). Deletes the invoice PDFs only
 * when the setting "Delete generated invoice files on uninstall" is on; then only regular .pdf
 * files with the module's random names in the resolved invoice folder, never following a link.
 * Runs without the core plugin.
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( ! function_exists( 'dextora_ua_b2b_uninstall_site' ) ) {
	/**
	 * Deletes the data of the module on the current site.
	 */
	function dextora_ua_b2b_uninstall_site(): void {
		global $wpdb;

		$settings = get_option( 'dextora_ua_b2b_settings', array() );
		$delete   = is_array( $settings ) && isset( $settings['delete_documents'] ) && true === $settings['delete_documents'];

		if ( $delete && ! ( defined( 'DEXTORA_UA_B2B_INVOICE_DIR' ) && is_string( DEXTORA_UA_B2B_INVOICE_DIR ) && '' !== DEXTORA_UA_B2B_INVOICE_DIR ) ) {
			$name    = get_option( 'dextora_ua_b2b_storage' );
			$uploads = wp_get_upload_dir();
			if ( is_string( $name ) && 1 === preg_match( '/^[a-f0-9]{32}$/D', $name ) && isset( $uploads['basedir'] ) && is_string( $uploads['basedir'] ) ) {
				dextora_ua_b2b_uninstall_files( rtrim( $uploads['basedir'], '/' ) . '/dextora-ua-b2b', $name );
			}
		}

		// Settings, invoice sequence, storage folder name, encrypted store of the link key.
		foreach ( array( 'dextora_ua_b2b_settings', 'dextora_ua_b2b_invoice_seq', 'dextora_ua_b2b_storage', 'dextora_ua_b2b_secrets' ) as $option ) {
			delete_option( $option );
		}

		// Locks and rate-limit transients: fixed prefixes, prepared LIKE patterns.
		$db = $wpdb;
		foreach ( array( 'dextora_ua_b2b_lock_', '_transient_dextora_ua_b2b_rl_', '_transient_timeout_dextora_ua_b2b_rl_' ) as $prefix ) {
			$sql   = $db->prepare( 'SELECT option_name FROM %i WHERE option_name LIKE %s', $db->options, $db->esc_like( $prefix ) . '%' );
			$names = null === $sql ? array() : $db->get_col( $sql );
			foreach ( is_array( $names ) ? $names : array() as $option ) {
				delete_option( (string) $option );
			}
		}

		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( 'dextora_ua_b2b_build_invoice', array(), 'dextora-ua-b2b' );
		}
		wp_clear_scheduled_hook( 'dextora_ua_b2b_build_invoice' );
	}
}

if ( ! function_exists( 'dextora_ua_b2b_uninstall_files' ) ) {
	/**
	 * Deletes the invoice files of the module folder. Only regular files with the module's names.
	 *
	 * @param string $parent_dir Folder uploads/dextora-ua-b2b.
	 * @param string $name   Random folder name (32 hex).
	 */
	function dextora_ua_b2b_uninstall_files( string $parent_dir, string $name ): void {
		$dir = $parent_dir . '/' . $name;
		if ( is_link( $parent_dir ) || is_link( $dir ) || ! is_dir( $dir ) ) {
			return;
		}

		$base = realpath( $dir );
		if ( false === $base ) {
			return;
		}

		$entries = scandir( $base );
		foreach ( false === $entries ? array() : $entries as $entry ) {
			$path = $base . '/' . $entry;
			if ( is_link( $path ) || ! is_file( $path ) ) {
				continue;
			}
			if ( 1 === preg_match( '/^[a-f0-9]{32}\.pdf$/D', $entry ) || in_array( $entry, array( 'index.php', '.htaccess', 'web.config', 'probe.txt' ), true ) ) {
				wp_delete_file( $path );
			}
		}

		dextora_ua_b2b_uninstall_rmdir_if_empty( $base );

		// The parent folder holds only guard files when no other site folder is left.
		$rest = scandir( $parent_dir );
		$rest = is_array( $rest ) ? array_values( array_diff( $rest, array( '.', '..', 'index.php', '.htaccess', 'web.config' ) ) ) : array( 'unknown' );
		if ( array() === $rest ) {
			foreach ( array( 'index.php', '.htaccess', 'web.config' ) as $guard ) {
				if ( is_file( $parent_dir . '/' . $guard ) && ! is_link( $parent_dir . '/' . $guard ) ) {
					wp_delete_file( $parent_dir . '/' . $guard );
				}
			}
			dextora_ua_b2b_uninstall_rmdir_if_empty( $parent_dir );
		}
	}
}

if ( ! function_exists( 'dextora_ua_b2b_uninstall_rmdir_if_empty' ) ) {
	/**
	 * Removes a folder when it is empty.
	 *
	 * @param string $folder Folder.
	 */
	function dextora_ua_b2b_uninstall_rmdir_if_empty( string $folder ): void {
		$left = scandir( $folder );
		if ( ! is_array( $left ) || array() !== array_values( array_diff( $left, array( '.', '..' ) ) ) ) {
			return;
		}

		if ( ! class_exists( 'WP_Filesystem_Direct', false ) ) {
			foreach ( array( 'class-wp-filesystem-base.php', 'class-wp-filesystem-direct.php' ) as $file ) {
				$path = ABSPATH . 'wp-admin/includes/' . $file;
				if ( is_readable( $path ) ) {
					require_once $path;
				}
			}
		}
		( new WP_Filesystem_Direct( null ) )->rmdir( $folder );
	}
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids' ) ) as $dextora_site_id ) {
		switch_to_blog( (int) $dextora_site_id );
		dextora_ua_b2b_uninstall_site();
		restore_current_blog();
	}
} else {
	dextora_ua_b2b_uninstall_site();
}
