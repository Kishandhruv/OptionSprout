<?php
/**
 * Plugin bootstrap.
 *
 * @package OptionSprout
 */

namespace OptionSprout;

defined( 'ABSPATH' ) || exit;

/**
 * Loads the plugin components once WooCommerce is available.
 */
final class Plugin {

	/**
	 * Boot the plugin (runs on plugins_loaded).
	 */
	public static function boot() {

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( __CLASS__, 'missing_woocommerce_notice' ) );
			return;
		}

		require_once OPTIONSPROUT_DIR . 'includes/class-request.php';
		require_once OPTIONSPROUT_DIR . 'includes/class-frontend.php';
		require_once OPTIONSPROUT_DIR . 'includes/class-cart.php';
		require_once OPTIONSPROUT_DIR . 'includes/class-order.php';

		( new Frontend() )->init();
		( new Cart() )->init();
		( new Order() )->init();

		if ( is_admin() ) {
			require_once OPTIONSPROUT_DIR . 'includes/admin/class-product-tab.php';
			( new Admin\Product_Tab() )->init();
		}
	}

	/**
	 * Shown when WooCommerce is not active.
	 */
	public static function missing_woocommerce_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html__( 'OptionSprout requires WooCommerce to be installed and active.', 'optionsprout' )
		);
	}
}
