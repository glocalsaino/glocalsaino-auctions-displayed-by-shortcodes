<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// Wrapped in an immediately-invoked closure so all the template variables
// below are function-scoped rather than file-global (the only value this
// view needs from its caller, GSADS_Auction_Controller::render_shortcode(),
// is $auction_id, passed in explicitly here).
( function ( $auction_id ) {

$bids = get_posts( [
    'post_type'      => 'glocalsaino_bid',
    'meta_query'     => [
        [
            'key'     => 'glocalsaino_bid_product_id',
            'value'   => $auction_id,
            'compare' => '=',
        ],
    ],
    'orderby'        => 'meta_value_num',
    'meta_key'       => 'glocalsaino_bid_time',
    'order'          => 'DESC',
    'posts_per_page' => 10,
] );

if ( $bids ) : ?>
    <h3><?php echo esc_html( GSADS_Auction_Helper::text( 'bid_history_heading', __( 'Bid history', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) ); ?></h3>
    <ul class="gsads-bid-list">
        <?php foreach ( $bids as $bid ) :
            $amount      = get_post_meta( $bid->ID, 'glocalsaino_bid_amount', true );
            $uid         = get_post_meta( $bid->ID, 'glocalsaino_bid_user_id', true );
            $guest_name  = get_post_meta( $bid->ID, 'glocalsaino_bid_guest_name', true );
            $guest_email = get_post_meta( $bid->ID, 'glocalsaino_bid_guest_email', true );
            $time        = get_post_meta( $bid->ID, 'glocalsaino_bid_time', true );

            $bidder       = GSADS_Auction_Helper::get_bidder_identity( $uid, $guest_name, $guest_email );
            $display_name = ( $bidder && '' !== $bidder['name'] ) ? esc_html( $bidder['name'] ) : esc_html( GSADS_Auction_Helper::text( 'unknown_user', __( 'Unknown user', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) );

            $formatted_time = $time
                ? esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $time ) )
                : esc_html( GSADS_Auction_Helper::text( 'unknown_date', __( 'Unknown date', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) );
            ?>
            <li>
                <?php echo wp_kses_post( sprintf(
                    /* translators: 1: bidder name, 2: bid amount, 3: date/time */
                    GSADS_Auction_Helper::text( 'bid_history_row', __( '%1$s bid %2$s on %3$s', 'glocalsaino-auctions-displayed-by-shortcodes' ) ),
                    $display_name,
                    GSADS_Auction_Helper::format_price( $amount ),
                    $formatted_time
                ) ); ?>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<?php
} )( $auction_id );
