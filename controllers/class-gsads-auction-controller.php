<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class GSADS_Auction_Controller {

    public function __construct() {
        add_action( 'after_setup_theme', [ $this, 'add_thumbnail_support' ] );
        add_action( 'init', [ $this, 'register_post_type' ] );
        add_action( 'init', [ $this, 'register_taxonomy' ] );
        add_action( 'init', [ $this, 'register_shortcode' ] );
        add_action( 'init', [ $this, 'register_gallery_shortcode' ] );
        add_action( 'wp_enqueue_scripts', [ $this, 'maybe_enqueue_frontend_assets' ] );

        add_filter( 'manage_glocalsaino_auction_posts_columns', [ $this, 'admin_columns' ] );
        add_action( 'manage_glocalsaino_auction_posts_custom_column', [ $this, 'render_admin_column' ], 10, 2 );

        add_action( 'add_meta_boxes_glocalsaino_auction', [ $this, 'add_meta_boxes' ] );
        add_action( 'save_post_glocalsaino_auction', [ $this, 'save_auction_fields' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_assets' ] );

        add_action( 'wp_ajax_glocalsaino_place_bid', [ $this, 'handle_bid' ] );
        add_action( 'wp_ajax_nopriv_glocalsaino_place_bid', [ $this, 'handle_bid' ] );
    }

    // -------------------------------------------------------------------------
    // Custom post type: glocalsaino_auction
    // -------------------------------------------------------------------------

    /**
     * Guarantee the Featured Image box and thumbnail output work regardless of
     * whether the active theme itself declares 'post-thumbnails' support.
     */
    public function add_thumbnail_support() {
        add_theme_support( 'post-thumbnails', [ 'glocalsaino_auction' ] );
    }

    public function register_post_type() {
        register_post_type( 'glocalsaino_auction', [
            'labels' => [
                'name'          => __( 'Auctions', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                'singular_name' => __( 'Auction', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                'add_new_item'  => __( 'Add Auction', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                'edit_item'     => __( 'Edit Auction', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                'new_item'      => __( 'New Auction', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                'view_item'     => __( 'View Auction', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                'search_items'  => __( 'Search Auctions', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                'not_found'     => __( 'No auctions found', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                'menu_name'     => __( 'Auctions', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            ],
            'public'          => false,
            'show_ui'         => true,
            'show_in_menu'    => true,
            'menu_icon'       => 'dashicons-hammer',
            'supports'        => [ 'title', 'thumbnail' ],
            'capability_type' => 'post',
            'map_meta_cap'    => true,
        ] );
    }

    // -------------------------------------------------------------------------
    // Taxonomy: glocalsaino_auction_category
    // -------------------------------------------------------------------------

    public function register_taxonomy() {
        register_taxonomy( 'glocalsaino_auction_category', 'glocalsaino_auction', [
            'labels' => [
                'name'          => __( 'Auction Categories', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                'singular_name' => __( 'Auction Category', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                'search_items'  => __( 'Search Categories', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                'all_items'     => __( 'All Categories', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                'edit_item'     => __( 'Edit Category', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                'add_new_item'  => __( 'Add New Category', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                'new_item_name' => __( 'New Category Name', 'glocalsaino-auctions-displayed-by-shortcodes' ),
                'menu_name'     => __( 'Categories', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            ],
            'hierarchical'      => true,
            'public'            => false,
            'show_ui'           => true,
            'show_in_menu'      => true,
            'show_admin_column' => true,
            'query_var'         => false,
            'rewrite'           => false,
        ] );
    }

    // -------------------------------------------------------------------------
    // Admin list table columns
    // -------------------------------------------------------------------------

    public function admin_columns( $columns ) {
        $new = [];
        foreach ( $columns as $key => $label ) {
            if ( 'title' === $key ) {
                $new['glocalsaino_thumbnail'] = __( 'Image', 'glocalsaino-auctions-displayed-by-shortcodes' );
            }
            $new[ $key ] = $label;
            if ( 'title' === $key ) {
                $new['glocalsaino_shortcode']   = __( 'Shortcode', 'glocalsaino-auctions-displayed-by-shortcodes' );
                $new['glocalsaino_type']        = __( 'Type', 'glocalsaino-auctions-displayed-by-shortcodes' );
                $new['glocalsaino_current_bid'] = __( 'Current bid', 'glocalsaino-auctions-displayed-by-shortcodes' );
                $new['glocalsaino_end_time']    = __( 'Closes', 'glocalsaino-auctions-displayed-by-shortcodes' );
                $new['glocalsaino_status']      = __( 'Status', 'glocalsaino-auctions-displayed-by-shortcodes' );
            }
        }
        return $new;
    }

    public function render_admin_column( $column, $auction_id ) {
        switch ( $column ) {
            case 'glocalsaino_thumbnail':
                if ( has_post_thumbnail( $auction_id ) ) {
                    echo wp_kses_post( get_the_post_thumbnail( $auction_id, [ 40, 40 ] ) );
                } else {
                    echo '—';
                }
                break;
            case 'glocalsaino_shortcode':
                echo '<code>[glocalsaino_auction id="' . esc_attr( $auction_id ) . '"]</code>';
                break;
            case 'glocalsaino_type':
                echo GSADS_Auction_Helper::is_reverse( $auction_id )
                    ? esc_html__( 'Reverse', 'glocalsaino-auctions-displayed-by-shortcodes' )
                    : esc_html__( 'Direct', 'glocalsaino-auctions-displayed-by-shortcodes' );
                break;
            case 'glocalsaino_current_bid':
                $current = GSADS_Auction_Helper::get_current_bid( $auction_id );
                echo $current > 0
                    ? wp_kses_post( GSADS_Auction_Helper::format_price( $current ) )
                    : '—';
                break;
            case 'glocalsaino_end_time':
                $end_time = GSADS_Auction_Helper::get_auction_end_time( $auction_id );
                if ( $end_time ) {
                    echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $end_time ) );
                } elseif ( GSADS_Auction_Helper::is_unlimited( $auction_id ) ) {
                    esc_html_e( 'No end date', 'glocalsaino-auctions-displayed-by-shortcodes' );
                } else {
                    echo '—';
                }
                break;
            case 'glocalsaino_status':
                if ( ! GSADS_Auction_Helper::has_auction_started( $auction_id ) ) {
                    esc_html_e( 'Upcoming', 'glocalsaino-auctions-displayed-by-shortcodes' );
                } elseif ( GSADS_Auction_Helper::is_auction_active( $auction_id ) ) {
                    esc_html_e( 'Active', 'glocalsaino-auctions-displayed-by-shortcodes' );
                } else {
                    esc_html_e( 'Ended', 'glocalsaino-auctions-displayed-by-shortcodes' );
                }
                break;
        }
    }

    // -------------------------------------------------------------------------
    // Admin: metabox assets
    // -------------------------------------------------------------------------

    public function enqueue_admin_assets( $hook ) {
        if ( ! in_array( $hook, [ 'post.php', 'post-new.php' ], true ) ) {
            return;
        }

        $screen = get_current_screen();
        if ( ! $screen || 'glocalsaino_auction' !== $screen->post_type ) {
            return;
        }

        wp_enqueue_script(
            'glocalsaino-auction-admin',
            GSADS_URL . 'assets/js/admin-metabox.js',
            [],
            '1.1.0',
            true
        );
    }

    // -------------------------------------------------------------------------
    // Frontend assets
    // -------------------------------------------------------------------------

    /**
     * Enqueues the shared stylesheet (plus any saved custom CSS) and, when the
     * single-auction shortcode is present, the bid-form script — as early as
     * wp_enqueue_scripts, so the stylesheet actually makes it into <head>.
     * Enqueuing from inside a shortcode's render callback (which only runs
     * during the_content, after wp_head has already printed styles) is too
     * late for styles to appear reliably; the render callbacks below still
     * enqueue too, as a fallback for shortcodes injected outside post_content
     * (widgets, template parts) that this has_shortcode() scan can't see.
     */
    public function maybe_enqueue_frontend_assets() {
        if ( ! is_singular() ) {
            return;
        }

        $post = get_post();
        if ( ! $post ) {
            return;
        }

        $has_single  = has_shortcode( $post->post_content, 'glocalsaino_auction' );
        $has_gallery = has_shortcode( $post->post_content, 'glocalsaino_auctions' );

        if ( ! $has_single && ! $has_gallery ) {
            return;
        }

        $this->enqueue_frontend_style();

        if ( $has_single ) {
            wp_enqueue_script( 'glocalsaino-auction-js', GSADS_URL . 'assets/js/auction.js', [ 'jquery' ], '1.1.0', true );
        }
    }

    /**
     * Registers/enqueues the shared stylesheet and attaches the saved color
     * overrides to it. Guarded so repeated calls (early hook + shortcode
     * render callbacks both call this) never attach the inline CSS more than once.
     */
    private function enqueue_frontend_style() {
        static $done = false;
        if ( $done ) {
            return;
        }
        $done = true;

        wp_enqueue_style( 'glocalsaino-auction-css', GSADS_URL . 'assets/css/auction.css', [], '1.1.0' );

        // Color pickers (Appearance tab): override the CSS custom properties
        // declared in auction.css, skipping any left at their default value
        // so sites that never touch this section emit no extra <style> at all.
        // The option values are already validated hex colors (sanitize_hex_color()
        // at save time), safe to place directly into CSS without further escaping.
        $color_css = '';
        foreach ( GSADS_Settings::color_fields() as $field => $data ) {
            $value = get_option( $field, '' );
            if ( $value && $value !== $data['default'] ) {
                $color_css .= $data['variable'] . ':' . $value . ';';
            }
        }
        if ( '' !== $color_css ) {
            wp_add_inline_style( 'glocalsaino-auction-css', ':root{' . $color_css . '}' );
        }
    }

    // -------------------------------------------------------------------------
    // Admin: metabox with auction data
    // -------------------------------------------------------------------------

    public function add_meta_boxes() {
        add_meta_box(
            'glocalsaino_auction_data',
            __( 'Auction Data', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            [ $this, 'render_meta_box' ],
            'glocalsaino_auction',
            'normal',
            'high'
        );
    }

    public function render_meta_box( $post ) {
        $auction_id   = $post->ID;
        $auction_type = GSADS_Auction_Helper::get_auction_type( $auction_id );
        $has_bids     = floatval( get_post_meta( $auction_id, '_glocalsaino_current_bid', true ) ) > 0;

        $start_price   = get_post_meta( $auction_id, '_glocalsaino_auction_start_price', true );
        $step_amount   = get_post_meta( $auction_id, '_glocalsaino_auction_step_amount', true );
        $end_timestamp = get_post_meta( $auction_id, '_glocalsaino_auction_end_time', true );
        $end_datetime  = $end_timestamp ? wp_date( 'Y-m-d\TH:i', intval( $end_timestamp ) ) : '';
        $public_url    = get_post_meta( $auction_id, '_glocalsaino_auction_public_url', true );

        // "No closing date" checkbox: default checked for brand-new auctions (no
        // preference stored yet, no end date either); default unchecked for existing
        // auctions saved before this option existed, so their scheduled end date and
        // cron events aren't silently dropped on next save.
        $unlimited_meta = get_post_meta( $auction_id, '_glocalsaino_auction_unlimited', true );
        $is_unlimited   = '' === $unlimited_meta ? ! $end_timestamp : ( 'yes' === $unlimited_meta );

        $start_timestamp = get_post_meta( $auction_id, '_glocalsaino_auction_start_time', true );
        $start_datetime  = $start_timestamp ? wp_date( 'Y-m-d\TH:i', intval( $start_timestamp ) ) : '';

        $instant_price = get_post_meta( $auction_id, '_glocalsaino_auction_instant_price', true );

        wp_nonce_field( 'glocalsaino_auction_save', 'glocalsaino_auction_nonce' );
        ?>
        <table class="form-table">
            <tr>
                <th scope="row"><?php esc_html_e( 'Auction type', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></th>
                <td>
                    <label style="display:block;margin-bottom:6px;">
                        <input type="radio" class="glocalsaino-type-radio" name="_auction_type" value="direct" <?php checked( $auction_type, 'direct' ); ?> <?php disabled( $has_bids ); ?>>
                        <?php esc_html_e( 'Direct (highest bid wins)', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>
                    </label>
                    <label style="display:block;">
                        <input type="radio" class="glocalsaino-type-radio" name="_auction_type" value="reverse" <?php checked( $auction_type, 'reverse' ); ?> <?php disabled( $has_bids ); ?>>
                        <?php esc_html_e( 'Reverse (lowest offer wins, for services)', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>
                    </label>
                    <?php if ( $has_bids ) : ?>
                        <input type="hidden" name="_auction_type" value="<?php echo esc_attr( $auction_type ); ?>">
                        <p class="description"><?php esc_html_e( 'The type cannot be changed once bids have been placed.', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></p>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="_auction_start_price">
                        <span class="glocalsaino-label-direct"><?php esc_html_e( 'Starting price', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></span>
                        <span class="glocalsaino-label-reverse"><?php esc_html_e( 'Starting price', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></span>
                    </label>
                </th>
                <td>
                    <input type="number" step="0.01" min="0" id="_auction_start_price" name="_auction_start_price" value="<?php echo esc_attr( $start_price ); ?>" class="regular-text">
                    <p class="description">
                        <span class="glocalsaino-label-direct"><?php esc_html_e( 'Minimum price to start bidding. Once bids exist, this field is informational only.', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></span>
                        <span class="glocalsaino-label-reverse"><?php esc_html_e( 'Maximum starting price. Offers must be lower than this amount.', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></span>
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="_auction_step_amount">
                        <span class="glocalsaino-label-direct"><?php esc_html_e( 'Minimum increment', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></span>
                        <span class="glocalsaino-label-reverse"><?php esc_html_e( 'Minimum decrease', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></span>
                    </label>
                </th>
                <td>
                    <input type="number" step="0.01" min="0" id="_auction_step_amount" name="_auction_step_amount" value="<?php echo esc_attr( $step_amount ); ?>" class="regular-text">
                    <p class="description">
                        <span class="glocalsaino-label-direct"><?php esc_html_e( 'Minimum amount each bid must increase compared to the previous one.', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></span>
                        <span class="glocalsaino-label-reverse"><?php esc_html_e( 'Minimum amount each offer must decrease compared to the previous one.', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></span>
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="_auction_end_time_input"><?php esc_html_e( 'Closing date and time', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></label></th>
                <td>
                    <label style="display:block;margin-bottom:8px;">
                        <input type="checkbox" id="_auction_no_end_date" name="_auction_no_end_date" <?php checked( $is_unlimited ); ?>>
                        <?php esc_html_e( 'No closing date (runs indefinitely)', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>
                    </label>
                    <div id="glocalsaino-end-date-wrap" <?php echo $is_unlimited ? 'style="display:none;"' : ''; ?>>
                        <input type="datetime-local" id="_auction_end_time_input" name="_auction_end_time_input" value="<?php echo esc_attr( $end_datetime ); ?>">
                        <p class="description"><?php esc_html_e( 'The system will notify the winner automatically when the auction ends.', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></p>
                    </div>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="_auction_public_url"><?php esc_html_e( 'Auction public URL', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></label></th>
                <td>
                    <input type="url" id="_auction_public_url" name="_auction_public_url" value="<?php echo esc_attr( $public_url ); ?>" class="regular-text" placeholder="https://yourdomain.com/item-page">
                    <p class="description"><?php esc_html_e( 'The page where you placed this auction\'s shortcode. Used as the link in emails.', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="_auction_start_time_input"><?php esc_html_e( 'Start date and time', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></label></th>
                <td>
                    <input type="datetime-local" id="_auction_start_time_input" name="_auction_start_time_input" value="<?php echo esc_attr( $start_datetime ); ?>">
                    <p class="description"><?php esc_html_e( 'Optional. The auction will display as "Coming Soon" until this date.', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="_auction_instant_price">
                        <span class="glocalsaino-label-direct"><?php esc_html_e( 'Buy-it-now price', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></span>
                        <span class="glocalsaino-label-reverse"><?php esc_html_e( 'Direct-award price', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></span>
                    </label>
                </th>
                <td>
                    <input type="number" step="0.01" min="0" id="_auction_instant_price" name="_auction_instant_price" value="<?php echo esc_attr( $instant_price ); ?>" class="regular-text">
                    <p class="description">
                        <span class="glocalsaino-label-direct"><?php esc_html_e( 'Optional. If a bidder meets or exceeds this amount, the auction closes immediately and that bidder wins.', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></span>
                        <span class="glocalsaino-label-reverse"><?php esc_html_e( 'Optional. Minimum accepted price. If someone offers exactly this amount, the auction closes immediately. Offers below it are not accepted.', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></span>
                    </p>
                </td>
            </tr>
            <?php
            /**
             * Fires inside the auction metabox's <table class="form-table">, after
             * the last built-in row. Add-ons should output their own <tr> rows here
             * to extend the metabox without forking render_meta_box().
             *
             * @param int $auction_id
             */
            do_action( 'glocalsaino_auction_meta_box_after', $auction_id );
            ?>
        </table>

        <p>
            <strong><?php esc_html_e( 'Shortcode:', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></strong>
            <?php if ( 'auto-draft' === $post->post_status ) : ?>
                <em><?php esc_html_e( 'Save the auction to get its shortcode.', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></em>
            <?php else : ?>
                <code>[glocalsaino_auction id="<?php echo esc_attr( $auction_id ); ?>"]</code>
                <span class="description"><?php esc_html_e( 'Paste it into the page where you describe the auctioned item.', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?></span>
            <?php endif; ?>
        </p>
        <?php
    }

    public function save_auction_fields( $auction_id ) {
        $nonce = isset( $_POST['glocalsaino_auction_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['glocalsaino_auction_nonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'glocalsaino_auction_save' ) ) {
            return;
        }
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( ! current_user_can( 'edit_post', $auction_id ) ) {
            return;
        }

        // Auction type — locked server-side once bids exist, regardless of what was posted.
        $has_bids = floatval( get_post_meta( $auction_id, '_glocalsaino_current_bid', true ) ) > 0;
        if ( ! $has_bids && isset( $_POST['_auction_type'] ) ) {
            $type = 'reverse' === sanitize_key( wp_unslash( $_POST['_auction_type'] ) ) ? 'reverse' : 'direct';
            update_post_meta( $auction_id, '_glocalsaino_auction_type', $type );
        } elseif ( ! get_post_meta( $auction_id, '_glocalsaino_auction_type', true ) ) {
            update_post_meta( $auction_id, '_glocalsaino_auction_type', 'direct' );
        }

        if ( isset( $_POST['_auction_start_price'] ) ) {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by self::sanitize_decimal() below.
            update_post_meta( $auction_id, '_glocalsaino_auction_start_price', self::sanitize_decimal( wp_unslash( $_POST['_auction_start_price'] ) ) );
        }

        if ( isset( $_POST['_auction_step_amount'] ) ) {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by self::sanitize_decimal() below.
            update_post_meta( $auction_id, '_glocalsaino_auction_step_amount', self::sanitize_decimal( wp_unslash( $_POST['_auction_step_amount'] ) ) );
        }

        if ( isset( $_POST['_auction_public_url'] ) ) {
            update_post_meta( $auction_id, '_glocalsaino_auction_public_url', esc_url_raw( wp_unslash( $_POST['_auction_public_url'] ) ) );
        }

        // Start time
        if ( ! empty( $_POST['_auction_start_time_input'] ) ) {
            $start_ts = self::local_datetime_to_timestamp( sanitize_text_field( wp_unslash( $_POST['_auction_start_time_input'] ) ) );
            if ( $start_ts ) {
                update_post_meta( $auction_id, '_glocalsaino_auction_start_time', $start_ts );
            }
        } else {
            delete_post_meta( $auction_id, '_glocalsaino_auction_start_time' );
        }

        // Instant-close price (buy-it-now for direct auctions, direct award for reverse ones)
        if ( isset( $_POST['_auction_instant_price'] ) && $_POST['_auction_instant_price'] !== '' ) {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by self::sanitize_decimal() below.
            update_post_meta( $auction_id, '_glocalsaino_auction_instant_price', self::sanitize_decimal( wp_unslash( $_POST['_auction_instant_price'] ) ) );
        } else {
            delete_post_meta( $auction_id, '_glocalsaino_auction_instant_price' );
        }

        // No closing date (unlimited): clear any scheduled end/reminder events and the
        // stored end time, and skip scheduling entirely — the auction stays active
        // until this box is unchecked and a closing date is set.
        $is_unlimited = isset( $_POST['_auction_no_end_date'] );
        update_post_meta( $auction_id, '_glocalsaino_auction_unlimited', $is_unlimited ? 'yes' : 'no' );

        if ( $is_unlimited ) {
            wp_clear_scheduled_hook( 'glocalsaino_auction_end', [ $auction_id ] );
            wp_clear_scheduled_hook( 'glocalsaino_auction_reminder', [ $auction_id ] );
            delete_post_meta( $auction_id, '_glocalsaino_auction_end_time' );
        } elseif ( ! empty( $_POST['_auction_end_time_input'] ) ) {
            $end_datetime  = sanitize_text_field( wp_unslash( $_POST['_auction_end_time_input'] ) );
            $end_timestamp = self::local_datetime_to_timestamp( $end_datetime );

            if ( $end_timestamp ) {
                wp_clear_scheduled_hook( 'glocalsaino_auction_end', [ $auction_id ] );
                wp_clear_scheduled_hook( 'glocalsaino_auction_reminder', [ $auction_id ] );

                update_post_meta( $auction_id, '_glocalsaino_auction_end_time', $end_timestamp );

                $now             = time();
                $reminder_mins   = intval( get_option( 'glocalsaino_auction_reminder_minutes', 60 ) );
                $reminder_offset = $reminder_mins * MINUTE_IN_SECONDS;

                if ( $end_timestamp > $now ) {
                    wp_schedule_single_event( $end_timestamp, 'glocalsaino_auction_end', [ $auction_id ] );
                }

                $reminder_time = $end_timestamp - $reminder_offset;
                if ( $reminder_time > $now ) {
                    wp_schedule_single_event( $reminder_time, 'glocalsaino_auction_reminder', [ $auction_id ] );
                }
            }
        }

        /**
         * Fires at the end of save_auction_fields(), after the nonce/capability/
         * autosave checks above have already passed. Add-ons should save their
         * own per-auction $_POST fields here — the same nonce ('glocalsaino_auction_save')
         * already covers the whole form submission, no second nonce needed.
         *
         * @param int $auction_id
         */
        do_action( 'glocalsaino_auction_save_fields', $auction_id );
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Converts a datetime-local string (Y-m-d\TH:i) entered in the WordPress
     * admin — which uses the site's configured timezone — to a UTC Unix timestamp.
     */
    private static function local_datetime_to_timestamp( $datetime_str ) {
        try {
            $dt = new DateTime( $datetime_str, wp_timezone() );
            return $dt->getTimestamp();
        } catch ( Exception $e ) {
            return 0;
        }
    }

    /**
     * Normalizes a user-entered price (accepts either "," or "." as decimal
     * separator) to a plain decimal string, without depending on WooCommerce.
     */
    private static function sanitize_decimal( $value ) {
        $value = sanitize_text_field( $value );
        $value = str_replace( ',', '.', $value );
        $value = preg_replace( '/[^0-9.\-]/', '', $value );
        return $value === '' ? '' : (string) floatval( $value );
    }

    // -------------------------------------------------------------------------
    // Shortcode: [glocalsaino_auction id="123"]
    // -------------------------------------------------------------------------

    public function register_shortcode() {
        add_shortcode( 'glocalsaino_auction', [ $this, 'render_shortcode' ] );
    }

    public function render_shortcode( $atts ) {
        $atts = shortcode_atts( [ 'id' => 0 ], $atts, 'glocalsaino_auction' );
        $auction_id = intval( $atts['id'] );

        if ( ! $auction_id || ! GSADS_Auction_Helper::is_auction( $auction_id ) ) {
            return '';
        }

        $is_reverse = GSADS_Auction_Helper::is_reverse( $auction_id );

        $this->enqueue_frontend_style();
        wp_enqueue_script( 'glocalsaino-auction-js', GSADS_URL . 'assets/js/auction.js', [ 'jquery' ], '1.1.0', true );

        wp_localize_script( 'glocalsaino-auction-js', 'glocalsainoAuction', [
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'glocalsaino_place_bid_nonce' ),
            'i18n'     => [
                'placing'    => $is_reverse
                    ? GSADS_Auction_Helper::text( 'placing_offer', __( 'Submitting offer…', 'glocalsaino-auctions-displayed-by-shortcodes' ) )
                    : GSADS_Auction_Helper::text( 'placing_bid', __( 'Placing bid…', 'glocalsaino-auctions-displayed-by-shortcodes' ) ),
                'place_bid'  => $is_reverse
                    ? GSADS_Auction_Helper::text( 'button_offer', __( 'Offer', 'glocalsaino-auctions-displayed-by-shortcodes' ) )
                    : GSADS_Auction_Helper::text( 'button_bid', __( 'Bid', 'glocalsaino-auctions-displayed-by-shortcodes' ) ),
                'ended'      => GSADS_Auction_Helper::text( 'status_ended', __( 'Auction ended', 'glocalsaino-auctions-displayed-by-shortcodes' ) ),
                'ajax_error' => GSADS_Auction_Helper::text( 'connection_error', __( 'Connection error. Please try again.', 'glocalsaino-auctions-displayed-by-shortcodes' ) ),
            ],
        ] );

        ob_start();
        include GSADS_PATH . 'views/auction-form.php';
        include GSADS_PATH . 'views/single-auction-product.php';
        return ob_get_clean();
    }

    // -------------------------------------------------------------------------
    // Shortcode: [glocalsaino_auctions category="slug" limit="-1"] — gallery
    // -------------------------------------------------------------------------

    public function register_gallery_shortcode() {
        add_shortcode( 'glocalsaino_auctions', [ $this, 'render_gallery_shortcode' ] );
    }

    public function render_gallery_shortcode( $atts ) {
        $atts = shortcode_atts( [
            'category' => '',
            'limit'    => -1,
        ], $atts, 'glocalsaino_auctions' );

        $query_args = [
            'post_type'      => 'glocalsaino_auction',
            'post_status'    => 'publish',
            'posts_per_page' => intval( $atts['limit'] ),
            'orderby'        => 'date',
            'order'          => 'DESC',
        ];

        $category = trim( (string) $atts['category'] );
        if ( '' !== $category ) {
            $query_args['tax_query'] = [ [
                'taxonomy' => 'glocalsaino_auction_category',
                'field'    => 'slug',
                'terms'    => array_map( 'sanitize_title', array_map( 'trim', explode( ',', $category ) ) ),
            ] ];
        }

        $this->enqueue_frontend_style();

        $query = new WP_Query( $query_args );

        if ( ! $query->have_posts() ) {
            return '<p class="gsads-gallery-empty">' . esc_html( GSADS_Auction_Helper::text( 'gallery_empty', __( 'No auctions found.', 'glocalsaino-auctions-displayed-by-shortcodes' ) ) ) . '</p>';
        }

        $auction_ids = wp_list_pluck( $query->posts, 'ID' );

        ob_start();
        include GSADS_PATH . 'views/auction-gallery.php';
        return ob_get_clean();
    }

    // -------------------------------------------------------------------------
    // AJAX: bid handler
    // -------------------------------------------------------------------------

    public function handle_bid() {
        $nonce = isset( $_POST['security'] ) ? sanitize_text_field( wp_unslash( $_POST['security'] ) ) : '';

        if ( ! wp_verify_nonce( $nonce, 'glocalsaino_place_bid_nonce' ) ) {
            wp_send_json( [ 'success' => false, 'message' => __( 'Security check failed. Please reload the page and try again.', 'glocalsaino-auctions-displayed-by-shortcodes' ) ] );
            wp_die();
        }

        $product_id = isset( $_POST['product_id'] ) ? intval( $_POST['product_id'] ) : 0;
        $bid_amount = isset( $_POST['bid_amount'] ) ? floatval( $_POST['bid_amount'] ) : 0.0;

        if ( ! $product_id || $bid_amount <= 0 || ! GSADS_Auction_Helper::is_auction( $product_id ) ) {
            wp_send_json( [ 'success' => false, 'message' => __( 'Invalid bid data.', 'glocalsaino-auctions-displayed-by-shortcodes' ) ] );
            wp_die();
        }

        /**
         * Filters the data passed to GSADS_Auction_Model::place_bid().
         *
         * Only 'product_id' and 'bid_amount' are read from $_POST by core —
         * add-ons that need extra bid-time data (e.g. a guest bidder's name/email,
         * a deposit acknowledgement flag) should read it from $_POST themselves,
         * sanitize it, and merge it into $data here.
         *
         * @param array $data  ['product_id' => int, 'bid_amount' => float, ...]
         * @param array $_POST The raw request, for add-ons to read their own fields from.
         */
        $data = apply_filters( 'glocalsaino_bid_request_data', [
            'product_id' => $product_id,
            'bid_amount' => $bid_amount,
        ], $_POST );

        $model    = new GSADS_Auction_Model();
        $response = $model->place_bid( $data );

        wp_send_json( $response );
    }
}
