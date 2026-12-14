#!/usr/bin/env node
/**
 * User docs check (CI job "Docs check").
 *
 * Checks docs/user/ against the contract in docs/user/README.md:
 * - platforms.json, every module.json and every page frontmatter against their JSON Schemas;
 * - folder layout, platform and slug folders, required pages and their fixed order;
 * - translation rule: each page in every language, or `translation: "pending"`;
 * - relative links resolve inside the same platform and language; no absolute site links;
 * - images have alt text, live in the module assets/ folder and exist;
 * - Markdown limits: no H1, no raw HTML, only NOTE and WARNING admonitions, code blocks with a language;
 * - placeholders `TODO(` only in draft pages or planned modules.
 *
 * No dependencies: the script has a minimal frontmatter parser (the strict YAML subset of the
 * contract) and a JSON Schema validator for the keywords that the three schemas use.
 *
 * Usage:
 *   node bin/check-user-docs.mjs                # checks docs/user/
 *   node bin/check-user-docs.mjs --root <dir>   # checks another folder with the same layout
 *
 * Exit code: 0 = pass, 1 = fail.
 */

import { existsSync, readdirSync, readFileSync, statSync } from 'node:fs';
import { dirname, extname, join, normalize, relative, sep } from 'node:path';
import { fileURLToPath } from 'node:url';

const REPO = join( fileURLToPath( new URL( '.', import.meta.url ) ), '..' );

const args = process.argv.slice( 2 );
const rootArg = args.indexOf( '--root' );
const DOCS =
	rootArg >= 0 && args[ rootArg + 1 ]
		? normalize( args[ rootArg + 1 ] )
		: join( REPO, 'docs', 'user' );

/** Required top-level pages and their fixed `order` (README §5.1). */
const REQUIRED_PAGES = {
	index: 1,
	install: 10,
	setup: 20,
	faq: 80,
	troubleshooting: 85,
	developers: 90,
	changelog: 99,
};
const GUIDE_ORDER = { min: 30, max: 79 };
const ADMONITIONS = new Set( [ 'NOTE', 'WARNING' ] );
const IMAGE_TYPES = new Set( [ '.png', '.jpg', '.jpeg', '.webp' ] );
const NAME = /^[a-z0-9]+(-[a-z0-9]+)*$/;
const TOP_FILES = new Set( [
	'README.md',
	'platforms.json',
	'platforms.schema.json',
	'module.schema.json',
	'page.schema.json',
] );

/** @typedef {string|number|boolean|null|Object|Array} JsonValue */

const errors = [];
let pageCount = 0;
let moduleCount = 0;

/**
 * Records an error for a file.
 *
 * @param {string} file    Absolute path.
 * @param {string} message Error text.
 */
function fail( file, message ) {
	errors.push( `${ relative( REPO, file ) || file }: ${ message }` );
}

/**
 * Reads a JSON file.
 *
 * @param {string} file Absolute path.
 * @return {JsonValue} Parsed value, or undefined on error.
 */
function readJson( file ) {
	try {
		return JSON.parse( readFileSync( file, 'utf8' ) );
	} catch ( error ) {
		fail( file, `invalid JSON: ${ error.message }` );
		return undefined;
	}
}

/* ------------------------------------------------------------------------ */
/* JSON Schema subset                                                        */
/* ------------------------------------------------------------------------ */

const ANNOTATIONS = new Set( [
	'$schema',
	'$id',
	'$comment',
	'title',
	'description',
	'examples',
] );
const KEYWORDS = new Set( [
	'type',
	'enum',
	'const',
	'required',
	'properties',
	'additionalProperties',
	'items',
	'minItems',
	'maxItems',
	'uniqueItems',
	'minLength',
	'maxLength',
	'pattern',
	'minimum',
	'maximum',
	'allOf',
	'if',
	'then',
] );

/**
 * Returns the JSON type name of a value.
 *
 * @param {JsonValue} value Value.
 * @return {string} JSON Schema type name.
 */
function typeOf( value ) {
	if ( value === null ) {
		return 'null';
	}
	if ( Array.isArray( value ) ) {
		return 'array';
	}
	if ( Number.isInteger( value ) ) {
		return 'integer';
	}
	return typeof value;
}

