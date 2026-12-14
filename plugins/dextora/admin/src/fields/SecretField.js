/**
 * WordPress dependencies
 */
import { __, sprintf } from '@wordpress/i18n';
import { Button, TextControl } from '@wordpress/components';
import { useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import { Badge } from '../components/ui';
import ConfirmModal from '../components/ConfirmModal';

/**
 * Secret field (MODULE-API.md §7): shows set / not set, last 4 characters, locked by wp-config.
 * The value never comes from the server (SR-CORE-07).
 *
 * @param {Object}                       props          Props.
 * @param {Object}                       props.field    Field.
 * @param {Object}                       props.status   { set, last4, locked, readable }.
 * @param {string}                       props.value    Typed new value.
 * @param {(...args: unknown[]) => void} props.onChange Typed value callback.
 * @param {(...args: unknown[]) => void} props.onRemove Remove callback or null.
 * @param {string}                       props.error    Error reason.
 * @param {string}                       props.help     Help text.
 * @param {boolean}                      props.disabled Locked section.
 * @return {Element} Field.
 */
export default function SecretField( {
	field,
	status = {},
	value,
	onChange,
	onRemove,
	error,
	help,
	disabled,
} ) {
	const [ editing, setEditing ] = useState( ! status.set && ! status.locked );
	const [ confirm, setConfirm ] = useState( false );

	let state;
	if ( status.locked ) {
		state = (
			<Badge tone="info">
				{ __( 'Set in wp-config.php', 'dextora' ) }
			</Badge>
		);
	} else if ( status.set && status.readable === false ) {
		state = (
			<Badge tone="error">
				{ __( 'Secret cannot be read. Enter it again.', 'dextora' ) }
			</Badge>
		);
	} else if ( status.set ) {
		state = (
			<Badge tone="success">
				{ status.last4
					? sprintf(
							/* translators: %s: last 4 characters of the secret. */
							__( 'Set, ends with %s', 'dextora' ),
							status.last4
						)
					: __( 'Set', 'dextora' ) }
			</Badge>
		);
	} else {
		state = <Badge tone="neutral">{ __( 'Not set', 'dextora' ) }</Badge>;
	}

	return (
		<div className="dextora-secret">
			<div className="dextora-secret__head">
				<span className="dextora-secret__label">{ field.label }</span>
				{ state }
			</div>
			{ editing && ! status.locked ? (
				<TextControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={
						status.set ? __( 'New value', 'dextora' ) : field.label
					}
					hideLabelFromVision={ ! status.set }
					type="password"
					autoComplete="new-password"
					value={ value }
					help={ help }
					disabled={ disabled }
					aria-invalid={ error ? true : undefined }
					onChange={ onChange }
				/>
			) : (
				help && <p className="dextora-help">{ help }</p>
			) }
			{ ! status.locked && ! disabled && (
				<div className="dextora-secret__actions">
					{ status.set && ! editing && (
						<Button
							variant="secondary"
							onClick={ () => setEditing( true ) }
						>
							{ __( 'Replace', 'dextora' ) }
						</Button>
					) }
					{ status.set && editing && (
						<Button
							variant="tertiary"
							onClick={ () => {
								onChange( '' );
								setEditing( false );
							} }
						>
							{ __( 'Cancel', 'dextora' ) }
						</Button>
					) }
					{ status.set && onRemove && (
						<Button
							variant="tertiary"
							isDestructive
							onClick={ () => setConfirm( true ) }
						>
							{ __( 'Remove', 'dextora' ) }
						</Button>
					) }
				</div>
			) }
			{ confirm && (
				<ConfirmModal
					title={ __( 'Remove the secret?', 'dextora' ) }
					text={ __(
						'The module stops working until you enter a new value.',
						'dextora'
					) }
					confirmLabel={ __( 'Remove', 'dextora' ) }
					onConfirm={ () => {
						setConfirm( false );
						onRemove();
					} }
					onCancel={ () => setConfirm( false ) }
				/>
			) }
		</div>
	);
}
