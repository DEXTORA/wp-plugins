<?php
/**
 * Plugin Name:          DEXTORA B2B Invoices for WooCommerce
 * Plugin URI:           https://github.com/DEXTORA/wp-plugins
 * Description:          EDRPOU and RNOKPP fields with checksum checks, a +380 phone check, an "Invoice for bank transfer" payment method and a Ukrainian invoice PDF with the NBU payment QR code.
 * Version:              0.1.0
 * Requires at least:    6.5
 * Requires PHP:         7.4
 * Requires Plugins:     dextora, woocommerce
 * Author:               DEXTORA
 * Author URI:           https://dextora.agency/
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          dextora-ua-b2b
 * Domain Path:          /languages
 * WC requires at least: 9.9
 * WC tested up to:      11.3
 *
 * @package Dextora\B2B
 */

declare( strict_types = 1 );

namespace Dextora\B2B;

defined( 'ABSPATH' ) || exit;

const VERSION = '0.1.0';
const FILE    = __FILE__;

require_once __DIR__ . '/src/Autoloader.php';

( new Autoloader( __NAMESPACE__ . '\\', __DIR__ . '/src' ) )->register();

// The module registers on the core hook only (MODULE-API.md §3): no module code runs at file load.
add_action( 'dextora_register_modules', array( Manifest::class, 'register' ), 10, 0 );

// HPOS and cart and checkout blocks compatibility.
add_action( 'before_woocommerce_init', array( Manifest::class, 'declare_compatibility' ), 10, 0 );

// Safety net: the core is missing (for example WP-CLI --skip-plugins or a must-use install).
add_action( 'plugins_loaded', array( Manifest::class, 'check_core' ), 20, 0 );

register_activation_hook( __FILE__, array( Manifest::class, 'activate' ) );