/**
 * Validates a value against a schema. Supports only the keywords in KEYWORDS;
 * an unknown keyword stops the script, so the schemas stay in this subset.
 *
 * @param {Object}    schema Schema.
 * @param {JsonValue} value  Value.
 * @param {string}    path   JSON path for messages.
 * @param {string[]}  out    Error list.
 */
function validate( schema, value, path, out ) {
	for ( const key of Object.keys( schema ) ) {
		if ( ! KEYWORDS.has( key ) && ! ANNOTATIONS.has( key ) ) {
			throw new Error( `Schema keyword "${ key }" is not supported.` );
		}
	}
	const type = typeOf( value );
	if ( schema.type ) {
		const types = [].concat( schema.type );
		const ok =
			types.includes( type ) ||
			( type === 'integer' && types.includes( 'number' ) );
		if ( ! ok ) {
			out.push( `${ path }: must be ${ types.join( ' or ' ) }` );
			return;
		}
	}
	if ( schema.enum && ! schema.enum.some( ( item ) => item === value ) ) {
		out.push( `${ path }: must be one of ${ schema.enum.join( ', ' ) }` );
	}
	if ( 'const' in schema && schema.const !== value ) {
		out.push( `${ path }: must be ${ JSON.stringify( schema.const ) }` );
	}
	if ( type === 'string' ) {
		const length = [ ...value ].length;
		if ( schema.minLength !== undefined && length < schema.minLength ) {
			out.push(
				`${ path }: ${ length } characters, min ${ schema.minLength }`
			);
		}
		if ( schema.maxLength !== undefined && length > schema.maxLength ) {
			out.push(
				`${ path }: ${ length } characters, max ${ schema.maxLength }`
			);
		}
		if (
			schema.pattern &&
			! new RegExp( schema.pattern, 'u' ).test( value )
		) {
			out.push(
				`${ path }: "${ value }" does not match ${ schema.pattern }`
			);
		}
	}
	if ( type === 'integer' || type === 'number' ) {
		if ( schema.minimum !== undefined && value < schema.minimum ) {
			out.push( `${ path }: min ${ schema.minimum }` );
		}
		if ( schema.maximum !== undefined && value > schema.maximum ) {
			out.push( `${ path }: max ${ schema.maximum }` );
		}
	}
	if ( type === 'array' ) {
		if ( schema.minItems !== undefined && value.length < schema.minItems ) {
			out.push( `${ path }: min ${ schema.minItems } items` );
		}
		if ( schema.maxItems !== undefined && value.length > schema.maxItems ) {
			out.push( `${ path }: max ${ schema.maxItems } items` );
		}
		if ( schema.uniqueItems ) {
			const seen = value.map( ( item ) => JSON.stringify( item ) );
			if ( new Set( seen ).size !== seen.length ) {
				out.push( `${ path }: items must be unique` );
			}
		}
		if ( schema.items ) {
			value.forEach( ( item, index ) =>
				validate( schema.items, item, `${ path }[${ index }]`, out )
			);
		}
	}
	if ( type === 'object' ) {
		for ( const key of schema.required || [] ) {
			if ( ! ( key in value ) ) {
				out.push( `${ path }: missing "${ key }"` );
			}
		}
		const props = schema.properties || {};
		for ( const [ key, item ] of Object.entries( value ) ) {
			if ( props[ key ] ) {
				validate( props[ key ], item, `${ path }.${ key }`, out );
			} else if ( schema.additionalProperties === false ) {
				out.push( `${ path }: unknown key "${ key }"` );
			} else if ( typeof schema.additionalProperties === 'object' ) {
				validate(
					schema.additionalProperties,
					item,
					`${ path }.${ key }`,
					out
				);
			}
		}
	}
	for ( const sub of schema.allOf || [] ) {
		validate( sub, value, path, out );
	}
	if ( schema.if ) {
		const probe = [];
		validate( schema.if, value, path, probe );
		if ( probe.length === 0 && schema.then ) {
			validate( schema.then, value, path, out );
		}
	}
}

/**
 * Validates a value and records the errors for a file.
 *
 * @param {Object}    schema Schema.
 * @param {JsonValue} value  Value.
 * @param {string}    file   Absolute path.
 * @param {string}    label  Root label for the path.
 */
