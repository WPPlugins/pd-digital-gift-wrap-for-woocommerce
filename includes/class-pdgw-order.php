<?php
/**
 * Order persistence, HPOS admin meta box, customer views, and email display for PD Digital Gift Wrap.
 *
 * @package PDGW_Gift_Wrap
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PDGW_Order
 */
class PDGW_Order {

	/**
	 * Order meta key for gift wrap flag ('yes' or 'no').
	 */
	const META_ENABLED = '_pdgw_gift_wrap';

	/**
	 * Order meta key for gift message.
	 */
	const META_MESSAGE = '_pdgw_gift_message';

	/**
	 * Order meta key for fee snapshot at order creation.
	 */
	const META_FEE = '_pdgw_gift_wrap_fee';

	/**
	 * Register order, email, and admin hooks.
	 */
	public static function init() {
		// Classic Checkout order creation.
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'save_from_classic_checkout' ), 20, 2 );

		// Block Checkout (Store API) order creation.
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( __CLASS__, 'save_from_store_api' ), 20, 2 );

		// Clear session once order is placed.
		add_action( 'woocommerce_checkout_order_processed', array( 'PDGW_Cart', 'clear_session' ), 20 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( 'PDGW_Cart', 'clear_session' ), 20 );

		// Thank You page and My Account > View Order.
		add_action( 'woocommerce_order_details_after_order_table', array( __CLASS__, 'render_order_details' ), 20 );

		// WooCommerce Emails (HTML and plain text).
		add_action( 'woocommerce_email_after_order_table', array( __CLASS__, 'render_email_details' ), 20, 4 );

		// HPOS & Classic Admin Order meta box.
		add_action( 'add_meta_boxes', array( __CLASS__, 'register_order_meta_box' ) );
		add_action( 'woocommerce_process_shop_order_meta', array( __CLASS__, 'save_order_meta_box' ), 20, 2 );
	}

	/**
	 * Persist gift wrap data onto an order object from session (or explicit values).
	 *
	 * @param WC_Order    $order   WooCommerce order object.
	 * @param bool|null   $enabled Optional explicit enabled flag.
	 * @param string|null $message Optional explicit message.
	 */
	public static function attach_to_order( $order, $enabled = null, $message = null ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		if ( null === $enabled ) {
			$enabled = PDGW_Cart::is_selected() && PDGW_Cart::is_cart_eligible();
		}

		if ( ! $enabled ) {
			return;
		}

		if ( null === $message ) {
			$message = PDGW_Cart::get_message();
		}

		$clean_message = PDGW_Settings::is_message_enabled() ? PDGW_Cart::sanitize_message( $message ) : '';

		$order->update_meta_data( self::META_ENABLED, 'yes' );
		$order->update_meta_data( self::META_FEE, PDGW_Settings::get_fee() );

		if ( '' !== $clean_message ) {
			$order->update_meta_data( self::META_MESSAGE, $clean_message );
		} else {
			$order->delete_meta_data( self::META_MESSAGE );
		}
	}

	/**
	 * Save gift wrap data on Classic Checkout order creation.
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @param array    $data  Posted checkout data.
	 */
	public static function save_from_classic_checkout( $order, $data ) {
		unset( $data );

		// Prefer posted classic checkout fields if present (covers instant submit before AJAX debounce).
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by WooCommerce checkout process.
		if ( isset( $_POST['pdgw_classic_present'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by WooCommerce checkout process.
			$enabled = ! empty( $_POST['pdgw_gift_wrap_enabled'] );
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by WooCommerce checkout process.
			$message = isset( $_POST['pdgw_gift_wrap_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['pdgw_gift_wrap_message'] ) ) : '';

			if ( $enabled && PDGW_Cart::is_cart_eligible() ) {
				self::attach_to_order( $order, true, $message );
			}
			return;
		}

		self::attach_to_order( $order );
	}

	/**
	 * Save gift wrap data on Block Checkout (Store API) order creation.
	 *
	 * @param WC_Order        $order   WooCommerce order object.
	 * @param WP_REST_Request $request Store API request.
	 */
	public static function save_from_store_api( $order, $request ) {
		unset( $request );
		self::attach_to_order( $order );
	}

	/**
	 * Check whether an order has gift wrap enabled.
	 *
	 * @param WC_Order $order Order object.
	 * @return bool
	 */
	public static function has_gift_wrap( $order ) {
		return $order instanceof WC_Order && 'yes' === $order->get_meta( self::META_ENABLED, true );
	}

	/**
	 * Get the gift message saved on an order.
	 *
	 * @param WC_Order $order Order object.
	 * @return string
	 */
	public static function get_order_message( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return '';
		}
		return (string) $order->get_meta( self::META_MESSAGE, true );
	}

	/**
	 * Render gift wrap details on Thank You page and My Account > View Order.
	 *
	 * @param WC_Order $order Order object.
	 */
	public static function render_order_details( $order ) {
		if ( ! self::has_gift_wrap( $order ) ) {
			return;
		}

		$message = self::get_order_message( $order );
		?>
		<section class="pdgw-order-details">
			<h2><?php esc_html_e( 'Gift Wrap & Message', 'pd-digital-gift-wrap-for-woocommerce' ); ?></h2>
			<div class="pdgw-order-details-card">
				<p class="pdgw-order-details-status">
					<strong><?php esc_html_e( 'Gift wrap:', 'pd-digital-gift-wrap-for-woocommerce' ); ?></strong>
					<?php esc_html_e( 'Yes — this order will be gift wrapped.', 'pd-digital-gift-wrap-for-woocommerce' ); ?>
				</p>
				<?php if ( '' !== $message ) : ?>
					<div class="pdgw-order-details-message">
						<strong><?php esc_html_e( 'Gift message:', 'pd-digital-gift-wrap-for-woocommerce' ); ?></strong>
						<blockquote><?php echo nl2br( esc_html( $message ) ); ?></blockquote>
					</div>
				<?php endif; ?>
			</div>
		</section>
		<?php
	}

	/**
	 * Render gift wrap details inside WooCommerce order emails.
	 *
	 * @param WC_Order $order         Order object.
	 * @param bool     $sent_to_admin Whether sent to admin.
	 * @param bool     $plain_text    Whether email is plain text.
	 * @param WC_Email $email         Email object.
	 */
	public static function render_email_details( $order, $sent_to_admin, $plain_text, $email ) {
		unset( $sent_to_admin, $email );

		if ( ! self::has_gift_wrap( $order ) ) {
			return;
		}

		$message = self::get_order_message( $order );

		if ( $plain_text ) {
			echo "\n" . esc_html__( 'GIFT WRAP & MESSAGE', 'pd-digital-gift-wrap-for-woocommerce' ) . "\n";
			echo esc_html__( 'Gift wrap: Yes', 'pd-digital-gift-wrap-for-woocommerce' ) . "\n";
			if ( '' !== $message ) {
				echo esc_html__( 'Gift message:', 'pd-digital-gift-wrap-for-woocommerce' ) . ' ' . esc_html( $message ) . "\n";
			}
			echo "\n";
			return;
		}
		?>
		<div style="margin: 20px 0; padding: 14px 16px; border: 1px solid #e2e4e7; border-left: 4px solid #7f54b3; background-color: #fafafa;">
			<h2 style="margin: 0 0 8px; font-size: 16px; line-height: 1.3;">
				<?php esc_html_e( 'Gift Wrap & Message', 'pd-digital-gift-wrap-for-woocommerce' ); ?>
			</h2>
			<p style="margin: 0 0 6px;">
				<strong><?php esc_html_e( 'Gift wrap:', 'pd-digital-gift-wrap-for-woocommerce' ); ?></strong>
				<?php esc_html_e( 'Yes', 'pd-digital-gift-wrap-for-woocommerce' ); ?>
			</p>
			<?php if ( '' !== $message ) : ?>
				<p style="margin: 0;">
					<strong><?php esc_html_e( 'Gift message:', 'pd-digital-gift-wrap-for-woocommerce' ); ?></strong><br />
					<?php echo nl2br( esc_html( $message ) ); ?>
				</p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Register HPOS and Classic compatible meta box on the WooCommerce order edit screen.
	 */
	public static function register_order_meta_box() {
		$screen = 'shop_order';
		if ( class_exists( '\Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController' )
			&& function_exists( 'wc_get_container' )
			&& wc_get_container()->get( \Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController::class )->custom_orders_table_usage_is_enabled()
		) {
			$screen = wc_get_page_screen_id( 'shop-order' );
		}

		add_meta_box(
			'pdgw_order_gift_wrap_box',
			__( 'PD Digital — Gift Wrap & Message', 'pd-digital-gift-wrap-for-woocommerce' ),
			array( __CLASS__, 'render_order_meta_box' ),
			$screen,
			'side',
			'high'
		);
	}

	/**
	 * Render the order admin sidebar meta box.
	 *
	 * @param WP_Post|WC_Order $post_or_order Order object (HPOS) or WP_Post (Classic).
	 */
	public static function render_order_meta_box( $post_or_order ) {
		$order = $post_or_order instanceof WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$has_wrap = self::has_gift_wrap( $order );
		$message  = self::get_order_message( $order );

		wp_nonce_field( 'pdgw_save_order_meta', 'pdgw_order_meta_nonce' );
		?>
		<div class="pdgw-admin-box">
			<?php if ( $has_wrap ) : ?>
				<span class="pdgw-admin-badge pdgw-admin-badge--active">
					<?php esc_html_e( 'Gift wrap requested', 'pd-digital-gift-wrap-for-woocommerce' ); ?>
				</span>
			<?php else : ?>
				<span class="pdgw-admin-badge pdgw-admin-badge--inactive">
					<?php esc_html_e( 'No gift wrap', 'pd-digital-gift-wrap-for-woocommerce' ); ?>
				</span>
			<?php endif; ?>

			<p class="pdgw-admin-field">
				<label for="pdgw_admin_gift_wrap">
					<input type="checkbox" id="pdgw_admin_gift_wrap" name="pdgw_admin_gift_wrap" value="yes" <?php checked( $has_wrap ); ?> />
					<?php esc_html_e( 'Mark order as gift wrapped', 'pd-digital-gift-wrap-for-woocommerce' ); ?>
				</label>
			</p>

			<p class="pdgw-admin-field">
				<label for="pdgw_admin_gift_message">
					<strong><?php esc_html_e( 'Gift message', 'pd-digital-gift-wrap-for-woocommerce' ); ?></strong>
				</label>
				<textarea id="pdgw_admin_gift_message" name="pdgw_admin_gift_message" rows="4" class="widefat" maxlength="<?php echo esc_attr( PDGW_Settings::get_message_max_length() ); ?>"><?php echo esc_textarea( $message ); ?></textarea>
			</p>
		</div>
		<?php
	}

	/**
	 * Save edits made from the admin order meta box (HPOS-safe).
	 *
	 * @param int           $order_id Order ID.
	 * @param WC_Order|null $order    Order object (passed in HPOS).
	 */
	public static function save_order_meta_box( $order_id, $order = null ) {
		if ( ! isset( $_POST['pdgw_order_meta_nonce'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST['pdgw_order_meta_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'pdgw_save_order_meta' ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			return;
		}

		if ( ! $order instanceof WC_Order ) {
			$order = wc_get_order( $order_id );
		}

		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$enabled = isset( $_POST['pdgw_admin_gift_wrap'] ) && 'yes' === sanitize_key( wp_unslash( $_POST['pdgw_admin_gift_wrap'] ) );
		$message = isset( $_POST['pdgw_admin_gift_message'] ) ? PDGW_Cart::sanitize_message( sanitize_textarea_field( wp_unslash( $_POST['pdgw_admin_gift_message'] ) ) ) : '';

		if ( $enabled ) {
			$order->update_meta_data( self::META_ENABLED, 'yes' );
		} else {
			$order->delete_meta_data( self::META_ENABLED );
		}

		if ( $enabled && '' !== $message ) {
			$order->update_meta_data( self::META_MESSAGE, $message );
		} else {
			$order->delete_meta_data( self::META_MESSAGE );
		}

		$order->save();
	}
}
