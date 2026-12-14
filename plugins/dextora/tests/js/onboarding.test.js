/**
 * External dependencies
 */
import { describe, expect, it } from 'vitest';

/**
 * Internal dependencies
 */
import {
	STEPS,
	nextAction,
	nextStep,
	prevStep,
	proposedModules,
	stepIndex,
} from '../../admin/src/lib/onboarding';

describe( 'steps', () => {
	it( 'has the order of Onboarding::STEPS with the consent step', () => {
		expect( STEPS ).toEqual( [
			'welcome',
			'shop',
			'modules',
			'setup',
			'telemetry',
			'finish',
		] );
	} );
	it( 'moves forward and back and stays at the ends', () => {
		expect( nextStep( 'welcome' ) ).toBe( 'shop' );
		expect( nextStep( 'finish' ) ).toBe( 'finish' );
		expect( prevStep( 'welcome' ) ).toBe( 'welcome' );
		expect( prevStep( 'telemetry' ) ).toBe( 'setup' );
		expect( stepIndex( 'nope' ) ).toBe( 0 );
	} );
} );

describe( 'proposedModules', () => {
	const modules = [
		{ slug: 'a', markets: [ 'ua' ], status: 'not_installed' },
		{ slug: 'b', markets: [ 'ua' ], status: 'ready' },
		{ slug: 'c', markets: [ '*' ], status: 'inactive' },
		{ slug: 'd', markets: [ 'pl' ], status: 'not_installed' },
		{ slug: 'e', markets: [ 'ua' ], status: 'planned' },
	];
	it( 'proposes installable modules of the store market first, then all-market ones', () => {
		expect(
			proposedModules( modules, 'ua' ).map( ( m ) => m.slug )
		).toEqual( [ 'a', 'c' ] );
		expect(
			proposedModules( modules, 'pl' ).map( ( m ) => m.slug )
		).toEqual( [ 'd', 'c' ] );
	} );
} );

describe( 'nextAction', () => {
	it( 'returns the first allowed install or activate action', () => {
		expect(
			nextAction( { actions: [ { action: 'install', can: true } ] } )
		).toBe( 'install' );
		expect(
			nextAction( { actions: [ { action: 'install', can: false } ] } )
		).toBe( '' );
		expect(
			nextAction( { actions: [ { action: 'settings', can: true } ] } )
		).toBe( '' );
		expect( nextAction( {} ) ).toBe( '' );
	} );
} );