function check( schema, value, file, label ) {
	const out = [];
	validate( schema, value, label, out );
	out.forEach( ( message ) => fail( file, message ) );
}

/* ------------------------------------------------------------------------ */
/* Frontmatter: strict YAML subset (README §5.2)                             */
/* ------------------------------------------------------------------------ */

/**
 * Parses one scalar of the subset: a double-quoted string, an integer,
 * true, false or null.
 *
 * @param {string} raw Raw value.
 * @return {JsonValue} Value.
 */
function parseScalar( raw ) {
	const text = raw.trim();
	if ( text.startsWith( '"' ) ) {
		return JSON.parse( text );
	}
	if ( text === 'true' || text === 'false' ) {
		return text === 'true';
	}
	if ( text === 'null' ) {
		return null;
	}
	if ( /^-?\d+$/.test( text ) ) {
		return Number( text );
	}
	throw new Error( `value ${ text } must be in double quotes` );
}

/**
 * Splits a page into frontmatter data and body.
 *
 * @param {string} text Page text.
 * @return {{data: Object, body: string, bodyLine: number}} Parts.
 */
function parsePage( text ) {
	const lines = text.replace( /\r\n?/g, '\n' ).split( '\n' );
	if ( lines[ 0 ] !== '---' ) {
		throw new Error( 'the page must start with a "---" frontmatter line' );
	}
	const end = lines.indexOf( '---', 1 );
	if ( end < 0 ) {
		throw new Error( 'no closing "---" frontmatter line' );
	}
	const data = {};
	let list = null;
	let item = null;
	let itemIndent = 0;
	for ( let i = 1; i < end; i++ ) {
		const line = lines[ i ];
		const where = `frontmatter line ${ i + 1 }`;
		if ( line.trim() === '' || line.trim().startsWith( '#' ) ) {
			continue;
		}
		const top = /^([a-z_]+):(?:[ \t]+(.*))?$/.exec( line );
		if ( top ) {
			if ( top[ 1 ] in data ) {
				throw new Error( `${ where }: duplicate key "${ top[ 1 ] }"` );
			}
			item = null;
			if ( top[ 2 ] === undefined || top[ 2 ].trim() === '' ) {
				list = [];
				data[ top[ 1 ] ] = list;
			} else {
				list = null;
				data[ top[ 1 ] ] = parseScalar( top[ 2 ] );
			}
			continue;
		}
		const dash = /^(\s*)-[ \t]+(.*)$/.exec( line );
		if ( dash && list ) {
			itemIndent = dash[ 1 ].length;
			const pair = /^([a-z_]+):[ \t]+(.+)$/.exec( dash[ 2 ] );
			if ( pair ) {
				item = { [ pair[ 1 ] ]: parseScalar( pair[ 2 ] ) };
				list.push( item );
			} else {
				item = null;
				list.push( parseScalar( dash[ 2 ] ) );
			}
			continue;
		}
		const cont = /^(\s+)([a-z_]+):[ \t]+(.+)$/.exec( line );
		if ( cont && item && cont[ 1 ].length > itemIndent ) {
			if ( cont[ 2 ] in item ) {
				throw new Error( `${ where }: duplicate key "${ cont[ 2 ] }"` );
			}
			item[ cont[ 2 ] ] = parseScalar( cont[ 3 ] );
			continue;
		}
		throw new Error( `${ where }: syntax is outside the allowed subset` );
	}
	return {
		data,
		body: lines.slice( end + 1 ).join( '\n' ),
		bodyLine: end + 2,
	};
}

/* ------------------------------------------------------------------------ */
/* Markdown body                                                             */
/* ------------------------------------------------------------------------ */

/**
 * Checks the Markdown body of a page.
 *
 * @param {string} file      Absolute path of the page.
 * @param {string} body      Markdown body.
 * @param {number} firstLine Line number of the first body line.
 * @param {Object} ctx       Module context: dir, platformDir, lang.
 */
