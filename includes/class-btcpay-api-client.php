<?php
/**
 * BTCPay API Client
 *
 * Handles communication with BTCPay Server API to fetch invoice details.
 *
 * @package BTCPay_Donation_IPN
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * BTCPay API Client class.
 */
class BTCPay_API_Client {

    /**
     * BTCPay Server URL.
     *
     * @var string
     */
    private $server_url;

    /**
     * API Key.
     *
     * @var string
     */
    private $api_key;

    /**
     * Store ID.
     *
     * @var string
     */
    private $store_id;

    /**
     * Constructor.
     *
     * @param string $server_url BTCPay Server URL.
     * @param string $api_key    API Key with btcpay.store.canviewinvoices permission.
     * @param string $store_id   BTCPay Store ID.
     */
    public function __construct( $server_url, $api_key, $store_id ) {
        $this->server_url = rtrim( $server_url, '/' );
        $this->api_key    = $api_key;
        $this->store_id   = $store_id;
    }

    /**
     * Get invoice details from BTCPay Server.
     *
     * @param string $invoice_id The invoice ID.
     * @return array|WP_Error Invoice data or error.
     */
    public function get_invoice( $invoice_id ) {
        $url = sprintf(
            '%s/api/v1/stores/%s/invoices/%s',
            $this->server_url,
            $this->store_id,
            $invoice_id
        );

        $response = wp_remote_get(
            $url,
            array(
                'headers' => array(
                    'Authorization' => 'token ' . $this->api_key,
                    'Content-Type'  => 'application/json',
                ),
                'timeout' => 30,
            )
        );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code( $response );
        $body = wp_remote_retrieve_body( $response );
        $data = json_decode( $body, true );

        if ( 200 !== $code ) {
            $message = isset( $data['message'] ) ? $data['message'] : 'Unknown error';
            return new WP_Error(
                'btcpay_api_error',
                sprintf( 'BTCPay API error (%d): %s', $code, $message )
            );
        }

        return $data;
    }

    /**
     * Get payment methods for an invoice.
     *
     * @param string $invoice_id The invoice ID.
     * @return array|WP_Error Payment methods data or error.
     */
    public function get_invoice_payment_methods( $invoice_id ) {
        $url = sprintf(
            '%s/api/v1/stores/%s/invoices/%s/payment-methods',
            $this->server_url,
            $this->store_id,
            $invoice_id
        );

        $response = wp_remote_get(
            $url,
            array(
                'headers' => array(
                    'Authorization' => 'token ' . $this->api_key,
                    'Content-Type'  => 'application/json',
                ),
                'timeout' => 30,
            )
        );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code( $response );
        $body = wp_remote_retrieve_body( $response );
        $data = json_decode( $body, true );

        if ( 200 !== $code ) {
            $message = isset( $data['message'] ) ? $data['message'] : 'Unknown error';
            return new WP_Error(
                'btcpay_api_error',
                sprintf( 'BTCPay API error (%d): %s', $code, $message )
            );
        }

        return $data;
    }

    /**
     * Check if invoice is settled (fully paid).
     *
     * @param array $invoice Invoice data from API.
     * @return bool True if settled.
     */
    public function is_invoice_settled( $invoice ) {
        return isset( $invoice['status'] ) && 'Settled' === $invoice['status'];
    }

    /**
     * Get the amount from invoice in the specified currency.
     *
     * @param array $invoice Invoice data from API.
     * @return float The invoice amount.
     */
    public function get_invoice_amount( $invoice ) {
        return isset( $invoice['amount'] ) ? floatval( $invoice['amount'] ) : 0.0;
    }

    /**
     * Get the currency from invoice.
     *
     * @param array $invoice Invoice data from API.
     * @return string The currency code.
     */
    public function get_invoice_currency( $invoice ) {
        return isset( $invoice['currency'] ) ? $invoice['currency'] : 'USD';
    }

    /**
     * Get buyer email from invoice metadata.
     *
     * @param array $invoice Invoice data from API.
     * @return string Buyer email or empty string.
     */
    public function get_buyer_email( $invoice ) {
        if ( isset( $invoice['metadata']['buyerEmail'] ) ) {
            return sanitize_email( $invoice['metadata']['buyerEmail'] );
        }
        return '';
    }

    /**
     * Get buyer name from invoice metadata.
     *
     * @param array $invoice Invoice data from API.
     * @return string Buyer name or empty string.
     */
    public function get_buyer_name( $invoice ) {
        if ( isset( $invoice['metadata']['buyerName'] ) ) {
            return sanitize_text_field( $invoice['metadata']['buyerName'] );
        }
        return '';
    }
}
