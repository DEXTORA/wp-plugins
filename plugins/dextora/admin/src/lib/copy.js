/**
 * Copies text to the clipboard. Uses the async Clipboard API, else a hidden textarea.
 *
 * @param {string} text Text.
 * @return {Promise<boolean>} True when copied.
 */
export async function copyText( text ) {
	try {
		if (
			window.navigator &&
			window.navigator.clipboard &&
			window.isSecureContext
		) {
			await window.navigator.clipboard.writeText( text );
			return true;
		}
	} catch {
		// Fall back below.
	}

	const area = document.createElement( 'textarea' );
	area.value = text;
	area.setAttribute( 'readonly', '' );
	area.style.position = 'fixed';
	area.style.opacity = '0';
	document.body.appendChild( area );
	area.select();
	let ok = false;
	try {
		ok = document.execCommand( 'copy' );
	} catch {
		ok = false;
	}
	document.body.removeChild( area );
	return ok;
}