function checkBody( file, body, firstLine, ctx ) {
	let fence = null;
	body.split( '\n' ).forEach( ( raw, index ) => {
		const at = `line ${ firstLine + index }`;
		const fenceMatch = /^\s*(```+|~~~+)(.*)$/.exec( raw );
		if ( fenceMatch ) {
			if ( fence === null ) {
				fence = fenceMatch[ 1 ];
				if ( fenceMatch[ 2 ].trim() === '' ) {
					fail( file, `${ at }: code block without a language tag` );
				}
			} else if ( fenceMatch[ 1 ].startsWith( fence ) ) {
				fence = null;
			}
			return;
		}
		if ( fence !== null ) {
			return;
		}
		const line = raw.replace( /`[^`]*`/g, '``' );
		if ( /^#\s/.test( line ) ) {
			fail( file, `${ at }: "#" heading; the title is the H1, use "##"` );
		}
		if ( /^#{4,}\s/.test( line ) ) {
			fail( file, `${ at }: use only "##" and "###" headings` );
		}
		if ( /<\/?[A-Za-z!][^>]*>/.test( line ) ) {
			fail( file, `${ at }: raw HTML is not allowed` );
		}
		const note = /^\s*>\s*\[!([A-Za-z]+)\]/.exec( line );
		if ( note && ! ADMONITIONS.has( note[ 1 ] ) ) {
			fail(
				file,
				`${ at }: admonition "${ note[ 1 ] }"; use NOTE or WARNING`
			);
		}
		const links = /(!?)\[([^\]]*)\]\(([^)\s]+)(?:\s+"[^"]*")?\)/g;
		let match;
		while ( ( match = links.exec( line ) ) !== null ) {
			if ( match[ 1 ] === '!' ) {
				checkImage( file, at, match[ 2 ], match[ 3 ], ctx );
			} else {
				checkLink( file, at, match[ 3 ], ctx );
			}
		}
	} );
	if ( fence !== null ) {
		fail( file, 'code block is not closed' );
	}
}

/**
 * Checks one image reference.
 *
 * @param {string} file   Page path.
 * @param {string} at     Line label.
 * @param {string} alt    Alt text.
 * @param {string} target Image path.
 * @param {Object} ctx    Module context.
 */
function checkImage( file, at, alt, target, ctx ) {
	if ( alt.trim() === '' ) {
		fail( file, `${ at }: image "${ target }" has no alt text` );
	}
	if ( /^[a-z]+:/i.test( target ) || target.startsWith( '/' ) ) {
		fail( file, `${ at }: image "${ target }" must be a relative path` );
		return;
	}
	const path = normalize( join( dirname( file ), target ) );
	const assets = join( ctx.dir, 'assets' ) + sep;
	if ( ! path.startsWith( assets ) ) {
		fail(
			file,
			`${ at }: image "${ target }" is not in the module assets/`
		);
	} else if ( ! IMAGE_TYPES.has( extname( path ).toLowerCase() ) ) {
		fail( file, `${ at }: image "${ target }" must be png, jpg or webp` );
	} else if ( ! existsSync( path ) ) {
		fail( file, `${ at }: image "${ target }" does not exist` );
	}
}

/**
 * Checks one link.
 *
 * @param {string} file   Page path.
 * @param {string} at     Line label.
 * @param {string} target Link target.
 * @param {Object} ctx    Module context.
 */
function checkLink( file, at, target, ctx ) {
	if ( target.startsWith( '#' ) || target.startsWith( 'mailto:' ) ) {
		return;
	}
	if ( /^[a-z]+:/i.test( target ) ) {
		if ( ! target.startsWith( 'https://' ) ) {
			fail( file, `${ at }: link "${ target }" must use https` );
		} else if (
			/^https:\/\/([a-z0-9-]+\.)*dextora\.agency(\/|$)/i.test( target )
		) {
			fail(
				file,
				`${ at }: absolute dextora.agency link; use a relative .md link (service links come from module.json)`
			);
		}
		return;
	}
	const path = normalize( join( dirname( file ), target.split( '#' )[ 0 ] ) );
	if ( ! path.endsWith( '.md' ) ) {
		fail(
			file,
			`${ at }: internal link "${ target }" must point to a .md page`
		);
		return;
	}
	if ( ! existsSync( path ) ) {
		fail( file, `${ at }: link "${ target }" does not resolve` );
		return;
	}
	const parts = relative( ctx.platformDir, path ).split( sep );
	if ( parts[ 0 ] === '..' || parts.length < 3 ) {
		fail( file, `${ at }: link "${ target }" leaves the platform docs` );
	} else if ( parts[ 1 ] !== ctx.lang ) {
		fail(
			file,
			`${ at }: link "${ target }" points into another language`
		);
	}
}

