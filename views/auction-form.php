<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// Wrapped in an immediately-invoked closure so all the template variables
// below are function-scoped rather than file-global (the only value this
// view needs from its caller, GSADS_Auction_Controller::render_shortcode(),
// is $auction_id, passed in explicitly here).
( function ( $auction_id ) {

$is_reverse = GSADS_Auction_Helper::is_reverse( $auction_id );

$end_time      = GSADS_Auction_Helper::get_auction_end_time( $auction_id );
$is_unlimited  = GSADS_Auction_Helper::is_unlimited( $auction_id );
$has_started   = GSADS_Auction_Helper::has_auction_started( $auction_id );
$is_active     = GSADS_Auction_Helper::is_auction_active( $auction_id );
$current_bid   = GSADS_Auction_Helper::get_current_bid( $auction_id );
$current_bidder = GSADS_Auction_Helper::get_current_bidder_identity( $auction_id );
$start_price   = floatval( get_post_meta( $auction_id, '_glocalsaino_auction_start_price', true ) );
$step_amount   = floatval( get_post_meta( $auction_id, '_glocalsaino_auction_step_amount', true ) );
$remaining_sec = $end_time ? max( 0, $end_time - time() ) : 0;
$is_logged_in  = is_user_logged_in();

// Whether an add-on allows this specific auction to accept bids from visitors
// who aren't logged in (see the glocalsaino_bid_requires_login filter, also
// read in GSADS_Auction_Model::place_bid() — same filter, same default).
$can_bid_as_guest = ! $is_logged_in && ! apply_filters( 'glocalsaino_bid_requires_login', true, $auction_id, [] );

// Scheduled start time
$start_time      = GSADS_Auction_Helper::get_auction_start_time( $auction_id );
$start_remaining = ( $start_time && ! $has_started ) ? max( 0, $start_time - time() ) : 0;

// Instant-close price (buy-it-now for direct, direct-award for reverse)
$instant_price = floatval( get_post_meta( $auction_id, '_glocalsaino_auction_instant_price', true ) );

if ( $is_reverse ) {
    // Reverse auction: next offer must be lower than the current one (or below the start price if none yet)
    if ( $current_bid > 0 ) {
        $max_next_bid = $step_amount > 0 ? $current_bid - $step_amount : $current_bid - 0.01;
    } else {
        $max_next_bid = $start_price > 0 ? $start_price : 0;
    }
    $min_next_bid = $instant_price > 0 ? $instant_price : 0.01;
} else {
    // Direct auction: next bid must be higher than the current one (or at least the start price if none yet)
    $min_next_bid = ( $current_bid > 0 ) ? ( $current_bid + $step_amount ) : ( $start_price > 0 ? $start_price : 0.01 );
}
?>

<div class="gsads-auction-box">

    <!-- Status badge -->
    <div class="gsads-auction-status <?php echo esc_attr( GSADS_Auction_Helper::get_status_css_class( $auction_id ) ); ?>">
        <?php echo esc_html( GSADS_Auction_Helper::get_status_label( $auction_id ) ); ?>
    </div>

    <!-- Countdown to start (upcoming auction) -->
    <?php if ( ! $has_started && $start_time ) : ?>
    <div class="gsads-countdown gsads-start-countdown">
        <span class="gsads-label"><?php echo esc_html( GSADS_Auction_Helper::text( 'starts_in', __( 'Starts in:', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) ); ?></span>
        <span id="gsads-start-countdown-timer" data-start-remaining="<?php echo esc_attr( $start_remaining ); ?>">
            <?php echo esc_html( GSADS_Auction_Helper::format_countdown( $start_remaining ) ); ?>
        </span>
    </div>
    <div class="gsads-auction-start">
        <span class="gsads-label"><?php echo esc_html( GSADS_Auction_Helper::text( 'starts', __( 'Starts:', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) ); ?></span>
        <span><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $start_time ) ); ?></span>
    </div>
    <?php endif; ?>

    <!-- End date -->
    <?php if ( $end_time && $has_started ) : ?>
    <div class="gsads-auction-end">
        <span class="gsads-label"><?php echo esc_html( GSADS_Auction_Helper::text( 'closes', __( 'Closes:', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) ); ?></span>
        <span><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $end_time ) ); ?></span>
    </div>
    <?php endif; ?>

    <!-- Countdown timer -->
    <?php if ( $is_active && $end_time ) : ?>
    <div class="gsads-countdown">
        <span class="gsads-label"><?php echo esc_html( GSADS_Auction_Helper::text( 'time_remaining', __( 'Time remaining:', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) ); ?></span>
        <span id="gsads-countdown-timer" data-remaining="<?php echo esc_attr( $remaining_sec ); ?>">
            <?php echo esc_html( GSADS_Auction_Helper::get_time_remaining( $auction_id ) ); ?>
        </span>
    </div>
    <?php elseif ( $is_active && $is_unlimited && $has_started ) : ?>
    <div class="gsads-auction-end">
        <span class="gsads-label"><?php echo esc_html( GSADS_Auction_Helper::text( 'closes', __( 'Closes:', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) ); ?></span>
        <span><?php echo esc_html( GSADS_Auction_Helper::text( 'no_closing_date', __( 'No closing date', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) ); ?></span>
    </div>
    <?php endif; ?>

    <!-- Starting price (reverse only; direct auctions fold this into the "current bid" block below) -->
    <?php if ( $is_reverse && $start_price > 0 && ( $has_started || ! $start_time ) ) : ?>
    <div class="gsads-start-price">
        <span class="gsads-label"><?php echo esc_html( GSADS_Auction_Helper::text( 'starting_price', __( 'Starting price:', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) ); ?></span>
        <span><?php echo wp_kses_post( GSADS_Auction_Helper::format_price( $start_price ) ); ?></span>
    </div>
    <?php endif; ?>

    <!-- Current bid / starting price -->
    <?php if ( $has_started || ! $start_time ) : ?>
    <div class="gsads-current-bid">
        <?php if ( $current_bid > 0 ) : ?>
            <span class="gsads-label">
                <?php echo $is_reverse
                    ? esc_html( GSADS_Auction_Helper::text( 'best_offer', __( 'Best offer:', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) )
                    : esc_html( GSADS_Auction_Helper::text( 'current_bid_label', __( 'Current bid:', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) );
                ?>
            </span>
            <span id="gsads-current-bid-amount"><?php echo wp_kses_post( GSADS_Auction_Helper::format_price( $current_bid ) ); ?></span>
            <?php if ( $current_bidder && '' !== $current_bidder['name'] ) : ?>
                <span class="gsads-bid-user">
                    <?php echo esc_html( sprintf(
                        /* translators: %s: bidder display name */
                        GSADS_Auction_Helper::text( 'bid_by', __( 'by %s', 'glocalsaino-auctions-displayed-by-shortcodes' ) ),
                        $current_bidder['name']
                    ) ); ?>
                </span>
            <?php endif; ?>
        <?php elseif ( $is_reverse ) : ?>
            <span class="gsads-label"><?php echo esc_html( GSADS_Auction_Helper::text( 'best_offer', __( 'Best offer:', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) ); ?></span>
            <span id="gsads-current-bid-amount">
                <?php echo esc_html( GSADS_Auction_Helper::text( 'no_offers_yet', __( 'No offers yet', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) ); ?>
            </span>
        <?php else : ?>
            <span class="gsads-label"><?php echo esc_html( GSADS_Auction_Helper::text( 'starting_price', __( 'Starting price:', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) ); ?></span>
            <span id="gsads-current-bid-amount">
                <?php echo $start_price > 0
                    ? wp_kses_post( GSADS_Auction_Helper::format_price( $start_price ) )
                    : esc_html( GSADS_Auction_Helper::text( 'no_minimum', __( 'No minimum', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) );
                ?>
            </span>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Instant-close price -->
    <?php if ( $is_active && $instant_price > 0 ) : ?>
    <div class="gsads-instant-price">
        <span class="gsads-label">
            <?php echo $is_reverse
                ? esc_html( GSADS_Auction_Helper::text( 'direct_award_price', __( 'Direct-award price:', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) )
                : esc_html( GSADS_Auction_Helper::text( 'buy_it_now', __( 'Buy it now:', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) );
            ?>
        </span>
        <span><?php echo wp_kses_post( GSADS_Auction_Helper::format_price( $instant_price ) ); ?></span>
    </div>
    <?php endif; ?>

    <!-- Minimum step hint -->
    <?php if ( $step_amount > 0 && $is_active ) : ?>
    <div class="gsads-min-increment">
        <?php if ( $is_reverse ) : ?>
            <?php echo wp_kses_post( sprintf(
                /* translators: %s: minimum decrease formatted as price */
                GSADS_Auction_Helper::text( 'min_decrease', __( 'Minimum decrease per offer: %s', 'glocalsaino-auctions-displayed-by-shortcodes' ) ),
                GSADS_Auction_Helper::format_price( $step_amount )
            ) ); ?>
        <?php else : ?>
            <?php echo wp_kses_post( sprintf(
                /* translators: %s: minimum increment formatted as price */
                GSADS_Auction_Helper::text( 'min_increment', __( 'Minimum increment: %s', 'glocalsaino-auctions-displayed-by-shortcodes' ) ),
                GSADS_Auction_Helper::format_price( $step_amount )
            ) ); ?>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Bid form or messages -->
    <?php if ( $is_active ) : ?>

        <?php if ( $is_logged_in || $can_bid_as_guest ) : ?>
        <h4 class="gsads-form-heading">
            <?php echo $is_reverse
                ? esc_html( GSADS_Auction_Helper::text( 'offer_form', __( 'Offer form', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) )
                : esc_html( GSADS_Auction_Helper::text( 'bid_form', __( 'Bid form', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) );
            ?>
        </h4>
        <form id="gsads-auction-form">
            <input type="hidden" name="product_id" value="<?php echo esc_attr( $auction_id ); ?>">
            <input type="hidden" name="action" value="glocalsaino_place_bid">

            <?php
            /**
             * Fires inside the bid form, before the amount input — add-ons use
             * this to inject guest name/email fields (when !$is_logged_in) and
             * a deposit disclosure/acknowledgement checkbox. No JS change is
             * needed: assets/js/auction.js submits the form via $form.serialize(),
             * so any <input name="..."> added here reaches handle_bid() as long
             * as it's also pulled out of $_POST via the glocalsaino_bid_request_data
             * filter (core no longer whitelists $_POST beyond product_id/bid_amount).
             *
             * @param int  $auction_id
             * @param bool $is_logged_in
             */
            do_action( 'glocalsaino_bid_form_fields', $auction_id, $is_logged_in );
            ?>

            <div class="gsads-bid-input-wrap">
                <label for="gsads-bid-amount">
                    <?php echo $is_reverse
                        ? esc_html( GSADS_Auction_Helper::text( 'your_offer', __( 'Your offer:', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) )
                        : esc_html( GSADS_Auction_Helper::text( 'your_bid', __( 'Your bid:', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) );
                    ?>
                </label>
                <?php if ( $is_reverse ) : ?>
                <input
                    type="number"
                    id="gsads-bid-amount"
                    name="bid_amount"
                    step="0.01"
                    <?php if ( $min_next_bid > 0 ) : ?>min="<?php echo esc_attr( number_format( $min_next_bid, 2, '.', '' ) ); ?>"<?php endif; ?>
                    <?php if ( $max_next_bid > 0 ) : ?>max="<?php echo esc_attr( number_format( $max_next_bid, 2, '.', '' ) ); ?>"<?php endif; ?>
                    placeholder="<?php echo $max_next_bid > 0 ? esc_attr( number_format( $max_next_bid, 2, '.', '' ) ) : ''; ?>"
                    required
                >
                <?php else : ?>
                <input
                    type="number"
                    id="gsads-bid-amount"
                    name="bid_amount"
                    step="0.01"
                    min="<?php echo esc_attr( number_format( $min_next_bid, 2, '.', '' ) ); ?>"
                    placeholder="<?php echo esc_attr( number_format( $min_next_bid, 2, '.', '' ) ); ?>"
                    required
                >
                <?php endif; ?>
            </div>

            <button type="submit" class="button gsads-bid-btn">
                <?php echo $is_reverse
                    ? esc_html( GSADS_Auction_Helper::text( 'button_offer', __( 'Offer', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) )
                    : esc_html( GSADS_Auction_Helper::text( 'button_bid', __( 'Bid', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) );
                ?>
            </button>

            <?php if ( $instant_price > 0 && ( ! $is_reverse || ! $current_bid || $current_bid > $instant_price ) ) : ?>
            <button
                type="button"
                class="button gsads-instant-btn"
                data-instant="<?php echo esc_attr( number_format( $instant_price, 2, '.', '' ) ); ?>"
            >
                <?php if ( $is_reverse ) : ?>
                    <?php echo wp_kses_post( sprintf(
                        /* translators: %s: direct award price formatted */
                        GSADS_Auction_Helper::text( 'direct_award_at', __( 'Direct award at %s', 'glocalsaino-auctions-displayed-by-shortcodes' ) ),
                        GSADS_Auction_Helper::format_price( $instant_price )
                    ) ); ?>
                <?php else : ?>
                    <?php echo wp_kses_post( sprintf(
                        /* translators: %s: buy-it-now price formatted */
                        GSADS_Auction_Helper::text( 'buy_now_for', __( 'Buy now for %s', 'glocalsaino-auctions-displayed-by-shortcodes' ) ),
                        GSADS_Auction_Helper::format_price( $instant_price )
                    ) ); ?>
                <?php endif; ?>
            </button>
            <?php endif; ?>

            <div class="gsads-bid-response" aria-live="polite"></div>
        </form>

        <?php else : ?>
        <p class="gsads-login-notice">
            <?php echo wp_kses_post( sprintf(
                /* translators: %s: login URL */
                GSADS_Auction_Helper::text( 'login_notice', __( '<a href="%s">Log in</a> to take part in this auction.', 'glocalsaino-auctions-displayed-by-shortcodes' ) ),
                esc_url( wp_login_url( get_permalink() ) )
            ) ); ?>
        </p>
        <?php endif; ?>

    <?php elseif ( ! $is_active && $has_started ) : ?>
    <p class="gsads-auction-closed">
        <?php echo $is_reverse
            ? esc_html( GSADS_Auction_Helper::text( 'closed_reverse', __( 'This auction has closed. Offers are no longer accepted.', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) )
            : esc_html( GSADS_Auction_Helper::text( 'closed_direct', __( 'This auction has closed. Bids are no longer accepted.', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) );
        ?>
    </p>
    <?php endif; ?>

</div><!-- .gsads-auction-box -->
<?php
} )( $auction_id );
