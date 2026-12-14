/**
 * WordPress dependencies
 */
import { __, sprintf } from '@wordpress/i18n';
import { Button, CheckboxControl, Notice } from '@wordpress/components';
import { useCallback, useEffect, useMemo, useState } from '@wordpress/element';
import { getQueryArg } from '@wordpress/url';

/**
 * Internal dependencies
 */
import { get, send } from '../api';
import Field from '../fields/Field';
import {
	changedValues,
	fieldErrors,
	initialValues,
	isShown,
} from '../lib/settings';
import { checkTone, checkLabel } from '../lib/labels';
import {
	Badge,
	ErrorNotice,
	ExternalLink,
	Loading,
	PageTitle,
	ServiceBlock,
} from '../components/ui';

/**
 * Module id from the URL (?module=<id>), '' for the core settings.
 *
 * @return {string} Module id.
 */
function moduleFromUrl() {
	const id = getQueryArg( window.location.href, 'module' );
	return typeof id === 'string' && /^[a-z0-9-]{2,32}$/.test( id ) ? id : '';
}

/**
 * Telemetry block of the core settings (TELEMETRY.md §2). Hard-disabled in this version (SR-CORE-25).
 *
 * @return {Element} Block.
 */
function TelemetryBlock() {
	const [ state, setState ] = useState( null );
	const [ error, setError ] = useState( null );
	const [ showLast, setShowLast ] = useState( false );
	const [ saving, setSaving ] = useState( false );

	useEffect( () => {
		get( '/telemetry' ).then( setState ).catch( setError );
	}, [] );

	if ( ! state ) {
		return error ? (
			<ErrorNotice error={ error } />
		) : (
			<Loading lines={ 2 } />
		);
	}

	const change = ( allow ) => {
		setSaving( true );
		send( '/telemetry/consent', { allow } )
			.then( setState )
			.catch( setError )
			.finally( () => setSaving( false ) );
	};

	return (
		<section className="dextora-card" aria-labelledby="dextora-telemetry-h">
			<h3 id="dextora-telemetry-h" className="dextora-card__h">
				{ __( 'Help improve DEXTORA', 'dextora' ) }
			</h3>
			<ErrorNotice error={ error } onDismiss={ () => setError( null ) } />
			<CheckboxControl
				__nextHasNoMarginBottom
				label={ __( 'Share anonymous usage data', 'dextora' ) }
				checked={ state.enabled === true }
				disabled={ ! state.available || saving }
				help={
					state.available
						? __(
								'Sent once a week. You can turn it off at any time.',
								'dextora'
							)
						: __(
								'Not active in this version. DEXTORA sends no usage data.',
								'dextora'
							)
				}
				onChange={ change }
			/>
			<p className="dextora-muted">
				{ __( 'Data list, when this is on:', 'dextora' ) }
			</p>
			<ul className="dextora-list">
				{ ( state.data || [] ).map( ( line ) => (
					<li key={ line }>{ line }</li>
				) ) }
			</ul>
			<Button
				variant="tertiary"
				aria-expanded={ showLast }
				onClick={ () => setShowLast( ! showLast ) }
			>
				{ __( 'Show the last sent report', 'dextora' ) }
			</Button>
			{ showLast && (
				<pre className="dextora-code" tabIndex={ 0 }>
					{ state.last_payload
						? JSON.stringify( state.last_payload, null, 2 )
						: __( 'No report was sent.', 'dextora' ) }
				</pre>
			) }
		</section>
	);
}

/**
 * Encryption key status (UI.md §3 Settings core, SR-CORE-10). The key is never shown.
 *
 * @return {Element|null} Block.
 */
function KeyStatus() {
	const [ check, setCheck ] = useState( null );
	useEffect( () => {
		get( '/diagnostics' )
			.then( ( res ) =>
				setCheck(
					( res.checks || [] ).find(
						( c ) => c.id === 'encryption_key'
					) || null
				)
			)
			.catch( () => setCheck( null ) );
	}, [] );
	if ( ! check ) {
		return null;
	}
	return (
		<section className="dextora-card" aria-labelledby="dextora-key-h">
			<div className="dextora-card__row">
				<h3 id="dextora-key-h" className="dextora-card__h">
					{ __( 'Encryption key', 'dextora' ) }
				</h3>
				<Badge tone={ checkTone( check.status ) }>
					{ checkLabel( check.status ) }
				</Badge>
			</div>
			<p className="dextora-muted">{ check.text }</p>
		</section>
	);
}

/**
 * Settings screen: core settings or the settings of one module (?module=<id>), drawn from the REST schema.
 *
 * @return {Element} Screen.
 */