/* ------------------------------------------------------------------------ */
/* Walk                                                                      */
/* ------------------------------------------------------------------------ */

/**
 * Lists the pages of a language folder as relative ids ("setup", "guides/x").
 *
 * @param {string} langDir Language folder.
 * @return {string[]} Page ids.
 */
function listPages( langDir ) {
	const pages = [];
	for ( const entry of readdirSync( langDir ).sort() ) {
		const path = join( langDir, entry );
		if ( statSync( path ).isDirectory() ) {
			if ( entry !== 'guides' ) {
				fail( path, 'only the "guides" sub-folder is allowed' );
				continue;
			}
			for ( const guide of readdirSync( path ).sort() ) {
				const guidePath = join( path, guide );
				if ( statSync( guidePath ).isDirectory() ) {
					fail( guidePath, 'no folders inside guides/' );
				} else if (
					! guide.endsWith( '.md' ) ||
					! NAME.test( guide.slice( 0, -3 ) )
				) {
					fail( guidePath, 'guide file name must be <a-z0-9->.md' );
				} else {
					pages.push( `guides/${ guide.slice( 0, -3 ) }` );
				}
			}
		} else if ( ! entry.endsWith( '.md' ) ) {
			fail( path, 'only .md files are allowed in a language folder' );
		} else if ( ! ( entry.slice( 0, -3 ) in REQUIRED_PAGES ) ) {
			fail(
				path,
				`unknown page; allowed: ${ Object.keys( REQUIRED_PAGES ).join( ', ' ) }, guides/*`
			);
		} else {
			pages.push( entry.slice( 0, -3 ) );
		}
	}
	return pages;
}

/**
 * Checks one module folder.
 *
 * @param {string} dir         Module folder.
 * @param {string} platform    Platform id from the folder name.
 * @param {string} platformDir Platform folder.
 * @param {Object} schemas     Loaded schemas.
 */
