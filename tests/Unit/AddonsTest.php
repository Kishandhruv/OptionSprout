<?php
/**
 * Tests for the Addons data model.
 *
 * @package OptionSprout
 */

namespace OptionSprout\Tests\Unit;

use OptionSprout\Addons;
use PHPUnit\Framework\TestCase;

class AddonsTest extends TestCase {

	public function test_normalize_applies_defaults() {
		$addon = Addons::normalize(
			array(
				'id'    => 'gift_wrap',
				'label' => 'Gift wrap',
			)
		);

		$this->assertSame( 'checkbox', $addon['type'] );
		$this->assertSame( 0.0, $addon['price'] );
		$this->assertSame( 'flat', $addon['price_type'] );
		$this->assertFalse( $addon['required'] );
		$this->assertSame( 0, $addon['max_length'] );
	}

	public function test_normalize_rejects_missing_label_or_id() {
		$this->assertNull( Addons::normalize( array( 'id' => 'x' ) ) );
		$this->assertNull( Addons::normalize( array( 'label' => 'X' ) ) );
	}

	public function test_unknown_type_falls_back_to_checkbox() {
		$addon = Addons::normalize(
			array(
				'id'    => 'a',
				'label' => 'A',
				'type'  => 'file',
			)
		);

		$this->assertSame( 'checkbox', $addon['type'] );
	}

	public function test_per_char_pricing_only_applies_to_text_fields() {
		$addon = Addons::normalize(
			array(
				'id'         => 'a',
				'label'      => 'A',
				'type'       => 'checkbox',
				'price_type' => 'per_char',
				'max_length' => 10,
			)
		);

		$this->assertSame( 'flat', $addon['price_type'] );
		$this->assertSame( 0, $addon['max_length'] );
	}

	public function test_select_without_options_is_dropped() {
		$this->assertNull(
			Addons::normalize(
				array(
					'id'      => 'a',
					'label'   => 'A',
					'type'    => 'select',
					'options' => '',
				)
			)
		);
	}

	public function test_duplicate_ids_are_dropped() {
		$list = Addons::normalize_list(
			array(
				array(
					'id'    => 'a',
					'label' => 'First',
				),
				array(
					'id'    => 'a',
					'label' => 'Second',
				),
			)
		);

		$this->assertCount( 1, $list );
		$this->assertSame( 'First', $list[0]['label'] );
	}

	public function test_parse_options_handles_prices_blank_lines_and_windows_newlines() {
		$options = Addons::parse_options( "Red | 1.50\r\n\r\nBlue|2,25\nNone" );

		$this->assertSame(
			array(
				array(
					'label' => 'Red',
					'price' => 1.5,
				),
				array(
					'label' => 'Blue',
					'price' => 2.25,
				),
				array(
					'label' => 'None',
					'price' => 0.0,
				),
			),
			$options
		);
	}

	public function test_options_round_trip_through_textarea_format() {
		$text = "Red | 1.5\nNone";

		$this->assertSame( $text, Addons::options_to_text( Addons::parse_options( $text ) ) );
	}

	/**
	 * @dataProvider prices
	 */
	public function test_to_price( $input, $expected ) {
		$this->assertSame( $expected, Addons::to_price( $input ) );
	}

	public function prices() {
		return array(
			'integer'       => array( 5, 5.0 ),
			'string'        => array( '2.50', 2.5 ),
			'comma decimal' => array( '2,50', 2.5 ),
			'currency sign' => array( '$3', 3.0 ),
			'negative'      => array( '-4', 4.0 ),
			'empty'         => array( '', 0.0 ),
		);
	}
}
