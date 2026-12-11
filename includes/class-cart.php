<?php
/**
 * Cart integration: validation, cart item data, price adjustment and display.
 *
 * @package OptionSprout
 */

namespace OptionSprout;

defined( 'ABSPATH' ) || exit;

/**
 * Cart hooks.
 */
class Cart {

	const ITEM_KEY = 'optionsprout';

	/**
	 * Original product prices per cart item key, so that the add-on price is
	 * never applied twice when totals are calculated more than once per request.
	 *
	 * @var array<string, float>
	 */
	private $base_prices = array();

	/**
	 * Register hooks.
	 */
	public function init() {
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate' ), 10, 2 );
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'add_cart_item_data' ), 10, 2 );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'apply_prices' ), 20 );
		add_filter( 'woocommerce_get_item_data', array( $this, 'display_item_data' ), 10, 2 );
	}

	/**
	 * Validate the submitted add-ons before the product is added to the cart.
	 *
	 * @param bool $passed     Validation result so far.
	 * @param int  $product_id Product ID (parent ID for variations).
	 * @return bool
	 */
	public function validate( $passed, $product_id ) {
		// "Order again" restores add-ons itself (see Order::order_again()).
		if ( $this->is_order_again() ) {
			return $passed;
		}

		$addons = Addons::for_product( $product_id );
		if ( empty( $addons ) ) {
			return $passed;
		}

		$result = Pricing::build_selections( $addons, Request::posted_addons() );
		foreach ( $result['errors'] as $error ) {
			wc_add_notice( esc_html( $error ), 'error' );
		}

		return $passed && empty( $result['errors'] );
	}

	/**
	 * Store the priced selections on the cart item.
	 *
	 * Because the data differs, the same product with different add-ons
	 * becomes a separate cart line automatically.
	 *
	 * @param array $cart_item_data Cart item data.
	 * @param int   $product_id     Product ID.
	 * @return array
	 */
	public function add_cart_item_data( $cart_item_data, $product_id ) {
		if ( $this->is_order_again() ) {
			return $cart_item_data;
		}

		$addons = Addons::for_product( $product_id );
		if ( empty( $addons ) ) {
			return $cart_item_data;
		}

		$result = Pricing::build_selections( $addons, Request::posted_addons() );
		if ( ! empty( $result['selections'] ) ) {
			$cart_item_data[ self::ITEM_KEY ] = $result['selections'];
		}

		return $cart_item_data;
	}

	/**
	 * Add the add-on total to each cart line's unit price.
	 *
	 * @param \WC_Cart $cart Cart.
	 */
	public function apply_prices( $cart ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}

		foreach ( $cart->get_cart() as $key => $item ) {
			if ( empty( $item[ self::ITEM_KEY ] ) || ! $item['data'] instanceof \WC_Product ) {
				continue;
			}

			if ( ! isset( $this->base_prices[ $key ] ) ) {
				$this->base_prices[ $key ] = (float) $item['data']->get_price( 'edit' );
			}

			$item['data']->set_price( $this->base_prices[ $key ] + Pricing::total( $item[ self::ITEM_KEY ] ) );
		}
	}

	/**
	 * Show the chosen add-ons under the product name in cart, mini-cart and
	 * checkout (classic and block-based).
	 *
	 * @param array $item_data Existing data.
	 * @param array $cart_item Cart item.
	 * @return array
	 */
	public function display_item_data( $item_data, $cart_item ) {
		if ( empty( $cart_item[ self::ITEM_KEY ] ) ) {
			return $item_data;
		}

		foreach ( $cart_item[ self::ITEM_KEY ] as $selection ) {
			$display = esc_html( $selection['value'] );
			if ( $selection['price'] > 0 ) {
				$display .= ' (+' . Frontend::format_price( $cart_item['data'], $selection['price'] ) . ')';
			}

			$item_data[] = array(
				'key'     => $selection['label'],
				'value'   => $selection['value'],
				'display' => $display,
			);
		}

		return $item_data;
	}

	/**
	 * Whether the current request is WooCommerce's "Order again" action.
	 *
	 * @return bool
	 */
	private function is_order_again() {
		return isset( $_GET['order_again'], $_GET['_wpnonce'] )
			&& is_string( $_GET['order_again'] ) && is_string( $_GET['_wpnonce'] )
			&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'woocommerce-order_again' )
			&& current_user_can( 'order_again', absint( $_GET['order_again'] ) ) // phpcs:ignore WordPress.WP.Capabilities.Unknown -- WooCommerce maps this order capability.
			&& did_action( 'woocommerce_load_cart_from_session' ) && ! did_action( 'woocommerce_cart_loaded_from_session' );
	}
}