export default function Settings() {
	const moduleId = useMemo( moduleFromUrl, [] );
	const path = moduleId ? `/modules/${ moduleId }/settings` : '/settings';

	const [ data, setData ] = useState( null );
	const [ values, setValues ] = useState( {} );
	const [ initial, setInitial ] = useState( {} );
	const [ secrets, setSecrets ] = useState( {} );
	const [ errors, setErrors ] = useState( {} );
	const [ error, setError ] = useState( null );
	const [ saved, setSaved ] = useState( false );
	const [ saving, setSaving ] = useState( false );
	const [ meta, setMeta ] = useState( null );

	const apply = useCallback( ( res ) => {
		const start = initialValues( res );
		setData( res );
		setValues( start );
		setInitial( start );
		setSecrets( {} );
		setErrors( {} );
	}, [] );

	useEffect( () => {
		get( path ).then( apply ).catch( setError );
		if ( moduleId ) {
			get( '/modules' )
				.then( ( res ) =>
					setMeta(
						( res.modules || [] ).find(
							( m ) => m.id === moduleId
						) || null
					)
				)
				.catch( () => setMeta( null ) );
		}
	}, [ path, moduleId, apply ] );

	const sections = data ? data.sections : [];
	const changes = changedValues( sections, values, initial, secrets );
	const dirty = Object.keys( changes ).length > 0;

	const save = ( event ) => {
		event.preventDefault();
		setSaving( true );
		setSaved( false );
		setError( null );
		send( path, { values: changes } )
			.then( ( res ) => {
				apply( res );
				setSaved( true );
			} )
			.catch( ( e ) => {
				setError( e );
				setErrors( fieldErrors( e ) );
			} )
			.finally( () => setSaving( false ) );
	};

	const removeSecret = ( key ) =>
		send( `/modules/${ moduleId }/secrets/${ key }`, {}, 'DELETE' )
			.then( apply )
			.catch( setError );

	const title = moduleId
		? sprintf(
				/* translators: %s: module name. */
				__( 'Settings: %s', 'dextora' ),
				data ? data.name : moduleId
			)
		: __( 'Settings', 'dextora' );

	return (
		<>
			<PageTitle
				title={ title }
				lead={
					moduleId
						? __(
								'Settings of this module. Help text is under each field.',
								'dextora'
							)
						: __(
								'Event log, debug mode and data on uninstall.',
								'dextora'
							)
				}
			>
				{ meta && meta.docs_url && (
					<ExternalLink
						className="dextora-link"
						href={ meta.docs_url }
					>
						{ __( 'Documentation', 'dextora' ) }
					</ExternalLink>
				) }
			</PageTitle>
			<ErrorNotice error={ error } onDismiss={ () => setError( null ) } />
			{ saved && (
				<Notice status="success" onRemove={ () => setSaved( false ) }>
					{ __( 'Settings saved.', 'dextora' ) }
				</Notice>
			) }
			{ ! data && ! error && <Loading lines={ 5 } /> }
			{ data && (
				<form className="dextora-form" onSubmit={ save } noValidate>
					{ sections.map( ( section ) => (
						<section
							key={ section.id }
							className="dextora-card"
							aria-labelledby={ `dextora-sec-${ section.id }` }
						>
							<div className="dextora-card__row">
								<h3
									id={ `dextora-sec-${ section.id }` }
									className="dextora-card__h"
								>
									{ section.title }
								</h3>
								{ section.locked && (
									<Badge tone="neutral">
										{ __( 'Read only', 'dextora' ) }
									</Badge>
								) }
							</div>
							{ section.locked && (
								<p className="dextora-muted">
									{ __(
										'Only an administrator can change this section.',
										'dextora'
									) }
								</p>
							) }
							{ section.audit && ! section.locked && (
								<p className="dextora-muted">
									{ __(
										'Changes in this section are logged and the site admin gets an e-mail without the full values.',
										'dextora'
									) }
								</p>
							) }
							<div className="dextora-fields">
								{ section.fields
									.filter( ( field ) =>
										isShown( field, values )
									)
									.map( ( field ) => (
										<Field
											key={ field.id }
											field={ field }
											value={ values[ field.id ] }
											error={ errors[ field.id ] || '' }
											disabled={
												section.locked || saving
											}
											onChange={ ( v ) =>
												setValues( ( old ) => ( {
													...old,
													[ field.id ]: v,
												} ) )
											}
											secret={
												data.secrets
													? data.secrets[ field.id ]
													: undefined
											}
											secretValue={ secrets[ field.id ] }
											onSecretChange={ ( v ) =>
												setSecrets( ( old ) => ( {
													...old,
													[ field.id ]: v,
												} ) )
											}
											onSecretRemove={
												moduleId
													? () =>
															removeSecret(
																field.id
															)
													: null
											}
										/>
									) ) }
							</div>
						</section>
					) ) }
					<div
						className={ `dextora-savebar${ dirty ? ' is-dirty' : '' }` }
					>
						<span className="dextora-muted" aria-live="polite">
							{ dirty
								? __( 'You have unsaved changes.', 'dextora' )
								: __( 'No changes.', 'dextora' ) }
						</span>
						<Button
							variant="tertiary"
							disabled={ ! dirty || saving }
							accessibleWhenDisabled
							onClick={ () => apply( { ...data } ) }
						>
							{ __( 'Undo changes', 'dextora' ) }
						</Button>
						<Button
							variant="primary"
							type="submit"
							isBusy={ saving }
							disabled={ ! dirty || saving }
							accessibleWhenDisabled
						>
							{ __( 'Save changes', 'dextora' ) }
						</Button>
					</div>
				</form>
			) }
			{ ! moduleId && data && (
				<>
					<KeyStatus />
					<TelemetryBlock />
				</>
			) }
			{ moduleId && meta && meta.service_url && (
				<section className="dextora-service">
					<div>
						<h3 className="dextora-service__h">
							{ __( 'Need setup or custom work?', 'dextora' ) }
						</h3>
						<p className="dextora-muted">
							{ __(
								'The DEXTORA team can set up this module or adapt it to your store.',
								'dextora'
							) }
						</p>
					</div>
					<ExternalLink
						className="dextora-button is-secondary"
						href={ meta.service_url }
					>
						{ __( 'Discuss your task', 'dextora' ) }
					</ExternalLink>
				</section>
			) }
			{ ! moduleId && <ServiceBlock /> }
		</>
	);
}
