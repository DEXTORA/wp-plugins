#!/usr/bin/env node
/**
 * License allowlist check (SECURITY.md G1, "Licenses").
 *
 * Reads Composer and npm lock files and checks the license of every package
 * that ships with a plugin (Composer "packages", npm entries without "dev").
 * Dev-only packages never ship; the script lists them only with --include-dev.
 *
 * Usage:
 *   node bin/check-licenses.mjs                 # all lock files of the repo
 *   node bin/check-licenses.mjs <lock file>...  # only these files
 *   node bin/check-licenses.mjs --include-dev   # also fail on dev packages
 *
 * Exit code: 0 = all licenses allowed, 1 = a license is not allowed or missing.
 */

import { existsSync, readdirSync, readFileSync } from 'node:fs';
import { basename, join, relative } from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = join( fileURLToPath( new URL( '.', import.meta.url ) ), '..' );

/**
 * GPL-compatible SPDX ids (SECURITY.md G1). Deprecated SPDX forms are listed
 * because old package metadata still uses them.
 */
const ALLOWED = new Set( [
	'GPL-2.0-or-later',
	'GPL-2.0+',
	'GPL-2.0-only',
	'GPL-2.0',
	'LGPL-2.1-or-later',
	'LGPL-2.1+',
	// LGPL-2.1-only (dompdf): approved by owner 2026-12-15.
	'LGPL-2.1-only',
	'LGPL-2.1',
	'LGPL-3.0-or-later',
	'LGPL-3.0+',
	'MIT',
	'BSD-2-Clause',
	'BSD-3-Clause',
	'ISC',
	'Apache-2.0',
	'MPL-2.0',
] );

/**
 * Allowed only under a condition of SECURITY.md G1; the script prints a note.
 */
const CONDITIONS = {
	'GPL-2.0-only': 'allowed only while the plugin stays GPL-2.0',
	'GPL-2.0': 'allowed only while the plugin stays GPL-2.0',
	'LGPL-2.1-only':
		'approved by owner 2026-12-15 (dompdf); LGPL-2.1 section 3 allows use under GPL-2.0 or later',
	'LGPL-2.1':
		'approved by owner 2026-12-15 (dompdf); LGPL-2.1 section 3 allows use under GPL-2.0 or later',
	'LGPL-3.0-or-later': 'allowed only for GPLv3-compatible use',
	'LGPL-3.0+': 'allowed only for GPLv3-compatible use',
	'Apache-2.0': 'allowed only while the plugin is GPL-2.0-or-later',
};

/**
 * Splits an SPDX expression into tokens.
 *
 * @param {string} expression SPDX license expression.
 * @return {string[]} Tokens.
 */
function tokenize( expression ) {
	return expression
		.replace( /\(/g, ' ( ' )
		.replace( /\)/g, ' ) ' )
		.trim()
		.split( /\s+/ )
		.filter( Boolean );
}

/**
 * Evaluates an SPDX expression against the allowlist.
 * "A OR B" passes when one side passes; "A AND B" passes when both pass.
 * "WITH" exceptions are not allowed (they need a manual review).
 *
 * @param {string} expression SPDX license expression.
 * @return {{ok: boolean, used: string[]}} Result and the ids of the passing branch.
 */
export function evaluate( expression ) {
	const tokens = tokenize( expression );
	let pos = 0;

	function parseOr() {
		let left = parseAnd();
		while ( tokens[ pos ] === 'OR' ) {
			pos++;
			const right = parseAnd();
			if ( ! left.ok ) {
				left = right;
			}
		}
		return left;
	}

	function parseAnd() {
		let left = parseAtom();
		while ( tokens[ pos ] === 'AND' ) {
			pos++;
			const right = parseAtom();
			left = {
				ok: left.ok && right.ok,
				used: [ ...left.used, ...right.used ],
			};
		}
		return left;
	}

	function parseAtom() {
		const token = tokens[ pos++ ];
		if ( token === '(' ) {
			const inner = parseOr();
			if ( tokens[ pos++ ] !== ')' ) {
				return { ok: false, used: [] };
			}
			return inner;
		}
		if ( tokens[ pos ] === 'WITH' ) {
			pos += 2;
			return { ok: false, used: [ `${ token } WITH exception` ] };
		}
		return { ok: ALLOWED.has( token ), used: [ token ] };
	}

	if ( tokens.length === 0 ) {
		return { ok: false, used: [] };
	}

	const result = parseOr();
	return pos === tokens.length ? result : { ok: false, used: result.used };
}

