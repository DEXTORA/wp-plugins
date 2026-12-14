/**
 * External dependencies
 */
import { describe, expect, it } from 'vitest';

/**
 * Internal dependencies
 */
import {
	byMarket,
	categories,
	filterModules,
	groupModules,
	inMarket,
	marketBadge,
	marketOptions,
	statusTone,
} from '../../admin/src/lib/catalog';

const MODULES = [
	{
		slug: 'dextora-ua-b2b',
		name: 'B2B Invoices for WooCommerce',
		description: 'Company buyers',
		markets: [ 'ua' ],
		category: 'b2b',
		status: 'ready',
	},
	{
		slug: 'dextora-wayforpay',
		name: 'Payments for WayForPay',
		description: 'Cards',
		markets: [ 'ua' ],
		category: 'payments',
		status: 'not_installed',
	},
	{
		slug: 'dextora-assistant',
		name: 'Assistant',
		description: 'AI drafts',
		markets: [ '*' ],
		category: 'ai',
		status: 'planned',
	},
	{
		slug: 'dextora-eu-vat',
		name: 'EU VAT',
		description: 'VAT numbers',
		markets: [ 'eu' ],
		category: 'other',
		status: 'inactive',
	},
	{
		slug: 'dextora-pl-pay',
		name: 'Payments for Poland',
		description: 'Polish banks',
		markets: [ 'pl' ],
		category: 'payments',
		status: 'not_installed',
	},
];

describe( 'inMarket', () => {
	it( 'matches the code and EU-wide modules for EU members', () => {
		expect( inMarket( [ 'ua' ], 'ua' ) ).toBe( true );
		expect( inMarket( [ 'eu' ], 'pl' ) ).toBe( true );
		expect( inMarket( [ 'eu' ], 'ua' ) ).toBe( false );
		expect( inMarket( [ '*' ], '' ) ).toBe( false );
		expect( inMarket( null, 'ua' ) ).toBe( false );
	} );
} );

describe( 'byMarket', () => {
	it( 'store view shows the store market and all-market modules', () => {
		expect( byMarket( MODULES, '', 'ua' ).map( ( m ) => m.slug ) ).toEqual(
			[ 'dextora-ua-b2b', 'dextora-wayforpay', 'dextora-assistant' ]
		);
	} );
	it( 'an EU store also sees EU-wide modules', () => {
		expect( byMarket( MODULES, '', 'pl' ).map( ( m ) => m.slug ) ).toEqual(
			[ 'dextora-assistant', 'dextora-eu-vat', 'dextora-pl-pay' ]
		);
	} );
	it( 'shows all modules for "all" or an unknown store country', () => {
		expect( byMarket( MODULES, 'all', 'ua' ) ).toHaveLength( 5 );
		expect( byMarket( MODULES, '', '' ) ).toHaveLength( 5 );
	} );
	it( 'filters by a market code', () => {
		expect(
			byMarket( MODULES, 'pl', 'ua' ).map( ( m ) => m.slug )
		).toEqual( [ 'dextora-eu-vat', 'dextora-pl-pay' ] );
	} );
} );

describe( 'marketOptions', () => {
	it( 'lists the store market first, then all, then other codes with counts', () => {
		expect( marketOptions( MODULES, 'ua' ) ).toEqual( [
			{ value: '', code: 'ua', count: 3 },
			{ value: 'all', code: 'all', count: 5 },
			{ value: 'eu', code: 'eu', count: 1 },
			{ value: 'pl', code: 'pl', count: 2 },
		] );
	} );
	it( 'has no store option without a store country', () => {
		expect( marketOptions( MODULES, '' )[ 0 ] ).toEqual( {
			value: 'all',
			code: 'all',
			count: 5,
		} );
	} );
} );

describe( 'categories and filterModules', () => {
	it( 'counts categories in order of appearance', () => {
		expect( categories( MODULES ) ).toEqual( [
			{ id: 'b2b', count: 1 },
			{ id: 'payments', count: 2 },
			{ id: 'ai', count: 1 },
			{ id: 'other', count: 1 },
		] );
	} );
	it( 'filters by category and case-insensitive text', () => {
		expect( filterModules( MODULES, 'payments', '' ) ).toHaveLength( 2 );
		expect(
			filterModules( MODULES, '', 'polish' ).map( ( m ) => m.slug )
		).toEqual( [ 'dextora-pl-pay' ] );
		expect( filterModules( MODULES, 'b2b', 'cards' ) ).toHaveLength( 0 );
	} );
} );

describe( 'groupModules', () => {
	it( 'splits installed, available and planned modules', () => {
		const g = groupModules( MODULES );
		expect( g.installed.map( ( m ) => m.slug ) ).toEqual( [
			'dextora-ua-b2b',
			'dextora-eu-vat',
		] );
		expect( g.available.map( ( m ) => m.slug ) ).toEqual( [
			'dextora-wayforpay',
			'dextora-pl-pay',
		] );
		expect( g.planned.map( ( m ) => m.slug ) ).toEqual( [
			'dextora-assistant',
		] );
	} );
} );

describe( 'badges', () => {
	it( 'shows market codes or the all label', () => {
		expect( marketBadge( [ 'ua' ], 'All' ) ).toBe( 'UA' );
		expect( marketBadge( [ 'eu', 'ua' ], 'All' ) ).toBe( 'EU, UA' );
		expect( marketBadge( [ '*' ], 'All' ) ).toBe( 'All' );
	} );
	it( 'maps statuses to tones', () => {
		expect( statusTone( 'ready' ) ).toBe( 'success' );
		expect( statusTone( 'needs_setup' ) ).toBe( 'warning' );
		expect( statusTone( 'error' ) ).toBe( 'error' );
		expect( statusTone( 'not_installed' ) ).toBe( 'info' );
		expect( statusTone( 'planned' ) ).toBe( 'neutral' );
	} );
} );
