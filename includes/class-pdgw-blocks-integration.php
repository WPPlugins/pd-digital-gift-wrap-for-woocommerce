<?php
/**
 * WooCommerce Blocks IntegrationInterface implementation for PD Digital Gift Wrap.
 *
 * @package PDGW_Gift_Wrap
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Automattic\WooCommerce\Blocks\Integrations\IntegrationInterface;

/**
 * Class PDGW_Blocks_Integration
 */
class PDGW_Blocks_Integration implements IntegrationInterface {

	/**
	 * The name of the integration.
	 *
	 * @return string
	 */
	public function get_name() {
		return PDGW_Store_API::NAMESPACE_ID;
	}

	/**
	 * Initialize the integration and register frontend assets.
	 */
	public function initialize() {
		wp_register_script(
			'pdgw-blocks-integration',
			PDGW_PLUGIN_URL . 'assets/js/pdgw-blocks.js',
			array( 'wp-plugins', 'wp-element', 'wc-blocks-checkout', 'wc-settings' ),
			PDGW_VERSION,
			true
		);
	}

	/**
	 * Return script handles to enqueue on the frontend.
	 *
	 * @return array
	 */
	public function get_script_handles() {
		return array( 'pdgw-blocks-integration' );
	}

	/**
	 * Return script handles to enqueue in the block editor.
	 *
	 * @return array
	 */
	public function get_editor_script_handles() {
		return array();
	}

	/**
	 * Expose plugin settings and translated strings to the Blocks frontend script.
	 *
	 * @return array
	 */
	public function get_script_data() {
		return array(
			'enabled'            => PDGW_Settings::is_enabled(),
			'showOnCart'         => PDGW_Settings::show_on_cart(),
			'showOnCheckout'     => PDGW_Settings::show_on_checkout(),
			'enableMessage'      => PDGW_Settings::is_message_enabled(),
			'maxLength'          => PDGW_Settings::get_message_max_length(),
			'checkboxLabel'      => PDGW_Settings::get_checkbox_label(),
			'messageLabel'       => PDGW_Settings::get_message_label(),
			'messagePlaceholder' => PDGW_Settings::get_message_placeholder(),
			'feeText'            => PDGW_Cart::get_formatted_fee_text(),
			'imageUrl'           => PDGW_Settings::get_image_url(),
			'savingText'         => __( 'Updating...', 'pd-digital-gift-wrap-for-woocommerce' ),
		);
	}
}
