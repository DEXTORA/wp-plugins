/**
 * WordPress dependencies
 */
import { __, sprintf } from '@wordpress/i18n';
import { Button } from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';

/**
 * Media field: an attachment id chosen in the WordPress media library (MODULE-API.md §6).
 * The server checks the MIME type again (FieldSanitizer).
 *
 * @param {Object}                       props          Props.
 * @param {Object}                       props.field    Field.
 * @param {unknown}                      props.value    Attachment id or 0.
 * @param {(...args: unknown[]) => void} props.onChange Change callback.
 * @param {string}                       props.help     Help text (with the error first).
 * @param {boolean}                      props.disabled Locked section.
 * @return {Element} Field.
 */
export default function MediaField( {
	field,
	value,
	onChange,
	help,
	disabled,
} ) {
	const id = Number.isInteger( value ) && value > 0 ? value : 0;
	const [ preview, setPreview ] = useState( '' );
	const media =
		typeof window !== 'undefined' && window.wp && window.wp.media
			? window.wp.media
			: null;

	useEffect( () => {
		setPreview( '' );
		if ( ! media || ! id ) {
			return;
		}
		const attachment = media.attachment( id );
		attachment
			.fetch()
			.then( () => setPreview( attachment.get( 'url' ) || '' ) )
			.catch( () => setPreview( '' ) );
	}, [ id, media ] );

	const open = () => {
		const frame = media( {
			title: field.label,
			library: { type: 'image' },
			multiple: false,
			button: { text: __( 'Use this image', 'dextora' ) },
		} );
		frame.on( 'select', () => {
			const chosen = frame.state().get( 'selection' ).first();
			if ( chosen ) {
				onChange( chosen.get( 'id' ) );
			}
		} );
		frame.open();
	};

	const labelId = `dextora-media-${ field.id }`;

	return (
		<div
			role="group"
			aria-labelledby={ labelId }
			aria-describedby={ help ? `${ labelId }-help` : undefined }
		>
			<span id={ labelId } className="dextora-fieldset__legend">
				{ field.label }
			</span>
			<div className="dextora-media">
				{ preview && (
					<img
						className="dextora-media__preview"
						src={ preview }
						alt=""
					/>
				) }
				<span className="dextora-muted">
					{ id
						? sprintf(
								/* translators: %d: attachment id. */
								__( 'Image id %d', 'dextora' ),
								id
							)
						: __( 'No image', 'dextora' ) }
				</span>
				{ media && ! disabled && (
					<Button variant="secondary" onClick={ open }>
						{ id
							? __( 'Replace image', 'dextora' )
							: __( 'Choose image', 'dextora' ) }
					</Button>
				) }
				{ id > 0 && ! disabled && (
					<Button
						variant="tertiary"
						isDestructive
						onClick={ () => onChange( 0 ) }
					>
						{ __( 'Remove image', 'dextora' ) }
					</Button>
				) }
			</div>
			{ help && (
				<p id={ `${ labelId }-help` } className="dextora-help">
					{ help }
				</p>
			) }
		</div>
	);
}
