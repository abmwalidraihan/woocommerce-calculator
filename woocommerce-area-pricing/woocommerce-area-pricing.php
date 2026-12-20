<?php
/**
 * Plugin Name:       WooCommerce Area Pricing
 * Plugin URI:        https://github.com/abmwalidraihan/woocommerce-calculator
 * Description:       Price products by area. Customers enter width and height, and the price is calculated per square foot.
 * Version:           1.1.0
 * Author:            Walid Raihan
 * Author URI:        https://github.com/abmwalidraihan
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       woocommerce-area-pricing
 * Domain Path:       /languages
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC requires at least: 8.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

define( 'WAP_VERSION', '1.1.0' );
define( 'WAP_PLUGIN_FILE', __FILE__ );
define( 'WAP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WAP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Declare HPOS compatibility. The plugin only uses CRUD order APIs.
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WAP_PLUGIN_FILE, true );
		}
	}
);

/**
 * Boot once all plugins are loaded, so the WooCommerce check works
 * with single-site and network activation alike.
 */
add_action(
	'plugins_loaded',
	function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		require_once WAP_PLUGIN_DIR . 'includes/class-wap-product-settings.php';
		require_once WAP_PLUGIN_DIR . 'includes/class-wap-display-fields.php';
		require_once WAP_PLUGIN_DIR . 'includes/class-wap-assets.php';
		require_once WAP_PLUGIN_DIR . 'includes/class-wap-cart-handler.php';

		new WAP_Product_Settings();
		new WAP_Display_Fields();
		new WAP_Assets();
		new WAP_Cart_Handler();
	}
);
