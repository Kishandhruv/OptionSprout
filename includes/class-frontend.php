<?php
/**
 * Product page: renders the add-on fields and the live price preview.
 *
 * @package OptionSprout
 */

namespace OptionSprout;

defined( 'ABSPATH' ) || exit;

/**
 * Storefront integration.
 */
class Frontend {

	const AJAX_ACTION = 'optionsprout_price';

	/**
	 * Register hooks.
	 */
	public function init() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'render_fields' ) );

		// WC-AJAX endpoints work for guests and logged-in users and bypass admin-ajax.php.
		add_action( 'wc_ajax_' . self::AJAX_ACTION, array( $this, 'ajax_price' ) );

		// Products with add-ons must be configured on the product page, not added from the shop loop.
		add_filter( 'woocommerce_product_add_to_cart_url', array( $this, 'loop_add_to_cart_url' ), 10, 2 );
		add_filter( 'woocommerce_product_add_to_cart_text', array( $this, 'loop_add_to_cart_text' ), 10, 2 );
		add_filter( 'woocommerce_product_supports', array( $this, 'disable_ajax_add_to_cart' ), 10, 3 );
	}

	/**
	 * Register (not enqueue) assets. They are enqueued only when fields render.
	 */
	public function register_assets() {
		wp_register_style( 'optionsprout', OPTIONSPROUT_URL . 'assets/css/frontend.css', array(), OPTIONSPROUT_VERSION );
		wp_register_script(
			'optionsprout',
			OPTIONSPROUT_URL . 'assets/js/frontend.js',
			array( 'jquery' ),
			OPTIONSPROUT_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_localize_script(
			'optionsprout',
			'optionsproutData',
			array(
				'ajaxUrl'   => \WC_AJAX::get_endpoint( self::AJAX_ACTION ),
				/* translators: %d: number of characters left. */
				'charsLeft' => __( '%d characters left', 'optionsprout' ),
			)
		);
	}

	/**
	 * Output the add-on fields inside the add-to-cart form.
	 */
	public function render_fields() {
		global $product;

		if ( ! $product instanceof \WC_Product ) {
			return;
		}

		$addons = Addons::for_product( $product );
		if ( empty( $addons ) ) {
			return;
		}

		wp_enqueue_style( 'optionsprout' );
		wp_enqueue_script( 'optionsprout' );

		// Re-fill the fields after a failed validation so customers do not lose their input.
		$posted = Request::posted_addons();

		wc_get_template(
			'product-addons.php',
			array(
				'product' => $product,
				'addons'  => $addons,
				'posted'  => $posted,
			),
			'optionsprout/', // Theme override path: yourtheme/optionsprout/product-addons.php.
			OPTIONSPROUT_DIR . 'templates/'
		);
	}

	/**
	 * Price of an add-on formatted for display (respects the store's tax display setting).
	 *
	 * @param \WC_Product $product Product.
	 * @param float       $price   Raw add-on price.
	 * @return string HTML.
	 */
	public static function format_price( $product, $price ) {
		return wc_price( wc_get_price_to_display( $product, array( 'price' => $price ) ) );
	}

	/**
	 * Suffix like " (+$5.00)" or " (+$0.50 per character)" for a field label.
	 *
	 * @param \WC_Product $product Product.
	 * @param array       $addon   Definition.
	 * @param float|null  $price   Override price (for dropdown options).
	 * @return string HTML.
	 */
	public static function price_suffix( $product, array $addon, $price = null ) {
		$price = null === $price ? $addon['price'] : $price;
		if ( $price <= 0 ) {
			return '';
		}
		$formatted = self::format_price( $product, $price );
		if ( 'per_char' === $addon['price_type'] ) {
			/* translators: %s: price per character. */
			$formatted = sprintf( __( '%s per character', 'optionsprout' ), $formatted );
		}
		return ' <span class="optionsprout-addon__price">(+' . $formatted . ')</span>';
	}

	/**
	 * WC-AJAX: return the price breakdown for the current choices.
	 *
	 * Read-only and cache-friendly, so no nonce is required. The calculation
	 * uses exactly the same code as the cart (Pricing::build_selections).
	 */
	public function ajax_price() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- read-only endpoint, see docblock.
		$product_id   = isset( $_POST['product_id'] ) && is_string( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$variation_id = isset( $_POST['variation_id'] ) && is_string( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0;
		$amount       = isset( $_POST['quantity'] ) && is_string( $_POST['quantity'] ) ? sanitize_text_field( wp_unslash( $_POST['quantity'] ) ) : '';
		// phpcs:enable
		$quantity = is_numeric( $amount ) && is_finite( (float) $amount ) && $amount >= 1 && $amount <= PHP_INT_MAX
			? max( 1, wc_stock_amount( $amount ) )
			: 1;

		$parent = wc_get_product( $product_id );
		if ( ! $parent || $parent->is_type( 'variation' ) || 'publish' !== $parent->get_status() || post_password_required( $product_id ) ) {
			wp_send_json_error( null, 404 );
		}

		// Variable products need a chosen variation to know the base price.
		$product = $parent;
		if ( $parent->is_type( 'variable' ) ) {
			$variation = $variation_id ? wc_get_product( $variation_id ) : null;
			if ( ! $variation || ! $variation->is_type( 'variation' ) || 'publish' !== $variation->get_status() || $variation->get_parent_id() !== $parent->get_id() ) {
				wp_send_json_success( array( 'html' => '' ) );
			}
			$product = $variation;
		}

		$result      = Pricing::build_selections( Addons::for_product( $parent ), Request::posted_addons() );
		$addon_total = Pricing::total( $result['selections'] );

		if ( $addon_total <= 0 ) {
			wp_send_json_success( array( 'html' => '' ) );
		}

		$base = (float) $product->get_price();

		ob_start();
		wc_get_template(
			'price-summary.php',
			array(
				'base'        => wc_get_price_to_display( $product, array( 'price' => $base * $quantity ) ),
				'addon_total' => wc_get_price_to_display( $product, array( 'price' => $addon_total * $quantity ) ),
				'grand_total' => wc_get_price_to_display( $product, array( 'price' => ( $base + $addon_total ) * $quantity ) ),
				'quantity'    => $quantity,
			),
			'optionsprout/',
			OPTIONSPROUT_DIR . 'templates/'
		);

		wp_send_json_success( array( 'html' => ob_get_clean() ) );
	}

	/**
	 * Shop loop button links to the product page for products with add-ons.
	 *
	 * @param string      $url     URL.
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	public function loop_add_to_cart_url( $url, $product ) {
		return $this->has_addons_in_loop( $product ) ? $product->get_permalink() : $url;
	}

	/**
	 * Shop loop button text for products with add-ons.
	 *
	 * @param string      $text    Text.
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	public function loop_add_to_cart_text( $text, $product ) {
		return $this->has_addons_in_loop( $product ) ? __( 'Select options', 'woocommerce' ) : $text; // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- reuse WooCommerce's own translated string.
	}

	/**
	 * Disable AJAX add to cart in the loop for products with add-ons.
	 *
	 * @param bool        $supports Whether the feature is supported.
	 * @param string      $feature  Feature name.
	 * @param \WC_Product $product  Product.
	 * @return bool
	 */
	public function disable_ajax_add_to_cart( $supports, $feature, $product ) {
		if ( 'ajax_add_to_cart' === $feature && $this->has_addons_in_loop( $product ) ) {
			return false;
		}
		return $supports;
	}

	/**
	 * Only simple products need the loop override (variable products already link to the product page).
	 *
	 * @param \WC_Product $product Product.
	 * @return bool
	 */
	private function has_addons_in_loop( $product ) {
		return $product instanceof \WC_Product
			&& $product->is_type( 'simple' )
			&& ! is_product()
			&& ! empty( Addons::for_product( $product ) );
	}
}
