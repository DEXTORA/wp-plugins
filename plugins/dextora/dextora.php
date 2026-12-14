<?php
/**
 * Plugin Name:          DEXTORA for WooCommerce
 * Plugin URI:           https://github.com/DEXTORA/wp-plugins
 * Description:          Free core for DEXTORA WooCommerce modules: dashboard, module catalog, encrypted settings, event log and Site Health diagnostics.
 * Version:              0.1.0
 * Requires at least:    6.6
 * Requires PHP:         7.4
 * Author:               DEXTORA
 * Author URI:           https://dextora.agency/
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          dextora
 * Domain Path:          /languages
 * WC requires at least: 9.9
 * WC tested up to:      11.3
 *
 * @package Dextora\Core
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

define( 'DEXTORA_FILE', __FILE__ );
define( 'DEXTORA_VERSION', '0.1.0' );
define( 'DEXTORA_CORE_API', '1.0' );

require_once __DIR__ . '/src/Autoloader.php';

( new Dextora\Core\Autoloader( 'Dextora\\Core\\', __DIR__ . '/src' ) )->register();

require_once __DIR__ . '/includes/functions.php';

Dextora\Core\Plugin::create( __FILE__, DEXTORA_VERSION, DEXTORA_CORE_API )->start();
