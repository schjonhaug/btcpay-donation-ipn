<?php
/**
 * Admin Settings
 *
 * Handles the plugin settings page under WooCommerce menu.
 *
 * @package BTCPay_Donation_IPN
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Admin Settings class.
 */
class BTCPay_Donation_Admin_Settings {

    /**
     * Single instance of the class.
     *
     * @var BTCPay_Donation_Admin_Settings|null
     */
    private static $instance = null;

    /**
     * Settings option name.
     *
     * @var string
     */
    private $option_name = 'btcpay_donation_ipn_settings';

    /**
     * Get the single instance.
     *
     * @return BTCPay_Donation_Admin_Settings
     */
    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor.
     */
    private function __construct() {
        add_action( 'admin_menu', array( $this, 'add_menu_page' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_filter( 'plugin_action_links_btcpay-donation-ipn/btcpay-donation-ipn.php', array( $this, 'add_settings_link' ) );
    }

    /**
     * Add submenu page under WooCommerce.
     */
    public function add_menu_page() {
        add_submenu_page(
            'woocommerce',
            __( 'BTCPay Donation IPN', 'btcpay-donation-ipn' ),
            __( 'BTCPay Donation IPN', 'btcpay-donation-ipn' ),
            'manage_woocommerce',
            'btcpay-donation-ipn',
            array( $this, 'render_settings_page' )
        );
    }

    /**
     * Register settings.
     */
    public function register_settings() {
        register_setting(
            'btcpay_donation_ipn_settings_group',
            $this->option_name,
            array( $this, 'sanitize_settings' )
        );

        add_settings_section(
            'btcpay_donation_ipn_main',
            __( 'BTCPay Server Configuration', 'btcpay-donation-ipn' ),
            array( $this, 'render_section_description' ),
            'btcpay-donation-ipn'
        );

        add_settings_field(
            'btcpay_server_url',
            __( 'BTCPay Server URL', 'btcpay-donation-ipn' ),
            array( $this, 'render_text_field' ),
            'btcpay-donation-ipn',
            'btcpay_donation_ipn_main',
            array(
                'field'       => 'btcpay_server_url',
                'description' => __( 'Your BTCPay Server URL (e.g., https://btcpay.example.com)', 'btcpay-donation-ipn' ),
                'placeholder' => 'https://btcpay.example.com',
            )
        );

        add_settings_field(
            'store_id',
            __( 'Store ID', 'btcpay-donation-ipn' ),
            array( $this, 'render_text_field' ),
            'btcpay-donation-ipn',
            'btcpay_donation_ipn_main',
            array(
                'field'       => 'store_id',
                'description' => __( 'Your BTCPay Store ID.', 'btcpay-donation-ipn' ),
            )
        );

        add_settings_field(
            'api_key',
            __( 'API Key', 'btcpay-donation-ipn' ),
            array( $this, 'render_password_field' ),
            'btcpay-donation-ipn',
            'btcpay_donation_ipn_main',
            array(
                'field'       => 'api_key',
                'description' => __( 'API key with btcpay.store.canviewinvoices permission.', 'btcpay-donation-ipn' ),
            )
        );

        add_settings_field(
            'webhook_secret',
            __( 'Webhook Secret', 'btcpay-donation-ipn' ),
            array( $this, 'render_password_field' ),
            'btcpay-donation-ipn',
            'btcpay_donation_ipn_main',
            array(
                'field'       => 'webhook_secret',
                'description' => __( 'The webhook secret from BTCPay Server for signature verification.', 'btcpay-donation-ipn' ),
            )
        );

        add_settings_field(
            'donation_product',
            __( 'Donation Product', 'btcpay-donation-ipn' ),
            array( $this, 'render_product_select' ),
            'btcpay-donation-ipn',
            'btcpay_donation_ipn_main',
            array(
                'field'       => 'donation_product',
                'description' => __( 'Select your wc-donation-platform donation product.', 'btcpay-donation-ipn' ),
            )
        );
    }

    /**
     * Sanitize settings on save.
     *
     * @param array $input The input array.
     * @return array Sanitized settings.
     */
    public function sanitize_settings( $input ) {
        $sanitized = array();

        $sanitized['btcpay_server_url'] = isset( $input['btcpay_server_url'] )
            ? esc_url_raw( rtrim( $input['btcpay_server_url'], '/' ) )
            : '';

        $sanitized['store_id'] = isset( $input['store_id'] )
            ? sanitize_text_field( $input['store_id'] )
            : '';

        $sanitized['api_key'] = isset( $input['api_key'] )
            ? sanitize_text_field( $input['api_key'] )
            : '';

        $sanitized['webhook_secret'] = isset( $input['webhook_secret'] )
            ? sanitize_text_field( $input['webhook_secret'] )
            : '';

        $sanitized['donation_product'] = isset( $input['donation_product'] )
            ? absint( $input['donation_product'] )
            : '';

        return $sanitized;
    }

    /**
     * Render section description.
     */
    public function render_section_description() {
        $webhook_url = rest_url( 'btcpay-donation/v1/ipn' );
        ?>
        <p><?php esc_html_e( 'Configure your BTCPay Server connection settings below.', 'btcpay-donation-ipn' ); ?></p>
        <p>
            <strong><?php esc_html_e( 'Webhook URL:', 'btcpay-donation-ipn' ); ?></strong>
            <code><?php echo esc_html( $webhook_url ); ?></code>
            <br>
            <span class="description"><?php esc_html_e( 'Use this URL when creating a webhook in BTCPay Server. Enable "InvoiceSettled" and/or "InvoicePaymentSettled" events.', 'btcpay-donation-ipn' ); ?></span>
        </p>
        <?php
    }

    /**
     * Render a text input field.
     *
     * @param array $args Field arguments.
     */
    public function render_text_field( $args ) {
        $settings    = get_option( $this->option_name, array() );
        $field       = $args['field'];
        $value       = isset( $settings[ $field ] ) ? $settings[ $field ] : '';
        $placeholder = isset( $args['placeholder'] ) ? $args['placeholder'] : '';
        ?>
        <input
            type="text"
            id="<?php echo esc_attr( $field ); ?>"
            name="<?php echo esc_attr( $this->option_name . '[' . $field . ']' ); ?>"
            value="<?php echo esc_attr( $value ); ?>"
            placeholder="<?php echo esc_attr( $placeholder ); ?>"
            class="regular-text"
        >
        <?php if ( isset( $args['description'] ) ) : ?>
            <p class="description"><?php echo esc_html( $args['description'] ); ?></p>
        <?php endif; ?>
        <?php
    }

    /**
     * Render a password input field.
     *
     * @param array $args Field arguments.
     */
    public function render_password_field( $args ) {
        $settings = get_option( $this->option_name, array() );
        $field    = $args['field'];
        $value    = isset( $settings[ $field ] ) ? $settings[ $field ] : '';
        ?>
        <input
            type="password"
            id="<?php echo esc_attr( $field ); ?>"
            name="<?php echo esc_attr( $this->option_name . '[' . $field . ']' ); ?>"
            value="<?php echo esc_attr( $value ); ?>"
            class="regular-text"
        >
        <?php if ( isset( $args['description'] ) ) : ?>
            <p class="description"><?php echo esc_html( $args['description'] ); ?></p>
        <?php endif; ?>
        <?php
    }

    /**
     * Render product select dropdown.
     *
     * @param array $args Field arguments.
     */
    public function render_product_select( $args ) {
        $settings = get_option( $this->option_name, array() );
        $field    = $args['field'];
        $value    = isset( $settings[ $field ] ) ? $settings[ $field ] : '';

        $products = wc_get_products(
            array(
                'limit'  => -1,
                'status' => 'publish',
            )
        );
        ?>
        <select
            id="<?php echo esc_attr( $field ); ?>"
            name="<?php echo esc_attr( $this->option_name . '[' . $field . ']' ); ?>"
            class="regular-text"
        >
            <option value=""><?php esc_html_e( '— Select a product —', 'btcpay-donation-ipn' ); ?></option>
            <?php foreach ( $products as $product ) : ?>
                <option
                    value="<?php echo esc_attr( $product->get_id() ); ?>"
                    <?php selected( $value, $product->get_id() ); ?>
                >
                    <?php echo esc_html( $product->get_name() ); ?> (#<?php echo esc_html( $product->get_id() ); ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <?php if ( isset( $args['description'] ) ) : ?>
            <p class="description"><?php echo esc_html( $args['description'] ); ?></p>
        <?php endif; ?>
        <?php
    }

    /**
     * Render the settings page.
     */
    public function render_settings_page() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }
        ?>
        <div class="wrap">
            <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

            <?php settings_errors(); ?>

            <form action="options.php" method="post">
                <?php
                settings_fields( 'btcpay_donation_ipn_settings_group' );
                do_settings_sections( 'btcpay-donation-ipn' );
                submit_button( __( 'Save Settings', 'btcpay-donation-ipn' ) );
                ?>
            </form>

            <hr>

            <h2><?php esc_html_e( 'Setup Instructions', 'btcpay-donation-ipn' ); ?></h2>
            <ol>
                <li><?php esc_html_e( 'In your BTCPay Server, go to your store settings and create an API key with the "btcpay.store.canviewinvoices" permission.', 'btcpay-donation-ipn' ); ?></li>
                <li><?php esc_html_e( 'Create a webhook in BTCPay Server pointing to the webhook URL shown above.', 'btcpay-donation-ipn' ); ?></li>
                <li><?php esc_html_e( 'Enable the "InvoiceSettled" event for the webhook.', 'btcpay-donation-ipn' ); ?></li>
                <li><?php esc_html_e( 'Copy the webhook secret and paste it in the settings above.', 'btcpay-donation-ipn' ); ?></li>
                <li><?php esc_html_e( 'Select your wc-donation-platform donation product.', 'btcpay-donation-ipn' ); ?></li>
                <li><?php esc_html_e( 'Add the BTCPay Pay Button to your donation page.', 'btcpay-donation-ipn' ); ?></li>
            </ol>
        </div>
        <?php
    }

    /**
     * Add settings link to plugins page.
     *
     * @param array $links Existing links.
     * @return array Modified links.
     */
    public function add_settings_link( $links ) {
        $settings_link = sprintf(
            '<a href="%s">%s</a>',
            admin_url( 'admin.php?page=btcpay-donation-ipn' ),
            __( 'Settings', 'btcpay-donation-ipn' )
        );
        array_unshift( $links, $settings_link );
        return $links;
    }
}
