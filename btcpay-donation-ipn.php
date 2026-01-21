<?php
/**
 * Plugin Name: BTCPay Donation IPN
 * Plugin URI: https://github.com/schjonhaug/btcpay-donation-ipn
 * Description: Receives BTCPay Server Pay Button IPN webhooks and creates WooCommerce donation orders compatible with wc-donation-platform.
 * Version: 1.0.0
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Author: Andreas Schjønhaug
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: btcpay-donation-ipn
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'BTCPAY_DONATION_IPN_VERSION', '1.0.0' );
define( 'BTCPAY_DONATION_IPN_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'BTCPAY_DONATION_IPN_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Main plugin class.
 */
final class BTCPay_Donation_IPN {

    /**
     * Single instance of the class.
     *
     * @var BTCPay_Donation_IPN|null
     */
    private static $instance = null;

    /**
     * Get the single instance.
     *
     * @return BTCPay_Donation_IPN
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
        add_action( 'plugins_loaded', array( $this, 'init' ) );
        register_activation_hook( __FILE__, array( $this, 'activate' ) );
    }

    /**
     * Initialize the plugin.
     */
    public function init() {
        if ( ! $this->check_dependencies() ) {
            return;
        }

        $this->load_includes();
        $this->init_hooks();
    }

    /**
     * Check if WooCommerce is active.
     *
     * @return bool
     */
    private function check_dependencies() {
        if ( ! class_exists( 'WooCommerce' ) ) {
            add_action( 'admin_notices', array( $this, 'woocommerce_missing_notice' ) );
            return false;
        }
        return true;
    }

    /**
     * Display notice if WooCommerce is not active.
     */
    public function woocommerce_missing_notice() {
        ?>
        <div class="notice notice-error">
            <p><?php esc_html_e( 'BTCPay Donation IPN requires WooCommerce to be installed and activated.', 'btcpay-donation-ipn' ); ?></p>
        </div>
        <?php
    }

    /**
     * Load include files.
     */
    private function load_includes() {
        require_once BTCPAY_DONATION_IPN_PLUGIN_DIR . 'includes/class-btcpay-api-client.php';
        require_once BTCPAY_DONATION_IPN_PLUGIN_DIR . 'includes/class-donation-order-creator.php';
        require_once BTCPAY_DONATION_IPN_PLUGIN_DIR . 'includes/class-btcpay-ipn-handler.php';
        require_once BTCPAY_DONATION_IPN_PLUGIN_DIR . 'includes/class-admin-settings.php';
    }

    /**
     * Initialize hooks.
     */
    private function init_hooks() {
        BTCPay_IPN_Handler::instance();
        BTCPay_Donation_Admin_Settings::instance();
    }

    /**
     * Plugin activation.
     */
    public function activate() {
        if ( ! get_option( 'btcpay_donation_ipn_settings' ) ) {
            add_option( 'btcpay_donation_ipn_settings', array(
                'btcpay_server_url' => '',
                'api_key'           => '',
                'webhook_secret'    => '',
                'store_id'          => '',
                'donation_product'  => '',
            ) );
        }
    }
}

/**
 * Returns the main instance of the plugin.
 *
 * @return BTCPay_Donation_IPN
 */
function btcpay_donation_ipn() {
    return BTCPay_Donation_IPN::instance();
}

btcpay_donation_ipn();
