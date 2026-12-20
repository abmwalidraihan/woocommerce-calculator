<?php
/**
 * WAP_Display_Fields Class
 *
 * Renders the dimension inputs and price preview on the product page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

class WAP_Display_Fields {

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Must run inside the add-to-cart <form> so the inputs are submitted.
		add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'display_dimension_fields' ) );
	}

	/**
	 * Display dimension input fields and price placeholders.
	 */
	public function display_dimension_fields() {
		global $product;

		if ( ! WAP_Product_Settings::is_enabled( $product ) ) {
			return;
		}
		?>
		<div class="wap-dimension-fields" style="margin-bottom: 1em;">
			<div class="wap-dimension-row wap-width-row">
				<label for="wap_width_feet"><?php esc_html_e( 'Width:', 'woocommerce-area-pricing' ); ?></label>
				<input type="number" id="wap_width_feet" name="wap_width_feet" min="0" step="any" inputmode="decimal" placeholder="<?php esc_attr_e( 'Feet', 'woocommerce-area-pricing' ); ?>" aria-label="<?php esc_attr_e( 'Width in feet', 'woocommerce-area-pricing' ); ?>" style="width: 80px; margin-right: 5px;">
				<input type="number" id="wap_width_inches" name="wap_width_inches" min="0" max="11.99" step="any" inputmode="decimal" placeholder="<?php esc_attr_e( 'Inches', 'woocommerce-area-pricing' ); ?>" aria-label="<?php esc_attr_e( 'Width in inches', 'woocommerce-area-pricing' ); ?>" style="width: 80px;">
			</div>

			<div class="wap-dimension-row wap-height-row" style="margin-top: 10px;">
				<label for="wap_height_feet"><?php esc_html_e( 'Height:', 'woocommerce-area-pricing' ); ?></label>
				<input type="number" id="wap_height_feet" name="wap_height_feet" min="0" step="any" inputmode="decimal" placeholder="<?php esc_attr_e( 'Feet', 'woocommerce-area-pricing' ); ?>" aria-label="<?php esc_attr_e( 'Height in feet', 'woocommerce-area-pricing' ); ?>" style="width: 80px; margin-right: 5px;">
				<input type="number" id="wap_height_inches" name="wap_height_inches" min="0" max="11.99" step="any" inputmode="decimal" placeholder="<?php esc_attr_e( 'Inches', 'woocommerce-area-pricing' ); ?>" aria-label="<?php esc_attr_e( 'Height in inches', 'woocommerce-area-pricing' ); ?>" style="width: 80px;">
			</div>

			<div id="wap_unit_price_display" style="margin-top: 10px;">
				<?php esc_html_e( 'Price per sq ft:', 'woocommerce-area-pricing' ); ?> <span class="price"></span>
			</div>
			<div id="wap_final_price_display" style="margin-top: 10px; font-weight: bold;" aria-live="polite">
				<?php esc_html_e( 'Final Price:', 'woocommerce-area-pricing' ); ?> <span class="price"></span>
			</div>
		</div>
		<?php
	}
}
