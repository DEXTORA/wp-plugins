/**
 * WordPress dependencies
 */
import { __, sprintf } from '@wordpress/i18n';
import { Notice, Spinner } from '@wordpress/components';

/**
 * Internal dependencies
 */
import config from '../config';
import {
	ArrowUpRight,
	Book,
	Building,
	Calendar,
	CreditCard,
	Logo,
	Sparkle,
	Truck,
} from './icons';

/**
 * Status badge (success, warning, error, info, neutral). Text only, no dot.
 *
 * @param {Object}  props          Props.
 * @param {string}  props.tone     Tone.
 * @param {unknown} props.children Text.
 * @return {Element} Badge.
 */
export function Badge( { tone = 'neutral', children } ) {
	return <span className={ `dextora-badge is-${ tone }` }>{ children }</span>;
}

/**
 * Error notice with the request id (UI.md §2 rule 4, SR-CORE-36).
 *
 * @param {Object}                       props           Props.
 * @param {Object}                       props.error     Normalised error.
 * @param {(...args: unknown[]) => void} props.onDismiss Dismiss callback.
 * @return {Element|null} Notice.
 */
export function ErrorNotice( { error, onDismiss } ) {
	if ( ! error ) {
		return null;
	}
	return (
		<Notice
			status="error"
			isDismissible={ !! onDismiss }
			onRemove={ onDismiss }
		>
			<p>{ error.message }</p>
			{ error.requestId && (
				<p className="dextora-muted">
					{ sprintf(
						/* translators: %s: request id. */
						__( 'Request id: %s', 'dextora' ),
						error.requestId
					) }
				</p>
			) }
		</Notice>
	);
}

/**
 * Loading state (skeleton lines with a spinner for screen readers).
 *
 * @param {Object} props       Props.
 * @param {number} props.lines Skeleton lines.
 * @return {Element} Skeleton.
 */
export function Loading( { lines = 3 } ) {
	return (
		<div className="dextora-skeleton" aria-busy="true">
			<Spinner />
			<span className="screen-reader-text">
				{ __( 'Loading…', 'dextora' ) }
			</span>
			{ Array.from( { length: lines } ).map( ( _, i ) => (
				<div key={ i } className="dextora-skeleton__line" />
			) ) }
		</div>
	);
}

/**
 * Empty state.
 *
 * @param {Object}  props          Props.
 * @param {unknown} props.children Text.
 * @return {Element} Empty state.
 */
export function Empty( { children } ) {
	return <div className="dextora-empty">{ children }</div>;
}

/**
 * External link that opens in a new tab, with a screen reader hint.
 *
 * @param {Object}  props           Props.
 * @param {string}  props.href      URL.
 * @param {string}  props.className Class.
 * @param {unknown} props.children  Text.
 * @return {Element} Link.
 */
export function ExternalLink( { href, className = '', children } ) {
	return (
		<a
			className={ className }
			href={ href }
			target="_blank"
			rel="noopener noreferrer"
		>
			{ children }
			<span className="screen-reader-text">
				{ __( '(opens in a new tab)', 'dextora' ) }
			</span>
		</a>
	);
}

/**
 * Header of every DEXTORA screen: logo, version, links (Figma 01 Modules).
 *
 * @return {Element} Header.
 */
export function AppHeader() {
	return (
		<header className="dextora-header">
			<a className="dextora-header__brand" href={ config.urls.dashboard }>
				<Logo label={ __( 'DEXTORA dashboard', 'dextora' ) } />
			</a>
			<span className="dextora-header__tagline">
				{ __( 'Modules for WordPress and WooCommerce', 'dextora' ) }
			</span>
			<span className="dextora-header__spacer" />
			<span className="dextora-header__version">
				{ sprintf(
					/* translators: %s: version number. */
					__( 'Core v%s', 'dextora' ),
					config.version
				) }
			</span>
			<a className="dextora-link" href={ config.urls.logs }>
				{ __( 'Log and diagnostics', 'dextora' ) }
			</a>
			<ExternalLink className="dextora-link" href={ config.docsUrl }>
				{ __( 'Documentation', 'dextora' ) }
			</ExternalLink>
		</header>
	);
}

/**
 * Page title with the lead text.
 *
 * @param {Object}  props          Props.
 * @param {string}  props.title    Title.
 * @param {string}  props.lead     Lead text.
 * @param {unknown} props.children Actions.
 * @return {Element} Title block.
 */
export function PageTitle( { title, lead, children } ) {
	return (
		<div className="dextora-title">
			<div>
				<h2 className="dextora-title__h">{ title }</h2>
				{ lead && <p className="dextora-title__lead">{ lead }</p> }
			</div>
			{ children && (
				<div className="dextora-title__actions">{ children }</div>
			) }
		</div>
	);
}

/**
 * "Need custom work?" block (BUSINESS-FIT.md). A plain link, no tracking pixel.
 *
 * @return {Element} Block.
 */
export function ServiceBlock() {
	return (
		<section className="dextora-service">
			<div>
				<h3 className="dextora-service__h">
					{ __( 'Need custom work for your store?', 'dextora' ) }
				</h3>
				<p className="dextora-muted">
					{ __(
						'The DEXTORA team builds integrations, custom modules and AI assistants for WooCommerce.',
						'dextora'
					) }
				</p>
			</div>
			<a
				className="dextora-button is-secondary"
				href={ config.serviceUrl }
				target="_blank"
				rel="noopener noreferrer"
			>
				{ __( 'Discuss your task', 'dextora' ) }
				<span className="screen-reader-text">
					{ __( '(opens in a new tab)', 'dextora' ) }
				</span>
				<ArrowUpRight />
			</a>
		</section>
	);
}

/**
 * Footer line.
 *
 * @return {Element} Footer.
 */
export function AppFooter() {
	return (
		<footer className="dextora-footer">
			{ sprintf(
				/* translators: %s: version number. */
				__( 'DEXTORA for WordPress, core v%s.', 'dextora' ),
				config.version
			) }
		</footer>
	);
}

/**
 * Icon of a module category.
 *
 * @param {Object} props          Props.
 * @param {string} props.category Category id.
 * @return {Element} Icon.
 */
export function CategoryIcon( { category } ) {
	switch ( category ) {
		case 'payments':
			return <CreditCard />;
		case 'b2b':
		case 'accounting':
			return <Building />;
		case 'delivery':
			return <Truck />;
		case 'ai':
		case 'assistant':
			return <Sparkle />;
		case 'installments':
		case 'pricing':
			return <Calendar />;
		default:
			return <Book />;
	}
}
