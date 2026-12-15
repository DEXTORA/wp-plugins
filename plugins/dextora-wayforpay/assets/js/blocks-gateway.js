/**
 * Block checkout: payment method "WayForPay" (DEXTORA WayForPay for WooCommerce).
 * Uses the WooCommerce blocks registry from the page (script dependency), no npm package.
 * No input fields: the customer enters card data only on the WayForPay payment page.
 */
( function () {
	const registry = window.wc && window.wc.wcBlocksRegistry;
	const settings = window.wc && window.wc.wcSettings;
	const element = window.wp && window.wp.element;
	const entities = window.wp && window.wp.htmlEntities;

	if ( ! registry || ! settings || ! element || ! entities ) {
		return;
	}

	const data = settings.getSetting( 'dextora_wayforpay_data', {} );
	const title = entities.decodeEntities( data.title || '' );
	const description = entities.decodeEntities( data.description || '' );
	const buttonLabel = entities.decodeEntities( data.buttonLabel || '' );

	const Content = function () {
		return element.createElement( 'div', null, description );
	};

	registry.registerPaymentMethod( {
		name: 'dextora_wayforpay',
		label: element.createElement( 'span', null, title ),
		ariaLabel: title,
		placeOrderButtonLabel: buttonLabel || undefined,
		content: element.createElement( Content, null ),
		edit: element.createElement( Content, null ),
		canMakePayment() {
			return true;
		},
		supports: {
			features: data.supports || [ 'products' ],
		},
	} );
} )();
