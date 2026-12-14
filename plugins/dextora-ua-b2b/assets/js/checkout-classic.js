/**
 * Classic checkout: shows the business fields when the switch is on, and formats a Ukrainian
 * phone number while the user types. The server checks every value; this script is UX only.
 */
( function () {
	const config = window.dextoraUaB2bCheckout;
	if ( ! config ) {
		return;
	}

	const sw = document.getElementById( config.switchId );

	function rows() {
		return config.fields
			.map( function ( id ) {
				return document.getElementById( id + '_field' );
			} )
			.filter( Boolean );
	}

	function toggle() {
		if ( ! sw ) {
			return;
		}
		rows().forEach( function ( row ) {
			row.style.display = sw.checked ? '' : 'none';
		} );
	}

	if ( sw ) {
		sw.addEventListener( 'change', toggle );
		toggle();
	}

	if ( '1' !== config.mask ) {
		return;
	}

	const phone = document.getElementById( 'billing_phone' );
	const country = document.getElementById( 'billing_country' );

	function format( value ) {
		let digits = value.replace( /\D/g, '' );
		if ( 0 === digits.indexOf( '380' ) ) {
			digits = digits.slice( 3 );
		} else if ( 0 === digits.indexOf( '0' ) ) {
			digits = digits.slice( 1 );
		}
		digits = digits.slice( 0, 9 );
		const parts = [
			digits.slice( 0, 2 ),
			digits.slice( 2, 5 ),
			digits.slice( 5, 7 ),
			digits.slice( 7, 9 ),
		].filter( function ( part ) {
			return part.length > 0;
		} );
		return '+380' + ( parts.length ? ' ' + parts.join( ' ' ) : '' );
	}

	if ( phone ) {
		phone.addEventListener( 'blur', function () {
			if ( country && 'UA' !== country.value ) {
				return;
			}
			if ( '' !== phone.value.trim() ) {
				phone.value = format( phone.value );
			}
		} );
	}
} )();
