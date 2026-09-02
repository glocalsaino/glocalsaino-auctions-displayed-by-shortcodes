<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class GSADS_Auction_Helper {

    /**
     * Looks up an admin-customised override for a front-end string (see
     * Auctions → Settings → Appearance), falling back to $default — which
     * callers pass already translated via __()/_x() — when no override is
     * set. Overrides are site-owner-authored text, so they're used as-is,
     * never re-run through gettext.
     */
    public static function text( $key, $default ) {
        static $overrides = null;
        if ( null === $overrides ) {
            $overrides = get_option( 'glocalsaino_auction_text_overrides', [] );
            if ( ! is_array( $overrides ) ) {
                $overrides = [];
            }
        }
        return isset( $overrides[ $key ] ) && '' !== $overrides[ $key ] ? $overrides[ $key ] : $default;
    }

    public static function is_auction( $auction_id ) {
        return get_post_type( $auction_id ) === 'glocalsaino_auction';
    }

    public static function get_auction_type( $auction_id ) {
        $type = get_post_meta( $auction_id, '_glocalsaino_auction_type', true );
        return 'reverse' === $type ? 'reverse' : 'direct';
    }

    public static function is_reverse( $auction_id ) {
        return 'reverse' === self::get_auction_type( $auction_id );
    }

    public static function get_current_bid( $product_id ) {
        return floatval( get_post_meta( $product_id, '_glocalsaino_current_bid', true ) );
    }

    public static function get_current_bid_user( $product_id ) {
        $user_id = get_post_meta( $product_id, '_glocalsaino_current_bid_user', true );
        return $user_id ? get_userdata( $user_id ) : null;
    }

    /**
     * Resolves a bidder's display identity, whether they're a real WP user or
     * a guest (name/email only, no account) — the single place every call
     * site that needs to show/email a bidder should go through, instead of
     * assuming get_userdata($user_id) always returns a real user.
     *
     * @return array{user_id:int,name:string,email:string,is_guest:bool}|null
     */
    public static function get_bidder_identity( $user_id, $guest_name = '', $guest_email = '' ) {
        $user_id = intval( $user_id );
        if ( $user_id ) {
            $user = get_userdata( $user_id );
            if ( $user ) {
                return [
                    'user_id'  => $user_id,
                    'name'     => $user->display_name,
                    'email'    => $user->user_email,
                    'is_guest' => false,
                ];
            }
        }
        $guest_name  = trim( (string) $guest_name );
        $guest_email = trim( (string) $guest_email );
        if ( '' !== $guest_name || '' !== $guest_email ) {
            return [
                'user_id'  => 0,
                'name'     => $guest_name,
                'email'    => $guest_email,
                'is_guest' => true,
            ];
        }
        return null;
    }

    /**
     * Like get_bidder_identity(), but reads the auction's *current* top
     * bid/offer (user or guest) directly from its postmeta.
     */
    public static function get_current_bidder_identity( $auction_id ) {
        $user_id     = get_post_meta( $auction_id, '_glocalsaino_current_bid_user', true );
        $guest_name  = get_post_meta( $auction_id, '_glocalsaino_current_bid_guest_name', true );
        $guest_email = get_post_meta( $auction_id, '_glocalsaino_current_bid_guest_email', true );
        return self::get_bidder_identity( $user_id, $guest_name, $guest_email );
    }

    /**
     * Sets the auction's current top bid/offer, for either a real user or a
     * guest (pass $user_id = 0 and the guest fields). Centralizes the four
     * postmeta writes this represents so callers — including add-ons driving
     * a "promote next bidder" flow — don't have to know all four key names.
     */
    public static function set_current_winner( $auction_id, $user_id, $amount, $guest_name = '', $guest_email = '' ) {
        update_post_meta( $auction_id, '_glocalsaino_current_bid', $amount );
        update_post_meta( $auction_id, '_glocalsaino_current_bid_user', intval( $user_id ) );
        update_post_meta( $auction_id, '_glocalsaino_current_bid_guest_name', trim( (string) $guest_name ) );
        update_post_meta( $auction_id, '_glocalsaino_current_bid_guest_email', trim( (string) $guest_email ) );
    }

    public static function get_auction_start_time( $product_id ) {
        return intval( get_post_meta( $product_id, '_glocalsaino_auction_start_time', true ) );
    }

    public static function get_auction_end_time( $product_id ) {
        return intval( get_post_meta( $product_id, '_glocalsaino_auction_end_time', true ) );
    }

    /**
     * Whether the auction has no closing date (runs indefinitely).
     */
    public static function is_unlimited( $product_id ) {
        return 'yes' === get_post_meta( $product_id, '_glocalsaino_auction_unlimited', true );
    }

    public static function has_auction_started( $product_id ) {
        $start_time = self::get_auction_start_time( $product_id );
        if ( ! $start_time ) {
            return true;
        }
        return time() >= $start_time;
    }

    public static function is_auction_active( $product_id ) {
        $now        = time();
        $start_time = self::get_auction_start_time( $product_id );
        if ( $start_time && $now < $start_time ) {
            return false;
        }

        if ( self::is_unlimited( $product_id ) ) {
            return true;
        }

        $end_time = self::get_auction_end_time( $product_id );
        if ( ! $end_time || $now >= $end_time ) {
            return false;
        }
        return true;
    }

    /**
     * Human-readable status label: "Coming Soon", "Auction active"/"Reverse
     * auction active", or "Auction ended". Shared between the single auction
     * box and the gallery shortcode's cards.
     */
    public static function get_status_label( $product_id ) {
        if ( ! self::has_auction_started( $product_id ) ) {
            return self::text( 'status_coming_soon', __( 'Coming Soon', 'glocalsaino-auctions-displayed-by-shortcodes' ) );
        }
        if ( self::is_auction_active( $product_id ) ) {
            return self::is_reverse( $product_id )
                ? self::text( 'status_reverse_active', __( 'Reverse auction active', 'glocalsaino-auctions-displayed-by-shortcodes' ) )
                : self::text( 'status_active', __( 'Auction active', 'glocalsaino-auctions-displayed-by-shortcodes' ) );
        }
        return self::text( 'status_ended', __( 'Auction ended', 'glocalsaino-auctions-displayed-by-shortcodes' ) );
    }

    /**
     * CSS class matching get_status_label()'s current state.
     */
    public static function get_status_css_class( $product_id ) {
        if ( ! self::has_auction_started( $product_id ) ) {
            return 'gsads-upcoming';
        }
        return self::is_auction_active( $product_id ) ? 'gsads-active' : 'gsads-ended';
    }

    public static function get_time_remaining( $product_id ) {
        $now       = time();
        $end       = self::get_auction_end_time( $product_id );
        $remaining = $end - $now;
        if ( $remaining <= 0 ) {
            return __( 'Auction ended', 'glocalsaino-auctions-displayed-by-shortcodes' );
        }
        return self::format_countdown( $remaining );
    }

    public static function format_countdown( $seconds ) {
        if ( $seconds <= 0 ) {
            return '00:00:00';
        }
        $days    = floor( $seconds / DAY_IN_SECONDS );
        $hours   = floor( ( $seconds % DAY_IN_SECONDS ) / HOUR_IN_SECONDS );
        $minutes = floor( ( $seconds % HOUR_IN_SECONDS ) / MINUTE_IN_SECONDS );
        $secs    = $seconds % MINUTE_IN_SECONDS;
        if ( $days > 0 ) {
            return sprintf( '%dd %02d:%02d:%02d', $days, $hours, $minutes, $secs );
        }
        return sprintf( '%02d:%02d:%02d', $hours, $minutes, $secs );
    }

    public static function get_bid_history( $product_id ) {
        $history = get_post_meta( $product_id, '_glocalsaino_bid_history', true );
        if ( ! is_array( $history ) ) return [];
        usort( $history, function ( $a, $b ) { return $b['time'] - $a['time']; } );
        return $history;
    }

    public static function add_bid_to_history( $product_id, $user_id, $amount, $guest_name = '', $guest_email = '' ) {
        $history = get_post_meta( $product_id, '_glocalsaino_bid_history', true );
        if ( ! is_array( $history ) ) $history = [];
        $history[] = [
            'user_id'     => $user_id,
            'amount'      => $amount,
            'time'        => current_time( 'timestamp' ),
            'guest_name'  => trim( (string) $guest_name ),
            'guest_email' => trim( (string) $guest_email ),
        ];
        update_post_meta( $product_id, '_glocalsaino_bid_history', $history );
    }

    /**
     * Format a price using the plugin's own currency symbol/position settings
     * (no dependency on WooCommerce).
     */
    public static function format_price( $amount ) {
        $symbol   = get_option( 'glocalsaino_auction_currency_symbol', '€' );
        $position = get_option( 'glocalsaino_auction_currency_position', 'after' );
        $number   = number_format( (float) $amount, 2, '.', ',' );

        return 'before' === $position
            ? $symbol . '&nbsp;' . $number
            : $number . '&nbsp;' . $symbol;
    }

    /**
     * Format a price as plain text for emails (resolves HTML entities like &nbsp;).
     */
    public static function price_for_email( $amount ) {
        return html_entity_decode(
            wp_strip_all_tags( self::format_price( $amount ) ),
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        );
    }

}
