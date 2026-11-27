<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class GSADS_Settings {

    private $page_hook = '';

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'register_page' ] );
        // Late priority so this lands after every other submenu item this
        // plugin (or an active add-on) registers under the same parent slug —
        // matches the position Freemius's own "Extensions" tab would use, but
        // as a plain static page: this plugin doesn't bundle Freemius, so
        // there's no add-ons API to query, just a fixed link to the paid add-on.
        add_action( 'admin_menu', [ $this, 'register_extensions_page' ], 99 );
        add_action( 'admin_post_glocalsaino_save_settings', [ $this, 'save' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_assets' ] );
    }

    // -------------------------------------------------------------------------
    // Email types and placeholders — methods so strings are translatable at runtime
    // -------------------------------------------------------------------------

    public static function types() {
        /**
         * Email types shown in the Emails settings tab, keyed by the slug used
         * to build the 'glocalsaino_auction_email_{type}_subject'/'_body'
         * options. Add-ons append their own types here so they appear in the
         * existing tab automatically.
         *
         * @param array $types
         */
        return apply_filters( 'glocalsaino_auction_email_types', [
            'bid_confirmation' => __( 'Bid placed → the bidder', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'bid_admin'        => __( 'New bid → administrator', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'bid_outbid'       => __( 'Outbid → previous bidder', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'end_winner'       => __( 'Auction ended → winner', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'end_admin'        => __( 'Auction ended → administrator', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'reminder'         => __( 'Reminder → all bidders', 'glocalsaino-auctions-displayed-by-shortcodes' ),
        ] );
    }

    public static function placeholders() {
        /**
         * Placeholders listed in the Emails tab's reference table. Add-ons
         * append their own (e.g. {deposit_amount}) here — this list only
         * drives that reference table, it doesn't gate which placeholders
         * GSADS_Settings::send() will actually substitute (see build_email()).
         *
         * @param array $placeholders
         */
        return apply_filters( 'glocalsaino_auction_email_placeholders', [
            'site_name'            => __( 'Website name', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'product_name'         => __( 'Auctioned item name', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'product_url'          => __( 'Auction public URL', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'bid_amount'           => __( 'Current bid amount', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'bidder_name'          => __( 'Bidder name or email', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'winner_name'          => __( 'Winner name or email', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'winner_email'         => __( 'Winner email address', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'end_date'             => __( 'Auction closing date and time', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'payment_instructions' => __( 'Bank transfer details (direct auctions) or a request for the winner\'s bank details (reverse auctions) — see Settings → Payment', 'glocalsaino-auctions-displayed-by-shortcodes' ),
        ] );
    }

    // -------------------------------------------------------------------------
    // Front-end text strings — editable from the Appearance tab. Each default
    // here must match the __() call actually used at the point of output
    // (see GSADS_Auction_Helper::text()); this list only drives the settings
    // UI, it isn't itself the source of truth for what gets displayed.
    // -------------------------------------------------------------------------

    public static function text_fields() {
        /**
         * Grouped front-end text-string definitions rendered by the Appearance
         * tab (group label => [key => ['label','default','note'?]]). Add-ons
         * append their own group here — GSADS_Auction_Helper::text() and the
         * save() loop below both already iterate this generically, no other
         * change is needed to make an add-on's fields editable/translatable.
         *
         * @param array $groups
         */
        return apply_filters( 'glocalsaino_auction_text_fields', [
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
            __( 'Payment (used inside the {payment_instructions} email placeholder)', 'glocalsaino-auctions-displayed-by-shortcodes' ) => [
                'payment_intro'               => [ 'label' => __( 'Bank transfer intro line (direct)', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( 'Please pay by bank transfer to:', 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
                'payment_account_holder_label' => [
                    'label'   => __( '"Account holder" label (direct)', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                    /* translators: %s: bank account holder name */
                    'default' => __( 'Account holder: %s', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                    /* translators: %s: bank account holder name */
                    'note'    => __( 'Keep %s where the account holder\'s name should appear.', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                ],
                'payment_iban_label'          => [
                    'label'   => __( '"IBAN" label (direct)', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                    /* translators: %s: IBAN */
                    'default' => __( 'IBAN: %s', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                    /* translators: %s: IBAN */
                    'note'    => __( 'Keep %s where the IBAN should appear.', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                ],
                'payment_bic_label'           => [
                    'label'   => __( '"BIC/SWIFT" label (direct)', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                    /* translators: %s: BIC/SWIFT code */
                    'default' => __( 'BIC/SWIFT: %s', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                    /* translators: %s: BIC/SWIFT code */
                    'note'    => __( 'Keep %s where the BIC/SWIFT code should appear.', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                ],
                'payment_bank_label'          => [
                    'label'   => __( '"Bank" label (direct)', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                    /* translators: %s: bank name */
                    'default' => __( 'Bank: %s', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                    /* translators: %s: bank name */
                    'note'    => __( 'Keep %s where the bank name should appear.', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                ],
                'payment_reverse_instructions' => [ 'label' => __( 'Payment instructions (reverse auctions)', 'glocalsaino-auctions-displayed-by-shortcodes' ), 'default' => __( "We'll pay you by bank transfer. Please reply to this email with your account holder name and IBAN so we can arrange the payment.", 'glocalsaino-auctions-displayed-by-shortcodes' ) ],
            ],
        ] );
    }

    // -------------------------------------------------------------------------
    // Configurable colors — no CSS knowledge required. Each maps to a CSS
    // custom property declared in assets/css/auction.css; 'default' here must
    // match that file's :root default exactly (it's only used for comparison
    // and for the color picker's "reset" behavior, not injected into any CSS).
    // -------------------------------------------------------------------------

    public static function color_fields() {
        /**
         * Configurable color fields (option key => ['label','default','variable']),
         * rendered as color pickers on the Appearance tab. save() and
         * enqueue_frontend_style() (controller) both already iterate this
         * generically, so an add-on adding its own CSS custom property here
         * needs no other change to be saved and injected as inline CSS.
         *
         * @param array $fields
         */
        return apply_filters( 'glocalsaino_auction_color_fields', [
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
        ] );
    }

    // -------------------------------------------------------------------------
    // Bank transfer payment details — used to build the {payment_instructions}
    // email placeholder. Direct-auction winners owe the site, so they see the
    // site's own account details here; reverse-auction winners are the ones
    // who get paid, so showing the site's IBAN to them would be backwards —
    // see payment_instructions() below.
    // -------------------------------------------------------------------------

    public static function payment_fields() {
        return [
            'glocalsaino_auction_payment_beneficiary' => [
                'label'    => __( 'Account holder name', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                'sanitize' => 'text',
            ],
            'glocalsaino_auction_payment_iban'         => [
                'label'    => __( 'IBAN', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                'sanitize' => 'iban',
            ],
            'glocalsaino_auction_payment_bic'          => [
                'label'    => __( 'BIC / SWIFT (optional)', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                'sanitize' => 'bic',
            ],
            'glocalsaino_auction_payment_bank_name'    => [
                'label'    => __( 'Bank name (optional)', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                'sanitize' => 'text',
            ],
        ];
    }

    /**
     * Builds the {payment_instructions} placeholder. Only meaningful for the
     * "auction ended → winner" email.
     */
    public static function payment_instructions( $is_reverse ) {
        if ( $is_reverse ) {
            // The site owes the winning bidder, not the other way round — the
            // site doesn't have the bidder's bank details on file, so ask for them.
            return GSADS_Auction_Helper::text(
                'payment_reverse_instructions',
                __( "We'll pay you by bank transfer. Please reply to this email with your account holder name and IBAN so we can arrange the payment.", 'glocalsaino-auctions-displayed-by-shortcodes' )
            );
        }

        $beneficiary = get_option( 'glocalsaino_auction_payment_beneficiary', '' );
        $iban        = get_option( 'glocalsaino_auction_payment_iban', '' );

        if ( '' === $beneficiary || '' === $iban ) {
            return '';
        }

        $bic       = get_option( 'glocalsaino_auction_payment_bic', '' );
        $bank_name = get_option( 'glocalsaino_auction_payment_bank_name', '' );
        $notes     = get_option( 'glocalsaino_auction_payment_notes', '' );

        $lines   = [];
        $lines[] = GSADS_Auction_Helper::text( 'payment_intro', __( 'Please pay by bank transfer to:', 'glocalsaino-auctions-displayed-by-shortcodes' ) );
        /* translators: %s: bank account holder name */
        $lines[] = sprintf( GSADS_Auction_Helper::text( 'payment_account_holder_label', __( 'Account holder: %s', 'glocalsaino-auctions-displayed-by-shortcodes' ) ), $beneficiary );
        /* translators: %s: IBAN */
        $lines[] = sprintf( GSADS_Auction_Helper::text( 'payment_iban_label', __( 'IBAN: %s', 'glocalsaino-auctions-displayed-by-shortcodes' ) ), $iban );

        if ( '' !== $bic ) {
            /* translators: %s: BIC/SWIFT code */
            $lines[] = sprintf( GSADS_Auction_Helper::text( 'payment_bic_label', __( 'BIC/SWIFT: %s', 'glocalsaino-auctions-displayed-by-shortcodes' ) ), $bic );
        }
        if ( '' !== $bank_name ) {
            /* translators: %s: bank name */
            $lines[] = sprintf( GSADS_Auction_Helper::text( 'payment_bank_label', __( 'Bank: %s', 'glocalsaino-auctions-displayed-by-shortcodes' ) ), $bank_name );
        }
        if ( '' !== $notes ) {
            $lines[] = $notes;
        }

        return implode( "\n", $lines );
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

    public function register_extensions_page() {
        add_submenu_page(
            'edit.php?post_type=glocalsaino_auction',
            __( 'Extensions', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            __( 'Extensions', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'manage_options',
            'glocalsaino-auction-extensions',
            [ $this, 'render_extensions_page' ]
        );
    }

    /**
     * Compact card (icon + name + one line + status/CTA) — no remote calls
     * of any kind (unlike a Freemius-driven "Extensions" tab, which this
     * plugin doesn't have since it doesn't bundle the Freemius SDK). Same
     * format used across the GlocalSaino plugin family so the three
     * "Extensions" pages look consistent with each other.
     */
    private function render_extension_card( $name, $description, $active, $url, $icon_url = '', $active_note = '' ) {
        ?>
        <div style="background:#fff;border:1px solid #ccd0d4;padding:20px;max-width:640px;margin-top:16px;display:flex;gap:16px;align-items:flex-start;">
            <?php if ( $icon_url ) : ?>
                <img src="<?php echo esc_url( $icon_url ); ?>" alt="<?php echo esc_attr( $name ); ?>"
                     width="48" height="48" style="width:48px;height:48px;border-radius:8px;flex-shrink:0;">
            <?php endif; ?>
            <div>
                <h2 style="margin-top:0;"><?php echo esc_html( $name ); ?></h2>
                <p><?php echo esc_html( $description ); ?></p>
                <?php if ( $active ) : ?>
                    <p><strong><?php esc_html_e( 'Active', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></strong><?php echo $active_note ? ' — ' . esc_html( $active_note ) : ''; ?></p>
                <?php else : ?>
                    <p>
                        <a class="button button-primary" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener">
                            <?php esc_html_e( 'Learn more', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>
                        </a>
                    </p>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Update the calls below by hand when a new add-on or sibling plugin
     * ships.
     */
    public function render_extensions_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to view this page.', 'glocalsaino-auctions-displayed-by-shortcodes' ) );
        }
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Extensions', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></h1>

            <?php
            $this->render_extension_card(
                __( 'Guest Bidding & Deposits', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                __( 'Let visitors bid without an account (email-verified) and require a refundable security deposit before anyone can bid — with an admin-managed cascade if a winner backs out.', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                class_exists( 'GSBA_Deposit_Model' ),
                'https://glocalsaino.com/auctionsdisplayedbyshortcodes/',
                GSADS_URL . 'assets/img/icon-guest-bidding-and-deposits.png',
                __( 'configure it per auction from the auction editor.', 'glocalsaino-auctions-displayed-by-shortcodes' )
            );
            ?>

            <h2 style="margin-top:32px;"><?php esc_html_e( 'Build a complete auction site', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></h2>
            <p style="max-width:760px;font-size:14px;">
                <?php esc_html_e( 'Pair this plugin with two more free GlocalSaino tools to cover the whole auction workflow — show exactly what\'s being sold, and control who can even see the listing.', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>
            </p>

            <?php
            $this->render_extension_card(
                __( 'GlocalSaino Layer Map Viewer', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                __( "Show buyers exactly what they're bidding on. Auctioning land, a property, or anything with a location? Embed an interactive map right on the auction page.", 'glocalsaino-auctions-displayed-by-shortcodes' ),
                function_exists( 'kml_map_tile_dir' ),
                'https://glocalsaino.com/layermapviewer/',
                GSADS_URL . 'assets/img/icon-glocalsaino-layer-map-viewer.png'
            );

            $this->render_extension_card(
                __( 'GlocalSaino WebPagesPassworded', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                __( 'Limit who can even see the auction. Put the auction page behind a password (or a signed Magic Link) so only invited bidders can access it.', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                class_exists( 'GlocalSaino_Wppw_Core' ),
                'https://glocalsaino.com/webpagespassworded/',
                GSADS_URL . 'assets/img/icon-webpagespassworded.png'
            );
            ?>

            <h2 style="margin-top:32px;"><?php esc_html_e( 'Automate your auctions', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></h2>
            <p style="max-width:760px;font-size:14px;">
                <?php esc_html_e( 'GlocalSaino Automations Based on Triggers is free; its add-on Automations Bridge connects your auctions with your automations.', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>
            </p>

            <?php
            $this->render_extension_card(
                __( 'GlocalSaino Automations Based on Triggers', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                __( 'Automate the rest of your website without code: when a form is sent or a link or a button is clicked, send emails, call webhooks, store the data in tables or schedule what happens next.', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                defined( 'GSAAT_VERSION' ),
                'https://glocalsaino.com/automationsbasedontriggers/',
                GSADS_URL . 'assets/img/icon-automations-based-on-triggers.png'
            );

            $this->render_extension_card(
                __( 'GlocalSaino Automations Bridge', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                __( 'Send every bid, the winner of each auction, and start and closing-soon alerts to any webhook, CRM or billing system — or to an email or a table.', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                defined( 'GSAATB_VERSION' ),
                'https://glocalsaino.com/automationsbridge/',
                GSADS_URL . 'assets/img/icon-automations-bridge.png'
            );
            ?>
        </div>
        <?php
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

        // Bank transfer payment details
        foreach ( self::payment_fields() as $field => $data ) {
            if ( ! isset( $_POST[ $field ] ) ) {
                continue;
            }
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized just below, via strtoupper()+preg_replace() for iban/bic or sanitize_text_field() otherwise.
            $raw = wp_unslash( $_POST[ $field ] );
            if ( in_array( $data['sanitize'], [ 'iban', 'bic' ], true ) ) {
                $value = strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', $raw ) );
            } else {
                $value = sanitize_text_field( $raw );
            }
            update_option( $field, $value );
        }
        if ( isset( $_POST['glocalsaino_auction_payment_notes'] ) ) {
            update_option( 'glocalsaino_auction_payment_notes', sanitize_textarea_field( wp_unslash( $_POST['glocalsaino_auction_payment_notes'] ) ) );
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
        $active_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'general';
        $base_url   = admin_url( 'edit.php?post_type=glocalsaino_auction&page=glocalsaino-auction-settings' );

        /**
         * Settings page tabs, keyed by slug (used in the ?tab= query var).
         * Each entry: ['label' => string, 'callback' => callable (no args)].
         * Add-ons use this to register their own tab instead of forking render().
         *
         * @param array $tabs
         */
        $tabs = apply_filters( 'glocalsaino_auction_settings_tabs', [
            'general'    => [
                'label'    => __( 'General', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                'callback' => [ $this, 'render_general_tab' ],
            ],
            'payment'    => [
                'label'    => __( 'Payment', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                'callback' => [ $this, 'render_payment_tab' ],
            ],
            'emails'     => [
                'label'    => __( 'Emails', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                'callback' => [ $this, 'render_emails_tab' ],
            ],
            'appearance' => [
                'label'    => __( 'Appearance', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                'callback' => [ $this, 'render_appearance_tab' ],
            ],
        ] );

        if ( ! isset( $tabs[ $active_tab ] ) ) {
            $active_tab = 'general';
        }
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Auction Settings', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></h1>

            <?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only success notice, not a state change. ?>
            <?php if ( isset( $_GET['saved'] ) ) : ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></p></div>
            <?php endif; ?>

            <nav class="nav-tab-wrapper">
                <?php foreach ( $tabs as $slug => $tab ) : ?>
                <a href="<?php echo esc_url( $base_url . '&tab=' . $slug ); ?>" class="nav-tab <?php echo $slug === $active_tab ? 'nav-tab-active' : ''; ?>">
                    <?php echo esc_html( $tab['label'] ); ?>
                </a>
                <?php endforeach; ?>
            </nav>

            <div style="background:#fff;border:1px solid #ccd0d4;border-top:none;padding:20px;max-width:920px;">
                <?php call_user_func( $tabs[ $active_tab ]['callback'] ); ?>
            </div>
        </div>
        <?php
    }

    // -------------------------------------------------------------------------
    // Tab renderers
    // -------------------------------------------------------------------------

    private function render_general_tab() {
        $rem_minutes       = intval( get_option( 'glocalsaino_auction_reminder_minutes', 60 ) );
        $currency_symbol   = get_option( 'glocalsaino_auction_currency_symbol', '€' );
        $currency_position = get_option( 'glocalsaino_auction_currency_position', 'after' );
        ?>
        <div style="background:#f9f9f9;border:1px solid #ddd;border-radius:4px;padding:16px 20px;margin-bottom:20px;max-width:820px;">
            <h2 style="font-size:1em;margin-top:0;">
                <?php esc_html_e( 'Shortcodes', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>
            </h2>
            <table class="form-table" style="margin:0;">
                <tr>
                    <th scope="row" style="width:220px;"><?php esc_html_e( 'Single auction', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></th>
                    <td>
                        <code>[glocalsaino_auction id="123"]</code>
                        <p class="description">
                            <?php esc_html_e( 'Displays the status badge, countdown, current bid, and bid form for one auction. Also shown, ready to copy, on that auction\'s own edit screen.', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Gallery of auctions', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></th>
                    <td>
                        <code>[glocalsaino_auctions]</code>
                        <p class="description">
                            <?php esc_html_e( 'Displays a card grid of all published auctions — image, status, current bid or starting price, and a "View Auction" button. Place it on any page.', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>
                        </p>
                        <p class="description">
                            <?php esc_html_e( 'Optional attributes:', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>
                            <code>category="slug"</code> <?php esc_html_e( '(filter by one or more auction categories, comma-separated)', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>,
                            <code>limit="6"</code> <?php esc_html_e( '(cap how many are shown — default: all)', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>.
                        </p>
                        <p class="description">
                            <?php esc_html_e( 'Example:', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>
                            <code>[glocalsaino_auctions category="furniture" limit="8"]</code>
                        </p>
                    </td>
                </tr>
            </table>
        </div>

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

    private function render_payment_tab() {
        $notes = get_option( 'glocalsaino_auction_payment_notes', '' );
        ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <input type="hidden" name="action" value="glocalsaino_save_settings">
            <?php wp_nonce_field( 'glocalsaino_auction_settings_save' ); ?>

            <h2 style="font-size:1em;border-bottom:1px solid #ddd;padding-bottom:8px;margin-top:0;">
                <?php esc_html_e( 'Bank transfer', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>
            </h2>
            <p class="description">
                <?php esc_html_e( 'These details are included in the "auction ended" email sent to the winner of a direct auction, so they know how to pay you. In a reverse auction it\'s the other way round — you owe the winning bidder — so that email asks them to reply with their own bank details instead.', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>
            </p>
            <p class="description">
                <?php
                printf(
                    /* translators: %s: link to the Appearance tab */
                    esc_html__( 'The wording used to present these details (and the reverse-auction request) can be translated or reworded under %s → Text strings → Payment.', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                    '<strong>' . esc_html__( 'Appearance', 'glocalsaino-auctions-displayed-by-shortcodes' ) . '</strong>'
                );
                ?>
            </p>
            <table class="form-table">
                <?php foreach ( self::payment_fields() as $field => $data ) : ?>
                <tr>
                    <th scope="row">
                        <label for="<?php echo esc_attr( $field ); ?>"><?php echo esc_html( $data['label'] ); ?></label>
                    </th>
                    <td>
                        <input
                            type="text"
                            id="<?php echo esc_attr( $field ); ?>"
                            name="<?php echo esc_attr( $field ); ?>"
                            value="<?php echo esc_attr( get_option( $field, '' ) ); ?>"
                            class="regular-text"
                        >
                    </td>
                </tr>
                <?php endforeach; ?>
                <tr>
                    <th scope="row">
                        <label for="glocalsaino_auction_payment_notes"><?php esc_html_e( 'Additional instructions (optional)', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></label>
                    </th>
                    <td>
                        <textarea
                            id="glocalsaino_auction_payment_notes"
                            name="glocalsaino_auction_payment_notes"
                            rows="3"
                            class="large-text"
                        ><?php echo esc_textarea( $notes ); ?></textarea>
                        <p class="description"><?php esc_html_e( 'For example: a payment deadline, or asking the winner to include the auction name as the transfer reference.', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></p>
                    </td>
                </tr>
            </table>
            <p class="description">
                <?php esc_html_e( 'Leave the account holder name or IBAN empty to disable bank transfer instructions for direct auctions.', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>
            </p>

            <?php submit_button( __( 'Save payment details', 'glocalsaino-auctions-displayed-by-shortcodes' ) ); ?>
        </form>
        <?php
    }

    private function render_emails_tab() {
        $email_format = get_option( 'glocalsaino_auction_email_format', 'plain' );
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
        $overrides = get_option( 'glocalsaino_auction_text_overrides', [] );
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

        /**
         * Default subject line for an email $type not defined above — lets an
         * add-on registering its own type (via glocalsaino_auction_email_types)
         * also supply the default content shown until an admin customises it.
         *
         * @param string $subject
         * @param string $type
         */
        return apply_filters( 'glocalsaino_auction_email_default_subject', $subjects[ $type ] ?? '', $type );
    }

    public static function default_body( $type ) {
        /* translators: Placeholders like {bidder_name}, {bid_amount} etc. must not be translated */
        $bodies = [
            'bid_confirmation' => __( "Hi {bidder_name},\n\nYour bid of {bid_amount} on \"{product_name}\" has been placed.\n\nCloses: {end_date}\nView item: {product_url}\n\nGood luck!\n{site_name}", 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'bid_admin'        => __( "{bidder_name} placed a bid of {bid_amount} on \"{product_name}\".\n\nView item: {product_url}", 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'bid_outbid'       => __( "Hi {bidder_name},\n\nSomeone bid {bid_amount} on \"{product_name}\" and outbid you.\n\nBid again: {product_url}\n\nGood luck!", 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'end_winner'       => __( "Hi {winner_name},\n\nCongratulations! You won the auction for \"{product_name}\" with a bid of {bid_amount}.\n\n{payment_instructions}\n\nWe will be in touch shortly.\n\nBest regards,\n{site_name}", 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'end_admin'        => __( "The auction for \"{product_name}\" has ended.\n\nWinner: {winner_name} ({winner_email})\nWinning bid: {bid_amount}\n\nView item: {product_url}", 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'reminder'         => __( "Hi {bidder_name},\n\nOnly a few minutes left before \"{product_name}\" closes.\n\nCurrent bid: {bid_amount}\nCloses: {end_date}\n\nBid now: {product_url}", 'glocalsaino-auctions-displayed-by-shortcodes' ),
        ];

        /**
         * Default body for an email $type not defined above — see
         * glocalsaino_auction_email_default_subject above.
         *
         * @param string $body
         * @param string $type
         */
        return apply_filters( 'glocalsaino_auction_email_default_body', $bodies[ $type ] ?? '', $type );
    }
}
