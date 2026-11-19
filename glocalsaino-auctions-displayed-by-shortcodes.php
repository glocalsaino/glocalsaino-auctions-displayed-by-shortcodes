<?php
/**
 * Plugin Name: GlocalSaino Auctions Displayed by Shortcodes
 * Plugin URI:  https://glocalsaino.com/auctionsdisplayedbyshortcodes/
 * Description: Run direct and reverse auctions independently of any product page. Insert the [glocalsaino_auction] shortcode into any page or post to display the bid box.
 * Version:     1.4.1
 * License:     GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Author:      Glocal Saino
 * Author URI:  https://glocalsaino.com/
 * Requires PHP: 7.2
 * Requires at least: 6.0
 * Tested up to: 7.1
 * Text Domain: glocalsaino-auctions-displayed-by-shortcodes
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'GSADS_PATH', plugin_dir_path( __FILE__ ) );
define( 'GSADS_URL',  plugin_dir_url( __FILE__ ) );

// Translations are loaded automatically by WordPress since 4.6 for
// WordPress.org-hosted plugins (matched by this plugin's Text Domain /
// Domain Path headers above) — no load_plugin_textdomain() call needed.

// -------------------------------------------------------------------------
// Boot plugin
// -------------------------------------------------------------------------

add_action( 'plugins_loaded', function () {
    require_once GSADS_PATH . 'includes/class-gsads-auction-helper.php';
    require_once GSADS_PATH . 'includes/class-gsads-settings.php';
    require_once GSADS_PATH . 'models/class-gsads-auction-model.php';
    require_once GSADS_PATH . 'controllers/class-gsads-auction-controller.php';

    new GSADS_Settings();
    new GSADS_Auction_Controller();
} );

// -------------------------------------------------------------------------
// Custom post type: glocalsaino_bid
// -------------------------------------------------------------------------

add_action( 'init', function () {
    register_post_type( 'glocalsaino_bid', [
        'labels' => [
            'name'          => __( 'Bids', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'singular_name' => __( 'Bid', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'add_new_item'  => __( 'Add Bid', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'edit_item'     => __( 'Edit Bid', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'new_item'      => __( 'New Bid', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'view_item'     => __( 'View Bid', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'search_items'  => __( 'Search Bids', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'not_found'     => __( 'No bids found', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'menu_name'     => __( 'Auction Bids', 'glocalsaino-auctions-displayed-by-shortcodes' ),
        ],
        'public'          => false,
        'show_ui'         => true,
        'show_in_menu'    => 'edit.php?post_type=glocalsaino_auction',
        'supports'        => [ 'title' ],
        'capability_type' => 'post',
        'capabilities'    => [ 'create_posts' => 'do_not_allow' ],
        'map_meta_cap'    => true,
    ] );
} );

// -------------------------------------------------------------------------
// Admin columns for glocalsaino_bid list
// -------------------------------------------------------------------------

add_filter( 'manage_glocalsaino_bid_posts_columns', function ( $_columns ) {
    return [
        'cb'          => '<input type="checkbox" />',
        'title'       => __( 'Title', 'glocalsaino-auctions-displayed-by-shortcodes' ),
        'bid_amount'  => __( 'Amount', 'glocalsaino-auctions-displayed-by-shortcodes' ),
        'bid_user'    => __( 'User', 'glocalsaino-auctions-displayed-by-shortcodes' ),
        'bid_product' => __( 'Auction', 'glocalsaino-auctions-displayed-by-shortcodes' ),
        'date'        => __( 'Date', 'glocalsaino-auctions-displayed-by-shortcodes' ),
    ];
} );

add_action( 'manage_glocalsaino_bid_posts_custom_column', function ( $column, $post_id ) {
    switch ( $column ) {
        case 'bid_amount':
            echo wp_kses_post( GSADS_Auction_Helper::format_price( get_post_meta( $post_id, 'glocalsaino_bid_amount', true ) ) );
            break;
        case 'bid_user':
            $user_id     = intval( get_post_meta( $post_id, 'glocalsaino_bid_user_id', true ) );
            $guest_name  = get_post_meta( $post_id, 'glocalsaino_bid_guest_name', true );
            $guest_email = get_post_meta( $post_id, 'glocalsaino_bid_guest_email', true );
            $bidder      = GSADS_Auction_Helper::get_bidder_identity( $user_id, $guest_name, $guest_email );
            echo ( $bidder && '' !== $bidder['name'] ) ? esc_html( $bidder['name'] ) : esc_html__( 'Unknown', 'glocalsaino-auctions-displayed-by-shortcodes' );
            break;
        case 'bid_product':
            $product_id = get_post_meta( $post_id, 'glocalsaino_bid_product_id', true );
            echo $product_id ? esc_html( get_the_title( $product_id ) ) : '—';
            break;
    }
}, 10, 2 );

// -------------------------------------------------------------------------
// WP-Cron: auction end — notify winner and admin
// -------------------------------------------------------------------------

add_action( 'glocalsaino_auction_end', function ( $auction_id ) {
    if ( ! class_exists( 'GSADS_Settings' ) || get_post_type( $auction_id ) !== 'glocalsaino_auction' ) {
        return;
    }

    $winning_bid = floatval( get_post_meta( $auction_id, '_glocalsaino_current_bid', true ) );
    $winner      = GSADS_Auction_Helper::get_current_bidder_identity( $auction_id );

    $product_name = get_the_title( $auction_id );
    $product_url  = get_post_meta( $auction_id, '_glocalsaino_auction_public_url', true );
    $admin_email  = get_option( 'admin_email' );
    $site_name    = get_bloginfo( 'name' );

    $base_placeholders = [
        'site_name'    => $site_name,
        'product_name' => $product_name,
        'product_url'  => $product_url,
        'bid_amount'   => GSADS_Auction_Helper::price_for_email( $winning_bid ),
    ];

    if ( $winner && $winning_bid > 0 ) {
        $placeholders = array_merge( $base_placeholders, [
            'winner_name'  => $winner['name'],
            'winner_email' => $winner['email'],
        ] );

        // Email to winner — includes payment instructions (which side of
        // the transfer the site is on depends on the auction type).
        $winner_placeholders = array_merge( $placeholders, [
            'payment_instructions' => GSADS_Settings::payment_instructions( GSADS_Auction_Helper::is_reverse( $auction_id ) ),
        ] );
        GSADS_Settings::send( $winner['email'], 'end_winner', $winner_placeholders );

        // Email to admin
        GSADS_Settings::send( $admin_email, 'end_admin', $placeholders );
    } else {
        // No bids — notify admin only
        $placeholders = array_merge( $base_placeholders, [
            'winner_name'  => '—',
            'winner_email' => '—',
        ] );
        GSADS_Settings::send( $admin_email, 'end_admin', $placeholders );
    }

    update_post_meta( $auction_id, '_glocalsaino_auction_ended', 1 );
} );

// -------------------------------------------------------------------------
// WP-Cron: reminder — notify all bidders and admin
// -------------------------------------------------------------------------

add_action( 'glocalsaino_auction_reminder', function ( $auction_id ) {
    if ( ! class_exists( 'GSADS_Settings' ) || get_post_type( $auction_id ) !== 'glocalsaino_auction' ) {
        return;
    }

    $product_name  = get_the_title( $auction_id );
    $product_url   = get_post_meta( $auction_id, '_glocalsaino_auction_public_url', true );
    $end_time      = GSADS_Auction_Helper::get_auction_end_time( $auction_id );
    $current_bid   = GSADS_Auction_Helper::get_current_bid( $auction_id );
    $admin_email   = get_option( 'admin_email' );
    $site_name     = get_bloginfo( 'name' );

    $base_placeholders = [
        'site_name'    => $site_name,
        'product_name' => $product_name,
        'product_url'  => $product_url,
        'bid_amount'   => $current_bid > 0 ? GSADS_Auction_Helper::price_for_email( $current_bid ) : __( 'No bids yet', 'glocalsaino-auctions-displayed-by-shortcodes' ),
        'end_date'     => wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $end_time ),
    ];

    // Collect all unique bidders for this auction
    $bids = get_posts( [
        'post_type'      => 'glocalsaino_bid',
        'posts_per_page' => -1,
        'meta_query'     => [ [ 'key' => 'glocalsaino_bid_product_id', 'value' => $auction_id ] ],
    ] );

    $notified = []; // track emails already sent

    foreach ( $bids as $bid ) {
        $uid         = intval( get_post_meta( $bid->ID, 'glocalsaino_bid_user_id', true ) );
        $guest_name  = get_post_meta( $bid->ID, 'glocalsaino_bid_guest_name', true );
        $guest_email = get_post_meta( $bid->ID, 'glocalsaino_bid_guest_email', true );

        $bidder = GSADS_Auction_Helper::get_bidder_identity( $uid, $guest_name, $guest_email );
        if ( ! $bidder || empty( $bidder['email'] ) || in_array( $bidder['email'], $notified, true ) ) continue;
        $notified[] = $bidder['email'];

        $placeholders = array_merge( $base_placeholders, [ 'bidder_name' => $bidder['name'] ] );
        GSADS_Settings::send( $bidder['email'], 'reminder', $placeholders );
    }

    // Also notify admin if not already in the list
    if ( ! in_array( $admin_email, $notified, true ) ) {
        $placeholders = array_merge( $base_placeholders, [ 'bidder_name' => __( 'Administrator', 'glocalsaino-auctions-displayed-by-shortcodes' ) ] );
        GSADS_Settings::send( $admin_email, 'reminder', $placeholders );
    }
} );
