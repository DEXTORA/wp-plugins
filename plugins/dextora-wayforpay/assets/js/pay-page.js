/**
 * Fallback payment page (DEXTORA WayForPay for WooCommerce): submits the signed form to the
 * WayForPay payment page. Without JavaScript, the customer clicks the visible button.
 */
( function () {
	const form = document.getElementById( 'dextora-wayforpay-form' );
	if ( form ) {
		form.submit();
	}
} )();
