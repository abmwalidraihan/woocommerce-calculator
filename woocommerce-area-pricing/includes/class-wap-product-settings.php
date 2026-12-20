<?php
/**
 * WAP_Product_Settings Class
 *
 * Adds the per-product "Enable area pricing" option and adjusts
 * shop-loop add-to-cart behavior for area-priced products.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

class WAP_Product_Settings {

	const META_KEY = '_wap_enabled';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'woocommerce_product_options_pricing', array( $this, 'render_field' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save_field' ) );

		// Area-priced products need dimensions, so send shoppers to the product page.
		add_filter( 'woocommerce_product_add_to_cart_url', array( $this, 'loop_add_to_cart_url' ), 10, 2 );
		add_filter( 'woocommerce_product_add_to_cart_text', array( $this, 'loop_add_to_cart_text' ), 10, 2 );
		add_filter( 'woocommerce_product_supports', array( $this, 'disable_ajax_add_to_cart' ), 10, 3 );
	}

	/**
	 * Whether area pricing is enabled for a product.
	 *
	 * @param WC_Product|int|null $product Product object or ID.
	 * @return bool
	 */
	public static function is_enabled( $product ) {
		if ( ! $product instanceof WC_Product ) {
			$product = wc_get_product( $product );
		}

		if ( ! $product || ! $product->is_type( 'simple' ) ) {
			return false;
		}

		return 'yes' === $product->get_meta( self::META_KEY, true );
	}

	/**
	 * Render the checkbox in Product data → General.
	 */
	public function render_field() {
		woocommerce_wp_checkbox(
			array(
				'id'            => self::META_KEY,
				'wrapper_class' => 'show_if_simple',
				'label'         => __( 'Area pricing', 'woocommerce-area-pricing' ),
				'description'   => __( 'Customers enter width and height. The price above is used as the price per square foot.', 'woocommerce-area-pricing' ),
			)
		);
	}

	/**
	 * Save the checkbox.
	 *
	 * @param WC_Product $product Product being saved.
	 */
	public function save_field( $product ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verifies the product save nonce.
		$enabled = isset( $_POST[ self::META_KEY ] ) ? 'yes' : 'no';
		$product->update_meta_data( self::META_KEY, $enabled );
	}

	/**
	 * Point shop-loop buttons at the product page.
	 *
	 * @param string     $url     Add to cart URL.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function loop_add_to_cart_url( $url, $product ) {
		return self::is_enabled( $product ) ? $product->get_permalink() : $url;
	}

	/**
	 * Label shop-loop buttons for area-priced products.
	 *
	 * @param string     $text    Button text.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function loop_add_to_cart_text( $text, $product ) {
		return self::is_enabled( $product ) ? __( 'Enter dimensions', 'woocommerce-area-pricing' ) : $text;
	}

	/**
	 * Turn off AJAX add to cart for area-priced products.
	 *
	 * @param bool       $supports Whether the feature is supported.
	 * @param string     $feature  Feature name.
	 * @param WC_Product $product  Product.
	 * @return bool
	 */
	public function disable_ajax_add_to_cart( $supports, $feature, $product ) {
		if ( 'ajax_add_to_cart' === $feature && self::is_enabled( $product ) ) {
			return false;
		}
		return $supports;
	}
}