/**
 * Reads a JSON file.
 *
 * @param {string} file Path.
 * @return {Object} Parsed JSON.
 */
function readJson( file ) {
	return JSON.parse( readFileSync( file, 'utf8' ) );
}

/**
 * Lists the packages of a composer.lock.
 *
 * @param {string} file Path of composer.lock.
 * @return {{name: string, version: string, license: string, dev: boolean}[]} Packages.
 */
function composerPackages( file ) {
	const lock = readJson( file );
	const map = ( dev ) => ( pkg ) => ( {
		name: pkg.name,
		version: pkg.version,
		// A Composer license list means "any of these" (dual licensing).
		license: ( pkg.license || [] ).join( ' OR ' ),
		dev,
	} );
	return [
		...( lock.packages || [] ).map( map( false ) ),
		...( lock[ 'packages-dev' ] || [] ).map( map( true ) ),
	];
}

/**
 * Lists the packages of a package-lock.json (lockfileVersion 2 or 3).
 *
 * @param {string} file Path of package-lock.json.
 * @return {{name: string, version: string, license: string, dev: boolean}[]} Packages.
 */
function npmPackages( file ) {
	const lock = readJson( file );
	return Object.entries( lock.packages || {} )
		.filter( ( [ path, pkg ] ) => path !== '' && ! pkg.link )
		.map( ( [ path, pkg ] ) => {
			let license = pkg.license || '';
			if ( typeof license === 'object' ) {
				license = license.type || '';
			}
			return {
				name: path.replace( /^.*node_modules\//, '' ),
				version: pkg.version || '',
				license,
				dev: Boolean( pkg.dev || pkg.devOptional ),
			};
		} );
}

/**
 * Finds the lock files of the repo.
 *
 * @return {string[]} Paths.
 */
function defaultLockFiles() {
	const files = [
		'composer.lock',
		'package-lock.json',
		'packages/coding-standards/psalm/composer.lock',
	];
	const pluginsDir = join( ROOT, 'plugins' );
	if ( existsSync( pluginsDir ) ) {
		for ( const entry of readdirSync( pluginsDir, {
			withFileTypes: true,
		} ) ) {
			if ( entry.isDirectory() ) {
				files.push( `plugins/${ entry.name }/composer.lock` );
				files.push( `plugins/${ entry.name }/package-lock.json` );
			}
		}
	}
	return files
		.map( ( file ) => join( ROOT, file ) )
		.filter( ( file ) => existsSync( file ) );
}

function main() {
	const args = process.argv.slice( 2 );
	const includeDev = args.includes( '--include-dev' );
	const fileArgs = args.filter( ( arg ) => ! arg.startsWith( '--' ) );
	const files = fileArgs.length > 0 ? fileArgs : defaultLockFiles();

	let failures = 0;

	for ( const file of files ) {
		const packages =
			basename( file ) === 'composer.lock'
				? composerPackages( file )
				: npmPackages( file );
		const checked = packages.filter( ( pkg ) => includeDev || ! pkg.dev );
		const label = relative( process.cwd(), file ) || file;

		for ( const pkg of checked ) {
			const result = evaluate( pkg.license );
			if ( ! result.ok ) {
				failures++;
				console.error(
					`FAIL ${ label }: ${ pkg.name }@${ pkg.version } license "${
						pkg.license || 'none'
					}" is not on the allowlist`
				);
				continue;
			}
			for ( const id of result.used ) {
				if ( CONDITIONS[ id ] ) {
					console.log(
						`NOTE ${ label }: ${ pkg.name }@${ pkg.version } ${ id }: ${ CONDITIONS[ id ] }`
					);
				}
			}
		}

		console.log(
			`${ label }: ${ checked.length } shipped package(s) checked, ${
				packages.length - checked.length
			} dev-only package(s) skipped`
		);
	}

	if ( failures > 0 ) {
		console.error( `License check failed: ${ failures } package(s).` );
		process.exit( 1 );
	}
	console.log( 'License check passed.' );
}

main();
