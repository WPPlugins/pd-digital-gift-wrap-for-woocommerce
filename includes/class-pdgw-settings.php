<?php
/**
 * WooCommerce settings tab for PD Digital Gift Wrap & Gift Message.
 *
 * @package PDGW_Gift_Wrap
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PDGW_Settings
 */
class PDGW_Settings {

	/**
	 * Register settings tab hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_settings_tabs_array', array( __CLASS__, 'add_settings_tab' ), 50 );
		add_action( 'woocommerce_settings_tabs_pdgw_gift_wrap', array( __CLASS__, 'render_settings' ) );
		add_action( 'woocommerce_update_options_pdgw_gift_wrap', array( __CLASS__, 'save_settings' ) );
		add_action( 'woocommerce_admin_field_pdgw_image_picker', array( __CLASS__, 'render_image_picker_field' ) );
		add_filter( 'woocommerce_admin_settings_sanitize_option_pdgw_image_id', array( __CLASS__, 'sanitize_image_id' ) );
	}

	/**
	 * Add Gift Wrap tab to WooCommerce > Settings.
	 *
	 * @param array $tabs Existing settings tabs.
	 * @return array
	 */
	public static function add_settings_tab( $tabs ) {
		$tabs['pdgw_gift_wrap'] = __( 'Gift Wrap', 'pd-digital-gift-wrap-for-woocommerce' );
		return $tabs;
	}

	/**
	 * Build available WooCommerce tax class options.
	 *
	 * @return array
	 */
	public static function get_tax_class_options() {
		$options = array(
			'' => __( 'Standard rate', 'pd-digital-gift-wrap-for-woocommerce' ),
		);

		if ( class_exists( 'WC_Tax' ) ) {
			$tax_classes = WC_Tax::get_tax_classes();
			foreach ( $tax_classes as $class_name ) {
				$options[ sanitize_title( $class_name ) ] = $class_name;
			}
		}

		return $options;
	}

