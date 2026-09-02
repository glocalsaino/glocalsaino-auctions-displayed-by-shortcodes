<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// Wrapped in an immediately-invoked closure so all the template variables
// below are function-scoped rather than file-global — see auction-form.php
// for the same pattern. $auction_id is set per iteration by the including
// auction-gallery.php loop.
( function ( $auction_id ) {

$is_reverse   = GSADS_Auction_Helper::is_reverse( $auction_id );
$current_bid  = GSADS_Auction_Helper::get_current_bid( $auction_id );
$start_price  = floatval( get_post_meta( $auction_id, '_glocalsaino_auction_start_price', true ) );
$end_time     = GSADS_Auction_Helper::get_auction_end_time( $auction_id );
$is_unlimited = GSADS_Auction_Helper::is_unlimited( $auction_id );
$public_url   = get_post_meta( $auction_id, '_glocalsaino_auction_public_url', true );

$amount_value = $current_bid > 0 ? $current_bid : $start_price;
$amount_label = $current_bid > 0
    ? ( $is_reverse
        ? GSADS_Auction_Helper::text( 'best_offer', __( 'Best offer:', 'glocalsaino-auctions-displayed-by-shortcodes' ) )
        : GSADS_Auction_Helper::text( 'current_bid_label', __( 'Current bid:', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) )
    : GSADS_Auction_Helper::text( 'starting_price', __( 'Starting price:', 'glocalsaino-auctions-displayed-by-shortcodes' ) );
?>

<div class="gsads-gallery-card">
    <div class="gsads-gallery-card-image">
        <?php if ( has_post_thumbnail( $auction_id ) ) : ?>
            <?php echo wp_kses_post( get_the_post_thumbnail( $auction_id, 'medium' ) ); ?>
        <?php else : ?>
            <div class="gsads-gallery-card-placeholder" aria-hidden="true"></div>
        <?php endif; ?>
    </div>
    <div class="gsads-gallery-card-body">
        <h3 class="gsads-gallery-card-title"><?php echo esc_html( get_the_title( $auction_id ) ); ?></h3>

        <div class="gsads-auction-status <?php echo esc_attr( GSADS_Auction_Helper::get_status_css_class( $auction_id ) ); ?>">
            <?php echo esc_html( GSADS_Auction_Helper::get_status_label( $auction_id ) ); ?>
        </div>

        <?php
        /**
         * Fires right after the status badge on each gallery card — add-ons
         * use this to render extra badges (e.g. "Guests allowed", "Deposit
         * required") without overriding this whole template.
         *
         * @param int $auction_id
         */
        do_action( 'glocalsaino_gallery_card_badges', $auction_id );
        ?>

        <?php if ( $amount_value > 0 ) : ?>
        <div class="gsads-gallery-card-amount">
            <span class="gsads-label"><?php echo esc_html( $amount_label ); ?></span>
            <span><?php echo wp_kses_post( GSADS_Auction_Helper::format_price( $amount_value ) ); ?></span>
        </div>
        <?php endif; ?>

        <?php if ( $end_time ) : ?>
        <div class="gsads-gallery-card-closes">
            <span class="gsads-label"><?php echo esc_html( GSADS_Auction_Helper::text( 'closes', __( 'Closes:', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) ); ?></span>
            <span><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $end_time ) ); ?></span>
        </div>
        <?php elseif ( $is_unlimited ) : ?>
        <div class="gsads-gallery-card-closes">
            <span class="gsads-label"><?php echo esc_html( GSADS_Auction_Helper::text( 'closes', __( 'Closes:', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) ); ?></span>
            <span><?php echo esc_html( GSADS_Auction_Helper::text( 'no_closing_date', __( 'No closing date', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) ); ?></span>
        </div>
        <?php endif; ?>

        <?php if ( $public_url ) : ?>
        <a class="button gsads-gallery-card-btn" href="<?php echo esc_url( $public_url ); ?>">
            <?php echo esc_html( GSADS_Auction_Helper::text( 'view_auction', __( 'View Auction', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) ); ?>
        </a>
        <?php endif; ?>
    </div>
</div>
<?php
} )( $auction_id );
