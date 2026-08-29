<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class GSADS_Settings {

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'register_page' ] );
        add_action( 'admin_post_glocalsaino_save_settings', [ $this, 'save' ] );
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
    // Admin page registration
    // -------------------------------------------------------------------------

    public function register_page() {
        add_submenu_page(
            'edit.php?post_type=glocalsaino_auction',
            __( 'Auction Settings', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            __( 'Settings', 'glocalsaino-auctions-displayed-by-shortcodes' ),
            'manage_options',
            'glocalsaino-auction-settings',
            [ $this, 'render' ]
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
        ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <input type="hidden" name="action" value="glocalsaino_save_settings">
            <?php wp_nonce_field( 'glocalsaino_auction_settings_save' ); ?>

            <h2 style="font-size:1em;border-bottom:1px solid #ddd;padding-bottom:8px;margin-top:0;">
                <?php esc_html_e( 'Custom CSS', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>
            </h2>
            <p class="description">
                <?php esc_html_e( 'Add CSS rules here to adapt the auction box and gallery to your theme. This is loaded after the plugin\'s own stylesheet, so your rules take priority.', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>
            </p>
            <p class="description">
                <?php esc_html_e( 'Useful class names: .gsads-auction-box, .gsads-bid-btn, .gsads-gallery, .gsads-gallery-card, .gsads-gallery-card-btn.', 'glocalsaino-auctions-displayed-by-shortcodes' ); ?>
            </p>
            <textarea
                name="glocalsaino_auction_custom_css"
                rows="16"
                class="large-text"
                style="font-family:monospace;font-size:13px;"
                placeholder="<?php echo esc_attr( ".gsads-auction-box {\n    border-radius: 0;\n}" ); ?>"
            ><?php echo esc_textarea( $custom_css ); ?></textarea>

            <?php submit_button( __( 'Save CSS', 'glocalsaino-auctions-displayed-by-shortcodes' ) ); ?>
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
