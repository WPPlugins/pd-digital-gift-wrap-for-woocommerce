<?php
/**
 * Cart, session state, eligibility, and fee calculation for PD Digital Gift Wrap.
 *
 * @package PDGW_Gift_Wrap
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PDGW_Cart
 */
class PDGW_Cart {

	/**
	 * Session key for gift wrap toggle.
	 */
	const SESSION_ENABLED_KEY = 'pdgw_gift_wrap_enabled';

	/**
	 * Session key for gift message text.
	 */
	const SESSION_MESSAGE_KEY = 'pdgw_gift_wrap_message';

	/**
	 * Register cart hooks.
	 */
	public static function init() {
		add_action( 'woocommerce_cart_calculate_fees', array( __CLASS__, 'add_gift_wrap_fee' ), 20 );
		add_action( 'woocommerce_cart_emptied', array( __CLASS__, 'clear_session' ) );
	}

	/**
	 * Check if the current cart is eligible for gift wrapping.
	 *
	 * @param WC_Cart|null $cart Optional cart instance.
	 * @return bool
	 */
	public static function is_cart_eligible( $cart = null ) {
		if ( ! PDGW_Settings::is_enabled() ) {
			return false;
		}

		if ( null === $cart && function_exists( 'WC' ) && WC()->cart ) {
			$cart = WC()->cart;
		}

		if ( ! $cart || $cart->is_empty() ) {
			return false;
		}

		if ( ! PDGW_Settings::exclude_virtual_carts() ) {
			return true;
		}

		// Eligible if at least one item in the cart is physical (not virtual).
		foreach ( $cart->get_cart() as $cart_item ) {
			$product = isset( $cart_item['data'] ) ? $cart_item['data'] : null;
			if ( $product instanceof WC_Product && ! $product->is_virtual() ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check whether gift wrap is currently selected in the customer's session.
	 *
	 * @return bool
	 */
	public static function is_selected() {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return false;
		}
		return 'yes' === WC()->session->get( self::SESSION_ENABLED_KEY, 'no' );
	}

	/**
	 * Get the current gift message from the customer's session.
	 *
	 * @return string
	 */
	public static function get_message() {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return '';
		}
		return (string) WC()->session->get( self::SESSION_MESSAGE_KEY, '' );
	}

	/**
	 * Sanitize a gift message according to the configured character limit.
	 *
	 * @param string $raw_message Raw message input.
	 * @return string
	 */
	public static function sanitize_message( $raw_message ) {
		$message = sanitize_textarea_field( (string) $raw_message );
		$message = trim( $message );
		$max_len = PDGW_Settings::get_message_max_length();

		if ( function_exists( 'mb_substr' ) ) {
			$message = mb_substr( $message, 0, $max_len );
		} else {
			$message = substr( $message, 0, $max_len );
		}

		return $message;
	}

	/**
	 * Persist gift wrap selection and message into the WooCommerce session.
	 *
	 * @param bool   $enabled Whether gift wrap is enabled.
	 * @param string $message Optional gift message.
	 */
	public static function set_state( $enabled, $message = '' ) {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return;
		}

		$is_enabled = (bool) $enabled;
		WC()->session->set( self::SESSION_ENABLED_KEY, $is_enabled ? 'yes' : 'no' );

		if ( $is_enabled && PDGW_Settings::is_message_enabled() ) {
			WC()->session->set( self::SESSION_MESSAGE_KEY, self::sanitize_message( $message ) );
		} elseif ( ! $is_enabled ) {
			WC()->session->set( self::SESSION_MESSAGE_KEY, '' );
		}
	}

	/**
	 * Clear gift wrap state from the WooCommerce session.
	 */
	public static function clear_session() {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return;
		}

		WC()->session->__unset( self::SESSION_ENABLED_KEY );
		WC()->session->__unset( self::SESSION_MESSAGE_KEY );
	}

	/**
	 * Format the fee badge text shown next to the checkbox (e.g. "+3,50 €" or "Free").
	 *
	 * @return string Plain text string (safe for JS and HTML escaping).
	 */
	public static function get_formatted_fee_text() {
		$fee = PDGW_Settings::get_fee();
		if ( $fee <= 0 ) {
			return __( 'Free', 'pd-digital-gift-wrap-for-woocommerce' );
		}

		$display_fee = $fee;

		// Respect WooCommerce tax display setting in Cart/Checkout when fee is taxable.
		if ( PDGW_Settings::is_taxable() && wc_tax_enabled() && function_exists( 'WC' ) && WC()->cart ) {
			$tax_display = WC()->cart->get_tax_price_display_mode();
			if ( 'incl' === $tax_display ) {
				$tax_rates = WC_Tax::get_rates( PDGW_Settings::get_tax_class() );
				$taxes     = WC_Tax::calc_tax( $fee, $tax_rates, false );
				$display_fee = $fee + array_sum( $taxes );
			}
		}

		$formatted = html_entity_decode( wp_strip_all_tags( wc_price( $display_fee ) ), ENT_QUOTES, 'UTF-8' );
		return '+' . $formatted;
	}

	/**
	 * Add the gift wrap fee to the cart when selected and eligible.
	 *
	 * @param WC_Cart $cart WooCommerce cart object.
	 */
	public static function add_gift_wrap_fee( $cart ) {
		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			return;
		}

		if ( ! self::is_cart_eligible( $cart ) ) {
			return;
		}

		if ( ! self::is_selected() ) {
			return;
		}

		$fee = PDGW_Settings::get_fee();
		if ( $fee <= 0 ) {
			return;
		}

		$cart->add_fee(
			PDGW_Settings::get_fee_label(),
			$fee,
			PDGW_Settings::is_taxable(),
			PDGW_Settings::get_tax_class()
		);
	}
}
