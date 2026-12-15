/**
 * Pure helpers of the log viewer (UI.md §3 Logs). Unit tested.
 */

export const LEVELS = [ 'debug', 'info', 'warning', 'error' ];

export const FILTER_KEYS = [
	'module',
	'level',
	'code',
	'from',
	'to',
	'order_id',
	'request_id',
];

/**
 * Filter values without empty entries, trimmed. The server checks the formats again.
 *
 * @param {Object} filters Filter state.
 * @return {Object} Query args.
 */
export function cleanFilters( filters ) {
	const out = {};
	FILTER_KEYS.forEach( ( key ) => {
		const value = filters[ key ];
		if ( value === undefined || value === null ) {
			return;
		}
		const text = String( value ).trim();
		if ( text !== '' ) {
			out[ key ] = text;
		}
	} );
	return out;
}

/**
 * URL of the CSV export (admin-post action with its own nonce, LogController::export()).
 *
 * @param {Object} cfg     Config: exportUrl, exportAction, exportNonce.
 * @param {Object} filters Filter state.
 * @return {string} URL.
 */
export function exportHref( cfg, filters ) {
	const params = new URLSearchParams( {
		action: cfg.exportAction,
		_wpnonce: cfg.exportNonce,
		...cleanFilters( filters ),
	} );
	return `${ cfg.exportUrl }?${ params.toString() }`;
}

/**
 * Order edit URL from the template with "%d", or '' when there is no order or no WooCommerce.
 *
 * @param {string}  template URL template.
 * @param {unknown} orderId  Order id.
 * @return {string} URL.
 */
export function orderHref( template, orderId ) {
	const id = Number( orderId );
	if ( ! template || ! Number.isInteger( id ) || id <= 0 ) {
		return '';
	}
	return template.replace( '%d', String( id ) );
}

/**
 * Context JSON as text for the detail drawer. Rendered as text, never as HTML (SR-CORE-22).
 *
 * @param {unknown} context Context.
 * @return {string} Text.
 */
export function contextText( context ) {
	if ( context === null || context === undefined ) {
		return '';
	}
	try {
		return JSON.stringify( context, null, 2 );
	} catch {
		return '';
	}
}

/**
 * Text of one log row for the clipboard.
 *
 * @param {Object} row Row.
 * @return {string} Text.
 */
export function rowText( row ) {
	const lines = [
		`${ row.created_at } UTC ${ row.level } ${ row.module } ${ row.code }`,
		row.message,
	];
	if ( row.order_id ) {
		lines.push( `order_id: ${ row.order_id }` );
	}
	if ( row.request_id ) {
		lines.push( `request_id: ${ row.request_id }` );
	}
	const ctx = contextText( row.context );
	if ( ctx ) {
		lines.push( ctx );
	}
	return lines.join( '\n' );
}

/**
 * Range text "first–last of total" numbers for the pager.
 *
 * @param {number} page    Page (1-based).
 * @param {number} perPage Rows per page.
 * @param {number} total   Total rows.
 * @return {{first: number, last: number}} Range.
 */
export function pageRange( page, perPage, total ) {
	if ( total <= 0 ) {
		return { first: 0, last: 0 };
	}
	const first = ( page - 1 ) * perPage + 1;
	return { first, last: Math.min( total, page * perPage ) };
}
