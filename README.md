# WooCommerce Area Pricing

Sell products priced by the square foot. Customers enter width and height in feet and inches on the product page, see the price update live, and the cart, checkout and order use the calculated price.

Built for businesses that sell by area: flooring, glass, signage, banners, blinds, wallpaper, countertops and custom-cut materials.

## Features

- **Per-product switch:** turn area pricing on only for the products that need it
- **Width × height inputs** in feet and inches, shown above the Add to Cart button
- **Live price preview:** unit price (per sq ft) and final price update as the customer types
- **Server-side pricing:** the cart recalculates the price from the submitted dimensions, so it can't be changed in the browser
- **Validation** on both the browser and the server: inches must be 0–11.99, and width and height must both be positive
- **Separate cart lines** for the same product in different sizes
- **Width, height and area carried through** to the cart, checkout and order line items, so they appear in admin orders and emails
- **Shop-page friendly:** area-priced products show an "Enter dimensions" button that links to the product page
- **Prices formatted like WooCommerce:** currency position, decimals and separators follow your store settings
- **HPOS compatible**
- **Translation-ready** (`woocommerce-area-pricing` text domain)

## How the price is calculated

```
area (sq ft) = (width_ft + width_in / 12) × (height_ft + height_in / 12)
price        = area × product regular price
```

For each area-priced product, set its regular price in WooCommerce to the **price per square foot**.

**Example:** a product priced at $4.50 and ordered at 6 ft 6 in × 4 ft costs 6.5 × 4 × $4.50 = **$117.00**.

## Requirements

- WordPress 6.5+ (uses the `Requires Plugins` header)
- WooCommerce
- PHP 7.4+

## Installation

1. Download this repository and copy the `woocommerce-area-pricing` folder to `wp-content/plugins/`.
2. Activate **WooCommerce Area Pricing** under **Plugins**.
3. Edit a simple product. Under **Product data → General**, tick **Area pricing** and set the regular price to the per-square-foot rate.

## Structure

```
woocommerce-area-pricing/
├── woocommerce-area-pricing.php        # Bootstrap, WooCommerce check
├── includes/
│   ├── class-wap-product-settings.php  # Per-product toggle, shop-loop button
│   ├── class-wap-display-fields.php    # Dimension inputs on the product page
│   ├── class-wap-assets.php            # Script loading and localized settings
│   └── class-wap-cart-handler.php      # Validation, cart pricing, order meta
└── assets/js/
    └── area-pricing-calculator.js      # Live price preview
```

### Hooks used

| Hook | Purpose |
|---|---|
| `woocommerce_product_options_pricing` | "Area pricing" checkbox in the product editor |
| `woocommerce_before_add_to_cart_button` | Render dimension fields inside the add-to-cart form |
| `woocommerce_add_to_cart_validation` | Validate dimensions |
| `woocommerce_add_cart_item_data` | Store dimensions on the cart item |
| `woocommerce_before_calculate_totals` | Apply the area price |
| `woocommerce_get_item_data` | Show dimensions in cart and checkout |
| `woocommerce_checkout_create_order_line_item` | Save dimensions to the order |

## Current limitations and roadmap

Version 1.1 supports **simple products** and imperial units (feet and inches) only, and has no settings page.

Planned:

- [ ] Minimum and maximum dimensions, and minimum charge
- [ ] Metric units (cm and m)
- [ ] Variable product support
- [ ] Settings page for labels and styling

## License

GPL-2.0-or-later

## Author

**Walid Raihan**: full-stack WordPress and WooCommerce developer. Need a custom calculator or pricing rule? [Get in touch](https://github.com/abmwalidraihan).
