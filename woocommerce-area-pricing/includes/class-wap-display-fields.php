<?php
/**
 * WAP_Display_Fields Class
 *
 * Handles the display of custom dimension input fields and price placeholders on the product page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

class WAP_Display_Fields {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'woocommerce_before_add_to_cart_form', array( $this, 'display_dimension_fields' ) );
	}

	/**
	 * Display dimension input fields and price placeholders on the single product page.
	 */
	public function display_dimension_fields() {
		global $product;

		// Only display fields for products that are configured for area pricing (we'll add this setting later)
		// For now, let's assume it applies to all products or a specific product type if needed.
		// if ( ! $product->is_type( 'simple' ) ) { // Example: only for simple products
		// return;
		// }

		?>
		<div class="wap-dimension-fields">
			<div class="wap-dimension-row wap-width-row">
				<label for="wap_width_feet"><?php esc_html_e( 'Width:', 'woocommerce-area-pricing' ); ?></label>
				<input type="number" id="wap_width_feet" name="wap_width_feet" min="0" step="any" placeholder="<?php esc_attr_e( 'Feet', 'woocommerce-area-pricing' ); ?>" style="width: 80px; margin-right: 5px;">
				<input type="number" id="wap_width_inches" name="wap_width_inches" min="0" max="11.99" step="any" placeholder="<?php esc_attr_e( 'Inches', 'woocommerce-area-pricing' ); ?>" style="width: 80px;">
			</div>

			<div class="wap-dimension-row wap-height-row" style="margin-top: 10px;">
				<label for="wap_height_feet"><?php esc_html_e( 'Height:', 'woocommerce-area-pricing' ); ?></label>
				<input type="number" id="wap_height_feet" name="wap_height_feet" min="0" step="any" placeholder="<?php esc_attr_e( 'Feet', 'woocommerce-area-pricing' ); ?>" style="width: 80px; margin-right: 5px;">
				<input type="number" id="wap_height_inches" name="wap_height_inches" min="0" max="11.99" step="any" placeholder="<?php esc_attr_e( 'Inches', 'woocommerce-area-pricing' ); ?>" style="width: 80px;">
			</div>

			<div id="wap_unit_price_display" style="margin-top: 10px;">
				<?php esc_html_e( 'Unit Price:', 'woocommerce-area-pricing' ); ?> <span class="price"></span>
			</div>
			<div id="wap_final_price_display" style="margin-top: 10px; font-weight: bold;">
				<?php esc_html_e( 'Final Price:', 'woocommerce-area-pricing' ); ?> <span class="price"></span>
			</div>
		</div>
		<?php
	}
}
?>
