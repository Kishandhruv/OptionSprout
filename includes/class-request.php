<?php
/**
 * Reads add-on values from the current request.
 *
 * @package OptionSprout
 */

namespace OptionSprout;

defined( 'ABSPATH' ) || exit;

/**
 * Request helper.
 */
class Request {

	const FIELD = 'optionsprout';

	/**
	 * Sanitised map of add-on ID => submitted value.
	 *
	 * WooCommerce's add-to-cart form has no nonce by design (it must work
	 * with full-page caching); values are sanitised here and validated
	 * against the product's definitions in Pricing::build_selections().
	 *
	 * @return array<string, string>
	 */
	public static function posted_addons() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- see docblock.
		if ( empty( $_POST[ self::FIELD ] ) || ! is_array( $_POST[ self::FIELD ] ) ) {
			return array();
		}

		$values = array();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised per value below.
		foreach ( wp_unslash( $_POST[ self::FIELD ] ) as $id => $value ) {
			if ( is_scalar( $value ) ) {
				$values[ sanitize_key( $id ) ] = sanitize_text_field( (string) $value );
			}
		}
		return $values;
	}
}
