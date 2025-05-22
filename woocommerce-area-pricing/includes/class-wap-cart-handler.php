<?php
/**
 * WAP_Cart_Handler Class
 *
 * Handles adding custom dimension data to cart items.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

class WAP_Cart_Handler {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'save_dimensions_to_cart_item' ), 10, 3 );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'calculate_custom_cart_price' ), 20, 1 );
		add_filter( 'woocommerce_get_item_data', array( $this, 'display_dimensions_in_cart' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'add_dimensions_to_order_item_meta' ), 10, 4 );
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate_dimensions_on_add_to_cart' ), 10, 3 );
	}

	/**
     * Validate custom dimensions before adding to cart.
     *
     * @param bool $passed       Validation status.
     * @param int  $product_id   Product ID.
     * @param int  $quantity     Quantity.
     * @return bool Validation status.
     */
    public function validate_dimensions_on_add_to_cart( $passed, $product_id, $quantity ) {
        if ( ! $passed ) {
            return false; // Another validation failed
        }

        // Check if our dimension fields are present in the POST data.
        // This is a basic check; a more robust solution might check if the product
        // is actually configured for area pricing (e.g., via product meta).
        if ( ! isset( $_POST['wap_width_feet'] ) && ! isset( $_POST['wap_width_inches'] ) &&
             ! isset( $_POST['wap_height_feet'] ) && ! isset( $_POST['wap_height_inches'] ) ) {
            // If none of our fields are submitted, this validation doesn't apply.
            // This could happen if the product is not an area-priced product, or fields are missing.
            // For now, we assume if ANY field is missing, it's not an intended area-price submission
            // unless specific logic for "this product MUST have area pricing" is added.
            // If the fields are expected but missing, it's an issue.
            // For this task, if they are not set, we pass through, assuming JS handled their display.
            return $passed;
        }
        
        $width_feet    = isset( $_POST['wap_width_feet'] ) ? floatval( sanitize_text_field( wp_unslash( $_POST['wap_width_feet'] ) ) ) : 0;
        $width_inches  = isset( $_POST['wap_width_inches'] ) ? floatval( sanitize_text_field( wp_unslash( $_POST['wap_width_inches'] ) ) ) : 0;
        $height_feet   = isset( $_POST['wap_height_feet'] ) ? floatval( sanitize_text_field( wp_unslash( $_POST['wap_height_feet'] ) ) ) : 0;
        $height_inches = isset( $_POST['wap_height_inches'] ) ? floatval( sanitize_text_field( wp_unslash( $_POST['wap_height_inches'] ) ) ) : 0;

        // Validate inches range (0 to 11.99, consistent with JS and cart save)
        if ( $width_inches < 0 || $width_inches >= 12 ) {
            wc_add_notice( __( 'Width inches must be between 0 and 11.99.', 'woocommerce-area-pricing' ), 'error' );
            $passed = false;
        }
        if ( $height_inches < 0 || $height_inches >= 12 ) {
            wc_add_notice( __( 'Height inches must be between 0 and 11.99.', 'woocommerce-area-pricing' ), 'error' );
            $passed = false;
        }
        
        // If inch validation failed, return now.
        if ( ! $passed ) {
            return false;
        }

        $total_width_inches  = ( $width_feet * 12 ) + $width_inches;
        $total_height_inches = ( $height_feet * 12 ) + $height_inches;

        // Check if both total dimensions are zero or negative (effectively zero area)
        // We allow one dimension to be zero if the other is positive.
        if ( $total_width_inches <= 0 && $total_height_inches <= 0 ) {
             // This condition means user submitted 0 for all fields or negative values that sum up to <=0
             wc_add_notice( __( 'Both width and height dimensions cannot be zero or negative. Please enter valid positive dimensions for at least one of them.', 'woocommerce-area-pricing' ), 'error' );
             $passed = false;
        } elseif ($total_width_inches <= 0 || $total_height_inches <= 0) {
            // If only one dimension is zero/negative, it implies the area is zero.
            // This might be acceptable if a product can be priced by length only, for example,
            // but for area pricing, both should generally be positive.
            // The JS already prompts for "positive values for width and height".
            // Let's enforce that both must be positive if any dimension is entered.
            // This check is if ANY dimension is entered. If all are 0, the above check catches it.
            // If for example, width_feet=1, width_inches=0, height_feet=0, height_inches=0, then total_height_inches is 0.
            if ( ( $width_feet > 0 || $width_inches > 0 || $height_feet > 0 || $height_inches > 0 ) && ( $total_width_inches <= 0 || $total_height_inches <= 0 ) ) {
                 wc_add_notice( __( 'Both width and height must be positive values if dimensions are provided.', 'woocommerce-area-pricing' ), 'error' );
                 $passed = false;
            }
        }
        
        return $passed;
    }

	/**
     * Display custom dimensions in the cart item.
     *
     * @param array $item_data Default item data.
     * @param array $cart_item Cart item data.
     * @return array Modified item data.
     */
    public function display_dimensions_in_cart( $item_data, $cart_item ) {
        if ( isset( $cart_item['wap_width_feet'] ) && isset( $cart_item['wap_width_inches'] ) &&
             isset( $cart_item['wap_height_feet'] ) && isset( $cart_item['wap_height_inches'] ) ) {

            $width_feet    = floatval( $cart_item['wap_width_feet'] );
            $width_inches  = floatval( $cart_item['wap_width_inches'] );
            $height_feet   = floatval( $cart_item['wap_height_feet'] );
            $height_inches = floatval( $cart_item['wap_height_inches'] );

            // Round inches for display if they are like X.00
            $width_inches_display = ( $width_inches == intval($width_inches) ) ? intval($width_inches) : rtrim(rtrim(number_format($width_inches, 2), '0'), '.');
            $height_inches_display = ( $height_inches == intval($height_inches) ) ? intval($height_inches) : rtrim(rtrim(number_format($height_inches, 2), '0'), '.');


            $width_display  = sprintf( '%s ft %s in', $width_feet, $width_inches_display );
            $height_display = sprintf( '%s ft %s in', $height_feet, $height_inches_display );

            $item_data[] = array(
                'key'     => __( 'Width', 'woocommerce-area-pricing' ),
                'value'   => $width_display,
                'display' => '', // WC uses this for display, value is for machine use sometimes
            );
            $item_data[] = array(
                'key'     => __( 'Height', 'woocommerce-area-pricing' ),
                'value'   => $height_display,
                'display' => '',
            );
        }
        return $item_data;
    }

    /**
     * Add custom dimensions to order item meta.
     *
     * @param WC_Order_Item_Product $item          Order item object.
     * @param string                $cart_item_key Cart item key.
     * @param array                 $values        Cart item values.
     * @param WC_Order              $order         Order object.
     */
    public function add_dimensions_to_order_item_meta( $item, $cart_item_key, $values, $order ) {
        if ( isset( $values['wap_width_feet'] ) && isset( $values['wap_width_inches'] ) &&
             isset( $values['wap_height_feet'] ) && isset( $values['wap_height_inches'] ) ) {

            $width_feet    = floatval( $values['wap_width_feet'] );
            $width_inches  = floatval( $values['wap_width_inches'] );
            $height_feet   = floatval( $values['wap_height_feet'] );
            $height_inches = floatval( $values['wap_height_inches'] );
            
            // Round inches for display if they are like X.00
            $width_inches_display = ( $width_inches == intval($width_inches) ) ? intval($width_inches) : rtrim(rtrim(number_format($width_inches, 2), '0'), '.');
            $height_inches_display = ( $height_inches == intval($height_inches) ) ? intval($height_inches) : rtrim(rtrim(number_format($height_inches, 2), '0'), '.');

            $width_display  = sprintf( '%s ft %s in', $width_feet, $width_inches_display );
            $height_display = sprintf( '%s ft %s in', $height_feet, $height_inches_display );

            $item->add_meta_data( __( 'Width', 'woocommerce-area-pricing' ), $width_display );
            $item->add_meta_data( __( 'Height', 'woocommerce-area-pricing' ), $height_display );
            
            // Also save raw values if needed for other calculations, hidden by default
            // $item->add_meta_data( '_wap_width_feet', $width_feet, true );
            // $item->add_meta_data( '_wap_width_inches', $width_inches, true );
            // $item->add_meta_data( '_wap_height_feet', $height_feet, true );
            // $item->add_meta_data( '_wap_height_inches', $height_inches, true );
        }
    }

	/**
     * Calculate and set the custom price for cart items based on dimensions.
     *
     * @param WC_Cart $cart_object The WooCommerce cart object.
     */
    public function calculate_custom_cart_price( $cart_object ) {
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
            return;
        }

        foreach ( $cart_object->get_cart() as $cart_item_key => $cart_item ) {
            // Check if our custom dimension data exists
            if ( isset( $cart_item['wap_width_feet'] ) && isset( $cart_item['wap_width_inches'] ) &&
                 isset( $cart_item['wap_height_feet'] ) && isset( $cart_item['wap_height_inches'] ) ) {

                $width_ft    = floatval( $cart_item['wap_width_feet'] );
                $width_in    = floatval( $cart_item['wap_width_inches'] );
                $height_ft   = floatval( $cart_item['wap_height_feet'] );
                $height_in   = floatval( $cart_item['wap_height_inches'] );

                $_product   = $cart_item['data'];
                // It's crucial to get the price in a way that reflects the base price per unit area.
                // If the product itself has a price that's already modified, this could lead to issues.
                // For now, we assume get_price() gives the base price per sq ft.
                // A more robust solution might involve storing the intended "base price per sq ft" in product meta.
                $base_price = floatval( $_product->get_price('edit') ); // 'edit' context often gets the unmodified price

                if ( $base_price <= 0 ) {
                    // If base price is invalid, skip this item or log an error
                    // Potentially remove custom data or set a notice
                    wc_get_logger()->error( sprintf( 'Product ID %d has invalid base price for area calculation.', $_product->get_id() ), array( 'source' => 'woocommerce-area-pricing' ) );
                    continue; 
                }

                $total_width_feet  = $width_ft + ( $width_in / 12 );
                $total_height_feet = $height_ft + ( $height_in / 12 );
                $square_feet       = $total_width_feet * $total_height_feet;

                if ( $square_feet <= 0 ) {
                    // If calculated area is zero or negative, skip price adjustment. 
                    // This should ideally be caught by earlier validation.
                    wc_get_logger()->warning( sprintf( 'Product ID %d in cart key %s has non-positive area calculated: %.2f sq ft.', $_product->get_id(), $cart_item_key, $square_feet ), array( 'source' => 'woocommerce-area-pricing' ) );
                    continue;
                }

                $final_price = $square_feet * $base_price;
                $cart_item['data']->set_price( $final_price );
            }
        }
    }

	/**
	 * Save dimension fields to the cart item data.
	 *
	 * @param array $cart_item_data Current cart item data.
	 * @param int   $product_id     Product ID.
	 * @param int   $variation_id   Variation ID (if any).
	 * @return array Modified cart item data.
	 */
	public function save_dimensions_to_cart_item( $cart_item_data, $product_id, $variation_id ) {
		// Retrieve and sanitize dimension inputs from POST data
		$width_feet    = isset( $_POST['wap_width_feet'] ) ? floatval( sanitize_text_field( wp_unslash( $_POST['wap_width_feet'] ) ) ) : 0;
		$width_inches  = isset( $_POST['wap_width_inches'] ) ? floatval( sanitize_text_field( wp_unslash( $_POST['wap_width_inches'] ) ) ) : 0;
		$height_feet   = isset( $_POST['wap_height_feet'] ) ? floatval( sanitize_text_field( wp_unslash( $_POST['wap_height_feet'] ) ) ) : 0;
		$height_inches = isset( $_POST['wap_height_inches'] ) ? floatval( sanitize_text_field( wp_unslash( $_POST['wap_height_inches'] ) ) ) : 0;

		// Basic validation: Ensure dimensions are non-negative.
        // More complex validation (e.g., max values, inches < 12) should ideally be done client-side
        // and potentially re-validated here if critical.
		$width_feet    = max( 0, $width_feet );
		$width_inches  = max( 0, $width_inches );
        $width_inches  = $width_inches < 12 ? $width_inches : 11.99; // Ensure inches are less than 12

		$height_feet   = max( 0, $height_feet );
		$height_inches = max( 0, $height_inches );
        $height_inches = $height_inches < 12 ? $height_inches : 11.99; // Ensure inches are less than 12

		// Store the dimensions in the cart item data array
		if ( $width_feet > 0 || $width_inches > 0 || $height_feet > 0 || $height_inches > 0 ) {
			$cart_item_data['wap_width_feet']    = $width_feet;
			$cart_item_data['wap_width_inches']  = $width_inches;
			$cart_item_data['wap_height_feet']   = $height_feet;
			$cart_item_data['wap_height_inches'] = $height_inches;

			// Add a unique key to ensure products with different dimensions are treated as separate cart items
			$cart_item_data['wap_unique_key'] = md5( $product_id . '_' . $variation_id . '_' . $width_feet . '_' . $width_inches . '_' . $height_feet . '_' . $height_inches );
		}
		
		return $cart_item_data;
	}
}
?>
