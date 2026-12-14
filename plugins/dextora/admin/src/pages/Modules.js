/**
 * WordPress dependencies
 */
import { __, _n, sprintf } from '@wordpress/i18n';
import { Button, Notice } from '@wordpress/components';
import { useCallback, useEffect, useMemo, useState } from '@wordpress/element';
import { addQueryArgs } from '@wordpress/url';

/**
 * Internal dependencies
 */
import { get, send } from '../api';
import config from '../config';
import {
	byMarket,
	categories,
	filterModules,
	groupModules,
	marketBadge,
	marketOptions,
	statusTone,
} from '../lib/catalog';
import { categoryLabel, marketName, statusLabel } from '../lib/labels';
import { Search } from '../components/icons';
import {
	Badge,
	CategoryIcon,
	Empty,
	ErrorNotice,
	Loading,
	PageTitle,
	ServiceBlock,
} from '../components/ui';

/**
 * Text of a catalog action button.
 *
 * @param {string} action install, activate, update.
 * @return {string} Text.
 */
function actionLabel( action ) {
	switch ( action ) {
		case 'install':
			return __( 'Install', 'dextora' );
		case 'activate':
			return __( 'Activate', 'dextora' );
		case 'update':
			return __( 'Update', 'dextora' );
		default:
			return action;
	}
}

/**
 * URL of the settings screen of a module.
 *
 * @param {string} id Module id.
 * @return {string} URL.
 */
export function settingsUrl( id ) {
	return addQueryArgs( config.urls.settings, { module: id } );
}

/**
 * One module card (Figma "Module card").
 *
 * @param {Object}                       props        Props.
 * @param {Object}                       props.module Catalog module.
 * @param {string}                       props.busy   Running action or ''.
 * @param {(...args: unknown[]) => void} props.onRun  Runs a catalog action.
 * @return {Element} Card.
 */
export function ModuleCard( { module, busy, onRun } ) {
	const version = module.installed_version || module.wporg_version || '';
	const headingId = `dextora-module-${ module.slug }`;

	return (
		<li className="dextora-module" aria-labelledby={ headingId }>
			<span
				className={ `dextora-module__icon${ module.status === 'planned' ? ' is-muted' : '' }` }
			>
				<CategoryIcon category={ module.category } />
			</span>
			<div className="dextora-module__body">
				<div className="dextora-module__head">
					<h4 id={ headingId } className="dextora-module__name">
						{ module.name }
					</h4>
					{ version && (
						<span className="dextora-module__version">
							v{ version }
						</span>
					) }
					<Badge tone="neutral">
						{ marketBadge(
							module.markets,
							__( 'All', 'dextora' )
						) }
					</Badge>
				</div>
				<p className="dextora-module__text">{ module.description }</p>
				<p className="dextora-module__meta">
					{ categoryLabel( module.category ) }
				</p>
			</div>
			<div className="dextora-module__side">
				<Badge tone={ statusTone( module.status ) }>
					{ statusLabel( module.status ) }
				</Badge>
				{ ( module.actions || [] ).map( ( action ) => {
					if ( action.action === 'settings' ) {
						return action.can ? (
							<a
								key="settings"
								className="dextora-link"
								href={ settingsUrl( action.target ) }
							>
								{ __( 'Settings', 'dextora' ) }
							</a>
						) : null;
					}
					if ( ! action.can ) {
						return null;
					}
					return (
						<Button
							key={ action.action }
							variant={
								action.action === 'install'
									? 'primary'
									: 'secondary'
							}
							isBusy={ busy === action.action }
							disabled={ busy !== '' }
							aria-disabled={ busy !== '' }
							onClick={ () => onRun( module, action ) }
						>
							{ actionLabel( action.action ) }
							<span className="screen-reader-text">{ ` ${ module.name }` }</span>
						</Button>
					);
				} ) }
				{ module.status === 'needs_core_update' && (
					<span className="dextora-muted">
						{ __(
							'Update DEXTORA to use this module.',
							'dextora'
						) }
					</span>
				) }
			</div>
		</li>
	);
}

/**
 * A titled group of module cards.
 *
 * @param {Object}                       props         Props.
 * @param {string}                       props.title   Title.
 * @param {Object[]}                     props.modules Modules.
 * @param {Object}                       props.busy    Slug → running action.
 * @param {(...args: unknown[]) => void} props.onRun   Runs a catalog action.
 * @return {Element|null} Group.
 */
function Group( { title, modules, busy, onRun } ) {
	if ( modules.length === 0 ) {
		return null;
	}
	return (
		<section className="dextora-group">
			<h3 className="dextora-group__h">
				{ title }{ ' ' }
				<span className="dextora-count">{ modules.length }</span>
			</h3>
			<ul className="dextora-modules">
				{ modules.map( ( m ) => (
					<ModuleCard
						key={ m.slug }
						module={ m }
						busy={ busy[ m.slug ] || '' }
						onRun={ onRun }
					/>
				) ) }
			</ul>
		</section>
	);
}

/**
 * Modules catalog screen (UI.md §3, §3.1; Figma 01 Modules).
 *
 * @return {Element} Screen.
 */
