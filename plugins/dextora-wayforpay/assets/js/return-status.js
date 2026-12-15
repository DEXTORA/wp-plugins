/**
 * Order-received page (DEXTORA WayForPay for WooCommerce): polls the payment status of the order
 * every 3 seconds for up to 60 seconds. It only reads the status; it never changes the order.
 */
( function () {
	const data = window.dextoraWayForPayReturn;
	const box = document.querySelector( '.dextora-wayforpay-status' );
	if ( ! data || ! box || ! window.fetch ) {
		return;
	}

	const started = Date.now();
	const url =
		data.url +
		( data.url.indexOf( '?' ) === -1 ? '?' : '&' ) +
		'order=' +
		encodeURIComponent( data.order ) +
		'&key=' +
		encodeURIComponent( data.key );

	function show( text ) {
		box.textContent = text;
	}

	function poll() {
		if ( Date.now() - started > 60000 ) {
			show( data.timeout );
			return;
		}

		window
			.fetch( url, { credentials: 'same-origin', cache: 'no-store' } )
			.then( function ( response ) {
				return response.ok ? response.json() : null;
			} )
			.then( function ( body ) {
				if ( body && body.status === 'paid' ) {
					show( data.paid );
					return;
				}
				if ( body && body.status === 'failed' ) {
					show( data.failed );
					return;
				}
				window.setTimeout( poll, 3000 );
			} )
			.catch( function () {
				window.setTimeout( poll, 3000 );
			} );
	}

	window.setTimeout( poll, 3000 );
} )();
