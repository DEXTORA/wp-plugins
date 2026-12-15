/**
 * Pure helpers of the schema-driven settings form (MODULE-API.md §6). Unit tested.
 */

/**
 * Same rule as SettingsService::is_shown(): a field with show_if is shown when the other field has the value.
 *
 * @param {Object} field  Field.
 * @param {Object} values Current values.
 * @return {boolean} Shown.
 */
export function isShown( field, values ) {
	const cond = field && field.show_if;
	if ( ! cond || typeof cond.field !== 'string' ) {
		return true;
	}
	return values[ cond.field ] === cond.value;
}

/**
 * Start values: stored values, else field defaults. Secret fields have no value in the form.
 *
 * @param {Object} data Settings answer (sections, values).
 * @return {Object} Values.
 */
export function initialValues( data ) {
	const out = {};
	( data.sections || [] ).forEach( ( section ) =>
		section.fields.forEach( ( field ) => {
			if ( field.type === 'secret' ) {
				return;
			}
			const stored = data.values ? data.values[ field.id ] : undefined;
			out[ field.id ] = stored !== undefined ? stored : field.default;
		} )
	);
	return out;
}

/**
 * Compares two values of a field (arrays by content).
 *
 * @param {unknown} a Value.
 * @param {unknown} b Value.
 * @return {boolean} Equal.
 */
export function sameValue( a, b ) {
	if ( Array.isArray( a ) && Array.isArray( b ) ) {
		return a.length === b.length && a.every( ( v, i ) => v === b[ i ] );
	}
	return a === b;
}

/**
 * Body of a save: changed values of sections the user can edit, plus newly typed secrets.
 * Locked sections are never sent (SR-CORE-45).
 *
 * @param {Object[]} sections Sections.
 * @param {Object}   values   Form values.
 * @param {Object}   initial  Start values.
 * @param {Object}   secrets  Typed secret values (field id → string).
 * @return {Object} Values to send.
 */
export function changedValues( sections, values, initial, secrets ) {
	const out = {};
	sections.forEach( ( section ) => {
		if ( section.locked ) {
			return;
		}
		section.fields.forEach( ( field ) => {
			if ( field.type === 'readonly' ) {
				return;
			}
			if ( field.type === 'secret' ) {
				const typed = secrets[ field.id ];
				if ( typeof typed === 'string' && typed !== '' ) {
					out[ field.id ] = typed;
				}
				return;
			}
			if ( ! sameValue( values[ field.id ], initial[ field.id ] ) ) {
				out[ field.id ] = values[ field.id ];
			}
		} );
	} );
	return out;
}

/**
 * Field errors of a 400 answer: field id → reason code.
 *
 * @param {Object} error Normalised error (api.js).
 * @return {Object} Errors.
 */
export function fieldErrors( error ) {
	const fields = error && error.data && error.data.fields;
	return fields && typeof fields === 'object' && ! Array.isArray( fields )
		? fields
		: {};
}

/**
 * Money: minor units (integer) to the text in the input.
 *
 * @param {unknown} minor Minor units.
 * @return {string} Text, e.g. "12.50".
 */
export function moneyToText( minor ) {
	if ( typeof minor !== 'number' || ! Number.isFinite( minor ) ) {
		return '';
	}
	const sign = minor < 0 ? '-' : '';
	const abs = Math.abs( Math.trunc( minor ) );
	return `${ sign }${ Math.floor( abs / 100 ) }.${ String( abs % 100 ).padStart( 2, '0' ) }`;
}

/**
 * Money: input text to minor units. Returns the text unchanged when it is not a valid amount,
 * so the server answers with a field error.
 *
 * @param {string} text Input text ("12", "12.5", "12,50").
 * @return {number|string} Minor units or the raw text.
 */
export function textToMoney( text ) {
	const clean = String( text ).trim().replace( ',', '.' );
	const match = /^(-?)(\d{1,16})(?:\.(\d{1,2}))?$/.exec( clean );
	if ( ! match ) {
		return clean;
	}
	const minor =
		parseInt( match[ 2 ], 10 ) * 100 +
		parseInt( ( match[ 3 ] || '0' ).padEnd( 2, '0' ), 10 );
	return match[ 1 ] === '-' ? -minor : minor;
}
