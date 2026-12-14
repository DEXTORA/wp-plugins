/**
 * Pure helpers of the onboarding wizard (UI.md §3, TELEMETRY.md §2). Unit tested.
 */
import { inMarket } from './catalog';

/** Same order as Onboarding::STEPS. */
export const STEPS = [
	'welcome',
	'shop',
	'modules',
	'setup',
	'telemetry',
	'finish',
];

/**
 * Index of a step, 0 for an unknown step.
 *
 * @param {string} step Step id.
 * @return {number} Index.
 */
export function stepIndex( step ) {
	const i = STEPS.indexOf( step );
	return i < 0 ? 0 : i;
}

/**
 * Next step id (the last step stays).
 *
 * @param {string} step Step id.
 * @return {string} Step id.
 */
export function nextStep( step ) {
	return STEPS[ Math.min( STEPS.length - 1, stepIndex( step ) + 1 ) ];
}

/**
 * Previous step id (the first step stays).
 *
 * @param {string} step Step id.
 * @return {string} Step id.
 */
export function prevStep( step ) {
	return STEPS[ Math.max( 0, stepIndex( step ) - 1 ) ];
}

/**
 * Modules that the wizard proposes: modules of the store market that can be installed or activated.
 * Market-agnostic modules come after. Nothing is checked in advance.
 *
 * @param {Object[]} modules Catalog modules.
 * @param {string}   country Store country code.
 * @return {Object[]} Modules.
 */
export function proposedModules( modules, country ) {
	const actionable = modules.filter(
		( m ) => m.status === 'not_installed' || m.status === 'inactive'
	);
	const local = actionable.filter( ( m ) => inMarket( m.markets, country ) );
	const global = actionable.filter(
		( m ) => ( m.markets || [] ).includes( '*' ) && ! local.includes( m )
	);
	return [ ...local, ...global ];
}

/**
 * The catalog action that a chosen module needs next ("install", "activate") or '' when none.
 *
 * @param {Object} module Catalog module.
 * @return {string} Action.
 */
export function nextAction( module ) {
	const action = ( module.actions || [] ).find(
		( a ) => ( a.action === 'install' || a.action === 'activate' ) && a.can
	);
	return action ? action.action : '';
}
