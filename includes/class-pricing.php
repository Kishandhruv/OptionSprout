<?php
/**
 * Validation and price calculation for customer add-on choices.
 *
 * This class is the single source of truth for add-on prices: the product
 * page price preview, cart validation, cart totals and "order again" all go
 * through build_selections(). It has no WordPress/WooCommerce dependencies
 * (apart from __() for messages) so it is fully unit tested.
 *
 * @package OptionSprout
 */

namespace OptionSprout;

defined( 'ABSPATH' ) || exit;

/**
 * Add-on pricing.
 */
class Pricing {

	/**
	 * Turn posted values into validated, priced selections.
	 *
	 * @param array[] $addons Normalised add-on definitions.
	 * @param array   $posted Map of add-on ID => sanitised raw value.
	 * @return array{selections: array[], errors: string[]}
	 *     Each selection: id, label, type, raw, value (display), price (per unit).
	 */
	public static function build_selections( array $addons, array $posted ) {
		$selections = array();
		$errors     = array();

		foreach ( $addons as $addon ) {
			$raw = isset( $posted[ $addon['id'] ] ) && is_scalar( $posted[ $addon['id'] ] )
				? trim( (string) $posted[ $addon['id'] ] )
				: '';

			if ( '' === $raw ) {
				if ( $addon['required'] ) {
					/* translators: %s: add-on label. */
					$errors[] = sprintf( __( '"%s" is a required field.', 'optionsprout' ), $addon['label'] );
				}
				continue;
			}

			switch ( $addon['type'] ) {
				case 'checkbox':
					$selections[] = self::selection( $addon, '1', __( 'Yes', 'optionsprout' ), $addon['price'] );
					break;

				case 'text':
					if ( $addon['max_length'] > 0 && self::length( $raw ) > $addon['max_length'] ) {
						$errors[] = sprintf(
							/* translators: 1: add-on label, 2: maximum number of characters. */
							__( '"%1$s" can be at most %2$d characters.', 'optionsprout' ),
							$addon['label'],
							$addon['max_length']
						);
						break;
					}
					$price        = 'per_char' === $addon['price_type']
						? $addon['price'] * self::billable_characters( $raw )
						: $addon['price'];
					$selections[] = self::selection( $addon, $raw, $raw, $price );
					break;

				case 'select':
					if ( ! ctype_digit( $raw ) || ! isset( $addon['options'][ (int) $raw ] ) ) {
						/* translators: %s: add-on label. */
						$errors[] = sprintf( __( 'Please choose a valid option for "%s".', 'optionsprout' ), $addon['label'] );
						break;
					}
					$option       = $addon['options'][ (int) $raw ];
					$selections[] = self::selection( $addon, $raw, $option['label'], $option['price'] );
					break;
			}
		}

		return array(
			'selections' => $selections,
			'errors'     => $errors,
		);
	}

	/**
	 * Sum of the per-unit prices of the given selections.
	 *
	 * @param array[] $selections Selections from build_selections().
	 * @return float
	 */
	public static function total( array $selections ) {
		$total = 0.0;
		foreach ( $selections as $selection ) {
			$total += isset( $selection['price'] ) ? (float) $selection['price'] : 0.0;
		}
		return round( $total, 4 );
	}

	/**
	 * Characters that are charged for "per character" pricing.
	 * Whitespace is free, so "Happy Birthday" costs 13 characters.
	 *
	 * @param string $text Text.
	 * @return int
	 */
	public static function billable_characters( $text ) {
		return self::length( preg_replace( '/\s+/u', '', $text ) );
	}

	/**
	 * Multibyte-safe string length.
	 *
	 * @param string $text Text.
	 * @return int
	 */
	private static function length( $text ) {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) : strlen( $text );
	}

	/**
	 * Build one selection row.
	 *
	 * @param array  $addon Definition.
	 * @param string $raw   Raw submitted value (used for "order again").
	 * @param string $value Human readable value.
	 * @param float  $price Price per unit.
	 * @return array
	 */
	private static function selection( array $addon, $raw, $value, $price ) {
		return array(
			'id'    => $addon['id'],
			'label' => $addon['label'],
			'type'  => $addon['type'],
			'raw'   => $raw,
			'value' => $value,
			'price' => round( (float) $price, 4 ),
		);
	}
}
