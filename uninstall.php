<?php
/**
 * Uninstall script for PD Digital Gift Wrap & Gift Message for WooCommerce.
 *
 * @package PDGW_Gift_Wrap
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$pdgw_delete_data = get_option( 'pdgw_delete_data_on_uninstall', 'no' );

if ( 'yes' === $pdgw_delete_data ) {
	$pdgw_options = array(
		'pdgw_enabled',
		'pdgw_fee',
		'pdgw_taxable',
		'pdgw_tax_class',
		'pdgw_enable_message',
		'pdgw_message_max_length',
		'pdgw_exclude_virtual',
		'pdgw_show_on_cart',
		'pdgw_show_on_checkout',
		'pdgw_checkbox_label',
		'pdgw_fee_label',
		'pdgw_message_label',
		'pdgw_message_placeholder',
		'pdgw_image_id',
		'pdgw_delete_data_on_uninstall',
		'pdgw_welcome_notice_pending',
	);

	foreach ( $pdgw_options as $pdgw_option ) {
		delete_option( $pdgw_option );
	}
}
