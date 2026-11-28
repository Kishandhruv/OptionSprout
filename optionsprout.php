<?php
/**
 * Plugin Name:          OptionSprout — Product Add-ons for WooCommerce
 * Plugin URI:           https://github.com/Kishandhruv/optionsprout
 * Description:          Add paid extra options to WooCommerce products (gift wrap, engraving text, checkbox and dropdown add-ons) with live price updates. Saved to cart, orders and emails. HPOS compatible.
 * Version:              1.0.0
 * Requires at least:    6.5
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * WC requires at least: 8.0
 * WC tested up to:      10.0
 * Author:               Kishan Dhruv
 * Author URI:           https://kishandhruv.netlify.app
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          optionsprout
 * Domain Path:          /languages
 *
 * @package OptionSprout
 */

defined( 'ABSPATH' ) || exit;

define( 'OPTIONSPROUT_VERSION', '1.0.0' );
define( 'OPTIONSPROUT_FILE', __FILE__ );
define( 'OPTIONSPROUT_DIR', plugin_dir_path( __FILE__ ) );
define( 'OPTIONSPROUT_URL', plugin_dir_url( __FILE__ ) );

require_once OPTIONSPROUT_DIR . 'includes/class-addons.php';
require_once OPTIONSPROUT_DIR . 'includes/class-pricing.php';
require_once OPTIONSPROUT_DIR . 'includes/class-plugin.php';

/*
 * Declare compatibility with High-Performance Order Storage (custom order
 * tables) and the block-based Cart & Checkout. The plugin never reads or
 * writes order data through post meta, only through the WC CRUD API.
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', OPTIONSPROUT_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', OPTIONSPROUT_FILE, true );
		}
	}
);

add_action( 'plugins_loaded', array( OptionSprout\Plugin::class, 'boot' ) );
