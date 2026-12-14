/**
 * External dependencies
 */
import { describe, expect, it } from 'vitest';

/**
 * Internal dependencies
 */
import {
	changedValues,
	fieldErrors,
	initialValues,
	isShown,
	moneyToText,
	sameValue,
	textToMoney,
} from '../../admin/src/lib/settings';

const SECTIONS = [
	{
		id: 'main',
		locked: false,
		fields: [
			{ id: 'title', type: 'text', default: 'Pay' },
			{ id: 'api_key', type: 'secret', default: null },
			{ id: 'tags', type: 'multiselect', default: [] },
			{ id: 'callback', type: 'readonly', default: '' },
		],
	},
	{
		id: 'admin',
		locked: true,
		fields: [ { id: 'iban', type: 'iban', default: '' } ],
	},
];

describe( 'isShown', () => {
	it( 'follows show_if like SettingsService::is_shown()', () => {
		expect( isShown( { id: 'a' }, {} ) ).toBe( true );
		expect(
			isShown(
				{ id: 'a', show_if: { field: 'mode', value: 'live' } },
				{ mode: 'live' }
			)
		).toBe( true );
		expect(
			isShown(
				{ id: 'a', show_if: { field: 'mode', value: 'live' } },
				{ mode: 'test' }
			)
		).toBe( false );
	} );
} );

describe( 'initialValues', () => {
	it( 'uses stored values, else defaults, and skips secrets', () => {
		expect(
			initialValues( { sections: SECTIONS, values: { title: 'Card' } } )
		).toEqual( {
			title: 'Card',
			tags: [],
			callback: '',
			iban: '',
		} );
	} );
} );

describe( 'changedValues', () => {
	const initial = { title: 'Pay', tags: [ 'a' ], callback: 'x', iban: 'UA1' };
	it( 'sends only changed fields of unlocked sections and typed secrets', () => {
		const values = {
			title: 'Card',
			tags: [ 'a' ],
			callback: 'y',
			iban: 'UA2',
		};
		expect(
			changedValues( SECTIONS, values, initial, { api_key: 'secret-1' } )
		).toEqual( {
			title: 'Card',
			api_key: 'secret-1',
		} );
	} );
	it( 'never sends a locked section, a read-only field or an empty secret (SR-CORE-45)', () => {
		expect(
			changedValues(
				SECTIONS,
				{ ...initial, iban: 'UA9', callback: 'z' },
				initial,
				{ api_key: '' }
			)
		).toEqual( {} );
	} );
	it( 'compares arrays by content', () => {
		expect( sameValue( [ 'a', 'b' ], [ 'a', 'b' ] ) ).toBe( true );
		expect( sameValue( [ 'a' ], [ 'b' ] ) ).toBe( false );
		expect(
			changedValues(
				SECTIONS,
				{ ...initial, tags: [ 'a', 'b' ] },
				initial,
				{}
			)
		).toEqual( { tags: [ 'a', 'b' ] } );
	} );
} );

describe( 'fieldErrors', () => {
	it( 'reads data.fields of a 400 answer', () => {
		expect(
			fieldErrors( { data: { fields: { title: 'max_length' } } } )
		).toEqual( { title: 'max_length' } );
		expect( fieldErrors( { data: {} } ) ).toEqual( {} );
		expect( fieldErrors( null ) ).toEqual( {} );
	} );
} );

describe( 'money', () => {
	it( 'shows minor units as an amount', () => {
		expect( moneyToText( 1250 ) ).toBe( '12.50' );
		expect( moneyToText( 5 ) ).toBe( '0.05' );
		expect( moneyToText( -100 ) ).toBe( '-1.00' );
		expect( moneyToText( null ) ).toBe( '' );
	} );
	it( 'parses an amount to minor units', () => {
		expect( textToMoney( '12' ) ).toBe( 1200 );
		expect( textToMoney( '12.5' ) ).toBe( 1250 );
		expect( textToMoney( '12,05' ) ).toBe( 1205 );
		expect( textToMoney( '-1.00' ) ).toBe( -100 );
	} );
	it( 'keeps bad text so the server returns a field error', () => {
		expect( textToMoney( '12.345' ) ).toBe( '12.345' );
		expect( textToMoney( 'abc' ) ).toBe( 'abc' );
	} );
} );
