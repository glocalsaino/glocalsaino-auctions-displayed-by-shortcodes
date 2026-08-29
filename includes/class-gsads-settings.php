<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class GSADS_Settings {

    private $page_hook = '';

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'register_page' ] );
        add_action( 'admin_post_glocalsaino_save_settings', [ $this, 'save' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_assets' ] );
    }

    // -------------------------------------------------------------------------
    // Email types and placeholders — methods so strings are translatable at runtime
    // -------------------------------------------------------------------------

    public static function types() {
        return [
            'bid_confirmation' => __( 'Bid placed → the bidder', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'bid_admin'        => __( 'New bid → administrator', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'bid_outbid'       => __( 'Outbid → previous bidder', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'end_winner'       => __( 'Auction ended → winner', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'end_admin'        => __( 'Auction ended → administrator', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'reminder'         => __( 'Reminder → all bidders', 'glocalsaino-auctions-displayed-by-shortcodes' ),
        ];
    }

    public static function placeholders() {
        return [
            'site_name'    => __( 'Website name', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'product_name' => __( 'Auctioned item name', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'product_url'  => __( 'Auction public URL', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'bid_amount'   => __( 'Current bid amount', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'bidder_name'  => __( 'Bidder name or email', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'winner_name'  => __( 'Winner name or email', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'winner_email' => __( 'Winner email address', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'end_date'     => __( 'Auction closing date and time', 'glocalsaino-auctions-displayed-by-shortcodes' ),
        ];
    }

    // -------------------------------------------------------------------------
    // Front-end text strings — editable from the Appearance tab. Each default
    // here must match the __() call actually used at the point of output
    // (see GSADS_Auction_Helper::text()); this list only drives the settings
    // UI, it isn't itself the source of truth for what gets displayed.
    // -------------------------------------------------------------------------

    public static function text_fields() {
        return [
            __( 'Status badges', 'glocalsaino-auctions-displayed-by-shortcodes' ) => [
                'status_coming_soon'    => [ 'label' => __( 'Upcoming auction badge', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'Coming Soon', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
                'status_active'         => [ 'label' => __( 'Active auction badge (direct)', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'Auction active', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
                'status_reverse_active' => [ 'label' => __( 'Active auction badge (reverse)', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'Reverse auction active', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
                'status_ended'          => [ 'label' => __( 'Ended auction badge', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'Auction ended', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
            ],
            __( 'Dates & countdown', 'glocalsaino-auctions-displayed-by-shortcodes' ) => [
                'starts_in'       => [ 'label' => __( '"Starts in" countdown label', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'Starts in:', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
                'starts'          => [ 'label' => __( '"Starts" date label', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'Starts:', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
                'closes'          => [ 'label' => __( '"Closes" date label', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'Closes:', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
                'time_remaining'  => [ 'label' => __( '"Time remaining" countdown label', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'Time remaining:', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
                'no_closing_date' => [ 'label' => __( 'Text shown when there is no closing date', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'No closing date', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
            ],
            __( 'Bid amounts', 'glocalsaino-auctions-displayed-by-shortcodes' ) => [
                'starting_price'      => [ 'label' => __( '"Starting price" label', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'Starting price:', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
                'best_offer'          => [ 'label' => __( '"Best offer" label (reverse)', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'Best offer:', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
                'current_bid_label'   => [ 'label' => __( '"Current bid" label (direct)', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'Current bid:', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
                'bid_by'              => [
                    'label'   => __( 'Bidder credit', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                    /* translators: %s: bidder display name */
                    'default' => __( 'by %s', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                    /* translators: %s: bidder display name */
                    'note'    => __( 'Keep %s where the bidder\'s name should appear.', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                ],
                'no_offers_yet'       => [ 'label' => __( 'Text shown when a reverse auction has no offers yet', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'No offers yet', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
                'no_minimum'          => [ 'label' => __( 'Text shown when a direct auction has no starting price', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'No minimum', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
                'buy_it_now'          => [ 'label' => __( '"Buy it now" label (direct)', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'Buy it now:', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
                'direct_award_price'  => [ 'label' => __( '"Direct-award price" label (reverse)', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'Direct-award price:', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
                'min_increment'       => [
                    'label'   => __( 'Minimum increment hint (direct)', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                    /* translators: %s: minimum increment formatted as price */
                    'default' => __( 'Minimum increment: %s', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                    /* translators: %s: minimum increment formatted as price */
                    'note'    => __( 'Keep %s where the amount should appear.', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                ],
                'min_decrease'        => [
                    'label'   => __( 'Minimum decrease hint (reverse)', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                    /* translators: %s: minimum decrease formatted as price */
                    'default' => __( 'Minimum decrease per offer: %s', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                    /* translators: %s: minimum decrease formatted as price */
                    'note'    => __( 'Keep %s where the amount should appear.', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                ],
            ],
            __( 'Bid form', 'glocalsaino-auctions-displayed-by-shortcodes' ) => [
                'bid_form'        => [ 'label' => __( 'Bid form heading (direct)', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'Bid form', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
                'offer_form'      => [ 'label' => __( 'Offer form heading (reverse)', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'Offer form', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
                'your_bid'        => [ 'label' => __( '"Your bid" field label (direct)', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'Your bid:', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
                'your_offer'      => [ 'label' => __( '"Your offer" field label (reverse)', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'Your offer:', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
                'button_bid'      => [ 'label' => __( 'Bid button text (direct)', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'Bid', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
                'button_offer'    => [ 'label' => __( 'Offer button text (reverse)', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'Offer', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
                'buy_now_for'     => [
                    'label'   => __( 'Buy-it-now button text (direct)', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                    /* translators: %s: buy-it-now price formatted */
                    'default' => __( 'Buy now for %s', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                    /* translators: %s: buy-it-now price formatted */
                    'note'    => __( 'Keep %s where the price should appear.', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                ],
                'direct_award_at' => [
                    'label'   => __( 'Direct-award button text (reverse)', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                    /* translators: %s: direct award price formatted */
                    'default' => __( 'Direct award at %s', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                    /* translators: %s: direct award price formatted */
                    'note'    => __( 'Keep %s where the price should appear.', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                ],
                'placing_bid'     => [ 'label' => __( '"Placing bid" loading text (direct)', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'Placing bid…', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
                'placing_offer'   => [ 'label' => __( '"Submitting offer" loading text (reverse)', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'Submitting offer…', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
            ],
            __( 'Messages', 'glocalsaino-auctions-displayed-by-shortcodes' ) => [
                'login_notice'      => [
                    'label'   => __( 'Login prompt for logged-out visitors', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                    /* translators: %s: login URL */
                    'default' => __( '<a href="%s">Log in</a> to take part in this auction.', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                    /* translators: %s: login URL */
                    'note'    => __( 'Keep %s and the <a> tag — that\'s the login link.', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                ],
                'closed_direct'     => [ 'label' => __( '"Auction closed" message (direct)', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'This auction has closed. Bids are no longer accepted.', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
                'closed_reverse'    => [ 'label' => __( '"Auction closed" message (reverse)', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'This auction has closed. Offers are no longer accepted.', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
                'connection_error'  => [ 'label' => __( 'Connection error message', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'Connection error. Please try again.', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
            ],
            __( 'Bid history', 'glocalsaino-auctions-displayed-by-shortcodes' ) => [
                'bid_history_heading' => [ 'label' => __( 'Bid history heading', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'Bid history', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
                'unknown_user'        => [ 'label' => __( 'Text shown when a bidder\'s account no longer exists', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'Unknown user', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
                'unknown_date'        => [ 'label' => __( 'Text shown when a bid\'s date is missing', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'Unknown date', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
                'bid_history_row'     => [
                    'label'   => __( 'Bid history row', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                    /* translators: 1: bidder name, 2: bid amount, 3: date/time */
                    'default' => __( '%1$s bid %2$s on %3$s', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                    /* translators: 1: bidder name, 2: bid amount, 3: date/time */
                    'note'    => __( 'Keep %1$s (bidder), %2$s (amount), and %3$s (date).', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                ],
            ],
            __( 'Gallery', 'glocalsaino-auctions-displayed-by-shortcodes' ) => [
                'view_auction'  => [ 'label' => __( '"View Auction" button text', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'View Auction', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
                'gallery_empty' => [ 'label' => __( 'Message when there are no auctions', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'No auctions found.', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
            ],
        ];
    }

    // -------------------------------------------------------------------------
    // Configurable colors — no CSS knowledge required. Each maps to a CSS
    // custom property declared in assets/css/auction.css; 'default' here must
    // match that file's :root default exactly (it's only used for comparison
    // and for the color picker's "reset" behavior, not injected into any CSS).
    // -------------------------------------------------------------------------

    public static function color_fields() {
        return [
            'glocalsaino_auction_style_box_bg'      => [
                'label'    => __( 'Auction box background', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                'default'  => '#f9f9f9',
                'variable' => '--gsads-box-bg',
            ],
            'glocalsaino_auction_style_text_color'  => [
                'label'    => __( 'Text color', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                'default'  => '#333333',
                'variable' => '--gsads-text-color',
            ],
            'glocalsaino_auction_style_accent_color' => [
                'label'    => __( 'Accent color (current bid amount, links)', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                'default'  => '#1a237e',
                'variable' => '--gsads-accent-color',
            ],
            'glocalsaino_auction_style_button_bg'   => [
                'label'    => __( 'Button background', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                'default'  => '#2e7d32',
                'variable' => '--gsads-button-bg',
            ],
            'glocalsaino_auction_style_button_text' => [
                'label'    => __( 'Button text color', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                'default'  => '#ffffff',
                'variable' => '--gsads-button-text',
            ],
        ];
    }

    // -------------------------------------------------------------------------
    // Admin page registration
    // -------------------------------------------------------------------------

    public function register_page() {
        $this->page_hook = add_submenu_page(
            'edit.php?post_type=glocalsaino_auction',
            __( 'Auction Settings', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            __( 'Settings', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'manage_options',
            'glocalsaino-auction-settings',
            [ $this, 'render' ]
        );
    }

    /**
     * Loads the WordPress color picker only on this plugin's own settings
     * page (Appearance tab), scoped via the hook suffix add_submenu_page()
     * actually returned rather than a guessed hook string.
     */
    public function enqueue_admin_assets( $hook ) {
        if ( $hook !== $this->page_hook ) {
            return;
        }

        wp_enqueue_style( 'wp-color-picker' );
        wp_enqueue_script( 'wp-color-picker' );
        wp_add_inline_script(
            'wp-color-picker',
            'jQuery(function($){$(".glocalsaino-color-picker").wpColorPicker();});'
        );
    }

    // -------------------------------------------------------------------------
    // Save settings
    // -------------------------------------------------------------------------

    public function save() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to perform this action.', 'glocalsaino-auctions-displayed-by-shortcodes' ) );
        }
        check_admin_referer( 'glocalsaino_auction_settings_save' );

        if ( isset( $_POST['glocalsaino_auction_reminder_minutes'] ) ) {
            update_option( 'glocalsaino_auction_reminder_minutes', max( 1, intval( $_POST['glocalsaino_auction_reminder_minutes'] ) ) );
        }
        if ( isset( $_POST['glocalsaino_auction_email_format'] ) ) {
            $fmt = in_array( wp_unslash( $_POST['glocalsaino_auction_email_format'] ), [ 'plain', 'html' ], true )
                ? sanitize_key( wp_unslash( $_POST['glocalsaino_auction_email_format'] ) )
                : 'plain';
            update_option( 'glocalsaino_auction_email_format', $fmt );
        }

        if ( isset( $_POST['glocalsaino_auction_currency_symbol'] ) ) {
            $symbol = sanitize_text_field( wp_unslash( $_POST['glocalsaino_auction_currency_symbol'] ) );
            update_option( 'glocalsaino_auction_currency_symbol', $symbol !== '' ? $symbol : '€' );
        }
        if ( isset( $_POST['glocalsaino_auction_currency_position'] ) ) {
            $position = in_array( wp_unslash( $_POST['glocalsaino_auction_currency_position'] ), [ 'before', 'after' ], true )
                ? sanitize_key( wp_unslash( $_POST['glocalsaino_auction_currency_position'] ) )
                : 'after';
            update_option( 'glocalsaino_auction_currency_position', $position );
        }

        if ( isset( $_POST['glocalsaino_auction_custom_css'] ) ) {
            // CSS isn't HTML, so wp_kses_post() would strip it — strip tags only,
            // as a defense against a stray "</style>" breaking out of the <style>
            // block the saved value is later printed inside (see enqueue_frontend_style()
            // in the controller).
            update_option( 'glocalsaino_auction_custom_css', wp_strip_all_tags( wp_unslash( $_POST['glocalsaino_auction_custom_css'] ) ) );
        }

        // Color pickers — empty/invalid clears the option, reverting to the CSS default.
        foreach ( self::color_fields() as $field => $data ) {
            if ( ! isset( $_POST[ $field ] ) ) {
                continue;
            }
            $color = sanitize_hex_color( wp_unslash( $_POST[ $field ] ) );
            if ( $color ) {
                update_option( $field, $color );
            } else {
                delete_option( $field );
            }
        }

        // Front-end text overrides — stored as one array, only non-empty,
        // non-default values, so anything left blank/unchanged just falls
        // through to the built-in (translatable) default at render time.
        $found_text_field = false;
        $text_overrides   = [];
        foreach ( self::text_fields() as $group ) {
            foreach ( $group as $key => $field ) {
                $post_key = 'glocalsaino_text_' . $key;
                if ( ! isset( $_POST[ $post_key ] ) ) {
                    continue;
                }
                $found_text_field = true;
                $value = sanitize_text_field( wp_unslash( $_POST[ $post_key ] ) );
                if ( '' !== $value && $value !== $field['default'] ) {
                    $text_overrides[ $key ] = $value;
                }
            }
        }
        if ( $found_text_field ) {
            update_option( 'glocalsaino_auction_text_overrides', $text_overrides );
        }

        $is_html = get_option( 'glocalsaino_auction_email_format', 'plain' ) === 'html';

        foreach ( array_keys( self::types() ) as $type ) {
            $sk = 'glocalsaino_auction_email_' . $type . '_subject';
            $bk = 'glocalsaino_auction_email_' . $type . '_body';
            if ( isset( $_POST[ $sk ] ) ) {
                update_option( $sk, sanitize_text_field( wp_unslash( $_POST[ $sk ] ) ) );
            }
            if ( isset( $_POST[ $bk ] ) ) {
                $body = $is_html
                    ? wp_kses_post( wp_unslash( $_POST[ $bk ] ) )
                    : sanitize_textarea_field( wp_unslash( $_POST[ $bk ] ) );
                update_option( $bk, $body );
            }
        }

        wp_safe_redirect( add_query_arg(
            [ 'page' => 'glocalsaino-auction-settings', 'saved' => '1' ],
            admin_url( 'edit.php?post_type=glocalsaino_auction' )
        ) );
        exit;
    }

    // -------------------------------------------------------------------------
    // Render admin page
    // -------------------------------------------------------------------------

    public function render() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to view this page.', 'glocalsaino-auctions-displayed-by-shortcodes' ) );
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only tab selection, not a state change.
        $active_tab   = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'general';
        $email_format = get_option( 'glocalsaino_auction_email_format', 'plain' );
        $rem_minutes  = intval( get_option( 'glocalsaino_auction_reminder_minutes', 60 ) );
        $base_url     = admin_url( 'edit.php?post_type=glocalsaino_auction&page=glocalsaino-auction-settings' );
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Auction Settings', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></h1>

            <?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only success notice, not a state change. ?>
            <?php if ( isset( $_GET['saved'] ) ) : ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></p></div>
            <?php endif; ?>

            <nav class="nav-tab-wrapper">
                <a href="<?php echo esc_url( $base_url . '&tab=general' ); ?>" class="nav-tab <?php echo 'general' === $active_tab ? 'nav-tab-active' : ''; ?>">
                    <?php esc_html_e( 'General', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>
                </a>
                <a href="<?php echo esc_url( $base_url . '&tab=emails' ); ?>" class="nav-tab <?php echo 'emails' === $active_tab ? 'nav-tab-active' : ''; ?>">
                    <?php esc_html_e( 'Emails', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>
                </a>
                <a href="<?php echo esc_url( $base_url . '&tab=appearance' ); ?>" class="nav-tab <?php echo 'appearance' === $active_tab ? 'nav-tab-active' : ''; ?>">
                    <?php esc_html_e( 'Appearance', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>
                </a>
            </nav>

            <div style="background:#fff;border:1px solid #ccd0d4;border-top:none;padding:20px;max-width:920px;">
                <?php
                if ( 'emails' === $active_tab ) {
                    $this->render_emails_tab( $email_format );
                } elseif ( 'appearance' === $active_tab ) {
                    $this->render_appearance_tab();
                } else {
                    $this->render_general_tab( $rem_minutes );
                }
                ?>
            </div>
        </div>
        <?php
    }

    // -------------------------------------------------------------------------
    // Tab renderers
    // -------------------------------------------------------------------------

    private function render_general_tab( $rem_minutes ) {
        $currency_symbol   = get_option( 'glocalsaino_auction_currency_symbol', '€' );
        $currency_position = get_option( 'glocalsaino_auction_currency_position', 'after' );
        ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <input type="hidden" name="action" value="glocalsaino_save_settings">
            <?php wp_nonce_field( 'glocalsaino_auction_settings_save' ); ?>

            <h2 style="font-size:1em;border-bottom:1px solid #ddd;padding-bottom:8px;margin-top:0;">
                <?php esc_html_e( 'Currency', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>
            </h2>
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="glocalsaino_auction_currency_symbol"><?php esc_html_e( 'Symbol', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></label>
                    </th>
                    <td>
                        <input type="text" id="glocalsaino_auction_currency_symbol" name="glocalsaino_auction_currency_symbol" value="<?php echo esc_attr( $currency_symbol ); ?>" style="width:80px;">
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="glocalsaino_auction_currency_position"><?php esc_html_e( 'Position', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></label>
                    </th>
                    <td>
                        <select id="glocalsaino_auction_currency_position" name="glocalsaino_auction_currency_position">
                            <option value="after" <?php selected( $currency_position, 'after' ); ?>><?php esc_html_e( 'After the amount (100.00 €)', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></option>
                            <option value="before" <?php selected( $currency_position, 'before' ); ?>><?php esc_html_e( 'Before the amount (€ 100.00)', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></option>
                        </select>
                    </td>
                </tr>
            </table>

            <h2 style="font-size:1em;border-bottom:1px solid #ddd;padding-bottom:8px;">
                <?php esc_html_e( 'Closing reminder', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>
            </h2>
            <table class="form-table">
                <tr>
                    <th scope="row"><?php esc_html_e( 'Reminder lead time', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></th>
                    <td>
                        <input type="number" name="glocalsaino_auction_reminder_minutes" value="<?php echo esc_attr( $rem_minutes ); ?>" min="1" max="10080" style="width:80px;">
                        <?php esc_html_e( 'minutes before closing', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>
                        <p class="description"><?php esc_html_e( 'Default: 60 minutes.', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></p>
                    </td>
                </tr>
            </table>

            <?php submit_button( __( 'Save settings', 'glocalsaino-auctions-displayed-by-shortcodes' ) ); ?>
        </form>
        <?php
    }

    private function render_emails_tab( $email_format ) {
        ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <input type="hidden" name="action" value="glocalsaino_save_settings">
            <?php wp_nonce_field( 'glocalsaino_auction_settings_save' ); ?>

            <table class="form-table" style="margin-bottom:16px;">
                <tr>
                    <th scope="row"><?php esc_html_e( 'Email format', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></th>
                    <td>
                        <label><input type="radio" name="glocalsaino_auction_email_format" value="plain" <?php checked( $email_format, 'plain' ); ?>>
                        <?php esc_html_e( 'Plain text', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></label>
                        &nbsp;
                        <label><input type="radio" name="glocalsaino_auction_email_format" value="html" <?php checked( $email_format, 'html' ); ?>>
                        <?php esc_html_e( 'HTML (visual editor)', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></label>
                        <p class="description"><?php esc_html_e( 'In HTML mode you can format text, add images, and customise the layout of each email.', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></p>
                    </td>
                </tr>
            </table>
            <hr>

            <h3><?php esc_html_e( 'Available placeholders', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></h3>
            <table class="widefat striped" style="max-width:560px;margin-bottom:20px;">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Placeholder', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></th>
                        <th><?php esc_html_e( 'Description', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( self::placeholders() as $k => $desc ) : ?>
                    <tr>
                        <td><code>{<?php echo esc_html( $k ); ?>}</code></td>
                        <td><?php echo esc_html( $desc ); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php foreach ( self::types() as $type => $label ) :
                $sk = 'glocalsaino_auction_email_' . $type . '_subject';
                $bk = 'glocalsaino_auction_email_' . $type . '_body';
                $sv = get_option( $sk, self::default_subject( $type ) );
                $bv = get_option( $bk, self::default_body( $type ) );
            ?>
            <div style="background:#f9f9f9;border:1px solid #ddd;border-radius:4px;padding:16px 20px;margin-bottom:16px;">
                <h3 style="margin-top:0;"><?php echo esc_html( $label ); ?></h3>
                <table class="form-table" style="margin:0;">
                    <tr>
                        <th style="width:100px;" scope="row">
                            <label for="<?php echo esc_attr( $sk ); ?>"><?php esc_html_e( 'Subject', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></label>
                        </th>
                        <td>
                            <input type="text" id="<?php echo esc_attr( $sk ); ?>" name="<?php echo esc_attr( $sk ); ?>"
                                value="<?php echo esc_attr( $sv ); ?>" class="large-text">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="<?php echo esc_attr( $bk ); ?>"><?php esc_html_e( 'Message', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></label>
                        </th>
                        <td>
                            <?php if ( 'html' === $email_format ) :
                                wp_editor( $bv, $bk, [ 'textarea_name' => $bk, 'media_buttons' => false, 'textarea_rows' => 10, 'teeny' => false ] );
                            else : ?>
                                <textarea id="<?php echo esc_attr( $bk ); ?>" name="<?php echo esc_attr( $bk ); ?>"
                                    rows="8" class="large-text" style="font-family:monospace;font-size:13px;"><?php echo esc_textarea( $bv ); ?></textarea>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
            </div>
            <?php endforeach; ?>

            <?php submit_button( __( 'Save templates', 'glocalsaino-auctions-displayed-by-shortcodes' ) ); ?>
        </form>
        <?php
    }

    private function render_appearance_tab() {
        $custom_css = get_option( 'glocalsaino_auction_custom_css', '' );
        $overrides  = get_option( 'glocalsaino_auction_text_overrides', [] );
        if ( ! is_array( $overrides ) ) {
            $overrides = [];
        }
        ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <input type="hidden" name="action" value="glocalsaino_save_settings">
            <?php wp_nonce_field( 'glocalsaino_auction_settings_save' ); ?>

            <h2 style="font-size:1em;border-bottom:1px solid #ddd;padding-bottom:8px;margin-top:0;">
                <?php esc_html_e( 'Colors', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>
            </h2>
            <p class="description">
                <?php esc_html_e( 'No CSS knowledge needed — pick colors for the elements below and they apply to both the auction box and the gallery.', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>
            </p>
            <table class="form-table">
                <?php foreach ( self::color_fields() as $field => $data ) :
                    $value = get_option( $field, $data['default'] );
                ?>
                <tr>
                    <th scope="row">
                        <label for="<?php echo esc_attr( $field ); ?>"><?php echo esc_html( $data['label'] ); ?></label>
                    </th>
                    <td>
                        <input
                            type="text"
                            id="<?php echo esc_attr( $field ); ?>"
                            name="<?php echo esc_attr( $field ); ?>"
                            value="<?php echo esc_attr( $value ); ?>"
                            class="glocalsaino-color-picker"
                            data-default-color="<?php echo esc_attr( $data['default'] ); ?>"
                        >
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>

            <h2 style="font-size:1em;border-bottom:1px solid #ddd;padding-bottom:8px;">
                <?php esc_html_e( 'Text strings', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>
            </h2>
            <p class="description">
                <?php esc_html_e( 'Reword any text shown on the front end. Leave a field empty to use the default shown as its placeholder.', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>
            </p>

            <?php foreach ( self::text_fields() as $group_label => $fields ) : ?>
            <h3><?php echo esc_html( $group_label ); ?></h3>
            <table class="widefat striped" style="max-width:820px;margin-bottom:20px;">
                <tbody>
                    <?php foreach ( $fields as $key => $field ) :
                        $post_key = 'glocalsaino_text_' . $key;
                        $value    = $overrides[ $key ] ?? '';
                    ?>
                    <tr>
                        <td style="width:280px;">
                            <label for="<?php echo esc_attr( $post_key ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
                            <?php if ( ! empty( $field['note'] ) ) : ?>
                                <p class="description" style="margin:2px 0 0;"><?php echo esc_html( $field['note'] ); ?></p>
                            <?php endif; ?>
                        </td>
                        <td>
                            <input
                                type="text"
                                id="<?php echo esc_attr( $post_key ); ?>"
                                name="<?php echo esc_attr( $post_key ); ?>"
                                value="<?php echo esc_attr( $value ); ?>"
                                placeholder="<?php echo esc_attr( $field['default'] ); ?>"
                                class="large-text"
                            >
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endforeach; ?>

            <h2 style="font-size:1em;border-bottom:1px solid #ddd;padding-bottom:8px;">
                <?php esc_html_e( 'Custom CSS', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>
            </h2>
            <p class="description">
                <?php esc_html_e( 'For anything the color pickers above don\'t cover. Loaded after the plugin\'s own stylesheet, so your rules take priority.', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>
            </p>
            <p class="description">
                <?php esc_html_e( 'Useful class names: .gsads-auction-box, .gsads-bid-btn, .gsads-gallery, .gsads-gallery-card, .gsads-gallery-card-btn.', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>
            </p>
            <textarea
                name="glocalsaino_auction_custom_css"
                rows="12"
                class="large-text"
                style="font-family:monospace;font-size:13px;"
                placeholder="<?php echo esc_attr( ".gsads-auction-box {\n    border-radius: 0;\n}" ); ?>"
            ><?php echo esc_textarea( $custom_css ); ?></textarea>

            <?php submit_button( __( 'Save Appearance', 'glocalsaino-auctions-displayed-by-shortcodes' ) ); ?>
        </form>
        <?php
    }

    // -------------------------------------------------------------------------
    // Static API
    // -------------------------------------------------------------------------

    public static function build_email( $type, array $data ) {
        $subject = get_option( 'glocalsaino_auction_email_' . $type . '_subject', self::default_subject( $type ) );
        $body    = get_option( 'glocalsaino_auction_email_' . $type . '_body',    self::default_body( $type ) );
        foreach ( $data as $key => $value ) {
            $token   = '{' . $key . '}';
            $subject = str_replace( $token, $value, $subject );
            $body    = str_replace( $token, $value, $body );
        }
        return [ 'subject' => $subject, 'body' => $body ];
    }

    public static function send( $to, $type, array $data ) {
        $email  = self::build_email( $type, $data );
        $format = get_option( 'glocalsaino_auction_email_format', 'plain' );
        if ( 'html' === $format ) {
            add_filter( 'wp_mail_content_type', [ __CLASS__, 'html_content_type' ] );
            wp_mail( $to, $email['subject'], self::wrap_html( $email['body'], $email['subject'] ) );
            remove_filter( 'wp_mail_content_type', [ __CLASS__, 'html_content_type' ] );
        } else {
            wp_mail( $to, $email['subject'], $email['body'] );
        }
    }

    public static function html_content_type() {
        return 'text/html';
    }

    private static function wrap_html( $body, $subject ) {
        $site = esc_html( get_bloginfo( 'name' ) );
        $body = wp_strip_all_tags( $body ) === $body ? nl2br( esc_html( $body ) ) : wp_kses_post( $body );
        return '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>' . esc_html( $subject ) . '</title></head>'
             . '<body style="font-family:Arial,sans-serif;max-width:600px;margin:0 auto;padding:24px;color:#333;line-height:1.7;">'
             . $body
             . '<hr style="border:none;border-top:1px solid #eee;margin:30px 0;">'
             . '<p style="font-size:12px;color:#aaa;">' . $site . '</p>'
             . '</body></html>';
    }

    // -------------------------------------------------------------------------
    // Default email content
    // -------------------------------------------------------------------------

    public static function default_subject( $type ) {
        $subjects = [
            /* translators: {product_name} is a placeholder, do not translate it */
            'bid_confirmation' => __( 'Your bid has been placed: {product_name}', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'bid_admin'        => __( '[{site_name}] New bid on {product_name}', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'bid_outbid'       => __( 'You have been outbid: {product_name}', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'end_winner'       => __( 'Congratulations! You won the auction: {product_name}', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'end_admin'        => __( '[Auction ended] {product_name}', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'reminder'         => __( 'Time is running out! Auction for {product_name}', 'glocalsaino-auctions-displayed-by-shortcodes' ),
        ];
        return $subjects[ $type ] ?? '';
    }

    public static function default_body( $type ) {
        /* translators: Placeholders like {bidder_name}, {bid_amount} etc. must not be translated */
        $bodies = [
            'bid_confirmation' => __( "Hi {bidder_name},\n\nYour bid of {bid_amount} on \"{product_name}\" has been placed.\n\nCloses: {end_date}\nView item: {product_url}\n\nGood luck!\n{site_name}", 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'bid_admin'        => __( "{bidder_name} placed a bid of {bid_amount} on \"{product_name}\".\n\nView item: {product_url}", 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'bid_outbid'       => __( "Hi {bidder_name},\n\nSomeone bid {bid_amount} on \"{product_name}\" and outbid you.\n\nBid again: {product_url}\n\nGood luck!", 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'end_winner'       => __( "Hi {winner_name},\n\nCongratulations! You won the auction for \"{product_name}\" with a bid of {bid_amount}.\n\nWe will be in touch shortly.\n\nBest regards,\n{site_name}", 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'end_admin'        => __( "The auction for \"{product_name}\" has ended.\n\nWinner: {winner_name} ({winner_email})\nWinning bid: {bid_amount}\n\nView item: {product_url}", 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'reminder'         => __( "Hi {bidder_name},\n\nOnly a few minutes left before \"{product_name}\" closes.\n\nCurrent bid: {bid_amount}\nCloses: {end_date}\n\nBid now: {product_url}", 'glocalsaino-auctions-displayed-by-shortcodes' ),
        ];
        return $bodies[ $type ] ?? '';
    }
}