	/**
	 * Return settings fields definition.
	 *
	 * @return array
	 */
	public static function get_settings() {
		return array(
			array(
				'title' => __( 'PD Digital Gift Wrap & Gift Message — General Settings', 'pd-digital-gift-wrap-for-woocommerce' ),
				'type'  => 'title',
				'desc'  => __( 'Configure order-level gift wrapping and personalized gift messages for both Block and Classic Cart/Checkout.', 'pd-digital-gift-wrap-for-woocommerce' ),
				'id'    => 'pdgw_general_section',
			),
			array(
				'title'   => __( 'Enable gift wrap', 'pd-digital-gift-wrap-for-woocommerce' ),
				'desc'    => __( 'Display the gift wrap option in your store Cart and Checkout.', 'pd-digital-gift-wrap-for-woocommerce' ),
				'id'      => 'pdgw_enabled',
				'default' => 'yes',
				'type'    => 'checkbox',
			),
			array(
				'title'             => __( 'Gift wrap fee', 'pd-digital-gift-wrap-for-woocommerce' ),
				'desc_tip'          => __( 'Fixed fee added to the order when gift wrap is selected. Enter 0 to offer free gift wrapping.', 'pd-digital-gift-wrap-for-woocommerce' ),
				'id'                => 'pdgw_fee',
				'default'           => '3.50',
				'type'              => 'number',
				'custom_attributes' => array(
					'step' => '0.01',
					'min'  => '0',
				),
			),
			array(
				'title'   => __( 'Taxable fee', 'pd-digital-gift-wrap-for-woocommerce' ),
				'desc'    => __( 'Apply WooCommerce taxes (VAT/IVA) to the gift wrap fee.', 'pd-digital-gift-wrap-for-woocommerce' ),
				'id'      => 'pdgw_taxable',
				'default' => 'yes',
				'type'    => 'checkbox',
			),
			array(
				'title'   => __( 'Tax class', 'pd-digital-gift-wrap-for-woocommerce' ),
				'desc'    => __( 'Tax class applied when the gift wrap fee is taxable.', 'pd-digital-gift-wrap-for-woocommerce' ),
				'id'      => 'pdgw_tax_class',
				'default' => '',
				'type'    => 'select',
				'options' => self::get_tax_class_options(),
			),
			array(
				'title'   => __( 'Enable gift message', 'pd-digital-gift-wrap-for-woocommerce' ),
				'desc'    => __( 'Allow customers to add a personal gift note when gift wrap is selected.', 'pd-digital-gift-wrap-for-woocommerce' ),
				'id'      => 'pdgw_enable_message',
				'default' => 'yes',
				'type'    => 'checkbox',
			),
			array(
				'title'             => __( 'Maximum message length', 'pd-digital-gift-wrap-for-woocommerce' ),
				'desc_tip'          => __( 'Maximum number of characters allowed in the gift message.', 'pd-digital-gift-wrap-for-woocommerce' ),
				'id'                => 'pdgw_message_max_length',
				'default'           => '200',
				'type'              => 'number',
				'custom_attributes' => array(
					'step' => '1',
					'min'  => '20',
					'max'  => '1000',
				),
			),
			array(
				'title'   => __( 'Exclude virtual-only carts', 'pd-digital-gift-wrap-for-woocommerce' ),
				'desc'    => __( 'Automatically hide the gift wrap option when all items in the cart are virtual or downloadable.', 'pd-digital-gift-wrap-for-woocommerce' ),
				'id'      => 'pdgw_exclude_virtual',
				'default' => 'yes',
				'type'    => 'checkbox',
			),
			array(
				'title'   => __( 'Show in Cart', 'pd-digital-gift-wrap-for-woocommerce' ),
				'desc'    => __( 'Display the gift wrap box on the Cart page (Blocks and Classic).', 'pd-digital-gift-wrap-for-woocommerce' ),
				'id'      => 'pdgw_show_on_cart',
				'default' => 'yes',
				'type'    => 'checkbox',
			),
			array(
				'title'   => __( 'Show in Checkout', 'pd-digital-gift-wrap-for-woocommerce' ),
				'desc'    => __( 'Display the gift wrap box on the Checkout page (Blocks and Classic).', 'pd-digital-gift-wrap-for-woocommerce' ),
				'id'      => 'pdgw_show_on_checkout',
				'default' => 'yes',
				'type'    => 'checkbox',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'pdgw_general_section',
			),
			array(
				'title' => __( 'Labels & Text', 'pd-digital-gift-wrap-for-woocommerce' ),
				'type'  => 'title',
				'desc'  => __( 'Customize the customer-facing text shown in the Cart, Checkout, and Order summary.', 'pd-digital-gift-wrap-for-woocommerce' ),
				'id'    => 'pdgw_labels_section',
			),
			array(
				'title'   => __( 'Checkbox label', 'pd-digital-gift-wrap-for-woocommerce' ),
				'id'      => 'pdgw_checkbox_label',
				'default' => __( 'Add gift wrap to this order', 'pd-digital-gift-wrap-for-woocommerce' ),
				'type'    => 'text',
				'css'     => 'min-width: 340px;',
			),
			array(
				'title'   => __( 'Fee line label', 'pd-digital-gift-wrap-for-woocommerce' ),
				'desc'    => __( 'Shown in the Cart, Checkout totals, Order details, and Emails when a fee is charged.', 'pd-digital-gift-wrap-for-woocommerce' ),
				'id'      => 'pdgw_fee_label',
				'default' => __( 'Gift wrap', 'pd-digital-gift-wrap-for-woocommerce' ),
				'type'    => 'text',
				'css'     => 'min-width: 340px;',
			),
			array(
				'title'   => __( 'Gift message label', 'pd-digital-gift-wrap-for-woocommerce' ),
				'id'      => 'pdgw_message_label',
				'default' => __( 'Gift message (optional)', 'pd-digital-gift-wrap-for-woocommerce' ),
				'type'    => 'text',
				'css'     => 'min-width: 340px;',
			),
			array(
				'title'   => __( 'Gift message placeholder', 'pd-digital-gift-wrap-for-woocommerce' ),
				'id'      => 'pdgw_message_placeholder',
				'default' => __( 'Write a personal note to include with your gift...', 'pd-digital-gift-wrap-for-woocommerce' ),
				'type'    => 'text',
				'css'     => 'min-width: 340px;',
			),
			array(
				'title' => __( 'Gift wrap preview image', 'pd-digital-gift-wrap-for-woocommerce' ),
				'desc'  => __( 'Optional photo of your gift wrapping shown as a thumbnail in the Cart and Checkout.', 'pd-digital-gift-wrap-for-woocommerce' ),
				'id'    => 'pdgw_image_id',
				'type'  => 'pdgw_image_picker',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'pdgw_labels_section',
			),
			array(
				'title' => __( 'Data Management', 'pd-digital-gift-wrap-for-woocommerce' ),
				'type'  => 'title',
				'id'    => 'pdgw_data_section',
			),
			array(
				'title'   => __( 'Delete settings on uninstall', 'pd-digital-gift-wrap-for-woocommerce' ),
				'desc'    => __( 'Remove plugin settings when the plugin is uninstalled. Existing order gift wrap data is never deleted.', 'pd-digital-gift-wrap-for-woocommerce' ),
				'id'      => 'pdgw_delete_data_on_uninstall',
				'default' => 'no',
				'type'    => 'checkbox',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'pdgw_data_section',
			),
		);
	}

