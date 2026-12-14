/**
 * WordPress dependencies
 */
import { __, sprintf } from '@wordpress/i18n';
import { useEffect, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import { get } from '../api';
import config from '../config';
import { ATTENTION, INSTALLED, statusTone } from '../lib/catalog';
import { checkLabel, checkTone, statusLabel } from '../lib/labels';
import {
	Badge,
	CategoryIcon,
	Empty,
	ErrorNotice,
	Loading,
	PageTitle,
	ServiceBlock,
} from '../components/ui';
import { settingsUrl } from './Modules';

/**
 * Dashboard (UI.md §3): onboarding prompt, needs attention, module status, diagnostics summary.
 * Uses the local catalog only; the wordpress.org query runs on the catalog screen (SR-CORE-19).
 *
 * @return {Element} Screen.
 */
export default function Dashboard() {
	const [ catalog, setCatalog ] = useState( null );
	const [ checks, setChecks ] = useState( null );
	const [ onboarding, setOnboarding ] = useState( null );
	const [ error, setError ] = useState( null );

	useEffect( () => {
		get( '/catalog', { market: 'all' } )
			.then( setCatalog )
			.catch( setError );
		get( '/diagnostics' )
			.then( ( res ) => setChecks( res.checks || [] ) )
			.catch( setError );
		get( '/onboarding' )
			.then( ( res ) => setOnboarding( res.state ) )
			.catch( () => setOnboarding( null ) );
	}, [] );

	const installed = catalog
		? catalog.modules.filter( ( m ) => INSTALLED.includes( m.status ) )
		: [];
	const attentionModules = installed.filter( ( m ) =>
		ATTENTION.includes( m.status )
	);
	const attentionChecks = checks
		? checks.filter( ( c ) => c.status !== 'pass' )
		: [];
	const showWizard =
		onboarding &&
		( onboarding.status === 'pending' ||
			onboarding.status === 'in_progress' );

	return (
		<>
			<PageTitle
				title={ __( 'DEXTORA', 'dextora' ) }
				lead={ __(
					'Module status, problems to fix and the site check in one place.',
					'dextora'
				) }
			/>
			<ErrorNotice error={ error } onDismiss={ () => setError( null ) } />

			{ showWizard && (
				<section
					className="dextora-card is-accent"
					aria-labelledby="dextora-start-h"
				>
					<div>
						<h3 id="dextora-start-h" className="dextora-card__h">
							{ __( 'Set up DEXTORA', 'dextora' ) }
						</h3>
						<p className="dextora-muted">
							{ __(
								'Choose the modules for your store country and check the site. You can skip any step.',
								'dextora'
							) }
						</p>
					</div>
					<a
						className="dextora-button is-primary"
						href={ config.urls.onboarding }
					>
						{ onboarding.status === 'in_progress'
							? __( 'Continue setup', 'dextora' )
							: __( 'Start setup', 'dextora' ) }
					</a>
				</section>
			) }

			<section className="dextora-block" aria-labelledby="dextora-attn-h">
				<h3 id="dextora-attn-h" className="dextora-group__h">
					{ __( 'Needs attention', 'dextora' ) }
				</h3>
				{ ( ! catalog || ! checks ) && ! error && (
					<Loading lines={ 2 } />
				) }
				{ catalog &&
					checks &&
					attentionModules.length + attentionChecks.length === 0 && (
						<Empty>
							{ __( 'Nothing to fix now.', 'dextora' ) }
						</Empty>
					) }
				{ attentionModules.length + attentionChecks.length > 0 && (
					<ul className="dextora-checks">
						{ attentionModules.map( ( m ) => (
							<li
								key={ m.slug }
								className="dextora-check is-warn"
							>
								<div className="dextora-check__body">
									<span className="dextora-check__label">
										{ m.name }
									</span>
									<span className="dextora-check__text">
										{ statusLabel( m.status ) }
									</span>
								</div>
								<a
									className="dextora-link"
									href={
										m.status === 'needs_setup'
											? settingsUrl( m.id )
											: config.urls.modules
									}
								>
									{ m.status === 'needs_setup'
										? __( 'Open settings', 'dextora' )
										: __( 'Open modules', 'dextora' ) }
									<span className="screen-reader-text">{ ` ${ m.name }` }</span>
								</a>
								<Badge tone={ statusTone( m.status ) }>
									{ statusLabel( m.status ) }
								</Badge>
							</li>
						) ) }
						{ attentionChecks.map( ( c ) => (
							<li
								key={ c.id }
								className={ `dextora-check is-${ c.status }` }
							>
								<div className="dextora-check__body">
									<span className="dextora-check__label">
										{ c.label }
									</span>
									<span className="dextora-check__text">
										{ c.text }
									</span>
								</div>
								<a
									className="dextora-link"
									href={ c.fix_url || config.urls.logs }
								>
									{ __( 'How to fix', 'dextora' ) }
									<span className="screen-reader-text">{ ` ${ c.label }` }</span>
								</a>
								<Badge tone={ checkTone( c.status ) }>
									{ checkLabel( c.status ) }
								</Badge>
							</li>
						) ) }
					</ul>
				) }
			</section>

			<section className="dextora-block" aria-labelledby="dextora-mods-h">
				<div className="dextora-block__head">
					<h3 id="dextora-mods-h" className="dextora-group__h">
						{ __( 'Installed modules', 'dextora' ) }{ ' ' }
						<span className="dextora-count">
							{ installed.length }
						</span>
					</h3>
					<a className="dextora-link" href={ config.urls.modules }>
						{ __( 'All modules', 'dextora' ) }
					</a>
				</div>
				{ catalog && installed.length === 0 && (
					<Empty>
						{ __(
							'No DEXTORA modules are installed yet.',
							'dextora'
						) }{ ' ' }
						<a
							className="dextora-link"
							href={ config.urls.modules }
						>
							{ __( 'Open the module catalog', 'dextora' ) }
						</a>
					</Empty>
				) }
				{ installed.length > 0 && (
					<ul className="dextora-tiles">
						{ installed.map( ( m ) => (
							<li key={ m.slug } className="dextora-tile">
								<span className="dextora-module__icon">
									<CategoryIcon category={ m.category } />
								</span>
								<span className="dextora-tile__name">
									{ m.name }
								</span>
								<Badge tone={ statusTone( m.status ) }>
									{ statusLabel( m.status ) }
								</Badge>
							</li>
						) ) }
					</ul>
				) }
			</section>

			{ checks && (
				<section
					className="dextora-card"
					aria-labelledby="dextora-diag-sum-h"
				>
					<div className="dextora-card__row">
						<h3 id="dextora-diag-sum-h" className="dextora-card__h">
							{ __( 'Site check', 'dextora' ) }
						</h3>
						<a className="dextora-link" href={ config.urls.logs }>
							{ __( 'Log and diagnostics', 'dextora' ) }
						</a>
					</div>
					<p className="dextora-muted">
						{ sprintf(
							/* translators: 1: checks passed, 2: warnings, 3: problems. */
							__(
								'%1$d OK, %2$d warnings, %3$d problems.',
								'dextora'
							),
							checks.filter( ( c ) => c.status === 'pass' )
								.length,
							checks.filter( ( c ) => c.status === 'warn' )
								.length,
							checks.filter( ( c ) => c.status === 'fail' ).length
						) }
					</p>
				</section>
			) }
			<ServiceBlock />
		</>
	);
}
