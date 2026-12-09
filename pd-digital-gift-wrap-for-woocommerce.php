<?php
/**
 * Plugin Name: PD Digital Gift Wrap & Gift Message for WooCommerce
 * Description: Offer paid or free gift wrapping and personalized gift messages in WooCommerce with native support for Cart/Checkout Blocks, Classic Checkout, and HPOS.
 * Version: 1.0.0
 * Author: PD Digital Studio
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 8.0
 * WC tested up to: 11.3
 * Text Domain: pd-digital-gift-wrap-for-woocommerce
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package PDGW_Gift_Wrap
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PDGW_VERSION', '1.0.0' );
define( 'PDGW_PLUGIN_FILE', __FILE__ );
define( 'PDGW_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PDGW_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Load core plugin classes once.
 */
function pdgw_load_classes() {
	require_once PDGW_PLUGIN_DIR . 'includes/class-pdgw-settings.php';
	require_once PDGW_PLUGIN_DIR . 'includes/class-pdgw-cart.php';
	require_once PDGW_PLUGIN_DIR . 'includes/class-pdgw-order.php';
	require_once PDGW_PLUGIN_DIR . 'includes/class-pdgw-classic.php';
	require_once PDGW_PLUGIN_DIR . 'includes/class-pdgw-store-api.php';
}

/**
 * Declare WooCommerce HPOS and Cart/Checkout Blocks compatibility.
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

/**
 * Add Settings shortcut link on Plugins screen.
 */
add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	static function ( $links ) {
		$settings_url = admin_url( 'admin.php?page=wc-settings&tab=pdgw_gift_wrap' );
		array_unshift(
			$links,
			'<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', 'pd-digital-gift-wrap-for-woocommerce' ) . '</a>'
		);
		return $links;
	}
);

/**
 * Enqueue frontend styles on Cart, Checkout, and My Account pages.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
			wp_enqueue_style( 'pdgw-frontend', PDGW_PLUGIN_URL . 'assets/css/pdgw-frontend.css', array(), PDGW_VERSION );
		}
	}
);

/**
 * Enqueue admin styles and media uploader script on WooCommerce settings screens.
 */
add_action(
	'admin_enqueue_scripts',
	static function () {
		wp_enqueue_style( 'pdgw-admin', PDGW_PLUGIN_URL . 'assets/css/pdgw-admin.css', array(), PDGW_VERSION );

		// Load WordPress media library only on our Gift Wrap settings tab.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['page'], $_GET['tab'] ) && 'wc-settings' === sanitize_key( wp_unslash( $_GET['page'] ) ) && 'pdgw_gift_wrap' === sanitize_key( wp_unslash( $_GET['tab'] ) ) ) {
			wp_enqueue_media();
			wp_enqueue_script( 'pdgw-admin', PDGW_PLUGIN_URL . 'assets/js/pdgw-admin.js', array( 'jquery' ), PDGW_VERSION, true );
		}
	}
);

/**
 * Bootstrap plugin once WooCommerce is loaded.
 */
add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		pdgw_load_classes();

		PDGW_Settings::init();
		PDGW_Cart::init();
		PDGW_Order::init();
		PDGW_Classic::init();
	},
	20
);

/**
 * Register WooCommerce Store API extension and Cart/Checkout Blocks integration.
 */
add_action(
	'woocommerce_blocks_loaded',
	static function () {
		pdgw_load_classes();
		PDGW_Store_API::register_store_api();

		if ( ! interface_exists( '\Automattic\WooCommerce\Blocks\Integrations\IntegrationInterface' ) ) {
			return;
		}

		require_once PDGW_PLUGIN_DIR . 'includes/class-pdgw-blocks-integration.php';

		$register_integration = static function ( $integration_registry ) {
			$integration_registry->register( new PDGW_Blocks_Integration() );
		};

		add_action( 'woocommerce_blocks_cart_block_registration', $register_integration );
		add_action( 'woocommerce_blocks_checkout_block_registration', $register_integration );
	}
);

/**
 * Show one-time welcome notice on activation so store owners can configure gift wrap in 1 click.
 */
register_activation_hook(
	__FILE__,
	static function () {
		update_option( 'pdgw_welcome_notice_pending', 'yes', false );
	}
);

add_action(
	'admin_init',
	static function () {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		// Dismiss automatically when user visits our settings tab.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['page'], $_GET['tab'] ) && 'wc-settings' === sanitize_key( wp_unslash( $_GET['page'] ) ) && 'pdgw_gift_wrap' === sanitize_key( wp_unslash( $_GET['tab'] ) ) ) {
			delete_option( 'pdgw_welcome_notice_pending' );
			return;
		}

		if ( isset( $_GET['pdgw_dismiss_welcome'], $_GET['_wpnonce'] ) ) {
			$nonce = sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) );
			if ( wp_verify_nonce( $nonce, 'pdgw_dismiss_welcome_notice' ) ) {
				delete_option( 'pdgw_welcome_notice_pending' );
				wp_safe_redirect( remove_query_arg( array( 'pdgw_dismiss_welcome', '_wpnonce' ) ) );
				exit;
			}
		}
	}
);

add_action(
	'admin_notices',
	static function () {
		if ( 'yes' !== get_option( 'pdgw_welcome_notice_pending' ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$settings_url = admin_url( 'admin.php?page=wc-settings&tab=pdgw_gift_wrap' );
		$dismiss_url  = wp_nonce_url( add_query_arg( 'pdgw_dismiss_welcome', '1' ), 'pdgw_dismiss_welcome_notice' );
		?>
		<div class="notice notice-info pdgw-welcome-notice">
			<p class="pdgw-welcome-title">
				<strong><?php esc_html_e( 'PD Digital Gift Wrap & Gift Message is active!', 'pd-digital-gift-wrap-for-woocommerce' ); ?></strong>
			</p>
			<ol class="pdgw-welcome-steps">
				<li><?php esc_html_e( 'Set your gift wrap fee (or leave 0 for free gift wrapping) and tax rules.', 'pd-digital-gift-wrap-for-woocommerce' ); ?></li>
				<li><?php esc_html_e( 'Customize the checkbox label, gift message prompt, and character limit.', 'pd-digital-gift-wrap-for-woocommerce' ); ?></li>
				<li><?php esc_html_e( 'Visit your Cart or Checkout (Blocks or Classic) to see the live gift wrap option in action.', 'pd-digital-gift-wrap-for-woocommerce' ); ?></li>
			</ol>
			<p class="pdgw-welcome-actions">
				<a href="<?php echo esc_url( $settings_url ); ?>" class="button button-primary">
					<?php esc_html_e( 'Open Gift Wrap Settings', 'pd-digital-gift-wrap-for-woocommerce' ); ?>
				</a>
				<a href="<?php echo esc_url( $dismiss_url ); ?>" class="button button-link">
					<?php esc_html_e( 'Dismiss', 'pd-digital-gift-wrap-for-woocommerce' ); ?>
				</a>
			</p>
		</div>
		<?php
	}
);
