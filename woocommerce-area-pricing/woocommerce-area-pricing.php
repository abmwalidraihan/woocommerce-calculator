<?php
/**
 * Plugin Name: WooCommerce Area Pricing
 * Description: Calculates product price based on area (width and height).
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: Your Website
 * License: GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: woocommerce-area-pricing
 * Domain Path: /languages
 * Requires Plugins: woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Check if WooCommerce is active.
 */
if ( ! in_array( 'woocommerce/woocommerce.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ) ) ) {
	// WooCommerce is not active.
	return;
}

// Include the class file for displaying fields.
require_once plugin_dir_path( __FILE__ ) . 'includes/class-wap-display-fields.php';

// Instantiate the display fields class.
new WAP_Display_Fields();

// Include the class file for enqueuing assets.
require_once plugin_dir_path( __FILE__ ) . 'includes/class-wap-assets.php';

// Instantiate the assets class.
new WAP_Assets();

// Include the class file for cart handling.
require_once plugin_dir_path( __FILE__ ) . 'includes/class-wap-cart-handler.php';

// Instantiate the cart handler class.
new WAP_Cart_Handler();

// Plugin main logic will go here.
?>
