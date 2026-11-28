<?php
/**
 * PHPUnit bootstrap.
 *
 * Addons::normalize() and the Pricing class are pure PHP, so they are tested
 * without loading WordPress. Only the translation function is stubbed.
 *
 * @package OptionSprout
 */

define( 'ABSPATH', __DIR__ . '/' );

if ( ! function_exists( '__' ) ) {
	/**
	 * Translation stub.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	function __( $text ) {
		return $text;
	}
}

require_once dirname( __DIR__ ) . '/vendor/autoload.php';
require_once dirname( __DIR__ ) . '/includes/class-addons.php';
require_once dirname( __DIR__ ) . '/includes/class-pricing.php';
