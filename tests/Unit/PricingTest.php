<?php
/**
 * Tests for Pricing::build_selections() and helpers.
 *
 * @package OptionSprout
 */

namespace OptionSprout\Tests\Unit;

use OptionSprout\Addons;
use OptionSprout\Pricing;
use PHPUnit\Framework\TestCase;

class PricingTest extends TestCase {

	/**
	 * Typical add-on set: gift wrap, engraving (per char), ribbon dropdown.
	 *
	 * @return array[]
	 */
	private function addons( array $overrides = array() ) {
		$raw = array(
			array(
				'id'    => 'gift_wrap',
				'type'  => 'checkbox',
				'label' => 'Gift wrap',
				'price' => 5,
			),
			array(
				'id'         => 'engraving',
				'type'       => 'text',
				'label'      => 'Engraving',
				'price'      => 0.5,
				'price_type' => 'per_char',
				'max_length' => 20,
			),
			array(
				'id'      => 'ribbon',
				'type'    => 'select',
				'label'   => 'Ribbon',
				'options' => "Red | 1.50\nBlue | 2\nNone",
			),
		);

		foreach ( $overrides as $index => $values ) {
			$raw[ $index ] = array_merge( $raw[ $index ], $values );
		}

		return Addons::normalize_list( $raw );
	}

	public function test_nothing_selected_gives_no_selections_and_no_errors() {
		$result = Pricing::build_selections( $this->addons(), array() );

		$this->assertSame( array(), $result['selections'] );
		$this->assertSame( array(), $result['errors'] );
		$this->assertSame( 0.0, Pricing::total( $result['selections'] ) );
	}

	public function test_checkbox_adds_flat_price() {
		$result = Pricing::build_selections( $this->addons(), array( 'gift_wrap' => '1' ) );

		$this->assertCount( 1, $result['selections'] );
		$this->assertSame( 'Yes', $result['selections'][0]['value'] );
		$this->assertSame( 5.0, Pricing::total( $result['selections'] ) );
	}

	public function test_per_character_price_ignores_whitespace() {
		$result = Pricing::build_selections( $this->addons(), array( 'engraving' => 'Happy Birthday' ) );

		// 13 billable characters × 0.50.
		$this->assertSame( 6.5, Pricing::total( $result['selections'] ) );
		$this->assertSame( 'Happy Birthday', $result['selections'][0]['value'] );
	}

	public function test_per_character_counts_multibyte_characters_once() {
		$this->assertSame( 4, Pricing::billable_characters( 'Ä ö ü ß' ) );
	}

	public function test_text_longer_than_max_length_is_rejected() {
		$result = Pricing::build_selections( $this->addons(), array( 'engraving' => str_repeat( 'a', 21 ) ) );

		$this->assertSame( array(), $result['selections'] );
		$this->assertCount( 1, $result['errors'] );
		$this->assertStringContainsString( 'at most 20 characters', $result['errors'][0] );
	}

	public function test_select_uses_option_price_and_label() {
		$result = Pricing::build_selections( $this->addons(), array( 'ribbon' => '1' ) );

		$this->assertSame( 'Blue', $result['selections'][0]['value'] );
		$this->assertSame( 2.0, Pricing::total( $result['selections'] ) );
	}

	public function test_free_select_option_is_a_zero_price_selection() {
		$result = Pricing::build_selections( $this->addons(), array( 'ribbon' => '2' ) );

		$this->assertSame( 'None', $result['selections'][0]['value'] );
		$this->assertSame( 0.0, Pricing::total( $result['selections'] ) );
	}

	/**
	 * @dataProvider invalid_select_values
	 */
	public function test_invalid_select_values_are_rejected( $value ) {
		$result = Pricing::build_selections( $this->addons(), array( 'ribbon' => $value ) );

		$this->assertSame( array(), $result['selections'] );
		$this->assertCount( 1, $result['errors'] );
	}

	public function invalid_select_values() {
		return array(
			'out of range' => array( '9' ),
			'negative'     => array( '-1' ),
			'not a number' => array( 'red' ),
			'decimal'      => array( '1.5' ),
		);
	}

	public function test_required_field_missing_returns_error() {
		$addons = $this->addons( array( 0 => array( 'required' => true ) ) );
		$result = Pricing::build_selections( $addons, array() );

		$this->assertSame( array( '"Gift wrap" is a required field.' ), $result['errors'] );
	}

	public function test_whitespace_only_text_counts_as_empty() {
		$addons = $this->addons( array( 1 => array( 'required' => true ) ) );
		$result = Pricing::build_selections( $addons, array( 'engraving' => '   ' ) );

		$this->assertSame( array(), $result['selections'] );
		$this->assertCount( 1, $result['errors'] );
	}

	public function test_combined_selections_are_summed_in_definition_order() {
		$result = Pricing::build_selections(
			$this->addons(),
			array(
				'ribbon'    => '0',
				'gift_wrap' => '1',
				'engraving' => 'OS',
			)
		);

		$this->assertSame( array( 'gift_wrap', 'engraving', 'ribbon' ), array_column( $result['selections'], 'id' ) );
		$this->assertSame( 7.5, Pricing::total( $result['selections'] ) ); // 5 + 1 + 1.5.
	}

	public function test_unknown_and_non_scalar_posted_values_are_ignored() {
		$result = Pricing::build_selections(
			$this->addons(),
			array(
				'hacker'    => '999',
				'gift_wrap' => array( 'x' ),
			)
		);

		$this->assertSame( array(), $result['selections'] );
		$this->assertSame( array(), $result['errors'] );
	}

	public function test_raw_value_is_kept_for_order_again() {
		$result = Pricing::build_selections( $this->addons(), array( 'ribbon' => '0' ) );

		$this->assertSame( '0', $result['selections'][0]['raw'] );
	}
}
