<?php
/**
 * WAP_Cart_Handler Class
 *
 * Validates dimensions, stores them on cart items, applies the area price
 * and saves the dimensions to orders.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

class WAP_Cart_Handler {

	/**
	 * Dimension field names, as submitted and as stored on cart items.
	 *
	 * @var string[]
	 */
	const FIELDS = array( 'wap_width_feet', 'wap_width_inches', 'wap_height_feet', 'wap_height_inches' );

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate_dimensions_on_add_to_cart' ), 10, 3 );
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'save_dimensions_to_cart_item' ), 10, 3 );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'calculate_custom_cart_price' ), 20, 1 );
		add_filter( 'woocommerce_get_item_data', array( $this, 'display_dimensions_in_cart' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'add_dimensions_to_order_item_meta' ), 10, 4 );
	}

	/**
	 * Read the submitted dimensions from the request.
	 *
	 * @return array<string,float>
	 */
	private function get_posted_dimensions() {
		$dimensions = array();
		foreach ( self::FIELDS as $field ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce add-to-cart has no nonce; values are cast to float.
			$dimensions[ $field ] = isset( $_POST[ $field ] ) ? floatval( wp_unslash( $_POST[ $field ] ) ) : 0.0;
		}
		return $dimensions;
	}

	/**
	 * Whether a cart item carries dimension data.
	 *
	 * @param array $item Cart item or cart item values.
	 * @return bool
	 */
	private function has_dimensions( $item ) {
		foreach ( self::FIELDS as $field ) {
			if ( ! isset( $item[ $field ] ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Area in square feet.
	 *
	 * @param array $d Dimensions keyed by field name.
	 * @return float
	 */
	private function get_square_feet( $d ) {
		$width  = (float) $d['wap_width_feet'] + ( (float) $d['wap_width_inches'] / 12 );
		$height = (float) $d['wap_height_feet'] + ( (float) $d['wap_height_inches'] / 12 );
		return $width * $height;
	}

	/**
	 * Format a feet + inches pair, e.g. "6 ft 6 in".
	 *
	 * @param float $feet   Feet.
	 * @param float $inches Inches.
	 * @return string
	 */
	private function format_length( $feet, $inches ) {
		$trim = static function ( $n ) {
			return rtrim( rtrim( number_format( (float) $n, 2, '.', '' ), '0' ), '.' );
		};
		/* translators: 1: feet, 2: inches */
		return sprintf( __( '%1$s ft %2$s in', 'woocommerce-area-pricing' ), $trim( $feet ), $trim( $inches ) );
	}

	/**
	 * Display rows for width, height and area.
	 *
	 * @param array $d Dimensions keyed by field name.
	 * @return array<string,string> Label => value.
	 */
	private function get_display_rows( $d ) {
		return array(
			__( 'Width', 'woocommerce-area-pricing' )  => $this->format_length( $d['wap_width_feet'], $d['wap_width_inches'] ),
			__( 'Height', 'woocommerce-area-pricing' ) => $this->format_length( $d['wap_height_feet'], $d['wap_height_inches'] ),
			/* translators: %s: area in square feet */
			__( 'Area', 'woocommerce-area-pricing' )   => sprintf( __( '%s sq ft', 'woocommerce-area-pricing' ), wc_format_decimal( $this->get_square_feet( $d ), 2 ) ),
		);
	}

	/**
	 * Validate dimensions before adding to cart.
	 *
	 * @param bool $passed     Validation status.
	 * @param int  $product_id Product ID.
	 * @param int  $quantity   Quantity.
	 * @return bool
	 */
	public function validate_dimensions_on_add_to_cart( $passed, $product_id, $quantity ) {
		if ( ! $passed || ! WAP_Product_Settings::is_enabled( $product_id ) ) {
			return $passed;
		}

		$d = $this->get_posted_dimensions();

		foreach ( $d as $value ) {
			if ( $value < 0 ) {
				wc_add_notice( __( 'Dimensions cannot be negative.', 'woocommerce-area-pricing' ), 'error' );
				return false;
			}
		}

		if ( $d['wap_width_inches'] >= 12 || $d['wap_height_inches'] >= 12 ) {
			wc_add_notice( __( 'Inches must be between 0 and 11.99.', 'woocommerce-area-pricing' ), 'error' );
			return false;
		}

		$width  = $d['wap_width_feet'] * 12 + $d['wap_width_inches'];
		$height = $d['wap_height_feet'] * 12 + $d['wap_height_inches'];

		if ( $width <= 0 || $height <= 0 ) {
			wc_add_notice( __( 'Please enter a width and a height for this product.', 'woocommerce-area-pricing' ), 'error' );
			return false;
		}

		return true;
	}

	/**
	 * Save dimensions to the cart item.
	 *
	 * @param array $cart_item_data Cart item data.
	 * @param int   $product_id     Product ID.
	 * @param int   $variation_id   Variation ID.
	 * @return array
	 */
	public function save_dimensions_to_cart_item( $cart_item_data, $product_id, $variation_id ) {
		if ( ! WAP_Product_Settings::is_enabled( $product_id ) ) {
			return $cart_item_data;
		}

		$d = $this->get_posted_dimensions();
		foreach ( $d as $field => $value ) {
			$cart_item_data[ $field ] = $value;
		}

		// Different sizes of the same product become separate cart lines.
		$cart_item_data['wap_unique_key'] = md5( $product_id . '_' . $variation_id . '_' . implode( '_', $d ) );

		return $cart_item_data;
	}

	/**
	 * Apply the area price to cart items.
	 *
	 * @param WC_Cart $cart Cart object.
	 */
	public function calculate_custom_cart_price( $cart ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}

		foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
			if ( ! $this->has_dimensions( $cart_item ) ) {
				continue;
			}

			// This hook can run several times per request, and set_price() changes
			// the cart item's product object. Read the base price from a fresh copy
			// so the area multiplier is never applied twice.
			$fresh      = wc_get_product( $cart_item['data']->get_id() );
			$base_price = $fresh ? (float) $fresh->get_price( 'edit' ) : 0.0;

			if ( $base_price <= 0 ) {
				wc_get_logger()->error(
					sprintf( 'Product ID %d has an invalid base price for area pricing.', $cart_item['data']->get_id() ),
					array( 'source' => 'woocommerce-area-pricing' )
				);
				continue;
			}

			$square_feet = $this->get_square_feet( $cart_item );
			if ( $square_feet <= 0 ) {
				continue;
			}

			$cart_item['data']->set_price( $square_feet * $base_price );
		}
	}

	/**
	 * Show dimensions in the cart and checkout.
	 *
	 * @param array $item_data Item data rows.
	 * @param array $cart_item Cart item.
	 * @return array
	 */
	public function display_dimensions_in_cart( $item_data, $cart_item ) {
		if ( ! $this->has_dimensions( $cart_item ) ) {
			return $item_data;
		}

		foreach ( $this->get_display_rows( $cart_item ) as $label => $value ) {
			$item_data[] = array(
				'key'   => $label,
				'value' => $value,
			);
		}

		return $item_data;
	}

	/**
	 * Save dimensions to the order line item.
	 *
	 * @param WC_Order_Item_Product $item          Order item.
	 * @param string                $cart_item_key Cart item key.
	 * @param array                 $values        Cart item values.
	 * @param WC_Order              $order         Order.
	 */
	public function add_dimensions_to_order_item_meta( $item, $cart_item_key, $values, $order ) {
		if ( ! $this->has_dimensions( $values ) ) {
			return;
		}

		foreach ( $this->get_display_rows( $values ) as $label => $value ) {
			$item->add_meta_data( $label, $value );
		}

		// Raw values, hidden from customers, for reporting or production use.
		foreach ( self::FIELDS as $field ) {
			$item->add_meta_data( '_' . $field, (float) $values[ $field ], true );
		}
	}
}
