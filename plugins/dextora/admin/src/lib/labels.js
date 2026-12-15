/**
 * WordPress dependencies
 */
import { __, _x } from '@wordpress/i18n';

/**
 * Text of a catalog status. "planned" = "Coming soon", "not_installed" = "Available".
 *
 * @param {string} status Catalog status.
 * @return {string} Text.
 */
export function statusLabel( status ) {
	switch ( status ) {
		case 'ready':
			return __( 'Active', 'dextora' );
		case 'needs_setup':
			return __( 'Needs setup', 'dextora' );
		case 'needs_core_update':
			return __( 'Update DEXTORA', 'dextora' );
		case 'not_connected':
			return __( 'Not connected', 'dextora' );
		case 'disabled':
			return __( 'Off', 'dextora' );
		case 'error':
			return __( 'Error', 'dextora' );
		case 'inactive':
			return __( 'Inactive', 'dextora' );
		case 'not_installed':
			return _x( 'Available', 'module status', 'dextora' );
		case 'planned':
			return _x( 'Coming soon', 'module status', 'dextora' );
		default:
			return status;
	}
}

/**
 * Text of a category id.
 *
 * @param {string} id Category id.
 * @return {string} Text.
 */
export function categoryLabel( id ) {
	switch ( id ) {
		case 'payments':
			return __( 'Payments', 'dextora' );
		case 'delivery':
			return __( 'Delivery', 'dextora' );
		case 'b2b':
			return __( 'B2B', 'dextora' );
		case 'ai':
			return __( 'AI', 'dextora' );
		case 'assistant':
			return __( 'Assistant', 'dextora' );
		case 'accounting':
			return __( 'Accounting', 'dextora' );
		case 'crm':
			return __( 'CRM', 'dextora' );
		case 'pricing':
			return __( 'Pricing', 'dextora' );
		case 'fiscal':
			return __( 'Fiscal receipts', 'dextora' );
		case 'other':
			return __( 'Other', 'dextora' );
		default:
			return id;
	}
}

/**
 * Text of a log level.
 *
 * @param {string} level Level.
 * @return {string} Text.
 */
export function levelLabel( level ) {
	switch ( level ) {
		case 'debug':
			return __( 'Debug', 'dextora' );
		case 'info':
			return __( 'Info', 'dextora' );
		case 'warning':
			return __( 'Warning', 'dextora' );
		case 'error':
			return __( 'Error', 'dextora' );
		default:
			return level;
	}
}

/**
 * Tone of a log level.
 *
 * @param {string} level Level.
 * @return {string} Tone.
 */
export function levelTone( level ) {
	return (
		{ error: 'error', warning: 'warning', info: 'info' }[ level ] ||
		'neutral'
	);
}

/**
 * Text of a diagnostics status.
 *
 * @param {string} status pass, warn, fail.
 * @return {string} Text.
 */
export function checkLabel( status ) {
	switch ( status ) {
		case 'pass':
			return __( 'OK', 'dextora' );
		case 'warn':
			return __( 'Warning', 'dextora' );
		case 'fail':
			return __( 'Problem', 'dextora' );
		default:
			return status;
	}
}

/**
 * Tone of a diagnostics status.
 *
 * @param {string} status pass, warn, fail.
 * @return {string} Tone.
 */
export function checkTone( status ) {
	return (
		{ pass: 'success', warn: 'warning', fail: 'error' }[ status ] ||
		'neutral'
	);
}

/**
 * Text of a field error reason (FieldSanitizer reasons).
 *
 * @param {string} reason Reason code.
 * @return {string} Text.
 */
export function reasonText( reason ) {
	switch ( reason ) {
		case 'type':
			return __( 'The value has the wrong format.', 'dextora' );
		case 'range':
			return __( 'The number is outside the allowed range.', 'dextora' );
		case 'option':
			return __( 'Choose a value from the list.', 'dextora' );
		case 'pattern':
			return __( 'The value has the wrong format.', 'dextora' );
		case 'max_length':
			return __( 'The text is too long.', 'dextora' );
		case 'email':
			return __( 'Enter a valid e-mail address.', 'dextora' );
		case 'url':
			return __( 'Enter a valid https address.', 'dextora' );
		case 'iban':
			return __( 'Enter a valid IBAN.', 'dextora' );
		case 'edrpou':
			return __( 'Enter a valid EDRPOU code.', 'dextora' );
		case 'media':
			return __( 'Choose a valid file.', 'dextora' );
		case 'order_status':
			return __( 'Choose an order status from the list.', 'dextora' );
		case 'readonly':
			return __( 'This value cannot be changed.', 'dextora' );
		case 'locked_by_config':
			return __(
				'This value is set in wp-config.php and cannot be changed here.',
				'dextora'
			);
		case 'unknown_field':
			return __( 'This field is not known. Reload the page.', 'dextora' );
		default:
			return __( 'The value is not valid.', 'dextora' );
	}
}

/**
 * Market name for the filter: the country name from WooCommerce, else the code.
 *
 * @param {string} code      Market code.
 * @param {Object} countries Code → country name.
 * @return {string} Text.
 */
export function marketName( code, countries ) {
	if ( code === 'all' ) {
		return __( 'All markets', 'dextora' );
	}
	if ( code === 'eu' ) {
		return __( 'European Union', 'dextora' );
	}
	if ( code === 'ua' ) {
		return __( 'Ukraine', 'dextora' );
	}
	return ( countries && countries[ code ] ) || code.toUpperCase();
}
