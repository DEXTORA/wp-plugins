/**
 * Data that the core prints for the admin app (Admin\Menu::config()). No secrets.
 */
const raw =
	typeof window !== 'undefined' && window.dextoraAdmin
		? window.dextoraAdmin
		: {};

const config = {
	page: raw.page || 'dashboard',
	version: raw.version || '',
	coreApi: raw.coreApi || '',
	urls: raw.urls || {},
	exportUrl: raw.exportUrl || '',
	exportAction: raw.exportAction || '',
	exportNonce: raw.exportNonce || '',
	orderUrl: raw.orderUrl || '',
	docsUrl: raw.docsUrl || '',
	serviceUrl: raw.serviceUrl || '',
	woocommerce: !! raw.woocommerce,
	orderStatuses: raw.orderStatuses || {},
	countries: raw.countries || {},
	canInstall: !! raw.canInstall,
	multisite: !! raw.multisite,
};

export default config;
