/**
 * Pure helpers of the module catalog screen (UI.md §3, §3.1). No WordPress imports: unit tested.
 */

/** EU member codes, same list as Catalog\Markets::EU. */
export const EU = [
	'at',
	'be',
	'bg',
	'cy',
	'cz',
	'de',
	'dk',
	'ee',
	'es',
	'fi',
	'fr',
	'gr',
	'hr',
	'hu',
	'ie',
	'it',
	'lt',
	'lu',
	'lv',
	'mt',
	'nl',
	'pl',
	'pt',
	'ro',
	'se',
	'si',
	'sk',
];

/** Catalog statuses of a plugin that is installed. */
export const INSTALLED = [
	'ready',
	'needs_setup',
	'disabled',
	'error',
	'needs_core_update',
	'not_connected',
	'inactive',
];

/** Statuses that need the admin's attention on the dashboard. */
export const ATTENTION = [
	'needs_setup',
	'error',
	'needs_core_update',
	'not_connected',
];

/**
 * True when a module of these markets belongs to the market code.
 *
 * @param {string[]} markets Module markets.
 * @param {string}   code    Market code ('ua', 'eu', ...).
 * @return {boolean} Match.
 */
export function inMarket( markets, code ) {
	if ( ! Array.isArray( markets ) || ! code ) {
		return false;
	}
	if ( markets.includes( code ) ) {
		return true;
	}
	return EU.includes( code ) && markets.includes( 'eu' );
}

/**
 * Filters by the market control value: '' = the store market and all-market modules, 'all' = all, else a code.
 *
 * @param {Object[]} modules Catalog modules (market=all answer).
 * @param {string}   market  Control value.
 * @param {string}   store   Store market code ('' when unknown).
 * @return {Object[]} Modules.
 */
export function byMarket( modules, market, store ) {
	if ( market === 'all' || ( market === '' && ! store ) ) {
		return modules;
	}
	if ( market === '' ) {
		return modules.filter(
			( m ) =>
				inMarket( m.markets, store ) ||
				( m.markets || [] ).includes( '*' )
		);
	}
	return modules.filter( ( m ) => inMarket( m.markets, market ) );
}

/**
 * Options of the market control with counts: store market first, then "all", then other codes.
 *
 * @param {Object[]} modules All catalog modules.
 * @param {string}   store   Store market code.
 * @return {{value: string, code: string, count: number}[]} Options.
 */
export function marketOptions( modules, store ) {
	const options = [];
	if ( store ) {
		options.push( {
			value: '',
			code: store,
			count: byMarket( modules, '', store ).length,
		} );
	}
	options.push( { value: 'all', code: 'all', count: modules.length } );

	const codes = [];
	modules.forEach( ( m ) =>
		( m.markets || [] ).forEach( ( c ) => {
			if ( c !== '*' && c !== store && ! codes.includes( c ) ) {
				codes.push( c );
			}
		} )
	);
	codes.sort().forEach( ( c ) =>
		options.push( {
			value: c,
			code: c,
			count: byMarket( modules, c, store ).length,
		} )
	);
	return options;
}

/**
 * Category filter items with counts, in the order of first appearance.
 *
 * @param {Object[]} modules Modules.
 * @return {{id: string, count: number}[]} Categories.
 */
export function categories( modules ) {
	const out = [];
	modules.forEach( ( m ) => {
		const found = out.find( ( c ) => c.id === m.category );
		if ( found ) {
			found.count++;
		} else {
			out.push( { id: m.category, count: 1 } );
		}
	} );
	return out;
}

/**
 * Category and text search filter.
 *
 * @param {Object[]} modules  Modules.
 * @param {string}   category Category id or '' for all.
 * @param {string}   search   Search text.
 * @return {Object[]} Modules.
 */
export function filterModules( modules, category, search ) {
	const q = ( search || '' ).trim().toLowerCase();
	return modules.filter( ( m ) => {
		if ( category && m.category !== category ) {
			return false;
		}
		if ( q === '' ) {
			return true;
		}
		return `${ m.name } ${ m.description } ${ m.slug }`
			.toLowerCase()
			.includes( q );
	} );
}

/**
 * Splits modules into installed, available (can be installed) and planned ("coming soon").
 *
 * @param {Object[]} modules Modules.
 * @return {{installed: Object[], available: Object[], planned: Object[]}} Groups.
 */
export function groupModules( modules ) {
	return {
		installed: modules.filter( ( m ) => INSTALLED.includes( m.status ) ),
		available: modules.filter( ( m ) => m.status === 'not_installed' ),
		planned: modules.filter( ( m ) => m.status === 'planned' ),
	};
}

/**
 * Short market badge text: "UA", "EU", "All" (label for '*' given by the caller).
 *
 * @param {string[]} markets  Module markets.
 * @param {string}   allLabel Text for all markets.
 * @return {string} Badge text.
 */
export function marketBadge( markets, allLabel ) {
	if (
		! Array.isArray( markets ) ||
		markets.length === 0 ||
		markets.includes( '*' )
	) {
		return allLabel;
	}
	return markets.map( ( c ) => c.toUpperCase() ).join( ', ' );
}

/**
 * Badge tone of a catalog status.
 *
 * @param {string} status Catalog status.
 * @return {string} Tone: success, warning, error, info, neutral.
 */
export function statusTone( status ) {
	switch ( status ) {
		case 'ready':
			return 'success';
		case 'needs_setup':
		case 'needs_core_update':
		case 'not_connected':
			return 'warning';
		case 'error':
			return 'error';
		case 'not_installed':
			return 'info';
		default:
			return 'neutral';
	}
}
