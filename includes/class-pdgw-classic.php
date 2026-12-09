<?php
/**
 * Classic Cart and Classic Checkout UI and AJAX handler for PD Digital Gift Wrap.
 *
 * @package PDGW_Gift_Wrap
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PDGW_Classic
 */
class PDGW_Classic {

	/**
	 * Register classic Cart/Checkout hooks and AJAX endpoints.
	 */
	public static function init() {
		add_action( 'woocommerce_before_cart_totals', array( __CLASS__, 'render_cart_box' ) );
		add_action( 'woocommerce_checkout_after_customer_details', array( __CLASS__, 'render_checkout_box' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_scripts' ) );

		add_action( 'wp_ajax_pdgw_update_gift_wrap', array( __CLASS__, 'ajax_update_gift_wrap' ) );
		add_action( 'wp_ajax_nopriv_pdgw_update_gift_wrap', array( __CLASS__, 'ajax_update_gift_wrap' ) );
	}

	/**
	 * Enqueue classic frontend script on Cart and Checkout pages.
	 */
	public static function enqueue_scripts() {
		if ( ! PDGW_Settings::is_enabled() ) {
			return;
		}

		if ( ! function_exists( 'is_cart' ) || ( ! is_cart() && ! is_checkout() ) ) {
			return;
		}

		wp_enqueue_script(
			'pdgw-classic',
			PDGW_PLUGIN_URL . 'assets/js/pdgw-classic.js',
			array( 'jquery' ),
			PDGW_VERSION,
			true
		);

		wp_localize_script(
			'pdgw-classic',
			'pdgwClassicConfig',
			array(
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'pdgw_update_gift_wrap' ),
				'maxLength' => PDGW_Settings::get_message_max_length(),
				'isCart'    => is_cart(),
			)
		);
	}

	/**
	 * Render gift wrap box on Classic Cart page.
	 */
	public static function render_cart_box() {
		if ( ! PDGW_Settings::show_on_cart() || ! PDGW_Cart::is_cart_eligible() ) {
			return;
		}

		self::render_box( 'cart' );
	}

	/**
	 * Render gift wrap box on Classic Checkout page.
	 */
	public static function render_checkout_box() {
		if ( ! PDGW_Settings::show_on_checkout() || ! PDGW_Cart::is_cart_eligible() ) {
			return;
		}

		self::render_box( 'checkout' );
	}

	/**
	 * Render shared Classic Cart/Checkout gift wrap markup.
	 *
	 * @param string $context Display context ('cart' or 'checkout').
	 */
	private static function render_box( $context ) {
		$selected       = PDGW_Cart::is_selected();
		$message        = PDGW_Cart::get_message();
		$max_length     = PDGW_Settings::get_message_max_length();
		$enable_message = PDGW_Settings::is_message_enabled();
		$fee_badge      = PDGW_Cart::get_formatted_fee_text();
		$image_id       = PDGW_Settings::get_image_id();
		$current_len    = function_exists( 'mb_strlen' ) ? mb_strlen( $message ) : strlen( $message );
		?>
		<div class="pdgw-box pdgw-box--classic pdgw-box--<?php echo esc_attr( $context ); ?>" data-pdgw-box="1">
			<input type="hidden" name="pdgw_classic_present" value="1" />

			<label class="pdgw-toggle" for="pdgw_gift_wrap_enabled">
				<input
					type="checkbox"
					id="pdgw_gift_wrap_enabled"
					name="pdgw_gift_wrap_enabled"
					class="pdgw-checkbox"
					value="1"
					<?php checked( $selected ); ?>
				/>
				<?php if ( $image_id ) : ?>
					<?php
					echo wp_get_attachment_image(
						$image_id,
						'thumbnail',
						false,
						array(
							'class' => 'pdgw-thumb',
							'alt'   => PDGW_Settings::get_checkbox_label(),
						)
					);
					?>
				<?php endif; ?>
				<span class="pdgw-toggle-text"><?php echo esc_html( PDGW_Settings::get_checkbox_label() ); ?></span>
				<span class="pdgw-fee-badge"><?php echo esc_html( $fee_badge ); ?></span>
			</label>

			<?php if ( $enable_message ) : ?>
				<div class="pdgw-message-wrap" <?php echo $selected ? '' : 'style="display:none;"'; ?>>
					<label class="pdgw-message-label" for="pdgw_gift_wrap_message">
						<?php echo esc_html( PDGW_Settings::get_message_label() ); ?>
					</label>
					<textarea
						id="pdgw_gift_wrap_message"
						name="pdgw_gift_wrap_message"
						class="pdgw-textarea"
						rows="3"
						maxlength="<?php echo esc_attr( $max_length ); ?>"
						placeholder="<?php echo esc_attr( PDGW_Settings::get_message_placeholder() ); ?>"
					><?php echo esc_textarea( $message ); ?></textarea>
					<div class="pdgw-char-counter" aria-live="polite">
						<span class="pdgw-char-count"><?php echo esc_html( (string) $current_len ); ?></span> / <?php echo esc_html( (string) $max_length ); ?>
					</div>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * AJAX handler to update gift wrap selection and message in WC session.
	 */
	public static function ajax_update_gift_wrap() {
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'pdgw_update_gift_wrap' ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid security token.', 'pd-digital-gift-wrap-for-woocommerce' ) ), 403 );
		}

		$enabled = isset( $_POST['enabled'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['enabled'] ) );
		$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';

		PDGW_Cart::set_state( $enabled, $message );

		if ( function_exists( 'WC' ) && WC()->cart ) {
			WC()->cart->calculate_totals();
		}

		wp_send_json_success(
			array(
				'enabled' => PDGW_Cart::is_selected(),
				'message' => PDGW_Cart::get_message(),
			)
		);
	}
}
