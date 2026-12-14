<?php
/**
 * Gate fixture (PHPCS WordPress.Security.NonceVerification): form data without a nonce check. Must FAIL.
 *
 * @package Dextora\GateFixtures
 */

/**
 * Saves a setting from the request without a nonce.
 */
function dextora_fixture_save_setting(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( isset( $_POST['dextora_color'] ) ) {
		update_option( 'dextora_color', sanitize_text_field( wp_unslash( $_POST['dextora_color'] ) ), false );
	}
}
