/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n';
import {
	Button,
	CheckboxControl,
	RadioControl,
	SelectControl,
	TextControl,
	TextareaControl,
	ToggleControl,
} from '@wordpress/components';
import { useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import config from '../config';
import { copyText } from '../lib/copy';
import { reasonText } from '../lib/labels';
import { moneyToText, textToMoney } from '../lib/settings';
import MediaField from './MediaField';
import SecretField from './SecretField';

/**
 * Options of a field as { label, value } pairs.
 *
 * @param {Object} options Value → label.
 * @return {Object[]} Options.
 */
function toOptions( options ) {
	return Object.keys( options || {} ).map( ( value ) => ( {
		value,
		label: options[ value ],
	} ) );
}

/**
 * Help text with the field error first, so `aria-describedby` of the control links both (WCAG 3.3.1).
 *
 * @param {string} help  Help text.
 * @param {string} error Error reason or ''.
 * @return {string} Text.
 */
function helpText( help, error ) {
	return error ? `${ reasonText( error ) } ${ help || '' }`.trim() : help;
}

/**
 * Read-only field with a copy button (callback URLs).
 *
 * @param {Object}  props       Props.
 * @param {Object}  props.field Field.
 * @param {unknown} props.value Value.
 * @return {Element} Field.
 */
function CopyField( { field, value } ) {
	const [ copied, setCopied ] = useState( false );
	const text = value === null || value === undefined ? '' : String( value );
	return (
		<div className="dextora-copyfield">
			<TextControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ field.label }
				help={ field.help }
				value={ text }
				readOnly
				onChange={ () => {} }
			/>
			<Button
				variant="secondary"
				onClick={ () => copyText( text ).then( setCopied ) }
			>
				{ copied ? __( 'Copied', 'dextora' ) : __( 'Copy', 'dextora' ) }
			</Button>
		</div>
	);
}

/**
 * One typed settings field (MODULE-API.md §6). All text renders as text.
 *
 * @param {Object}                       props                Props.
 * @param {Object}                       props.field          Field from the REST schema.
 * @param {unknown}                      props.value          Value.
 * @param {(...args: unknown[]) => void} props.onChange       Change callback.
 * @param {string}                       props.error          Error reason or ''.
 * @param {boolean}                      props.disabled       Section is locked.
 * @param {Object}                       props.secret         Secret status (secret fields).
 * @param {string}                       props.secretValue    Typed secret.
 * @param {(...args: unknown[]) => void} props.onSecretChange Typed secret callback.
 * @param {(...args: unknown[]) => void} props.onSecretRemove Remove callback or null.
 * @return {Element} Control.
 */
export default function Field( {
	field,
	value,
	onChange,
	error = '',
	disabled = false,
	secret,
	secretValue,
	onSecretChange,
	onSecretRemove,
} ) {
	const common = {
		__nextHasNoMarginBottom: true,
		label: field.label,
		help: helpText( field.help, error ),
		disabled,
		className: error ? 'has-error' : undefined,
	};
	const invalid = error ? { 'aria-invalid': true } : {};

	switch ( field.type ) {
		case 'secret':
			return (
				<SecretField
					field={ field }
					status={ secret }
					value={ secretValue || '' }
					onChange={ onSecretChange }
					onRemove={ onSecretRemove }
					error={ error }
					help={ helpText( field.help, error ) }
					disabled={ disabled }
				/>
			);
		case 'textarea':
			return (
				<TextareaControl
					{ ...common }
					{ ...invalid }
					value={ value ?? '' }
					onChange={ onChange }
				/>
			);
		case 'toggle':
			return (
				<ToggleControl
					{ ...common }
					checked={ value === true }
					onChange={ ( v ) => onChange( !! v ) }
				/>
			);
		case 'select':
			return (
				<SelectControl
					{ ...common }
					__next40pxDefaultSize
					{ ...invalid }
					value={ value ?? '' }
					options={ toOptions( field.options ) }
					onChange={ onChange }
				/>
			);
		case 'order_status': {
			const options = Object.keys( field.options || {} ).length
				? field.options
				: config.orderStatuses;
			return (
				<SelectControl
					{ ...common }
					__next40pxDefaultSize
					{ ...invalid }
					value={ value ?? '' }
					options={ toOptions( options ) }
					onChange={ onChange }
				/>
			);
		}
		case 'radio':
			return (
				<RadioControl
					{ ...common }
					selected={ value ?? '' }
					options={ toOptions( field.options ) }
					onChange={ onChange }
				/>
			);
		case 'multiselect': {
			const list = Array.isArray( value ) ? value : [];
			return (
				<fieldset
					className={ `dextora-fieldset${ error ? ' has-error' : '' }` }
				>
					<legend className="dextora-fieldset__legend">
						{ field.label }
					</legend>
					{ toOptions( field.options ).map( ( o ) => (
						<CheckboxControl
							key={ o.value }
							__nextHasNoMarginBottom
							label={ o.label }
							checked={ list.includes( o.value ) }
							disabled={ disabled }
							onChange={ ( on ) =>
								onChange(
									on
										? [ ...list, o.value ]
										: list.filter( ( v ) => v !== o.value )
								)
							}
						/>
					) ) }
					{ common.help && (
						<p className="dextora-help">{ common.help }</p>
					) }
				</fieldset>
			);
		}
		case 'media':
			return (
				<MediaField
					field={ field }
					value={ value }
					onChange={ onChange }
					help={ common.help }
					disabled={ disabled }
				/>
			);
		case 'number':
			return (
				<TextControl
					{ ...common }
					{ ...invalid }
					__next40pxDefaultSize
					type="number"
					min={ field.min ?? undefined }
					max={ field.max ?? undefined }
					value={
						value === null || value === undefined
							? ''
							: String( value )
					}
					onChange={ ( v ) =>
						onChange( /^-?\d+$/.test( v ) ? parseInt( v, 10 ) : v )
					}
				/>
			);
		case 'money':
			return (
				<TextControl
					{ ...common }
					{ ...invalid }
					__next40pxDefaultSize
					inputMode="decimal"
					value={
						typeof value === 'number'
							? moneyToText( value )
							: ( value ?? '' )
					}
					onChange={ ( v ) => onChange( textToMoney( v ) ) }
				/>
			);
		case 'readonly':
			return <CopyField field={ field } value={ value } />;
		default: {
			let type = 'text';
			if ( field.type === 'email' ) {
				type = 'email';
			} else if ( field.type === 'url' ) {
				type = 'url';
			}
			return (
				<TextControl
					{ ...common }
					{ ...invalid }
					__next40pxDefaultSize
					type={ type }
					maxLength={ field.max_length || undefined }
					spellCheck={
						field.type === 'text' || field.type === 'textarea'
					}
					value={ value ?? '' }
					onChange={ onChange }
				/>
			);
		}
	}
}
