<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * Removes all plugin options. Does NOT delete auction/bid posts or their meta
 * so that historical data is preserved if the plugin is reinstalled later.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// WordPress loads this file directly instead of the main plugin file, so the
// Freemius SDK has to be bootstrapped here too before firing its uninstall event.
require_once __DIR__ . '/includes/freemius-loader.php';
gsads_fs()->_uninstall_plugin_event();

// General settings
delete_option( 'glocalsaino_auction_currency_symbol' );
delete_option( 'glocalsaino_auction_currency_position' );
delete_option( 'glocalsaino_auction_reminder_minutes' );
delete_option( 'glocalsaino_auction_email_format' );
delete_option( 'glocalsaino_auction_custom_css' );
delete_option( 'glocalsaino_auction_text_overrides' );

// Appearance: color pickers
delete_option( 'glocalsaino_auction_style_box_bg' );
delete_option( 'glocalsaino_auction_style_text_color' );
delete_option( 'glocalsaino_auction_style_accent_color' );
delete_option( 'glocalsaino_auction_style_button_bg' );
delete_option( 'glocalsaino_auction_style_button_text' );

// Payment: bank transfer details
delete_option( 'glocalsaino_auction_payment_beneficiary' );
delete_option( 'glocalsaino_auction_payment_iban' );
delete_option( 'glocalsaino_auction_payment_bic' );
delete_option( 'glocalsaino_auction_payment_bank_name' );
delete_option( 'glocalsaino_auction_payment_notes' );

// Email templates
$gsads_email_types = [
    'bid_confirmation',
    'bid_admin',
    'bid_outbid',
    'end_winner',
    'end_admin',
    'reminder',
];

foreach ( $gsads_email_types as $type ) {
    delete_option( 'glocalsaino_auction_email_' . $type . '_subject' );
    delete_option( 'glocalsaino_auction_email_' . $type . '_body' );
}
