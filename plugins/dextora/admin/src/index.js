/**
 * DEXTORA admin app entry: mounts the screen that Admin\Menu named in window.dextoraAdmin.page.
 */

/**
 * WordPress dependencies
 */
import { createRoot } from '@wordpress/element';
import domReady from '@wordpress/dom-ready';

/**
 * Internal dependencies
 */
import config from './config';
import { AppFooter, AppHeader } from './components/ui';
import Dashboard from './pages/Dashboard';
import Logs from './pages/Logs';
import Modules from './pages/Modules';
import Onboarding from './pages/Onboarding';
import Settings from './pages/Settings';
import './style.scss';

const SCREENS = {
	dashboard: Dashboard,
	modules: Modules,
	settings: Settings,
	logs: Logs,
	onboarding: Onboarding,
};

domReady( () => {
	const el = document.getElementById( 'dextora-admin-root' );
	if ( ! el ) {
		return;
	}
	const Screen = SCREENS[ config.page ] || Dashboard;
	createRoot( el ).render(
		<div className={ `dextora-app is-${ config.page }` }>
			{ config.page !== 'onboarding' && <AppHeader /> }
			<div className="dextora-main">
				<Screen />
			</div>
			<AppFooter />
		</div>
	);
} );
