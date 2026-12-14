/**
 * WordPress dependencies
 */
import { __, sprintf } from '@wordpress/i18n';
import {
	Button,
	CheckboxControl,
	Notice,
	SelectControl,
	TextControl,
} from '@wordpress/components';
import { useEffect, useRef, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import { get, send } from '../api';
import config from '../config';
import {
	STEPS,
	nextAction,
	nextStep,
	prevStep,
	proposedModules,
	stepIndex,
} from '../lib/onboarding';
import { marketBadge } from '../lib/catalog';
import { marketName } from '../lib/labels';
import {
	Badge,
	CategoryIcon,
	Empty,
	ErrorNotice,
	Loading,
} from '../components/ui';
import { Logo } from '../components/icons';
import { settingsUrl } from './Modules';

/**
 * Step titles.
 *
 * @return {Object} Step id → title.
 */
function titles() {
	return {
		welcome: __( 'Welcome', 'dextora' ),
		shop: __( 'Shop profile', 'dextora' ),
		modules: __( 'Choose modules', 'dextora' ),
		setup: __( 'Set up modules', 'dextora' ),
		telemetry: __( 'Help improve DEXTORA', 'dextora' ),
		finish: __( 'Done', 'dextora' ),
	};
}

/**
 * Stepper (Figma 05 Onboarding). The current step has aria-current="step".
 *
 * @param {Object} props      Props.
 * @param {string} props.step Current step.
 * @return {Element} Stepper.
 */
function Stepper( { step } ) {
	const t = titles();
	const current = stepIndex( step );
	return (
		<>
			<p className="dextora-muted">
				{ sprintf(
					/* translators: 1: step number, 2: number of steps. */
					__( 'Step %1$d of %2$d', 'dextora' ),
					current + 1,
					STEPS.length
				) }
			</p>
			<ol className="dextora-stepper">
				{ STEPS.map( ( id, i ) => {
					let state = '';
					if ( i < current ) {
						state = 'is-done';
					} else if ( i === current ) {
						state = 'is-current';
					}
					return (
						<li
							key={ id }
							className={ `dextora-stepper__item ${ state }` }
							aria-current={ i === current ? 'step' : undefined }
						>
							<span
								className="dextora-stepper__num"
								aria-hidden="true"
							>
								{ i < current ? '✓' : i + 1 }
							</span>
							<span className="dextora-stepper__label">
								{ t[ id ] }
							</span>
						</li>
					);
				} ) }
			</ol>
		</>
	);
}

/**
 * Telemetry consent step (TELEMETRY.md §1–§2, SR-CORE-25, SR-CORE-26).
 * No pre-check, no default focus on "Allow", equal visual weight. In this version the
 * feature is off, so "Allow" is inactive and the text says why.
 *
 * @param {Object}                       props        Props.
 * @param {(...args: unknown[]) => void} props.onDone Continue callback.
 * @return {Element} Step.
 */
function TelemetryStep( { onDone } ) {
	const [ state, setState ] = useState( null );
	const [ error, setError ] = useState( null );

	useEffect( () => {
		get( '/telemetry' ).then( setState ).catch( setError );
	}, [] );

	const choose = ( allow ) => {
		if ( ! state || ! state.available ) {
			onDone();
			return;
		}
		send( '/telemetry/consent', { allow } )
			.then( onDone )
			.catch( setError );
	};

	return (
		<>
			<h3 className="dextora-card__h">
				{ __( 'Help improve DEXTORA', 'dextora' ) }
			</h3>
			<p>
				{ __(
					'With your permission, DEXTORA sends a short anonymous report once a week. It helps us find errors and see which modules people use.',
					'dextora'
				) }
			</p>
			<ErrorNotice error={ error } />
			{ ! state && ! error && <Loading lines={ 2 } /> }
			{ state && (
				<>
					<p className="dextora-muted">
						{ __( 'The report has only this data:', 'dextora' ) }
					</p>
					<ul className="dextora-list">
						{ ( state.data || [] ).map( ( line ) => (
							<li key={ line }>{ line }</li>
						) ) }
					</ul>
					<p className="dextora-muted">
						{ __(
							'Never sent: site address, IP address, e-mails, user names, customer or order data, keys, log messages.',
							'dextora'
						) }
					</p>
					{ ! state.available && (
						<Notice status="info" isDismissible={ false }>
							<span id="dextora-telemetry-off">
								{ __(
									'Usage data sharing is not active in this version. "Allow" does nothing yet and DEXTORA sends no data. A later version will ask you again.',
									'dextora'
								) }
							</span>
						</Notice>
					) }
					<div className="dextora-actions">
						<Button
							variant="secondary"
							disabled={ ! state.available }
							accessibleWhenDisabled
							aria-describedby={
								state.available
									? undefined
									: 'dextora-telemetry-off'
							}
							onClick={ () => choose( true ) }
						>
							{ __( 'Allow', 'dextora' ) }
						</Button>
						<Button
							variant="secondary"
							onClick={ () => choose( false ) }
						>
							{ __( 'No, thanks', 'dextora' ) }
						</Button>
					</div>
				</>
			) }
		</>
	);
}

/**
 * Modules step: proposes the modules of the store market, nothing checked in advance (UI.md §3.1).
 *
 * @param {Object}                       props         Props.
 * @param {string}                       props.country Store country.
 * @param {(...args: unknown[]) => void} props.onDone  Continue callback.
 * @return {Element} Step.
 */
function ModulesStep( { country, onDone } ) {
	const [ catalog, setCatalog ] = useState( null );
	const [ chosen, setChosen ] = useState( [] );
	const [ progress, setProgress ] = useState( '' );
	const [ errors, setErrors ] = useState( [] );
	const [ running, setRunning ] = useState( false );

	const load = () =>
		get( '/catalog', { market: 'all' } )
			.then( setCatalog )
			.catch( ( e ) => setErrors( [ e ] ) );

	useEffect( () => {
		load();
	}, [] );

	const proposed = catalog ? proposedModules( catalog.modules, country ) : [];

	const install = async () => {
		setRunning( true );
		setErrors( [] );
		const failed = [];
		for ( const m of proposed.filter( ( x ) =>
			chosen.includes( x.slug )
		) ) {
			let entry = m;
			for ( let i = 0; i < 2; i++ ) {
				const action = nextAction( entry );
				if ( ! action ) {
					break;
				}
				setProgress(
					sprintf(
						/* translators: 1: action, 2: module name. */
						__( '%1$s: %2$s…', 'dextora' ),
						action === 'install'
							? __( 'Installing', 'dextora' )
							: __( 'Activating', 'dextora' ),
						m.name
					)
				);
				try {
					entry = await send( `/catalog/${ m.slug }/${ action }` );
				} catch ( e ) {
					failed.push( e );
					break;
				}
			}
		}
		setProgress( '' );
		setRunning( false );
		setErrors( failed );
		if ( failed.length === 0 ) {
			onDone();
		} else {
			load();
		}
	};

	return (
		<>
			<h3 className="dextora-card__h">
				{ __( 'Choose modules', 'dextora' ) }
			</h3>
			<p className="dextora-muted">
				{ __(
					'The modules are free. You can add or turn off modules later on the Modules screen.',
					'dextora'
				) }
			</p>
			{ errors.map( ( e, i ) => (
				<ErrorNotice key={ i } error={ e } />
			) ) }
			{ ! catalog && errors.length === 0 && <Loading lines={ 3 } /> }
			{ catalog && proposed.length === 0 && (
				<Empty>
					{ __(
						'There are no modules to install for this country now. See the Modules screen for all markets.',
						'dextora'
					) }
				</Empty>
			) }
			{ proposed.length > 0 && (
				<ul className="dextora-choices">
					{ proposed.map( ( m ) => (
						<li
							key={ m.slug }
							className={ `dextora-choice${ chosen.includes( m.slug ) ? ' is-checked' : '' }` }
						>
							<CheckboxControl
								__nextHasNoMarginBottom
								label={ m.name }
								help={ m.description }
								checked={ chosen.includes( m.slug ) }
								disabled={ running || ! nextAction( m ) }
								onChange={ ( on ) =>
									setChosen( ( c ) =>
										on
											? [ ...c, m.slug ]
											: c.filter( ( s ) => s !== m.slug )
									)
								}
							/>
							<span className="dextora-choice__icon">
								<CategoryIcon category={ m.category } />
							</span>
							<Badge tone="neutral">
								{ marketBadge(
									m.markets,
									__( 'All', 'dextora' )
								) }
							</Badge>
						</li>
					) ) }
				</ul>
			) }
			<p className="dextora-muted" aria-live="polite">
				{ progress ||
					sprintf(
						/* translators: %d: number of chosen modules. */
						__( 'Chosen: %d.', 'dextora' ),
						chosen.length
					) }
			</p>
			{ ! config.canInstall && proposed.length > 0 && (
				<p className="dextora-muted">
					{ __(
						'You cannot install plugins on this site. Ask an administrator.',
						'dextora'
					) }
				</p>
			) }
			<div className="dextora-actions">
				<Button
					variant="tertiary"
					disabled={ running }
					onClick={ onDone }
				>
					{ __( 'Skip this step', 'dextora' ) }
				</Button>
				<Button
					variant="primary"
					isBusy={ running }
					disabled={ running || chosen.length === 0 }
					accessibleWhenDisabled
					onClick={ install }
				>
					{ __( 'Install and activate', 'dextora' ) }
				</Button>
			</div>
		</>
	);
}

/**
 * Setup step: links to the settings of the installed modules.
 *
 * @return {Element} Step.
 */
function SetupStep() {
	const [ catalog, setCatalog ] = useState( null );
	const [ error, setError ] = useState( null );
	useEffect( () => {
		get( '/catalog', { market: 'all' } )
			.then( setCatalog )
			.catch( setError );
	}, [] );
	const withSettings = catalog
		? catalog.modules.filter( ( m ) =>
				( m.actions || [] ).some(
					( a ) => a.action === 'settings' && a.can
				)
			)
		: [];
	return (
		<>
			<h3 className="dextora-card__h">
				{ __( 'Set up modules', 'dextora' ) }
			</h3>
			<ErrorNotice error={ error } />
			{ ! catalog && ! error && <Loading lines={ 2 } /> }
			{ catalog && withSettings.length === 0 && (
				<Empty>
					{ __(
						'No installed module needs settings now.',
						'dextora'
					) }
				</Empty>
			) }
			{ withSettings.length > 0 && (
				<ol className="dextora-todo">
					{ withSettings.map( ( m ) => (
						<li key={ m.slug }>
							<span>{ m.name }</span>
							<a
								className="dextora-link"
								href={ settingsUrl( m.id ) }
								target="_blank"
								rel="noopener noreferrer"
							>
								{ __( 'Open settings', 'dextora' ) }
								<span className="screen-reader-text">{ ` ${ m.name } ${ __( '(opens in a new tab)', 'dextora' ) }` }</span>
							</a>
						</li>
					) ) }
				</ol>
			) }
		</>
	);
}

/**
 * Onboarding wizard (UI.md §3; Figma 05 Onboarding). Skippable; the state is saved per step.
 *
 * @return {Element} Screen.
 */
export default function Onboarding() {
	const [ data, setData ] = useState( null );
	const [ error, setError ] = useState( null );
	const [ country, setCountry ] = useState( '' );
	const card = useRef( null );

	useEffect( () => {
		get( '/onboarding' )
			.then( ( res ) => {
				setData( res );
				setCountry( res.state.country || res.shop.country || '' );
			} )
			.catch( setError );
	}, [] );

	const update = ( body ) =>
		send( '/onboarding', body )
			.then( ( res ) => {
				setData( res );
				if ( card.current ) {
					card.current.focus();
				}
				return res;
			} )
			.catch( setError );

	const go = ( step, extra = {} ) =>
		update( { status: 'in_progress', step, ...extra } );
	const leave = ( status ) =>
		update( { status } ).then( () =>
			window.location.assign( config.urls.dashboard )
		);

	if ( ! data ) {
		return (
			<div className="dextora-wizard">
				<ErrorNotice error={ error } />
				{ ! error && <Loading lines={ 4 } /> }
			</div>
		);
	}

	const step = data.state.step;
	const shop = data.shop;
	const countries = Object.keys( config.countries );

	return (
		<div className="dextora-wizard">
			<div className="dextora-wizard__intro">
				<Logo label={ __( 'DEXTORA', 'dextora' ) } />
				<h2 className="dextora-title__h">
					{ __( 'Getting started with DEXTORA', 'dextora' ) }
				</h2>
				<p className="dextora-title__lead">
					{ __(
						'Choose the modules, check the shop data and see the result. You can change everything later.',
						'dextora'
					) }
				</p>
			</div>
			<ErrorNotice error={ error } onDismiss={ () => setError( null ) } />
			<section
				className="dextora-card"
				tabIndex={ -1 }
				ref={ card }
				aria-label={ titles()[ step ] }
			>
				<Stepper step={ step } />

				{ step === 'welcome' && (
					<>
						<h3 className="dextora-card__h">
							{ __( 'Welcome', 'dextora' ) }
						</h3>
						<p>
							{ __(
								'DEXTORA is the core of free modules for WordPress and WooCommerce. The wizard takes a few minutes. Nothing is installed without your click.',
								'dextora'
							) }
						</p>
						<div className="dextora-actions">
							<Button
								variant="tertiary"
								onClick={ () => leave( 'skipped' ) }
							>
								{ __( 'Skip setup', 'dextora' ) }
							</Button>
							<Button
								variant="primary"
								onClick={ () => go( 'shop' ) }
							>
								{ __( 'Start', 'dextora' ) }
							</Button>
						</div>
					</>
				) }

				{ step === 'shop' && (
					<>
						<h3 className="dextora-card__h">
							{ __( 'Shop profile', 'dextora' ) }
						</h3>
						<p className="dextora-muted">
							{ __(
								'DEXTORA proposes modules for the store country.',
								'dextora'
							) }
						</p>
						{ ! shop.woocommerce && (
							<Notice status="info" isDismissible={ false }>
								{ __(
									'WooCommerce is not active. The core works without it; the shop modules need it.',
									'dextora'
								) }
							</Notice>
						) }
						<div className="dextora-fields">
							{ countries.length > 0 ? (
								<SelectControl
									__nextHasNoMarginBottom
									__next40pxDefaultSize
									label={ __( 'Store country', 'dextora' ) }
									help={ __(
										'From the WooCommerce settings. You can change it for the module choice.',
										'dextora'
									) }
									value={ country }
									options={ [
										{
											value: '',
											label: __( 'Not set', 'dextora' ),
										},
										...countries.map( ( c ) => ( {
											value: c,
											label: config.countries[ c ],
										} ) ),
									] }
									onChange={ setCountry }
								/>
							) : (
								<TextControl
									__nextHasNoMarginBottom
									__next40pxDefaultSize
									label={ __(
										'Store country (two-letter code)',
										'dextora'
									) }
									help={ __(
										'For example: ua, pl, de.',
										'dextora'
									) }
									maxLength={ 2 }
									value={ country }
									onChange={ ( v ) =>
										setCountry( v.toLowerCase() )
									}
								/>
							) }
							<TextControl
								__nextHasNoMarginBottom
								__next40pxDefaultSize
								label={ __( 'Currency', 'dextora' ) }
								help={ __(
									'From the WooCommerce settings.',
									'dextora'
								) }
								value={ shop.currency || '' }
								readOnly
								onChange={ () => {} }
							/>
							<TextControl
								__nextHasNoMarginBottom
								__next40pxDefaultSize
								label={ __( 'Checkout type', 'dextora' ) }
								value={ shop.checkout_type || '' }
								readOnly
								onChange={ () => {} }
							/>
						</div>
						<div className="dextora-actions">
							<Button
								variant="secondary"
								onClick={ () => go( prevStep( step ) ) }
							>
								{ __( 'Back', 'dextora' ) }
							</Button>
							<Button
								variant="primary"
								onClick={ () => go( 'modules', { country } ) }
							>
								{ __( 'Next', 'dextora' ) }
							</Button>
						</div>
					</>
				) }

				{ step === 'modules' && (
					<>
						<p className="dextora-muted">
							{ sprintf(
								/* translators: %s: country name. */
								__( 'Market: %s', 'dextora' ),
								country
									? marketName( country, config.countries )
									: __( 'All markets', 'dextora' )
							) }
						</p>
						<ModulesStep
							country={ country }
							onDone={ () => go( nextStep( step ) ) }
						/>
						<Button
							variant="secondary"
							onClick={ () => go( prevStep( step ) ) }
						>
							{ __( 'Back', 'dextora' ) }
						</Button>
					</>
				) }

				{ step === 'setup' && (
					<>
						<SetupStep />
						<div className="dextora-actions">
							<Button
								variant="secondary"
								onClick={ () => go( prevStep( step ) ) }
							>
								{ __( 'Back', 'dextora' ) }
							</Button>
							<Button
								variant="primary"
								onClick={ () => go( nextStep( step ) ) }
							>
								{ __( 'Next', 'dextora' ) }
							</Button>
						</div>
					</>
				) }

				{ step === 'telemetry' && (
					<TelemetryStep onDone={ () => go( nextStep( step ) ) } />
				) }

				{ step === 'finish' && (
					<>
						<h3 className="dextora-card__h">
							{ __( 'Done', 'dextora' ) }
						</h3>
						<p>
							{ __( 'A few more things to check:', 'dextora' ) }
						</p>
						<ol className="dextora-todo">
							<li>
								<span>
									{ __(
										'Check the site environment and the event log.',
										'dextora'
									) }
								</span>
								<a
									className="dextora-link"
									href={ config.urls.logs }
								>
									{ __( 'Open', 'dextora' ) }
									<span className="screen-reader-text">{ ` ${ __( 'Log and diagnostics', 'dextora' ) }` }</span>
								</a>
							</li>
							<li>
								<span>
									{ __(
										'Set how long the log keeps entries.',
										'dextora'
									) }
								</span>
								<a
									className="dextora-link"
									href={ config.urls.settings }
								>
									{ __( 'Open', 'dextora' ) }
									<span className="screen-reader-text">{ ` ${ __( 'Settings', 'dextora' ) }` }</span>
								</a>
							</li>
						</ol>
						<div className="dextora-actions">
							<Button
								variant="secondary"
								onClick={ () => go( prevStep( step ) ) }
							>
								{ __( 'Back', 'dextora' ) }
							</Button>
							<Button
								variant="primary"
								onClick={ () => leave( 'completed' ) }
							>
								{ __( 'Go to the dashboard', 'dextora' ) }
							</Button>
						</div>
					</>
				) }
			</section>
			{ step !== 'welcome' && step !== 'finish' && (
				<p>
					<Button
						variant="tertiary"
						onClick={ () => leave( 'skipped' ) }
					>
						{ __( 'Skip the rest of the setup', 'dextora' ) }
					</Button>
				</p>
			) }
		</div>
	);
}