export default function Modules() {
	const [ data, setData ] = useState( null );
	const [ error, setError ] = useState( null );
	const [ market, setMarket ] = useState( '' );
	const [ category, setCategory ] = useState( '' );
	const [ search, setSearch ] = useState( '' );
	const [ busy, setBusy ] = useState( {} );
	const [ done, setDone ] = useState( '' );

	// The wordpress.org query runs only on this screen (SR-CORE-19, SR-CORE-47).
	const load = useCallback(
		() =>
			get( '/catalog', { market: 'all', remote: true } )
				.then( ( res ) => {
					setData( res );
					setError( null );
				} )
				.catch( setError ),
		[]
	);

	useEffect( () => {
		load();
	}, [ load ] );

	const store = data ? data.store_market : '';
	const all = useMemo( () => ( data ? data.modules : [] ), [ data ] );
	const inMarket = useMemo(
		() => byMarket( all, market, store ),
		[ all, market, store ]
	);
	const shown = useMemo(
		() => filterModules( inMarket, category, search ),
		[ inMarket, category, search ]
	);
	const groups = groupModules( shown );

	const run = ( module, action ) => {
		setBusy( ( b ) => ( { ...b, [ module.slug ]: action.action } ) );
		setDone( '' );
		send( `/catalog/${ action.target }/${ action.action }` )
			.then( () => {
				setDone(
					sprintf(
						/* translators: %s: module name. */
						__( 'Done: %s.', 'dextora' ),
						module.name
					)
				);
				return load();
			} )
			.catch( setError )
			.finally( () =>
				setBusy( ( b ) => {
					const next = { ...b };
					delete next[ module.slug ];
					return next;
				} )
			);
	};

	return (
		<>
			<PageTitle
				title={ __( 'Modules', 'dextora' ) }
				lead={ __(
					'Free DEXTORA modules for WordPress and WooCommerce. Turn on only what your store needs.',
					'dextora'
				) }
			/>
			<ErrorNotice error={ error } onDismiss={ () => setError( null ) } />
			{ done && (
				<Notice status="success" onRemove={ () => setDone( '' ) }>
					{ done }
				</Notice>
			) }
			{ ! data && ! error && <Loading lines={ 4 } /> }
			{ data && (
				<>
					{ data.remote === 'failed' && (
						<Notice status="info" isDismissible={ false }>
							{ __(
								'The list from wordpress.org could not be loaded. The built-in list is shown.',
								'dextora'
							) }
						</Notice>
					) }
					<div className="dextora-filters">
						<div
							className="dextora-filters__row"
							role="group"
							aria-labelledby="dextora-market-label"
						>
							<span
								id="dextora-market-label"
								className="dextora-filters__label"
							>
								{ __( 'Market:', 'dextora' ) }
							</span>
							{ marketOptions( all, store ).map( ( o ) => (
								<button
									type="button"
									key={ o.value || 'store' }
									className="dextora-chip"
									aria-pressed={ market === o.value }
									onClick={ () => setMarket( o.value ) }
								>
									{ o.value === ''
										? sprintf(
												/* translators: %s: country name. */
												__(
													'%s (store country)',
													'dextora'
												),
												marketName(
													o.code,
													config.countries
												)
											)
										: marketName(
												o.code,
												config.countries
											) }
									<span className="dextora-chip__count">
										{ o.count }
									</span>
								</button>
							) ) }
							{ store && (
								<span className="dextora-muted dextora-filters__hint">
									{ __(
										'The country comes from the WooCommerce settings. Modules of other markets are under "All markets".',
										'dextora'
									) }
								</span>
							) }
						</div>
						<div className="dextora-filters__row">
							<div
								className="dextora-filters__chips"
								role="group"
								aria-label={ __( 'Category', 'dextora' ) }
							>
								<button
									type="button"
									className="dextora-chip"
									aria-pressed={ category === '' }
									onClick={ () => setCategory( '' ) }
								>
									{ __( 'All', 'dextora' ) }
									<span className="dextora-chip__count">
										{ inMarket.length }
									</span>
								</button>
								{ categories( inMarket ).map( ( c ) => (
									<button
										type="button"
										key={ c.id }
										className="dextora-chip"
										aria-pressed={ category === c.id }
										onClick={ () => setCategory( c.id ) }
									>
										{ categoryLabel( c.id ) }
										<span className="dextora-chip__count">
											{ c.count }
										</span>
									</button>
								) ) }
							</div>
							<div className="dextora-search">
								<label
									htmlFor="dextora-module-search"
									className="screen-reader-text"
								>
									{ __( 'Search modules', 'dextora' ) }
								</label>
								<Search />
								<input
									id="dextora-module-search"
									type="search"
									value={ search }
									placeholder={ __(
										'Search modules',
										'dextora'
									) }
									onChange={ ( e ) =>
										setSearch( e.target.value )
									}
								/>
							</div>
						</div>
					</div>
					<p className="screen-reader-text" aria-live="polite">
						{ sprintf(
							/* translators: %d: number of modules. */
							_n(
								'%d module shown.',
								'%d modules shown.',
								shown.length,
								'dextora'
							),
							shown.length
						) }
					</p>
					{ shown.length === 0 && (
						<Empty>
							{ __( 'No modules match the filter.', 'dextora' ) }
						</Empty>
					) }
					<Group
						title={ __( 'Installed', 'dextora' ) }
						modules={ groups.installed }
						busy={ busy }
						onRun={ run }
					/>
					<Group
						title={ __( 'Available to install', 'dextora' ) }
						modules={ groups.available }
						busy={ busy }
						onRun={ run }
					/>
					<Group
						title={ __( 'Coming soon', 'dextora' ) }
						modules={ groups.planned }
						busy={ busy }
						onRun={ run }
					/>
					{ ! config.canInstall && groups.available.length > 0 && (
						<p className="dextora-muted">
							{ config.multisite
								? __(
										'Ask the network administrator to install modules.',
										'dextora'
									)
								: __(
										'You cannot install plugins on this site. Ask an administrator.',
										'dextora'
									) }
						</p>
					) }
				</>
			) }
			<ServiceBlock />
		</>
	);
}
