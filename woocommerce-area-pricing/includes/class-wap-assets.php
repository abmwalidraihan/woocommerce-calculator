<?php
/**
 * WAP_Assets Class
 *
 * Handles the enqueuing of scripts and styles.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

class WAP_Assets {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
	}

	/**
	 * Enqueue scripts and styles.
	 */
	public function enqueue_scripts() {
		if ( ! is_product() ) {
			return;
		}

		global $product;
		if ( ! $product ) {
			return;
		}

		// Enqueue the main JavaScript file
		wp_enqueue_script(
			'wap-area-pricing-calculator',
			plugin_dir_url( __FILE__ ) . '../assets/js/area-pricing-calculator.js',
			array( 'jquery' ),
			'1.0.0', // Version
			true     // In footer
		);

		// Localize script with product data
		$currency_symbol = get_woocommerce_currency_symbol();
		$currency_pos    = get_option( 'woocommerce_currency_pos' );
		$price_display   = ''; // This will be populated by JS

		// Basic i18n strings - consider making these more robust if needed
		$i18n_strings = array(
			'enter_dimensions'   => __( 'Please enter positive values for width and height.', 'woocommerce-area-pricing' ),
			'invalid_inches'     => __( 'Inches must be between 0 and 11.99.', 'woocommerce-area-pricing' ),
            'invalid_base_price' => __( 'Error: Product base price is invalid.', 'woocommerce-area-pricing' ),
            'config_error'       => __( 'Error: Plugin configuration is missing.', 'woocommerce-area-pricing' ),
			// Add more strings here as needed
		);

		wp_localize_script(
			'wap-area-pricing-calculator',
			'wap_settings',
			array(
				'product_price'     => $product->get_price(),
				'currency_symbol'   => $currency_symbol,
				'currency_position' => $currency_pos, // e.g., 'left', 'right', 'left_space', 'right_space'
				'i18n'              => $i18n_strings,
				// We might need a nonce here if we add AJAX add-to-cart or validation later
				// 'nonce'             => wp_create_nonce( 'wap_nonce' ) 
			)
		);
	}
}
?>
