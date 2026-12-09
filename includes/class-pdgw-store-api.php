<?php
/**
 * WooCommerce Store API integration for Cart & Checkout Blocks.
 *
 * @package PDGW_Gift_Wrap
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PDGW_Store_API
 */
class PDGW_Store_API {

	/**
	 * Extension namespace used by Store API and Blocks JS.
	 */
	const NAMESPACE_ID = 'pdgw-gift-wrap';

	/**
	 * Register Store API endpoint data and update callback.
	 */
	public static function init() {
		add_action( 'woocommerce_blocks_loaded', array( __CLASS__, 'register_store_api' ) );
	}

	/**
	 * Register Store API cart extension data and cart update callback.
	 */
	public static function register_store_api() {
		if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) || ! function_exists( 'woocommerce_store_api_register_update_callback' ) ) {
			return;
		}

		if ( ! class_exists( '\Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema' ) ) {
			return;
		}

		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => \Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema::IDENTIFIER,
				'namespace'       => self::NAMESPACE_ID,
				'data_callback'   => array( __CLASS__, 'get_cart_data' ),
				'schema_callback' => array( __CLASS__, 'get_cart_schema' ),
				'schema_type'     => ARRAY_A,
			)
		);

		woocommerce_store_api_register_update_callback(
			array(
				'namespace' => self::NAMESPACE_ID,
				'callback'  => array( __CLASS__, 'handle_cart_update' ),
			)
		);
	}

	/**
	 * Return current gift wrap state for Store API cart responses.
	 *
	 * @return array
	 */
	public static function get_cart_data() {
		return array(
			'enabled'   => PDGW_Cart::is_selected(),
			'message'   => PDGW_Cart::get_message(),
			'available' => PDGW_Cart::is_cart_eligible(),
			'fee_text'  => PDGW_Cart::get_formatted_fee_text(),
		);
	}

	/**
	 * Return JSON schema for Store API cart extension data.
	 *
	 * @return array
	 */
	public static function get_cart_schema() {
		return array(
			'enabled'   => array(
				'description' => __( 'Whether gift wrap is enabled for the current cart.', 'pd-digital-gift-wrap-for-woocommerce' ),
				'type'        => 'boolean',
				'readonly'    => true,
			),
			'message'   => array(
				'description' => __( 'Personal gift message for the current cart.', 'pd-digital-gift-wrap-for-woocommerce' ),
				'type'        => 'string',
				'readonly'    => true,
			),
			'available' => array(
				'description' => __( 'Whether the current cart is eligible for gift wrap.', 'pd-digital-gift-wrap-for-woocommerce' ),
				'type'        => 'boolean',
				'readonly'    => true,
			),
			'fee_text'  => array(
				'description' => __( 'Formatted gift wrap fee badge text.', 'pd-digital-gift-wrap-for-woocommerce' ),
				'type'        => 'string',
				'readonly'    => true,
			),
		);
	}

	/**
	 * Handle extensionCartUpdate requests from Cart/Checkout Blocks.
	 *
	 * @param array $data Payload sent from blocks client.
	 */
	public static function handle_cart_update( $data ) {
		if ( ! is_array( $data ) ) {
			return;
		}

		$enabled = ! empty( $data['enabled'] );
		$message = isset( $data['message'] ) ? sanitize_textarea_field( (string) $data['message'] ) : '';

		PDGW_Cart::set_state( $enabled, $message );
	}
}
