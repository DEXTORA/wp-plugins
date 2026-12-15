/**
 * External dependencies
 */
import { describe, expect, it } from 'vitest';

/**
 * Internal dependencies
 */
import {
	cleanFilters,
	contextText,
	exportHref,
	orderHref,
	pageRange,
	rowText,
} from '../../admin/src/lib/logs';

describe( 'cleanFilters', () => {
	it( 'drops empty values and trims', () => {
		expect(
			cleanFilters( {
				module: ' core ',
				level: '',
				order_id: 15,
				code: null,
				extra: 'x',
			} )
		).toEqual( {
			module: 'core',
			order_id: '15',
		} );
	} );
} );

describe( 'exportHref', () => {
	it( 'builds the admin-post URL with the nonce and the filters', () => {
		const url = exportHref(
			{
				exportUrl: 'https://shop.test/wp-admin/admin-post.php',
				exportAction: 'dextora_log_export',
				exportNonce: 'abc123',
			},
			{ level: 'error', from: '2026-12-01', module: '' }
		);
		expect( url ).toBe(
			'https://shop.test/wp-admin/admin-post.php?action=dextora_log_export&_wpnonce=abc123&level=error&from=2026-12-01'
		);
	} );
} );

describe( 'orderHref', () => {
	it( 'fills the order id or returns empty', () => {
		expect(
			orderHref( '/wp-admin/post.php?post=%d&action=edit', 1045 )
		).toBe( '/wp-admin/post.php?post=1045&action=edit' );
		expect( orderHref( '', 1045 ) ).toBe( '' );
		expect( orderHref( '/x?id=%d', 0 ) ).toBe( '' );
		expect( orderHref( '/x?id=%d', 'abc' ) ).toBe( '' );
	} );
} );

describe( 'context and row text', () => {
	it( 'renders the context as JSON text, never HTML (SR-CORE-22)', () => {
		const ctx = { payload: '<img src=x onerror=alert(1)>' };
		expect( contextText( ctx ) ).toContain(
			'"<img src=x onerror=alert(1)>"'
		);
		expect( contextText( null ) ).toBe( '' );
	} );
	it( 'joins one row for the clipboard', () => {
		const text = rowText( {
			created_at: '2026-12-14 10:44:12',
			level: 'error',
			module: 'wayforpay',
			code: 'wfp.callback.bad_signature',
			message: 'Bad signature.',
			order_id: 1045,
			request_id: 'r-1',
			context: { a: 1 },
		} );
		expect( text.split( '\n' )[ 0 ] ).toBe(
			'2026-12-14 10:44:12 UTC error wayforpay wfp.callback.bad_signature'
		);
		expect( text ).toContain( 'order_id: 1045' );
		expect( text ).toContain( 'request_id: r-1' );
	} );
} );

describe( 'pageRange', () => {
	it( 'computes the shown rows', () => {
		expect( pageRange( 1, 20, 124 ) ).toEqual( { first: 1, last: 20 } );
		expect( pageRange( 7, 20, 124 ) ).toEqual( { first: 121, last: 124 } );
		expect( pageRange( 1, 20, 0 ) ).toEqual( { first: 0, last: 0 } );
	} );
} );
