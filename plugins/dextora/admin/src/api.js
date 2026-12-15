/**
 * WordPress dependencies
 */
import apiFetch from '@wordpress/api-fetch';
import { addQueryArgs } from '@wordpress/url';
import { __ } from '@wordpress/i18n';

const NS = '/dextora/v1';

/**
 * Turns an apiFetch rejection into { message, requestId, code, status, data }.
 *
 * @param {unknown} error Rejection value.
 * @return {Object} Normalised error.
 */
export function normaliseError( error ) {
	const data =
		error && typeof error.data === 'object' && error.data ? error.data : {};
	const message =
		error && typeof error.message === 'string' && error.message !== ''
			? error.message
			: __(
					'Something went wrong. Reload the page and try again.',
					'dextora'
				);

	return {
		message,
		code: error && typeof error.code === 'string' ? error.code : '',
		status: typeof data.status === 'number' ? data.status : 0,
		requestId: typeof data.request_id === 'string' ? data.request_id : '',
		data,
	};
}

/**
 * GET a core route.
 *
 * @param {string} path  Route under dextora/v1.
 * @param {Object} query Query args.
 * @return {Promise<unknown>} Response body.
 */
export function get( path, query = {} ) {
	return apiFetch( { path: addQueryArgs( NS + path, query ) } ).catch(
		( e ) => Promise.reject( normaliseError( e ) )
	);
}

/**
 * Sends a state-changing request (POST or DELETE). apiFetch adds the REST nonce.
 *
 * @param {string} path   Route under dextora/v1.
 * @param {Object} data   JSON body.
 * @param {string} method HTTP method.
 * @return {Promise<unknown>} Response body.
 */
export function send( path, data = {}, method = 'POST' ) {
	return apiFetch( { path: NS + path, method, data } ).catch( ( e ) =>
		Promise.reject( normaliseError( e ) )
	);
}
