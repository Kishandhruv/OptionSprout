<?php
/**
 * "Add-ons" tab in the WooCommerce product data meta box.
 *
 * @package OptionSprout
 */

namespace OptionSprout\Admin;

use OptionSprout\Addons;

defined( 'ABSPATH' ) || exit;

/**
 * Admin product tab.
 */
class Product_Tab {

	/**
	 * Register hooks.
	 */
	public function init() {
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'render_panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Add the tab.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public function add_tab( $tabs ) {
		$tabs['optionsprout'] = array(
			'label'    => __( 'Add-ons', 'optionsprout' ),
			'target'   => 'optionsprout_product_data',
			'class'    => array( 'hide_if_grouped', 'hide_if_external' ),
			'priority' => 65,
		);
		return $tabs;
	}

	/**
	 * Load admin JS/CSS on the product edit screen only.
	 *
	 * @param string $hook Current admin page.
	 */
	public function enqueue_assets( $hook ) {
		$screen = get_current_screen();
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! $screen || 'product' !== $screen->post_type ) {
			return;
		}

		wp_enqueue_style( 'optionsprout-admin', OPTIONSPROUT_URL . 'assets/css/admin.css', array(), OPTIONSPROUT_VERSION );
		wp_enqueue_script( 'optionsprout-admin', OPTIONSPROUT_URL . 'assets/js/admin.js', array( 'jquery', 'jquery-ui-sortable' ), OPTIONSPROUT_VERSION, true );
		wp_localize_script(
			'optionsprout-admin',
			'optionsproutAdmin',
			array(
				'confirmRemove' => __( 'Remove this add-on?', 'optionsprout' ),
				'untitled'      => __( 'Untitled add-on', 'optionsprout' ),
			)
		);
	}

	/**
	 * Output the panel.
	 */
	public function render_panel() {
		global $product_object;

		if ( ! $product_object instanceof \WC_Product ) {
			return;
		}
		$addons = Addons::normalize_list( (array) $product_object->get_meta( Addons::META_KEY ) );
		?>
		<div id="optionsprout_product_data" class="panel woocommerce_options_panel hidden">
			<?php wp_nonce_field( 'optionsprout_save_' . $product_object->get_id(), 'optionsprout_nonce', false ); ?>
			<div class="optionsprout-admin">
				<p class="optionsprout-admin__intro">
					<?php esc_html_e( 'Extra options customers can choose on the product page. Prices are added to the product price per item.', 'optionsprout' ); ?>
				</p>

				<div class="optionsprout-admin__list">
					<?php
					foreach ( $addons as $index => $addon ) {
						$this->render_row( (string) $index, $addon );
					}
					?>
				</div>

				<p class="optionsprout-admin__empty" <?php echo $addons ? 'hidden' : ''; ?>>
					<?php esc_html_e( 'No add-ons yet.', 'optionsprout' ); ?>
				</p>

				<p class="toolbar">
					<button type="button" class="button button-primary optionsprout-admin__add">
						<?php esc_html_e( 'Add add-on', 'optionsprout' ); ?>
					</button>
				</p>

				<script type="text/html" id="tmpl-optionsprout-addon-row">
					<?php $this->render_row( '{{INDEX}}', array() ); ?>
				</script>
			</div>
		</div>
		<?php
	}

	/**
	 * Output one add-on row.
	 *
	 * @param string $index Field index.
	 * @param array  $addon Normalised definition (empty for the JS template).
	 */
	private function render_row( $index, array $addon ) {
		$addon = wp_parse_args(
			$addon,
			array(
				'id'          => '',
				'type'        => 'checkbox',
				'label'       => '',
				'description' => '',
				'price'       => '',
				'price_type'  => 'flat',
				'required'    => false,
				'max_length'  => 0,
				'options'     => array(),
			)
		);
		$name  = 'optionsprout[' . $index . ']';
		$types = array(
			'checkbox' => __( 'Checkbox (e.g. Gift wrap)', 'optionsprout' ),
			'text'     => __( 'Text field (e.g. Engraving)', 'optionsprout' ),
			'select'   => __( 'Dropdown', 'optionsprout' ),
		);
		?>
		<div class="optionsprout-addon-row" data-type="<?php echo esc_attr( $addon['type'] ); ?>">
			<div class="optionsprout-addon-row__header">
				<span class="optionsprout-addon-row__handle dashicons dashicons-menu" title="<?php esc_attr_e( 'Drag to reorder', 'optionsprout' ); ?>"></span>
				<strong class="optionsprout-addon-row__title"><?php echo esc_html( $addon['label'] ? $addon['label'] : __( 'Untitled add-on', 'optionsprout' ) ); ?></strong>
				<button type="button" class="button-link button-link-delete optionsprout-addon-row__remove"><?php esc_html_e( 'Remove', 'optionsprout' ); ?></button>
			</div>

			<input type="hidden" name="<?php echo esc_attr( $name ); ?>[id]" value="<?php echo esc_attr( $addon['id'] ); ?>" />

			<div class="optionsprout-addon-row__grid">
				<p class="form-field">
					<label><?php esc_html_e( 'Label', 'optionsprout' ); ?></label>
					<input type="text" class="optionsprout-addon-row__label" name="<?php echo esc_attr( $name ); ?>[label]" value="<?php echo esc_attr( $addon['label'] ); ?>" placeholder="<?php esc_attr_e( 'Gift wrap', 'optionsprout' ); ?>" />
				</p>

				<p class="form-field">
					<label><?php esc_html_e( 'Type', 'optionsprout' ); ?></label>
					<select class="optionsprout-addon-row__type" name="<?php echo esc_attr( $name ); ?>[type]">
						<?php foreach ( $types as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $addon['type'], $value ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>

				<p class="form-field hide-if-select">
					<?php /* translators: %s: currency symbol. */ ?>
					<label><?php echo esc_html( sprintf( __( 'Price (%s)', 'optionsprout' ), get_woocommerce_currency_symbol() ) ); ?></label>
					<input type="text" class="wc_input_price" name="<?php echo esc_attr( $name ); ?>[price]" value="<?php echo esc_attr( '' === $addon['price'] ? '' : wc_format_localized_price( $addon['price'] ) ); ?>" placeholder="0" />
				</p>

				<p class="form-field show-if-text">
					<label><?php esc_html_e( 'Price is charged', 'optionsprout' ); ?></label>
					<select name="<?php echo esc_attr( $name ); ?>[price_type]">
						<option value="flat" <?php selected( $addon['price_type'], 'flat' ); ?>><?php esc_html_e( 'Once per item', 'optionsprout' ); ?></option>
						<option value="per_char" <?php selected( $addon['price_type'], 'per_char' ); ?>><?php esc_html_e( 'Per character (spaces free)', 'optionsprout' ); ?></option>
					</select>
				</p>

				<p class="form-field show-if-text">
					<label><?php esc_html_e( 'Max length', 'optionsprout' ); ?></label>
					<input type="number" min="0" step="1" name="<?php echo esc_attr( $name ); ?>[max_length]" value="<?php echo esc_attr( $addon['max_length'] ? $addon['max_length'] : '' ); ?>" placeholder="<?php esc_attr_e( 'Unlimited', 'optionsprout' ); ?>" />
				</p>

				<p class="form-field show-if-select optionsprout-addon-row__wide">
					<label><?php esc_html_e( 'Options', 'optionsprout' ); ?></label>
					<textarea rows="4" name="<?php echo esc_attr( $name ); ?>[options]" placeholder="<?php echo esc_attr( "Red ribbon | 1.50\nBlue ribbon | 1.50\nNo ribbon" ); ?>"><?php echo esc_textarea( Addons::options_to_text( $addon['options'] ) ); ?></textarea>
					<span class="description"><?php esc_html_e( 'One option per line. Optional extra price after a | character.', 'optionsprout' ); ?></span>
				</p>

				<p class="form-field optionsprout-addon-row__wide">
					<label><?php esc_html_e( 'Description', 'optionsprout' ); ?></label>
					<input type="text" name="<?php echo esc_attr( $name ); ?>[description]" value="<?php echo esc_attr( $addon['description'] ); ?>" placeholder="<?php esc_attr_e( 'Optional help text shown to customers', 'optionsprout' ); ?>" />
				</p>

				<p class="form-field optionsprout-addon-row__wide">
					<label>
						<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[required]" value="1" <?php checked( $addon['required'] ); ?> />
						<?php esc_html_e( 'Required', 'optionsprout' ); ?>
					</label>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Save add-ons through the product CRUD object.
	 *
	 * WooCommerce verifies the meta box nonce and the edit_product capability
	 * before this hook runs (WC_Admin_Meta_Boxes::save_meta_boxes).
	 *
	 * @param \WC_Product $product Product being saved.
	 */
	public function save( $product ) {
		if ( ! current_user_can( 'edit_post', $product->get_id() ) || ! isset( $_POST['optionsprout_nonce'] ) || ! is_string( $_POST['optionsprout_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['optionsprout_nonce'] ) ), 'optionsprout_save_' . $product->get_id() ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised per field in sanitize_rows().
		$rows   = isset( $_POST['optionsprout'] ) && is_array( $_POST['optionsprout'] ) ? wp_unslash( $_POST['optionsprout'] ) : array();
		$addons = Addons::normalize_list( $this->sanitize_rows( $rows ) );

		if ( empty( $addons ) ) {
			$product->delete_meta_data( Addons::META_KEY );
		} else {
			$product->update_meta_data( Addons::META_KEY, $addons );
		}
	}

	/**
	 * Sanitise submitted rows and assign stable IDs to new add-ons.
	 *
	 * @param array $rows Raw rows.
	 * @return array
	 */
	private function sanitize_rows( array $rows ) {
		$clean = array();

		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$label = isset( $row['label'] ) ? sanitize_text_field( $row['label'] ) : '';
			$id    = isset( $row['id'] ) ? sanitize_key( $row['id'] ) : '';
			if ( '' === $id && '' !== $label ) {
				// Stable ID, so renaming the label later does not break existing carts/orders.
				$id = substr( sanitize_key( sanitize_title( $label ) ), 0, 20 ) . '_' . strtolower( wp_generate_password( 4, false ) );
			}

			$clean[] = array(
				'id'          => $id,
				'type'        => isset( $row['type'] ) ? sanitize_key( $row['type'] ) : 'checkbox',
				'label'       => $label,
				'description' => isset( $row['description'] ) ? sanitize_text_field( $row['description'] ) : '',
				'price'       => isset( $row['price'] ) ? wc_format_decimal( sanitize_text_field( $row['price'] ) ) : 0,
				'price_type'  => isset( $row['price_type'] ) ? sanitize_key( $row['price_type'] ) : 'flat',
				'required'    => ! empty( $row['required'] ),
				'max_length'  => isset( $row['max_length'] ) ? absint( $row['max_length'] ) : 0,
				'options'     => isset( $row['options'] ) ? Addons::parse_options( sanitize_textarea_field( $row['options'] ) ) : array(),
			);
		}

		return $clean;
	}
}