function checkModule( dir, platform, platformDir, schemas ) {
	const file = join( dir, 'module.json' );
	if ( ! existsSync( file ) ) {
		fail( dir, 'module folder without module.json' );
		return;
	}
	const mod = readJson( file );
	if ( mod === undefined ) {
		return;
	}
	moduleCount++;
	const slug = dir.split( sep ).pop();
	check( schemas.module, mod, file, 'module' );
	if ( mod.slug !== slug ) {
		fail(
			file,
			`slug "${ mod.slug }" differs from the folder name "${ slug }"`
		);
	}
	if ( mod.platform !== platform ) {
		fail(
			file,
			`platform "${ mod.platform }" differs from the folder "${ platform }"`
		);
	}
	const planned = mod.status === 'planned';
	if ( ! planned ) {
		if ( JSON.stringify( mod ).includes( 'TODO(' ) ) {
			fail(
				file,
				`status "${ mod.status }" does not allow TODO placeholders`
			);
		}
		if ( ! mod.version ) {
			fail( file, `status "${ mod.status }" needs a version` );
		}
	}
	if (
		mod.status === 'stable' &&
		platform === 'woocommerce' &&
		! mod.distribution?.wordpress_org_url
	) {
		fail( file, 'a stable WooCommerce module needs wordpress_org_url' );
	}
	if ( mod.github_path ) {
		if (
			platform === 'woocommerce' &&
			mod.github_path !== `plugins/${ slug }`
		) {
			fail( file, `github_path must be "plugins/${ slug }"` );
		}
		if ( ! planned && ! existsSync( join( REPO, mod.github_path ) ) ) {
			fail( file, `github_path "${ mod.github_path }" does not exist` );
		}
	}

	const languages = Array.isArray( mod.languages ) ? mod.languages : [];
	for ( const entry of readdirSync( dir ) ) {
		const path = join( dir, entry );
		if ( entry === 'module.json' ) {
			continue;
		}
		if ( entry === 'assets' && statSync( path ).isDirectory() ) {
			for ( const asset of readdirSync( path ) ) {
				if ( ! IMAGE_TYPES.has( extname( asset ).toLowerCase() ) ) {
					fail(
						join( path, asset ),
						'only png, jpg or webp images in assets/'
					);
				}
			}
			continue;
		}
		if ( ! languages.includes( entry ) ) {
			fail(
				path,
				'unexpected entry; allowed: module.json, assets/, language folders'
			);
		}
	}

	const pages = {};
	for ( const lang of languages ) {
		const langDir = join( dir, lang );
		if ( ! existsSync( langDir ) ) {
			fail( langDir, 'language folder is missing' );
			pages[ lang ] = {};
			continue;
		}
		pages[ lang ] = {};
		for ( const id of listPages( langDir ) ) {
			const path = join( langDir, `${ id }.md` );
			pageCount++;
			let page;
			try {
				page = parsePage( readFileSync( path, 'utf8' ) );
			} catch ( error ) {
				fail( path, error.message );
				continue;
			}
			pages[ lang ][ id ] = page.data;
			checkPage( path, id, page, mod, schemas, {
				dir,
				platformDir,
				lang,
			} );
		}
		for ( const id of Object.keys( REQUIRED_PAGES ) ) {
			if (
				! pages[ lang ][ id ] &&
				! existsSync( join( langDir, `${ id }.md` ) )
			) {
				fail( langDir, `required page "${ id }.md" is missing` );
			}
		}
		if (
			! Object.keys( pages[ lang ] ).some( ( id ) =>
				id.startsWith( 'guides/' )
			) &&
			! existsSync( join( langDir, 'guides' ) )
		) {
			fail( langDir, 'at least one guides/<guide>.md is required' );
		} else if (
			readdirSync( join( langDir ) ).includes( 'guides' ) &&
			readdirSync( join( langDir, 'guides' ) ).length === 0
		) {
			fail( langDir, 'at least one guides/<guide>.md is required' );
		}
	}

	// Translation rule (README §6).
	for ( const lang of languages ) {
		for ( const [ id, data ] of Object.entries( pages[ lang ] ) ) {
			const path = join( dir, lang, `${ id }.md` );
			const others = languages.filter( ( other ) => other !== lang );
			const missing = others.filter(
				( other ) => ! existsSync( join( dir, other, `${ id }.md` ) )
			);
			const pending = data.translation === 'pending';
			if ( pending && ! id.startsWith( 'guides/' ) ) {
				fail(
					path,
					'a required page cannot be translation: "pending"'
				);
			}
			if ( missing.length > 0 && ! pending ) {
				fail(
					path,
					`no counterpart in ${ missing.join( ', ' ) }; add it or set translation: "pending"`
				);
			}
			if ( missing.length === 0 && pending ) {
				fail(
					path,
					'the counterpart exists; remove translation: "pending"'
				);
			}
			for ( const other of others ) {
				const twin = pages[ other ]?.[ id ];
				if ( twin && twin.order !== data.order && lang < other ) {
					fail(
						path,
						`order ${ data.order } differs from the ${ other } counterpart (${ twin.order })`
					);
				}
			}
		}
	}
}

/**
 * Checks the frontmatter rules and the body of one page.
 *
 * @param {string} path    Page path.
 * @param {string} id      Page id.
 * @param {Object} page    Parsed page.
 * @param {Object} mod     module.json data.
 * @param {Object} schemas Loaded schemas.
 * @param {Object} ctx     Module context.
 */
function checkPage( path, id, page, mod, schemas, ctx ) {
	const { data } = page;
	check( schemas.page, data, path, 'frontmatter' );
	const isGuide = id.startsWith( 'guides/' );
	if ( isGuide ) {
		if (
			Number.isInteger( data.order ) &&
			( data.order < GUIDE_ORDER.min || data.order > GUIDE_ORDER.max )
		) {
			fail(
				path,
				`guide order must be ${ GUIDE_ORDER.min }–${ GUIDE_ORDER.max }`
			);
		}
	} else if ( data.order !== REQUIRED_PAGES[ id ] ) {
		fail( path, `order must be ${ REQUIRED_PAGES[ id ] } for "${ id }"` );
	}
	if ( id === 'faq' && ! data.faq ) {
		fail( path, 'faq.md needs the "faq" frontmatter list' );
	}
	if ( id !== 'faq' && data.faq ) {
		fail( path, '"faq" frontmatter is allowed only in faq.md' );
	}
	const planned = mod.status === 'planned';
	if ( data.applies_to === 'unreleased' && ! planned ) {
		fail(
			path,
			'applies_to "unreleased" is allowed only for planned modules'
		);
	}
	const text = JSON.stringify( data ) + page.body;
	if ( text.includes( 'TODO(' ) && data.draft !== true && ! planned ) {
		fail(
			path,
			'TODO placeholder in a published page; set draft: true or resolve it'
		);
	}
	checkBody( path, page.body, page.bodyLine, ctx );
}

