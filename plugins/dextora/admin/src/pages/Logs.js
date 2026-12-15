/**
 * WordPress dependencies
 */
import { __, _x, sprintf } from '@wordpress/i18n';
import {
	Button,
	Notice,
	SelectControl,
	TextControl,
} from '@wordpress/components';
import { useCallback, useEffect, useRef, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import { get, send } from '../api';
import config from '../config';
import { copyText } from '../lib/copy';
import {
	LEVELS,
	cleanFilters,
	contextText,
	exportHref,
	orderHref,
	pageRange,
	rowText,
} from '../lib/logs';
import { checkLabel, checkTone, levelLabel, levelTone } from '../lib/labels';
import ConfirmModal from '../components/ConfirmModal';
import {
	Badge,
	Empty,
	ErrorNotice,
	Loading,
	PageTitle,
} from '../components/ui';

const PER_PAGE = 20;

const EMPTY_FILTERS = {
	module: '',
	level: '',
	from: '',
	to: '',
	order_id: '',
	request_id: '',
	code: '',
};

/**
 * Diagnostics block: checks, "Run remote checks", "Copy support report" (UI.md §3, SR-CORE-24, SR-CORE-42).
 *
 * @return {Element} Block.
 */
export function Diagnostics() {
	const [ data, setData ] = useState( null );
	const [ error, setError ] = useState( null );
	const [ running, setRunning ] = useState( false );
	const [ report, setReport ] = useState( '' );
	const [ copied, setCopied ] = useState( null );

	useEffect( () => {
		get( '/diagnostics' ).then( setData ).catch( setError );
	}, [] );

	const runRemote = () => {
		setRunning( true );
		send( '/diagnostics/remote' )
			.then( setData )
			.catch( setError )
			.finally( () => setRunning( false ) );
	};

	const copyReport = () => {
		setCopied( null );
		get( '/diagnostics/report' )
			.then( ( res ) => {
				setReport( res.report );
				return copyText( res.report );
			} )
			.then( setCopied )
			.catch( setError );
	};

	const checks = data ? data.checks : [];
	const count = ( s ) => checks.filter( ( c ) => c.status === s ).length;

	return (
		<section className="dextora-block" aria-labelledby="dextora-diag-h">
			<div className="dextora-block__head">
				<h3 id="dextora-diag-h" className="dextora-group__h">
					{ __( 'Environment check', 'dextora' ) }
				</h3>
				{ data && (
					<span className="dextora-muted">
						{ sprintf(
							/* translators: 1: checks passed, 2: warnings, 3: problems. */
							__(
								'%1$d OK, %2$d warnings, %3$d problems.',
								'dextora'
							),
							count( 'pass' ),
							count( 'warn' ),
							count( 'fail' )
						) }
					</span>
				) }
				<Button
					variant="tertiary"
					isBusy={ running }
					disabled={ running }
					accessibleWhenDisabled
					onClick={ runRemote }
				>
					{ __( 'Run remote checks', 'dextora' ) }
				</Button>
			</div>
			<ErrorNotice error={ error } onDismiss={ () => setError( null ) } />
			{ ! data && ! error && <Loading lines={ 4 } /> }
			{ data && (
				<ul className="dextora-checks">
					{ checks.map( ( check ) => (
						<li
							key={ check.id }
							className={ `dextora-check is-${ check.status }` }
						>
							<div className="dextora-check__body">
								<span className="dextora-check__label">
									{ check.label }
								</span>
								<span className="dextora-check__text">
									{ check.text }
								</span>
							</div>
							{ check.fix_url && (
								<a
									className="dextora-link"
									href={ check.fix_url }
								>
									{ __( 'How to fix', 'dextora' ) }
									<span className="screen-reader-text">{ ` ${ check.label }` }</span>
								</a>
							) }
							<Badge tone={ checkTone( check.status ) }>
								{ checkLabel( check.status ) }
							</Badge>
						</li>
					) ) }
				</ul>
			) }
			<div className="dextora-report">
				<div className="dextora-report__row">
					<Button variant="secondary" onClick={ copyReport }>
						{ __( 'Copy support report', 'dextora' ) }
					</Button>
					<p className="dextora-report__note">
						{ ( data && data.notice ) ||
							__(
								'DEXTORA never asks for keys or passwords.',
								'dextora'
							) }
					</p>
				</div>
				<p className="screen-reader-text" aria-live="polite">
					{ copied === true &&
						__( 'The support report is copied.', 'dextora' ) }
				</p>
				{ copied === true && (
					<Notice status="success" isDismissible={ false }>
						{ __(
							'The support report is copied. Paste it in your support request.',
							'dextora'
						) }
					</Notice>
				) }
				{ copied === false && (
					<Notice status="warning" isDismissible={ false }>
						{ __(
							'The browser did not allow copying. Select the text below and copy it.',
							'dextora'
						) }
					</Notice>
				) }
				{ report && (
					<textarea
						className="dextora-report__text"
						readOnly
						rows={ 10 }
						value={ report }
						aria-label={ __( 'Support report', 'dextora' ) }
					/>
				) }
			</div>
		</section>
	);
}

/**
 * Detail panel of one log row. Every value renders as text (SR-CORE-22).
 *
 * @param {Object}                       props         Props.
 * @param {Object}                       props.row     Row.
 * @param {(...args: unknown[]) => void} props.onClose Close callback.
 * @return {Element} Panel.
 */
function Detail( { row, onClose } ) {
	const heading = useRef( null );
	const [ copied, setCopied ] = useState( false );
	const order = orderHref( config.orderUrl, row.order_id );

	useEffect( () => {
		if ( heading.current ) {
			heading.current.focus();
		}
	}, [ row ] );

	// Escape closes the panel (keyboard users, WCAG 2.1.1).
	useEffect( () => {
		const onKey = ( e ) => {
			if ( e.key === 'Escape' ) {
				onClose();
			}
		};
		document.addEventListener( 'keydown', onKey );
		return () => document.removeEventListener( 'keydown', onKey );
	}, [ onClose ] );

	return (
		<aside className="dextora-drawer" aria-labelledby="dextora-drawer-h">
			<div className="dextora-drawer__head">
				<h3
					id="dextora-drawer-h"
					className="dextora-card__h"
					tabIndex={ -1 }
					ref={ heading }
				>
					{ __( 'Log entry', 'dextora' ) }
				</h3>
				<Button variant="tertiary" onClick={ onClose }>
					{ __( 'Close', 'dextora' ) }
				</Button>
			</div>
			<div className="dextora-card__row">
				<Badge tone={ levelTone( row.level ) }>
					{ levelLabel( row.level ) }
				</Badge>
				<span className="dextora-muted">{ `${ row.created_at } UTC` }</span>
			</div>
			<dl className="dextora-kv">
				<dt>{ __( 'Module', 'dextora' ) }</dt>
				<dd>{ row.module }</dd>
				<dt>{ __( 'Code', 'dextora' ) }</dt>
				<dd>
					<code>{ row.code }</code>
				</dd>
				{ row.order_id ? (
					<>
						<dt>{ __( 'Order', 'dextora' ) }</dt>
						<dd>
							{ order ? (
								<a href={ order }>{ `#${ row.order_id }` }</a>
							) : (
								`#${ row.order_id }`
							) }
						</dd>
					</>
				) : null }
				{ row.request_id ? (
					<>
						<dt>{ __( 'Request id', 'dextora' ) }</dt>
						<dd>
							<code>{ row.request_id }</code>
						</dd>
					</>
				) : null }
			</dl>
			<h4 className="dextora-drawer__h4">
				{ __( 'Message', 'dextora' ) }
			</h4>
			<p>{ row.message }</p>
			{ row.context && (
				<>
					<h4 className="dextora-drawer__h4">
						{ __( 'Context', 'dextora' ) }
					</h4>
					<pre className="dextora-code" tabIndex={ 0 }>
						{ contextText( row.context ) }
					</pre>
				</>
			) }
			<div className="dextora-drawer__actions">
				<Button
					variant="secondary"
					onClick={ () =>
						copyText( rowText( row ) ).then( setCopied )
					}
				>
					{ copied
						? __( 'Copied', 'dextora' )
						: __( 'Copy entry', 'dextora' ) }
				</Button>
				{ order && (
					<a className="dextora-link" href={ order }>
						{ __( 'Open order', 'dextora' ) }
					</a>
				) }
			</div>
		</aside>
	);
}

/**
 * Event log: filters, table, pagination, detail panel, CSV export and clear.
 *
 * @return {Element} Block.
 */
export function EventLog() {
	const [ filters, setFilters ] = useState( EMPTY_FILTERS );
	const [ applied, setApplied ] = useState( EMPTY_FILTERS );
	const [ page, setPage ] = useState( 1 );
	const [ data, setData ] = useState( null );
	const [ error, setError ] = useState( null );
	const [ selected, setSelected ] = useState( null );
	const [ modules, setModules ] = useState( [] );
	const [ retention, setRetention ] = useState( null );
	const [ clearing, setClearing ] = useState( false );
	const [ cleared, setCleared ] = useState( null );

	useEffect( () => {
		get( '/modules' )
			.then( ( res ) => setModules( res.modules || [] ) )
			.catch( () => setModules( [] ) );
		get( '/settings' )
			.then( ( res ) =>
				setRetention(
					res.values ? res.values.log_retention_days : null
				)
			)
			.catch( () => setRetention( null ) );
	}, [] );

	const load = useCallback( () => {
		setData( null );
		get( '/logs', { ...cleanFilters( applied ), page, per_page: PER_PAGE } )
			.then( ( res ) => {
				setData( res );
				setError( null );
			} )
			.catch( ( e ) => {
				setError( e );
				setData( { rows: [], total: 0, page: 1, pages: 0 } );
			} );
	}, [ applied, page ] );

	useEffect( () => {
		load();
	}, [ load ] );

	const set = ( key ) => ( value ) =>
		setFilters( ( f ) => ( { ...f, [ key ]: value } ) );

	const moduleOptions = [
		{ value: '', label: __( 'All modules', 'dextora' ) },
		{ value: 'core', label: __( 'Core', 'dextora' ) },
		...modules.map( ( m ) => ( { value: m.id, label: m.name } ) ),
	];
	const levelOptions = [
		{ value: '', label: __( 'All levels', 'dextora' ) },
		...LEVELS.map( ( l ) => ( { value: l, label: levelLabel( l ) } ) ),
	];

	const clear = () => {
		setClearing( false );
		send( '/logs', { module: applied.module, confirm: true }, 'DELETE' )
			.then( ( res ) => {
				setCleared( res.deleted );
				setSelected( null );
				setPage( 1 );
				load();
			} )
			.catch( setError );
	};

	const range = data
		? pageRange( data.page, PER_PAGE, data.total )
		: { first: 0, last: 0 };

	return (
		<section className="dextora-block" aria-labelledby="dextora-log-h">
			<div className="dextora-block__head">
				<h3 id="dextora-log-h" className="dextora-group__h">
					{ __( 'Event log', 'dextora' ) }
				</h3>
				<a
					className="dextora-link"
					href={ exportHref( config, applied ) }
				>
					{ __( 'Export CSV', 'dextora' ) }
				</a>
				<Button
					variant="tertiary"
					isDestructive
					onClick={ () => setClearing( true ) }
				>
					{ applied.module
						? __( 'Clear this module log', 'dextora' )
						: __( 'Clear log', 'dextora' ) }
				</Button>
			</div>
			<form
				className="dextora-logfilters"
				onSubmit={ ( e ) => {
					e.preventDefault();
					setPage( 1 );
					setSelected( null );
					setApplied( filters );
				} }
			>
				<SelectControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={ __( 'Module', 'dextora' ) }
					value={ filters.module }
					options={ moduleOptions }
					onChange={ set( 'module' ) }
				/>
				<SelectControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={ __( 'Level', 'dextora' ) }
					value={ filters.level }
					options={ levelOptions }
					onChange={ set( 'level' ) }
				/>
				<TextControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					type="date"
					label={ __( 'From', 'dextora' ) }
					value={ filters.from }
					onChange={ set( 'from' ) }
				/>
				<TextControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					type="date"
					label={ __( 'To', 'dextora' ) }
					value={ filters.to }
					onChange={ set( 'to' ) }
				/>
				<TextControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					type="number"
					min={ 1 }
					label={ __( 'Order id', 'dextora' ) }
					value={ filters.order_id }
					onChange={ set( 'order_id' ) }
				/>
				<TextControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={ __( 'Request id', 'dextora' ) }
					value={ filters.request_id }
					onChange={ set( 'request_id' ) }
				/>
				<TextControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={ __( 'Code', 'dextora' ) }
					value={ filters.code }
					onChange={ set( 'code' ) }
				/>
				<div className="dextora-logfilters__actions">
					<Button variant="primary" type="submit">
						{ __( 'Apply', 'dextora' ) }
					</Button>
					<Button
						variant="tertiary"
						onClick={ () => {
							setFilters( EMPTY_FILTERS );
							setApplied( EMPTY_FILTERS );
							setPage( 1 );
						} }
					>
						{ __( 'Reset', 'dextora' ) }
					</Button>
				</div>
			</form>
			<ErrorNotice error={ error } onDismiss={ () => setError( null ) } />
			{ cleared !== null && (
				<Notice status="success" onRemove={ () => setCleared( null ) }>
					{ sprintf(
						/* translators: %d: number of deleted log rows. */
						__( 'Log cleared. Rows deleted: %d.', 'dextora' ),
						cleared
					) }
				</Notice>
			) }
			<div
				className={ `dextora-logview${ selected ? ' has-detail' : '' }` }
			>
				<div className="dextora-table-wrap">
					{ ! data && <Loading lines={ 6 } /> }
					{ data && data.rows.length === 0 && (
						<Empty>
							{ __(
								'No log entries match the filter.',
								'dextora'
							) }
						</Empty>
					) }
					{ data && data.rows.length > 0 && (
						<table className="dextora-table">
							<caption className="screen-reader-text">
								{ __(
									'Event log entries, newest first',
									'dextora'
								) }
							</caption>
							<thead>
								<tr>
									<th scope="col">
										{ __( 'Time (UTC)', 'dextora' ) }
									</th>
									<th scope="col">
										{ __( 'Level', 'dextora' ) }
									</th>
									<th scope="col">
										{ __( 'Module', 'dextora' ) }
									</th>
									<th scope="col">
										{ __( 'Message', 'dextora' ) }
									</th>
									<th scope="col">
										<span className="screen-reader-text">
											{ __( 'Details', 'dextora' ) }
										</span>
									</th>
								</tr>
							</thead>
							<tbody>
								{ data.rows.map( ( row ) => (
									<tr
										key={ row.id }
										className={
											selected && selected.id === row.id
												? 'is-selected'
												: ''
										}
									>
										<td className="dextora-table__time">
											{ row.created_at }
										</td>
										<td>
											<Badge
												tone={ levelTone( row.level ) }
											>
												{ levelLabel( row.level ) }
											</Badge>
										</td>
										<td>{ row.module }</td>
										<td className="dextora-table__msg">
											{ row.message }
											<span className="dextora-table__code">
												{ row.code }
											</span>
										</td>
										<td>
											<Button
												variant="tertiary"
												onClick={ () =>
													setSelected( row )
												}
											>
												{ __( 'Details', 'dextora' ) }
												<span className="screen-reader-text">{ ` ${ row.created_at } ${ row.code }` }</span>
											</Button>
										</td>
									</tr>
								) ) }
							</tbody>
						</table>
					) }
				</div>
				{ selected && (
					<Detail
						row={ selected }
						onClose={ () => setSelected( null ) }
					/>
				) }
			</div>
			{ data && (
				<nav
					className="dextora-pager"
					aria-label={ __( 'Log pages', 'dextora' ) }
				>
					<span className="dextora-muted">
						{ sprintf(
							/* translators: 1: first row number, 2: last row number, 3: total rows. */
							__(
								'Showing %1$d–%2$d of %3$d entries.',
								'dextora'
							),
							range.first,
							range.last,
							data.total
						) }
						{ retention
							? ' ' +
								sprintf(
									/* translators: %d: number of days. */
									__(
										'Entries are kept for %d days.',
										'dextora'
									),
									retention
								)
							: '' }
					</span>
					<Button
						variant="secondary"
						disabled={ page <= 1 }
						accessibleWhenDisabled
						onClick={ () => setPage( page - 1 ) }
					>
						{ _x( 'Previous', 'log page', 'dextora' ) }
					</Button>
					<Button
						variant="secondary"
						disabled={ page >= data.pages }
						accessibleWhenDisabled
						onClick={ () => setPage( page + 1 ) }
					>
						{ _x( 'Next', 'log page', 'dextora' ) }
					</Button>
				</nav>
			) }
			{ clearing && (
				<ConfirmModal
					title={
						applied.module
							? __( 'Clear the log of this module?', 'dextora' )
							: __( 'Clear the whole log?', 'dextora' )
					}
					text={ __(
						'The entries are deleted for good. Export a CSV first if you need them.',
						'dextora'
					) }
					word={ _x(
						'clear',
						'word to type in the confirm dialog',
						'dextora'
					) }
					confirmLabel={ __( 'Clear log', 'dextora' ) }
					onConfirm={ clear }
					onCancel={ () => setClearing( false ) }
				/>
			) }
		</section>
	);
}

/**
 * Log and diagnostics screen (Figma 04 Logs).
 *
 * @return {Element} Screen.
 */
export default function Logs() {
	return (
		<>
			<PageTitle
				title={ __( 'Log and diagnostics', 'dextora' ) }
				lead={ __(
					'Site state and the events of all DEXTORA modules. The report helps support find the cause fast.',
					'dextora'
				) }
			/>
			<Diagnostics />
			<EventLog />
		</>
	);
}
