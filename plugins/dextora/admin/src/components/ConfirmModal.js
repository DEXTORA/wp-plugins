/**
 * WordPress dependencies
 */
import { __, sprintf } from '@wordpress/i18n';
import { Button, Modal, TextControl } from '@wordpress/components';
import { useState } from '@wordpress/element';

/**
 * Confirmation dialog. With `word`, the admin must type the word first (UI.md §4, destructive actions).
 *
 * @param {Object}                       props              Props.
 * @param {string}                       props.title        Title.
 * @param {string}                       props.text         Text.
 * @param {string}                       props.confirmLabel Confirm button text.
 * @param {string}                       props.word         Word to type, or '' for none.
 * @param {(...args: unknown[]) => void} props.onConfirm    Confirm callback.
 * @param {(...args: unknown[]) => void} props.onCancel     Cancel callback.
 * @return {Element} Modal.
 */
export default function ConfirmModal( {
	title,
	text,
	confirmLabel,
	word = '',
	onConfirm,
	onCancel,
} ) {
	const [ typed, setTyped ] = useState( '' );
	const ready =
		word === '' || typed.trim().toLowerCase() === word.toLowerCase();

	return (
		<Modal title={ title } onRequestClose={ onCancel } size="small">
			<p>{ text }</p>
			{ word !== '' && (
				<TextControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={ sprintf(
						/* translators: %s: the word to type. */
						__( 'Type "%s" to confirm', 'dextora' ),
						word
					) }
					value={ typed }
					onChange={ setTyped }
				/>
			) }
			<div className="dextora-modal-actions">
				<Button variant="secondary" onClick={ onCancel }>
					{ __( 'Cancel', 'dextora' ) }
				</Button>
				<Button
					variant="primary"
					isDestructive
					disabled={ ! ready }
					accessibleWhenDisabled
					onClick={ onConfirm }
				>
					{ confirmLabel }
				</Button>
			</div>
		</Modal>
	);
}
