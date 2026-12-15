/**
 * Block checkout: payment method "Invoice for bank transfer" (DEXTORA B2B Invoices for WooCommerce).
 * Uses the WooCommerce blocks registry from the page (script dependency), no npm package.
 */
( function () {
	const registry = window.wc && window.wc.wcBlocksRegistry;
	const settings = window.wc && window.wc.wcSettings;
	const element = window.wp && window.wp.element;
	const entities = window.wp && window.wp.htmlEntities;

	if ( ! registry || ! settings || ! element || ! entities ) {
		return;
	}

	const data = settings.getSetting( 'dextora_ua_b2b_invoice_data', {} );
	const title = entities.decodeEntities( data.title || '' );
	const description = entities.decodeEntities( data.description || '' );

	const Content = function () {
		return element.createElement( 'div', null, description );
	};

	registry.registerPaymentMethod( {
		name: 'dextora_ua_b2b_invoice',
		label: element.createElement( 'span', null, title ),
		ariaLabel: title,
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
