# OptionSprout - Product Add-ons for WooCommerce

<img src=".wordpress-org/icon-128x128.png" alt="OptionSprout" width="80" align="right">

![WooCommerce](https://img.shields.io/badge/WooCommerce-8.0%2B-96588A?logo=woocommerce&logoColor=white)
![WordPress](https://img.shields.io/badge/WordPress-6.5%2B-21759B?logo=wordpress&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)
![HPOS](https://img.shields.io/badge/HPOS-compatible-success)
![CI](https://github.com/Kishandhruv/optionsprout/actions/workflows/ci.yml/badge.svg)
![License](https://img.shields.io/badge/license-GPLv2%2B-blue)

Offer gift wrapping, custom engraving and other paid extras on WooCommerce products. Shoppers see the price change as they choose options. Their selections appear in the cart, checkout, order details and emails.

[Get OptionSprout on WordPress.org](https://wordpress.org/plugins/optionsprout/) · [User guide](USER_GUIDE.md) · [Changelog](CHANGELOG.md)

<img src=".wordpress-org/screenshot-5.png" alt="Illustration of a shopper choosing a paid gift box add-on" width="480">

## Features

- **Admin "Add-ons" tab** on every product: add, edit, drag-to-reorder and remove add-ons.
- **Three field types**
  - **Checkbox**: e.g. *Gift wrap (+$5.00)*
  - **Text**: e.g. *Engraving*, priced per item or **per character** (spaces are free), with max length and a live character counter
  - **Dropdown**: options with individual prices, e.g. *Red ribbon (+$1.50)*
- **Required fields** and validation with friendly WooCommerce notices. Input is kept after a validation error.
- **Live price breakdown** (product + options × quantity = total) that updates as the customer types. Works with **variable products** and respects the store's **tax display** settings.
- Choices are shown in the **cart, mini-cart and checkout** (classic and block-based), saved as **order item meta**, and appear on the **admin order screen, My Account and all order emails**.
- **Order again** restores the add-ons at current prices.
- Same product with different add-ons = **separate cart lines**.
- Products with add-ons show **"Select options"** in the shop loop instead of an AJAX add-to-cart that would skip required fields.
- **HPOS (High-Performance Order Storage)** and **Cart & Checkout blocks** compatibility declared.
- **Theme-overridable templates**.

## How it works

```
Product page ──(debounced WC-AJAX)──► Pricing::build_selections() ◄── add-to-cart validation
                                               │                  ◄── cart item data
                                               ▼                  ◄── "order again"
                                   priced selections ──► woocommerce_before_calculate_totals
                                                            └─► order line item meta ─► admin / emails
```

**One source of truth.** The `Pricing` class validates and prices every choice. The product page preview calls it through a WC-AJAX endpoint, and the cart calls the same code. The customer never sees a price that differs from what they're charged, and posted prices are never trusted.

| WooCommerce hook | Used for |
|---|---|
| `woocommerce_product_data_tabs` / `_panels` | Admin "Add-ons" tab |
| `woocommerce_admin_process_product_object` | Save via product CRUD (`update_meta_data`) |
| `woocommerce_before_add_to_cart_button` | Render fields (template) |
| `wc_ajax_kd_addons_price` | Live price endpoint (guest-friendly, cache-friendly) |
| `woocommerce_add_to_cart_validation` | Required / max length / valid option |
| `woocommerce_add_cart_item_data` | Store priced selections on the cart item |
| `woocommerce_before_calculate_totals` | Add the add-on total to the line price (idempotent) |
| `woocommerce_get_item_data` | Show choices in cart & checkout (incl. blocks) |
| `woocommerce_checkout_create_order_line_item` | Save to order item meta (classic + Store API) |
| `woocommerce_order_again_cart_item_data` | Restore add-ons on "Order again" |
| `before_woocommerce_init` | Declare HPOS + blocks compatibility |

### HPOS compatibility
The plugin never touches `wp_posts`/`wp_postmeta` for orders. Order data is written only through `WC_Order_Item::add_meta_data()`, so it works the same with legacy storage and custom order tables.

## Installation

With WooCommerce active, open **Plugins → Add New Plugin**, search for **OptionSprout**, then select **Install Now** and **Activate**. Edit a product and open **Product data → Add-ons** to configure its options.

You can also download OptionSprout from its [WordPress.org listing](https://wordpress.org/plugins/optionsprout/) or browse the released source in the [SVN repository](https://plugins.svn.wordpress.org/optionsprout/).

### Manual installation from GitHub

1. Download `optionsprout.zip` from [Releases](https://github.com/Kishandhruv/optionsprout/releases).
2. **Plugins → Add New → Upload Plugin**, then activate (WooCommerce must be active).
3. Edit a product → **Product data → Add-ons**.

### Local development
```bash
git clone https://github.com/Kishandhruv/optionsprout.git
cd optionsprout
composer install

composer test        # PHPUnit
composer lint        # PHPCS (WordPress Coding Standards)

npx @wordpress/env start   # WordPress + WooCommerce at http://localhost:8888 (Docker)
```

## Tests

The pricing and data-model logic has no WordPress dependency, so it is covered by fast unit tests (30 tests). They run on PHP 7.4, 8.1 and 8.3 in GitHub Actions. Cases include per-character pricing with multibyte text, max length, invalid or tampered dropdown values, required fields, unknown posted keys and comma decimals.

```
$ composer test
OK (30 tests, 53 assertions)
```

## Customising

**Override templates** by copying them to your theme:
```
yourtheme/optionsprout/product-addons.php   # the fields
yourtheme/optionsprout/price-summary.php    # the live price breakdown
```

**Filter add-ons in code**, e.g. add a global gift-wrap option to every product:
```php
add_filter( 'optionsprout_for_product', function ( $addons, $product ) {
	$addons[] = array(
		'id' => 'gift_wrap_global', 'type' => 'checkbox', 'label' => 'Gift wrap',
		'description' => '', 'price' => 4.0, 'price_type' => 'flat',
		'required' => false, 'max_length' => 0, 'options' => array(),
	);
	return $addons;
}, 10, 2 );
```

**Read add-ons from an order** (e.g. for a fulfilment integration):
```php
foreach ( $order->get_items() as $item ) {
	$addons = $item->get_meta( '_optionsprout_addons' ); // [ [ id, label, type, raw, value, price ], ... ]
}
```

## Project structure

```
optionsprout/
├── .wordpress-org/                 # Directory banners, icons and numbered screenshots
├── assets/branding/                # Original 1024 px icon
├── optionsprout.php       # Header, HPOS declaration, bootstrap
├── includes/
│   ├── class-plugin.php            # Loads components when WooCommerce is active
│   ├── class-addons.php            # Data model: normalise / parse definitions (pure PHP)
│   ├── class-pricing.php           # Validation + pricing, single source of truth (pure PHP)
│   ├── class-request.php           # Sanitised request input
│   ├── class-frontend.php          # Fields, assets, WC-AJAX price endpoint, shop loop
│   ├── class-cart.php              # Validation, cart item data, totals, display
│   ├── class-order.php             # Order item meta, order again
│   └── admin/class-product-tab.php # "Add-ons" product data tab
├── templates/                      # Theme-overridable templates
├── assets/{js,css}/                # Admin repeater + live price preview
├── tests/Unit/                     # PHPUnit tests
└── uninstall.php                   # Removes product definitions (keeps order data)
```

## Roadmap
- [ ] Global add-on groups (apply to categories)
- [ ] "Once per order" pricing (cart fee instead of per item)
- [ ] File upload add-on type
- [ ] Integration tests with `wp-env` + WooCommerce

## License

[GPLv2 or later](LICENSE) © Kishan Dhruv, [kishandhruv.netlify.app](https://kishandhruv.netlify.app)