/**
 * Entry point.
 */
function main() {
	if ( ! existsSync( DOCS ) ) {
		console.error( `Docs check: folder ${ DOCS } not found.` );
		process.exit( 1 );
	}
	const schemaDir = join( REPO, 'docs', 'user' );
	const schemas = {
		module: readJson( join( schemaDir, 'module.schema.json' ) ),
		page: readJson( join( schemaDir, 'page.schema.json' ) ),
		platforms: readJson( join( schemaDir, 'platforms.schema.json' ) ),
	};
	if ( Object.values( schemas ).includes( undefined ) ) {
		errors.forEach( ( message ) => console.error( message ) );
		process.exit( 1 );
	}

	// Platforms: data, schema and the platform enum must agree.
	const platformsFile = join( DOCS, 'platforms.json' );
	const platformIds = new Set();
	const enumIds = schemas.module.properties.platform.enum;
	if ( ! existsSync( platformsFile ) ) {
		fail( platformsFile, 'platforms.json is missing' );
	} else {
		const data = readJson( platformsFile );
		if ( data !== undefined ) {
			check( schemas.platforms, data, platformsFile, 'platforms' );
			for ( const platform of data.platforms || [] ) {
				if ( platformIds.has( platform.id ) ) {
					fail(
						platformsFile,
						`duplicate platform "${ platform.id }"`
					);
				}
				platformIds.add( platform.id );
			}
			const listed = [ ...platformIds ].sort().join( ',' );
			if ( listed !== [ ...enumIds ].sort().join( ',' ) ) {
				fail(
					platformsFile,
					`platform ids (${ listed }) differ from the module.schema.json enum`
				);
			}
			const schemaEnum =
				schemas.platforms.properties.platforms.items.properties.id.enum;
			if (
				[ ...schemaEnum ].sort().join( ',' ) !==
				[ ...enumIds ].sort().join( ',' )
			) {
				fail(
					platformsFile,
					'platforms.schema.json id enum differs from module.schema.json'
				);
			}
		}
	}

	for ( const entry of readdirSync( DOCS ).sort() ) {
		const path = join( DOCS, entry );
		if ( ! statSync( path ).isDirectory() ) {
			if ( ! TOP_FILES.has( entry ) ) {
				fail( path, 'unexpected file in docs/user/' );
			}
			continue;
		}
		if ( ! enumIds.includes( entry ) ) {
			fail(
				path,
				`folder is not a platform id (${ enumIds.join( ', ' ) })`
			);
			continue;
		}
		if ( ! platformIds.has( entry ) ) {
			fail( path, 'platform folder is not listed in platforms.json' );
		}
		for ( const slug of readdirSync( path ).sort() ) {
			const dir = join( path, slug );
			if ( ! statSync( dir ).isDirectory() ) {
				fail(
					dir,
					'only module folders are allowed in a platform folder'
				);
			} else if ( ! NAME.test( slug ) ) {
				fail( dir, 'module folder name must be <a-z0-9->' );
			} else {
				checkModule( dir, entry, path, schemas );
			}
		}
	}

	if ( errors.length > 0 ) {
		errors.forEach( ( message ) => console.error( message ) );
		console.error(
			`Docs check: FAIL, ${ errors.length } error(s) in ${ moduleCount } module(s), ${ pageCount } page(s).`
		);
		process.exit( 1 );
	}
	console.log(
		`Docs check: pass, ${ moduleCount } module(s), ${ pageCount } page(s).`
	);
}

main();