	/**
	 * Output settings fields.
	 */
	public static function render_settings() {
		woocommerce_admin_fields( self::get_settings() );
	}

	/**
	 * Save settings fields.
	 */
	public static function save_settings() {
		woocommerce_update_options( self::get_settings() );
	}

	/**
	 * Check whether gift wrap is globally enabled.
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		return 'yes' === get_option( 'pdgw_enabled', 'yes' );
	}

	/**
	 * Get gift wrap fee as a non-negative float.
	 *
	 * @return float
	 */
	public static function get_fee() {
		$fee = floatval( get_option( 'pdgw_fee', '3.50' ) );
		return $fee > 0 ? $fee : 0.0;
	}

	/**
	 * Check whether gift wrap fee is taxable.
	 *
	 * @return bool
	 */
	public static function is_taxable() {
		return 'yes' === get_option( 'pdgw_taxable', 'yes' );
	}

	/**
	 * Get configured tax class slug.
	 *
	 * @return string
	 */
	public static function get_tax_class() {
		return (string) get_option( 'pdgw_tax_class', '' );
	}

	/**
	 * Check whether gift messages are enabled.
	 *
	 * @return bool
	 */
	public static function is_message_enabled() {
		return 'yes' === get_option( 'pdgw_enable_message', 'yes' );
	}

	/**
	 * Get maximum gift message length.
	 *
	 * @return int
	 */
	public static function get_message_max_length() {
		$length = absint( get_option( 'pdgw_message_max_length', 200 ) );
		if ( $length < 20 ) {
			return 20;
		}
		if ( $length > 1000 ) {
			return 1000;
		}
		return $length;
	}

	/**
	 * Check whether virtual-only carts are excluded.
	 *
	 * @return bool
	 */
	public static function exclude_virtual_carts() {
		return 'yes' === get_option( 'pdgw_exclude_virtual', 'yes' );
	}

	/**
	 * Check whether gift wrap box should show on Cart page.
	 *
	 * @return bool
	 */
	public static function show_on_cart() {
		return 'yes' === get_option( 'pdgw_show_on_cart', 'yes' );
	}

	/**
	 * Check whether gift wrap box should show on Checkout page.
	 *
	 * @return bool
	 */
	public static function show_on_checkout() {
		return 'yes' === get_option( 'pdgw_show_on_checkout', 'yes' );
	}

	/**
	 * Get checkbox label.
	 *
	 * @return string
	 */
	public static function get_checkbox_label() {
		$label = trim( (string) get_option( 'pdgw_checkbox_label', '' ) );
		return '' !== $label ? $label : __( 'Add gift wrap to this order', 'pd-digital-gift-wrap-for-woocommerce' );
	}

