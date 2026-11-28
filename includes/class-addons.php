<?php
/**
 * Add-on data model: reading, normalising and parsing add-on definitions.
 *
 * Add-ons are stored per product in the `_optionsprout_addons` product meta as an
 * array of definitions:
 *
 *     array(
 *         'id'          => 'gift_wrap',
 *         'type'        => 'checkbox' | 'text' | 'select',
 *         'label'       => 'Gift wrap',
 *         'description' => '',
 *         'price'       => 5.0,
 *         'price_type'  => 'flat' | 'per_char',   // per_char only for text.
 *         'required'    => false,
 *         'max_length'  => 0,                       // text only, 0 = unlimited.
 *         'options'     => array(                   // select only.
 *             array( 'label' => 'Red ribbon', 'price' => 1.5 ),
 *         ),
 *     )
 *
 * @package OptionSprout
 */

namespace OptionSprout;

defined( 'ABSPATH' ) || exit;

/**
 * Add-on definitions.
 */
class Addons {

	const META_KEY = '_optionsprout_addons';

	const TYPES = array( 'checkbox', 'text', 'select' );

	/**
	 * Get the normalised add-ons configured for a product.
	 *
	 * @param int|\WC_Product $product Product or product ID (parent ID for variations).
	 * @return array[]
	 */
	public static function for_product( $product ) {
		$product = is_numeric( $product ) ? wc_get_product( $product ) : $product;
		if ( ! $product instanceof \WC_Product ) {
			return array();
		}

		// Variations inherit the add-ons of their parent product.
		if ( $product->is_type( 'variation' ) ) {
			$product = wc_get_product( $product->get_parent_id() );
			if ( ! $product ) {
				return array();
			}
		}

		$raw    = $product->get_meta( self::META_KEY );
		$addons = self::normalize_list( is_array( $raw ) ? $raw : array() );

		/**
		 * Filter the add-ons of a product.
		 *
		 * @param array[]     $addons  Normalised add-on definitions.
		 * @param \WC_Product $product Product.
		 */
		return apply_filters( 'optionsprout_for_product', $addons, $product );
	}

	/**
	 * Normalise a list of definitions, dropping invalid ones.
	 *
	 * @param array $definitions Raw definitions.
	 * @return array[]
	 */
	public static function normalize_list( array $definitions ) {
		$addons = array();
		$ids    = array();

		foreach ( $definitions as $raw ) {
			if ( ! is_array( $raw ) ) {
				continue;
			}
			$addon = self::normalize( $raw );
			if ( null === $addon || isset( $ids[ $addon['id'] ] ) ) {
				continue;
			}
			$ids[ $addon['id'] ] = true;
			$addons[]            = $addon;
		}

		return $addons;
	}

	/**
	 * Normalise a single definition: apply defaults and coerce types.
	 *
	 * Pure function (no WordPress calls) so it can be unit tested.
	 *
	 * @param array $raw Raw definition.
	 * @return array|null Null when the definition is unusable.
	 */
	public static function normalize( array $raw ) {
		$label = isset( $raw['label'] ) ? trim( (string) $raw['label'] ) : '';
		$id    = isset( $raw['id'] ) ? strtolower( preg_replace( '/[^a-zA-Z0-9_\-]/', '', (string) $raw['id'] ) ) : '';
		$type  = isset( $raw['type'] ) && in_array( $raw['type'], self::TYPES, true ) ? $raw['type'] : 'checkbox';

		if ( '' === $label || '' === $id ) {
			return null;
		}

		$addon = array(
			'id'          => $id,
			'type'        => $type,
			'label'       => $label,
			'description' => isset( $raw['description'] ) ? trim( (string) $raw['description'] ) : '',
			'price'       => self::to_price( isset( $raw['price'] ) ? $raw['price'] : 0 ),
			'price_type'  => ( 'text' === $type && isset( $raw['price_type'] ) && 'per_char' === $raw['price_type'] ) ? 'per_char' : 'flat',
			'required'    => ! empty( $raw['required'] ),
			'max_length'  => 'text' === $type && isset( $raw['max_length'] ) ? max( 0, (int) $raw['max_length'] ) : 0,
			'options'     => array(),
		);

		if ( 'select' === $type ) {
			$options = isset( $raw['options'] ) ? $raw['options'] : array();
			if ( is_string( $options ) ) {
				$options = self::parse_options( $options );
			}
			foreach ( (array) $options as $option ) {
				if ( isset( $option['label'] ) && '' !== trim( (string) $option['label'] ) ) {
					$addon['options'][] = array(
						'label' => trim( (string) $option['label'] ),
						'price' => self::to_price( isset( $option['price'] ) ? $option['price'] : 0 ),
					);
				}
			}
			// A dropdown without options is meaningless.
			if ( empty( $addon['options'] ) ) {
				return null;
			}
			$addon['price'] = 0.0;
		}

		return $addon;
	}

	/**
	 * Parse dropdown options from the admin textarea format, one per line:
	 *
	 *     Red ribbon | 1.50
	 *     Blue ribbon
	 *
	 * @param string $text Raw textarea value.
	 * @return array[] List of [ 'label' => string, 'price' => float ].
	 */
	public static function parse_options( $text ) {
		$options = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
			$parts = array_map( 'trim', explode( '|', $line, 2 ) );
			if ( '' === $parts[0] ) {
				continue;
			}
			$options[] = array(
				'label' => $parts[0],
				'price' => self::to_price( isset( $parts[1] ) ? $parts[1] : 0 ),
			);
		}
		return $options;
	}

	/**
	 * Convert options back to the textarea format.
	 *
	 * @param array[] $options Options.
	 * @return string
	 */
	public static function options_to_text( array $options ) {
		$lines = array();
		foreach ( $options as $option ) {
			$lines[] = $option['price'] > 0 ? $option['label'] . ' | ' . $option['price'] : $option['label'];
		}
		return implode( "\n", $lines );
	}

	/**
	 * Convert user input to a non-negative price. Accepts "1,50" and "1.50".
	 *
	 * @param mixed $value Raw value.
	 * @return float
	 */
	public static function to_price( $value ) {
		$value = str_replace( ',', '.', preg_replace( '/[^0-9.,]/', '', (string) $value ) );
		return max( 0.0, round( (float) $value, 4 ) );
	}
}
