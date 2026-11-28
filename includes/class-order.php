<?php
/**
 * Order integration: saves add-ons as order item meta and supports "Order again".
 *
 * Everything goes through the WC_Order_Item CRUD API, so it works the same
 * with legacy post storage and High-Performance Order Storage (HPOS).
 *
 * @package OptionSprout
 */

namespace OptionSprout;

defined( 'ABSPATH' ) || exit;

/**
 * Order hooks.
 */
class Order {

	/**
	 * Hidden meta key holding the raw selections for programmatic use.
	 */
	const META_KEY = '_optionsprout_addons';

	/**
	 * Register hooks.
	 */
	public function init() {
		// Fired by both the classic checkout and the Store API (block checkout).
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'add_line_item_meta' ), 10, 4 );
		add_filter( 'woocommerce_order_again_cart_item_data', array( $this, 'order_again' ), 10, 3 );
	}

	/**
	 * Save the selections on the order line item.
	 *
	 * Visible meta ("Gift wrap (+$5.00)" => "Yes") is shown automatically on
	 * the admin order screen, the customer's account, and all order emails.
	 *
	 * @param \WC_Order_Item_Product $item          Order item.
	 * @param string                 $cart_item_key Cart item key.
	 * @param array                  $values        Cart item.
	 * @param \WC_Order              $order         Order.
	 */
	public function add_line_item_meta( $item, $cart_item_key, $values, $order ) {
		if ( empty( $values[ Cart::ITEM_KEY ] ) ) {
			return;
		}

		foreach ( $values[ Cart::ITEM_KEY ] as $selection ) {
			$key = $selection['label'];
			if ( $selection['price'] > 0 ) {
				$price = html_entity_decode(
					wp_strip_all_tags( wc_price( $selection['price'], array( 'currency' => $order->get_currency() ) ) ),
					ENT_QUOTES,
					'UTF-8'
				);
				$key  .= ' (+' . $price . ')';
			}
			$item->add_meta_data( $key, $selection['value'] );
		}

		$item->add_meta_data( self::META_KEY, $values[ Cart::ITEM_KEY ], true );
	}

	/**
	 * Restore add-ons when a customer clicks "Order again".
	 *
	 * Prices are recalculated from the product's current add-on settings; choices
	 * that no longer exist are dropped.
	 *
	 * @param array                  $cart_item_data Cart item data.
	 * @param \WC_Order_Item_Product $item           Order item.
	 * @param \WC_Order              $order          Order.
	 * @return array
	 */
	public function order_again( $cart_item_data, $item, $order ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- hook signature.
		$saved = $item->get_meta( self::META_KEY );
		if ( empty( $saved ) || ! is_array( $saved ) ) {
			return $cart_item_data;
		}

		$posted = array();
		foreach ( $saved as $selection ) {
			if ( isset( $selection['id'], $selection['raw'] ) ) {
				$posted[ $selection['id'] ] = $selection['raw'];
			}
		}

		$result = Pricing::build_selections( Addons::for_product( $item->get_product_id() ), $posted );
		if ( ! empty( $result['selections'] ) ) {
			$cart_item_data[ Cart::ITEM_KEY ] = $result['selections'];
		}

		return $cart_item_data;
	}
}
