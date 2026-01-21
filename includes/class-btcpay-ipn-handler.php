<?php
/**
 * BTCPay IPN Handler
 *
 * Handles incoming webhooks from BTCPay Server and verifies signatures.
 *
 * @package BTCPay_Donation_IPN
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * BTCPay IPN Handler class.
 */
class BTCPay_IPN_Handler {

    /**
     * Single instance of the class.
     *
     * @var BTCPay_IPN_Handler|null
     */
    private static $instance = null;

    /**
     * Plugin settings.
     *
     * @var array
     */
    private $settings;

    /**
     * Get the single instance.
     *
     * @return BTCPay_IPN_Handler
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
        $this->settings = get_option( 'btcpay_donation_ipn_settings', array() );
        add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
    }

    /**
     * Register REST API routes.
     */
    public function register_rest_routes() {
        register_rest_route(
            'btcpay-donation/v1',
            '/ipn',
            array(
                'methods'             => 'POST',
                'callback'            => array( $this, 'handle_webhook' ),
                'permission_callback' => '__return_true',
            )
        );
    }

    /**
     * Handle incoming webhook from BTCPay Server.
     *
     * @param WP_REST_Request $request The request object.
     * @return WP_REST_Response|WP_Error Response object.
     */
    public function handle_webhook( WP_REST_Request $request ) {
        $raw_body  = $request->get_body();
        $signature = $request->get_header( 'BTCPay-Sig' );

        $this->log( 'Received webhook request' );

        if ( ! $this->verify_signature( $raw_body, $signature ) ) {
            $this->log( 'Signature verification failed', 'error' );
            return new WP_Error(
                'invalid_signature',
                'Invalid webhook signature.',
                array( 'status' => 401 )
            );
        }

        $this->log( 'Signature verified successfully' );

        $payload = json_decode( $raw_body, true );

        if ( json_last_error() !== JSON_ERROR_NONE ) {
            $this->log( 'Invalid JSON payload', 'error' );
            return new WP_Error(
                'invalid_json',
                'Invalid JSON payload.',
                array( 'status' => 400 )
            );
        }

        $event_type = isset( $payload['type'] ) ? $payload['type'] : '';
        $invoice_id = isset( $payload['invoiceId'] ) ? $payload['invoiceId'] : '';

        $this->log( sprintf( 'Event type: %s, Invoice ID: %s', $event_type, $invoice_id ) );

        if ( ! in_array( $event_type, array( 'InvoiceSettled', 'InvoicePaymentSettled' ), true ) ) {
            $this->log( sprintf( 'Ignoring event type: %s', $event_type ) );
            return new WP_REST_Response(
                array( 'message' => 'Event type ignored.' ),
                200
            );
        }

        if ( empty( $invoice_id ) ) {
            $this->log( 'Missing invoice ID', 'error' );
            return new WP_Error(
                'missing_invoice_id',
                'Invoice ID is required.',
                array( 'status' => 400 )
            );
        }

        $result = $this->process_settled_invoice( $invoice_id );

        if ( is_wp_error( $result ) ) {
            $error_code = $result->get_error_code();

            if ( 'duplicate_order' === $error_code ) {
                $this->log( $result->get_error_message() );
                return new WP_REST_Response(
                    array( 'message' => $result->get_error_message() ),
                    200
                );
            }

            $this->log( $result->get_error_message(), 'error' );
            return new WP_Error(
                $error_code,
                $result->get_error_message(),
                array( 'status' => 500 )
            );
        }

        $this->log( sprintf( 'Order #%d created successfully', $result ) );

        return new WP_REST_Response(
            array(
                'message'  => 'Order created successfully.',
                'order_id' => $result,
            ),
            200
        );
    }

    /**
     * Verify the webhook signature using HMAC-SHA256.
     *
     * @param string $payload   The raw request body.
     * @param string $signature The BTCPay-Sig header value.
     * @return bool True if signature is valid.
     */
    private function verify_signature( $payload, $signature ) {
        $webhook_secret = isset( $this->settings['webhook_secret'] ) ? $this->settings['webhook_secret'] : '';

        if ( empty( $webhook_secret ) ) {
            $this->log( 'Webhook secret not configured', 'error' );
            return false;
        }

        if ( empty( $signature ) ) {
            $this->log( 'No signature header provided', 'error' );
            return false;
        }

        $sig_parts = array();
        foreach ( explode( '&', $signature ) as $part ) {
            $kv = explode( '=', $part, 2 );
            if ( count( $kv ) === 2 ) {
                $sig_parts[ $kv[0] ] = $kv[1];
            }
        }

        if ( ! isset( $sig_parts['sha256'] ) ) {
            $this->log( 'No sha256 signature found in header', 'error' );
            return false;
        }

        $expected_signature = hash_hmac( 'sha256', $payload, $webhook_secret );

        return hash_equals( $expected_signature, $sig_parts['sha256'] );
    }

    /**
     * Process a settled invoice and create an order.
     *
     * @param string $invoice_id The BTCPay invoice ID.
     * @return int|WP_Error Order ID on success, WP_Error on failure.
     */
    private function process_settled_invoice( $invoice_id ) {
        $server_url = isset( $this->settings['btcpay_server_url'] ) ? $this->settings['btcpay_server_url'] : '';
        $api_key    = isset( $this->settings['api_key'] ) ? $this->settings['api_key'] : '';
        $store_id   = isset( $this->settings['store_id'] ) ? $this->settings['store_id'] : '';
        $product_id = isset( $this->settings['donation_product'] ) ? $this->settings['donation_product'] : '';

        if ( empty( $server_url ) || empty( $api_key ) || empty( $store_id ) ) {
            return new WP_Error( 'missing_config', 'BTCPay server configuration is incomplete.' );
        }

        if ( empty( $product_id ) ) {
            return new WP_Error( 'missing_product', 'Donation product not configured.' );
        }

        $api_client = new BTCPay_API_Client( $server_url, $api_key, $store_id );
        $invoice    = $api_client->get_invoice( $invoice_id );

        if ( is_wp_error( $invoice ) ) {
            return $invoice;
        }

        $this->log( sprintf( 'Invoice status: %s', isset( $invoice['status'] ) ? $invoice['status'] : 'unknown' ) );

        $order_creator = new Donation_Order_Creator( $product_id );
        $order_id      = $order_creator->create_order( $invoice );

        return $order_id;
    }

    /**
     * Log a message for debugging.
     *
     * @param string $message The message to log.
     * @param string $level   Log level: 'info', 'error', 'debug'.
     */
    private function log( $message, $level = 'info' ) {
        if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
            $log_message = sprintf(
                '[BTCPay Donation IPN] [%s] %s',
                strtoupper( $level ),
                $message
            );
            error_log( $log_message );
        }
    }
}
