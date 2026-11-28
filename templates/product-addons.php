<?php
/**
 * Add-on fields on the single product page.
 *
 * Override by copying to yourtheme/optionsprout/product-addons.php.
 *
 * @package OptionSprout
 *
 * @var WC_Product $product Product.
 * @var array[]    $addons  Normalised add-on definitions.
 * @var array      $posted  Previously submitted values (after a failed validation).
 */

use OptionSprout\Frontend;

defined( 'ABSPATH' ) || exit;
?>
<div class="optionsprout" data-product-id="<?php echo esc_attr( $product->get_id() ); ?>">
	<?php
	foreach ( $addons as $optionsprout_def ) :
		$optionsprout_field_id = 'optionsprout-addon-' . $optionsprout_def['id'];
		$optionsprout_name     = 'optionsprout[' . $optionsprout_def['id'] . ']';
		$optionsprout_value    = isset( $posted[ $optionsprout_def['id'] ] ) ? $posted[ $optionsprout_def['id'] ] : '';
		$optionsprout_desc_id  = $optionsprout_def['description'] ? $optionsprout_field_id . '-desc' : '';
		?>
		<div class="optionsprout-addon optionsprout-addon--<?php echo esc_attr( $optionsprout_def['type'] ); ?>">
			<?php if ( 'checkbox' === $optionsprout_def['type'] ) : ?>
				<label class="optionsprout-addon__label optionsprout-addon__label--inline" for="<?php echo esc_attr( $optionsprout_field_id ); ?>">
					<input
						type="checkbox"
						id="<?php echo esc_attr( $optionsprout_field_id ); ?>"
						name="<?php echo esc_attr( $optionsprout_name ); ?>"
						value="1"
						<?php checked( '1', $optionsprout_value ); ?>
						<?php echo $optionsprout_def['required'] ? 'required' : ''; ?>
						<?php echo $optionsprout_desc_id ? 'aria-describedby="' . esc_attr( $optionsprout_desc_id ) . '"' : ''; ?>
					/>
					<?php echo esc_html( $optionsprout_def['label'] ); ?>
					<?php echo wp_kses_post( Frontend::price_suffix( $product, $optionsprout_def ) ); ?>
					<?php if ( $optionsprout_def['required'] ) : ?>
						<abbr class="required" title="<?php esc_attr_e( 'required', 'optionsprout' ); ?>">*</abbr>
					<?php endif; ?>
				</label>

			<?php else : ?>
				<label class="optionsprout-addon__label" for="<?php echo esc_attr( $optionsprout_field_id ); ?>">
					<?php echo esc_html( $optionsprout_def['label'] ); ?>
					<?php
					if ( 'text' === $optionsprout_def['type'] ) {
						echo wp_kses_post( Frontend::price_suffix( $product, $optionsprout_def ) );
					}
					?>
					<?php if ( $optionsprout_def['required'] ) : ?>
						<abbr class="required" title="<?php esc_attr_e( 'required', 'optionsprout' ); ?>">*</abbr>
					<?php endif; ?>
				</label>

				<?php if ( 'text' === $optionsprout_def['type'] ) : ?>
					<input
						type="text"
						class="input-text optionsprout-addon__input"
						id="<?php echo esc_attr( $optionsprout_field_id ); ?>"
						name="<?php echo esc_attr( $optionsprout_name ); ?>"
						value="<?php echo esc_attr( $optionsprout_value ); ?>"
						<?php echo $optionsprout_def['max_length'] ? 'maxlength="' . esc_attr( $optionsprout_def['max_length'] ) . '"' : ''; ?>
						<?php echo $optionsprout_def['required'] ? 'required' : ''; ?>
						<?php echo $optionsprout_desc_id ? 'aria-describedby="' . esc_attr( $optionsprout_desc_id ) . '"' : ''; ?>
					/>
					<?php if ( $optionsprout_def['max_length'] ) : ?>
						<small class="optionsprout-addon__counter" aria-live="polite"></small>
					<?php endif; ?>

				<?php elseif ( 'select' === $optionsprout_def['type'] ) : ?>
					<select
						class="optionsprout-addon__select"
						id="<?php echo esc_attr( $optionsprout_field_id ); ?>"
						name="<?php echo esc_attr( $optionsprout_name ); ?>"
						<?php echo $optionsprout_def['required'] ? 'required' : ''; ?>
						<?php echo $optionsprout_desc_id ? 'aria-describedby="' . esc_attr( $optionsprout_desc_id ) . '"' : ''; ?>
					>
						<option value=""><?php esc_html_e( 'Choose an option', 'optionsprout' ); ?></option>
						<?php foreach ( $optionsprout_def['options'] as $optionsprout_index => $optionsprout_option ) : ?>
							<option value="<?php echo esc_attr( $optionsprout_index ); ?>" <?php selected( (string) $optionsprout_index, $optionsprout_value ); ?>>
								<?php
								echo esc_html( $optionsprout_option['label'] );
								if ( $optionsprout_option['price'] > 0 ) {
									// Options cannot contain HTML, so strip the price markup.
									echo esc_html( ' (+' . html_entity_decode( wp_strip_all_tags( Frontend::format_price( $product, $optionsprout_option['price'] ) ), ENT_QUOTES, 'UTF-8' ) . ')' );
								}
								?>
							</option>
						<?php endforeach; ?>
					</select>
				<?php endif; ?>
			<?php endif; ?>

			<?php if ( $optionsprout_desc_id ) : ?>
				<p class="optionsprout-addon__description" id="<?php echo esc_attr( $optionsprout_desc_id ); ?>"><?php echo esc_html( $optionsprout_def['description'] ); ?></p>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>

	<div class="optionsprout__summary" aria-live="polite"></div>
</div>
