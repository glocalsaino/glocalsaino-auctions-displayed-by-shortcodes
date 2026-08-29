<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class GSADS_Auction_Model {

    public function place_bid( $data ) {
        $auction_id = intval( $data['product_id'] );
        $bid_amount = floatval( $data['bid_amount'] );
        $user_id    = get_current_user_id();

        // Authentication check
        if ( ! $user_id ) {
            return [
                'success' => false,
                'message' => __( 'You must be logged in to bid.', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            ];
        }

        // Auction must be active
        if ( ! GSADS_Auction_Helper::is_auction_active( $auction_id ) ) {
            return [
                'success' => false,
                'message' => __( 'This auction has ended. Bids are no longer accepted.', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            ];
        }

        $is_reverse    = GSADS_Auction_Helper::is_reverse( $auction_id );
        $current_bid   = floatval( get_post_meta( $auction_id, '_glocalsaino_current_bid', true ) );
        $start_price   = floatval( get_post_meta( $auction_id, '_glocalsaino_auction_start_price', true ) );
        $step_amount   = floatval( get_post_meta( $auction_id, '_glocalsaino_auction_step_amount', true ) );
        $instant_price = floatval( get_post_meta( $auction_id, '_glocalsaino_auction_instant_price', true ) );

        $max_next_bid = null;
        $min_next_bid = null;

        if ( $is_reverse ) {
            $error = $this->validate_reverse_bid( $bid_amount, $current_bid, $start_price, $step_amount, $instant_price );
            if ( $error ) {
                return [ 'success' => false, 'message' => $error ];
            }
            $max_next_bid = $step_amount > 0 ? $bid_amount - $step_amount : $bid_amount - 0.01;
            if ( $instant_price > 0 ) {
                $max_next_bid = max( $max_next_bid, $instant_price );
            }
        } else {
            $error = $this->validate_direct_bid( $bid_amount, $current_bid, $start_price, $step_amount );
            if ( $error ) {
                return [ 'success' => false, 'message' => $error ];
            }
            $min_next_bid = $step_amount > 0 ? $bid_amount + $step_amount : $bid_amount + 0.01;
        }

        // Snapshot previous winner before overwriting
        $prev_user_id = intval( get_post_meta( $auction_id, '_glocalsaino_current_bid_user', true ) );

        // Save bid post
        $bid_post_id = wp_insert_post( [
            'post_type'   => 'glocalsaino_bid',
            /* translators: 1: user ID, 2: auction ID */
            'post_title'  => sanitize_text_field( sprintf( __( 'Bid by user %1$d on auction %2$d', 'glocalsaino-auctions-displayed-by-shortcodes' ), $user_id, $auction_id ) ),
            'post_status' => 'publish',
        ] );

        if ( is_wp_error( $bid_post_id ) ) {
            return [
                'success' => false,
                'message' => __( 'Could not save your bid. Please try again.', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            ];
        }

        update_post_meta( $bid_post_id, 'glocalsaino_bid_amount', $bid_amount );
        update_post_meta( $bid_post_id, 'glocalsaino_bid_user_id', $user_id );
        update_post_meta( $bid_post_id, 'glocalsaino_bid_product_id', $auction_id );
        update_post_meta( $bid_post_id, 'glocalsaino_bid_time', current_time( 'timestamp' ) );

        // Update auction's current bid
        update_post_meta( $auction_id, '_glocalsaino_current_bid', $bid_amount );
        update_post_meta( $auction_id, '_glocalsaino_current_bid_user', $user_id );

        // Bid history
        GSADS_Auction_Helper::add_bid_to_history( $auction_id, $user_id, $bid_amount );

        // Instant close: buy-it-now (direct) reached/exceeded, or direct-award (reverse) matched exactly
        $auction_ended = false;
        if ( $instant_price > 0 ) {
            $instant_hit = $is_reverse
                ? abs( $bid_amount - $instant_price ) < 0.001
                : $bid_amount >= $instant_price;

            if ( $instant_hit ) {
                wp_clear_scheduled_hook( 'glocalsaino_auction_end', [ $auction_id ] );
                wp_clear_scheduled_hook( 'glocalsaino_auction_reminder', [ $auction_id ] );
                update_post_meta( $auction_id, '_glocalsaino_auction_end_time', time() );
                update_post_meta( $auction_id, '_glocalsaino_auction_ended', 1 );
                do_action( 'glocalsaino_auction_end', $auction_id );
                $auction_ended = true;
            }
        }

        // Emails
        $this->notify_bidder_confirmation( $auction_id, $user_id, $bid_amount );
        $this->notify_outbid( $prev_user_id, $user_id, $auction_id, $bid_amount );
        $this->notify_admin_bid( $auction_id, $user_id, $bid_amount );

        $response = [
            'success'        => true,
            'message'        => $is_reverse
                ? __( 'Your offer has been placed!', 'glocalsaino-auctions-displayed-by-shortcodes' )
                : __( 'Your bid has been placed!', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'current_bid'    => GSADS_Auction_Helper::format_price( $bid_amount ),
            'bid_amount'     => $bid_amount,
            'auction_ended'  => $auction_ended,
        ];

        if ( null !== $max_next_bid ) {
            $response['max_next_bid'] = round( $max_next_bid, 2 );
        }
        if ( null !== $min_next_bid ) {
            $response['min_next_bid'] = round( $min_next_bid, 2 );
        }

        return $response;
    }

    // -------------------------------------------------------------------------
    // Bid amount validation — direct auction (highest bid wins)
    // -------------------------------------------------------------------------

    private function validate_direct_bid( $bid_amount, $current_bid, $start_price, $step_amount ) {
        $min_bid = ( $current_bid > 0 ) ? ( $current_bid + $step_amount ) : ( $start_price > 0 ? $start_price : 0.01 );

        if ( $bid_amount < $min_bid ) {
            return sprintf(
                /* translators: %s: minimum bid formatted as price */
                __( 'Your bid must be at least %s.', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                GSADS_Auction_Helper::price_for_email( $min_bid )
            );
        }

        return '';
    }

    // -------------------------------------------------------------------------
    // Bid amount validation — reverse auction (lowest offer wins)
    // -------------------------------------------------------------------------

    private function validate_reverse_bid( $bid_amount, $current_bid, $start_price, $step_amount, $instant_price ) {
        if ( $bid_amount <= 0 ) {
            return __( 'The offer amount is not valid.', 'glocalsaino-auctions-displayed-by-shortcodes' );
        }

        // Floor check: no offers below the direct-award price
        if ( $instant_price > 0 && $bid_amount < $instant_price - 0.001 ) {
            return sprintf(
                /* translators: %s: direct award price formatted as price */
                __( 'Offers below the direct-award price of %s are not accepted.', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                GSADS_Auction_Helper::price_for_email( $instant_price )
            );
        }

        if ( $current_bid > 0 ) {
            // Subsequent offer: must be strictly lower than the current best
            if ( $bid_amount >= $current_bid ) {
                return sprintf(
                    /* translators: %s: current best offer formatted as price */
                    __( 'Your offer must be lower than the current best offer of %s.', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                    GSADS_Auction_Helper::price_for_email( $current_bid )
                );
            }
            // Must decrease by at least step_amount
            if ( $step_amount > 0 && ( $current_bid - $bid_amount ) < $step_amount - 0.001 ) {
                return sprintf(
                    /* translators: %s: minimum decrease formatted as price */
                    __( 'Your offer must be at least %s lower than the current offer.', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                    GSADS_Auction_Helper::price_for_email( $step_amount )
                );
            }
        } elseif ( $start_price > 0 && $bid_amount > $start_price + 0.001 ) {
            // First offer: must be at or below the start price
            return sprintf(
                /* translators: %s: start price formatted as price */
                __( 'Your first offer cannot exceed the starting price of %s.', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                GSADS_Auction_Helper::price_for_email( $start_price )
            );
        }

        return '';
    }

    // -------------------------------------------------------------------------
    // Email: confirm bid to the bidder themselves
    // -------------------------------------------------------------------------

    private function notify_bidder_confirmation( $auction_id, $user_id, $amount ) {
        if ( ! GSADS_Auction_Helper::is_auction( $auction_id ) ) return;

        $user = get_userdata( $user_id );
        if ( ! $user ) return;

        $end_time = GSADS_Auction_Helper::get_auction_end_time( $auction_id );

        $placeholders = [
            'site_name'    => get_bloginfo( 'name' ),
            'product_name' => get_the_title( $auction_id ),
            'product_url'  => get_post_meta( $auction_id, '_glocalsaino_auction_public_url', true ),
            'bid_amount'   => GSADS_Auction_Helper::price_for_email( $amount ),
            'bidder_name'  => $user->display_name,
            'end_date'     => $end_time
                ? date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $end_time )
                : '—',
        ];

        self::send_email( $user->user_email, 'bid_confirmation', $placeholders );
    }

    // -------------------------------------------------------------------------
    // Email: notify previous highest bidder they have been outbid
    // -------------------------------------------------------------------------

    private function notify_outbid( $prev_user_id, $new_user_id, $auction_id, $new_amount ) {
        // Nothing to do if no previous bidder or same person re-bids
        if ( ! $prev_user_id || $prev_user_id === $new_user_id ) {
            return;
        }

        if ( ! GSADS_Auction_Helper::is_auction( $auction_id ) ) return;

        $user = get_userdata( $prev_user_id );
        if ( ! $user ) return;

        $placeholders = [
            'site_name'    => get_bloginfo( 'name' ),
            'product_name' => get_the_title( $auction_id ),
            'product_url'  => get_post_meta( $auction_id, '_glocalsaino_auction_public_url', true ),
            'bid_amount'   => GSADS_Auction_Helper::price_for_email( $new_amount ),
            'end_date'     => date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), GSADS_Auction_Helper::get_auction_end_time( $auction_id ) ),
            'bidder_name'  => $user->display_name,
        ];

        self::send_email( $user->user_email, 'bid_outbid', $placeholders );
    }

    // -------------------------------------------------------------------------
    // Email: notify admin of a new bid
    // -------------------------------------------------------------------------

    private function notify_admin_bid( $auction_id, $user_id, $amount ) {
        if ( ! GSADS_Auction_Helper::is_auction( $auction_id ) ) return;

        $user        = get_userdata( $user_id );
        /* translators: %d: user ID, shown only when the user account can no longer be found */
        $bidder_name = $user ? $user->display_name : sprintf( __( 'User #%d', 'glocalsaino-auctions-displayed-by-shortcodes' ), $user_id );

        $placeholders = [
            'site_name'    => get_bloginfo( 'name' ),
            'product_name' => get_the_title( $auction_id ),
            'product_url'  => get_post_meta( $auction_id, '_glocalsaino_auction_public_url', true ),
            'bid_amount'   => GSADS_Auction_Helper::price_for_email( $amount ),
            'bidder_name'  => $bidder_name,
            'end_date'     => date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), GSADS_Auction_Helper::get_auction_end_time( $auction_id ) ),
        ];

        self::send_email( get_option( 'admin_email' ), 'bid_admin', $placeholders );
    }

    // -------------------------------------------------------------------------
    // Helper: send email via settings class (handles plain/HTML format)
    // -------------------------------------------------------------------------

    private static function send_email( $to, $type, $placeholders ) {
        if ( class_exists( 'GSADS_Settings' ) ) {
            GSADS_Settings::send( $to, $type, $placeholders );
        }
    }
}
