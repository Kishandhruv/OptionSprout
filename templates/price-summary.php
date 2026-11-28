<?php
/**
 * Live price breakdown shown under the add-on fields.
 *
 * Override by copying to yourtheme/optionsprout/price-summary.php.
 *
 * @package OptionSprout
 *
 * @var float $base        Product price × quantity (display price).
 * @var float $addon_total Add-ons × quantity (display price).
 * @var float $grand_total Total (display price).
 * @var int   $quantity    Quantity.
 */

defined( 'ABSPATH' ) || exit;
?>
<dl class="optionsprout__totals">
	<dt><?php esc_html_e( 'Product', 'optionsprout' ); ?></dt>
	<dd><?php echo wp_kses_post( wc_price( $base ) ); ?></dd>

	<dt><?php esc_html_e( 'Options', 'optionsprout' ); ?></dt>
	<dd>+<?php echo wp_kses_post( wc_price( $addon_total ) ); ?></dd>

	<dt class="optionsprout__grand">
		<?php
		if ( $quantity > 1 ) {
			/* translators: %d: quantity. */
			echo esc_html( sprintf( __( 'Total (× %d)', 'optionsprout' ), $quantity ) );
		} else {
			esc_html_e( 'Total', 'optionsprout' );
		}
		?>
	</dt>
	<dd class="optionsprout__grand"><?php echo wp_kses_post( wc_price( $grand_total ) ); ?></dd>
</dl>
