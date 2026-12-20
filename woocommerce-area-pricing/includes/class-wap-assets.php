<?php
/**
 * WAP_Assets Class
 *
 * Loads the calculator script on area-priced product pages.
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
	 * Enqueue scripts.
	 */
	public function enqueue_scripts() {
		if ( ! is_product() ) {
			return;
		}

		// The global $product isn't set up yet at this point, so load it from the query.
		$product = wc_get_product( get_queried_object_id() );
		if ( ! WAP_Product_Settings::is_enabled( $product ) ) {
			return;
		}

		wp_enqueue_script(
			'wap-area-pricing-calculator',
			WAP_PLUGIN_URL . 'assets/js/area-pricing-calculator.js',
			array( 'jquery' ),
			WAP_VERSION,
			true
		);

		wp_localize_script(
			'wap-area-pricing-calculator',
			'wap_settings',
			array(
				'product_price'     => wc_get_price_to_display( $product ),
				'currency_symbol'   => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
				'currency_position' => get_option( 'woocommerce_currency_pos', 'left' ), // left, right, left_space, right_space.
				'decimals'          => wc_get_price_decimals(),
				'decimal_separator' => wc_get_price_decimal_separator(),
				'thousand_separator' => wc_get_price_thousand_separator(),
				'i18n'              => array(
					'enter_dimensions'   => __( 'Please enter positive values for width and height.', 'woocommerce-area-pricing' ),
					'invalid_inches'     => __( 'Inches must be between 0 and 11.99.', 'woocommerce-area-pricing' ),
					'invalid_base_price' => __( 'Error: Product base price is invalid.', 'woocommerce-area-pricing' ),
				),
			)
		);
	}
}