	/**
	 * Get fee line label.
	 *
	 * @return string
	 */
	public static function get_fee_label() {
		$label = trim( (string) get_option( 'pdgw_fee_label', '' ) );
		return '' !== $label ? $label : __( 'Gift wrap', 'pd-digital-gift-wrap-for-woocommerce' );
	}

	/**
	 * Get gift message label.
	 *
	 * @return string
	 */
	public static function get_message_label() {
		$label = trim( (string) get_option( 'pdgw_message_label', '' ) );
		return '' !== $label ? $label : __( 'Gift message (optional)', 'pd-digital-gift-wrap-for-woocommerce' );
	}

	/**
	 * Get gift message placeholder.
	 *
	 * @return string
	 */
	public static function get_message_placeholder() {
		$placeholder = trim( (string) get_option( 'pdgw_message_placeholder', '' ) );
		return '' !== $placeholder ? $placeholder : __( 'Write a personal note to include with your gift...', 'pd-digital-gift-wrap-for-woocommerce' );
	}

	/**
	 * Render custom media library picker field in WooCommerce settings.
	 *
	 * @param array $field Field configuration.
	 */
	public static function render_image_picker_field( $field ) {
		$image_id = self::get_image_id();
		?>
		<tr valign="top">
			<th scope="row" class="titledesc">
				<label for="<?php echo esc_attr( $field['id'] ); ?>"><?php echo esc_html( $field['title'] ); ?></label>
			</th>
			<td class="forminp">
				<div
					class="pdgw-image-field"
					data-frame-title="<?php esc_attr_e( 'Select gift wrap image', 'pd-digital-gift-wrap-for-woocommerce' ); ?>"
					data-button-text="<?php esc_attr_e( 'Use this image', 'pd-digital-gift-wrap-for-woocommerce' ); ?>"
				>
					<input
						type="hidden"
						id="<?php echo esc_attr( $field['id'] ); ?>"
						name="<?php echo esc_attr( $field['id'] ); ?>"
						class="pdgw-image-id-input"
						value="<?php echo esc_attr( $image_id ? (string) $image_id : '' ); ?>"
					/>
					<div class="pdgw-image-preview" <?php echo $image_id ? '' : 'style="display:none;"'; ?>>
						<?php
						if ( $image_id ) {
							echo wp_get_attachment_image( $image_id, 'thumbnail' );
						}
						?>
					</div>
					<p class="pdgw-image-actions">
						<button type="button" class="button pdgw-upload-image-btn">
							<?php esc_html_e( 'Select image', 'pd-digital-gift-wrap-for-woocommerce' ); ?>
						</button>
						<button type="button" class="button-link-delete pdgw-remove-image-btn" <?php echo $image_id ? '' : 'style="display:none;"'; ?>>
							<?php esc_html_e( 'Remove image', 'pd-digital-gift-wrap-for-woocommerce' ); ?>
						</button>
					</p>
					<?php if ( ! empty( $field['desc'] ) ) : ?>
						<p class="description"><?php echo esc_html( $field['desc'] ); ?></p>
					<?php endif; ?>
				</div>
			</td>
		</tr>
		<?php
	}

	/**
	 * Sanitize gift wrap attachment ID option.
	 *
	 * @param mixed $value Submitted option value.
	 * @return int
	 */
	public static function sanitize_image_id( $value ) {
		return absint( $value );
	}

	/**
	 * Get configured gift wrap image attachment ID.
	 *
	 * @return int
	 */
	public static function get_image_id() {
		return absint( get_option( 'pdgw_image_id', 0 ) );
	}

	/**
	 * Get configured gift wrap thumbnail image URL.
	 *
	 * @return string
	 */
	public static function get_image_url() {
		$image_id = self::get_image_id();
		if ( ! $image_id ) {
			return '';
		}
		$url = wp_get_attachment_image_url( $image_id, 'thumbnail' );
		return $url ? $url : '';
	}
}
