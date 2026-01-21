<?php
/**
 * Donation Order Creator
 *
 * Creates WooCommerce orders compatible with wc-donation-platform.
 *
 * @package BTCPay_Donation_IPN
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Donation Order Creator class.
 */
class Donation_Order_Creator {

    /**
     * The donation product ID.
     *
     * @var int
     */
    private $donation_product_id;

    /**
     * Constructor.
     *
     * @param int $donation_product_id The WooCommerce donation product ID.
     */
    public function __construct( $donation_product_id ) {
        $this->donation_product_id = absint( $donation_product_id );
    }

    /**
     * Check if an order already exists for this BTCPay invoice.
     *
     * @param string $invoice_id The BTCPay invoice ID.
     * @return int|false Order ID if exists, false otherwise.
     */
    public function order_exists_for_invoice( $invoice_id ) {
        $orders = wc_get_orders(
            array(
                'meta_key'   => '_btcpay_invoice_id',
                'meta_value' => $invoice_id,
                'limit'      => 1,
                'return'     => 'ids',
            )
        );

        return ! empty( $orders ) ? $orders[0] : false;
    }

    /**
     * Create a WooCommerce order for the donation.
     *
     * @param array $invoice_data Invoice data from BTCPay API.
     * @return int|WP_Error Order ID on success, WP_Error on failure.
     */
    public function create_order( $invoice_data ) {
        $invoice_id = isset( $invoice_data['id'] ) ? $invoice_data['id'] : '';

        if ( empty( $invoice_id ) ) {
            return new WP_Error( 'missing_invoice_id', 'Invoice ID is required.' );
        }

        $existing_order = $this->order_exists_for_invoice( $invoice_id );
        if ( $existing_order ) {
            return new WP_Error(
                'duplicate_order',
                sprintf( 'Order #%d already exists for invoice %s.', $existing_order, $invoice_id )
            );
        }

        $product = wc_get_product( $this->donation_product_id );
        if ( ! $product ) {
            return new WP_Error( 'invalid_product', 'Donation product not found.' );
        }

        $amount   = isset( $invoice_data['amount'] ) ? floatval( $invoice_data['amount'] ) : 0;
        $currency = isset( $invoice_data['currency'] ) ? $invoice_data['currency'] : get_woocommerce_currency();

        if ( $amount <= 0 ) {
            return new WP_Error( 'invalid_amount', 'Invoice amount must be greater than zero.' );
        }

        $buyer_email = '';
        $buyer_name  = '';

        if ( isset( $invoice_data['metadata']['buyerEmail'] ) ) {
            $buyer_email = sanitize_email( $invoice_data['metadata']['buyerEmail'] );
        }
        if ( isset( $invoice_data['metadata']['buyerName'] ) ) {
            $buyer_name = sanitize_text_field( $invoice_data['metadata']['buyerName'] );
        }

        try {
            $order = wc_create_order(
                array(
                    'status'   => 'completed',
                    'currency' => $currency,
                )
            );

            if ( is_wp_error( $order ) ) {
                return $order;
            }

            $order->add_product( $product, 1, array( 'subtotal' => $amount, 'total' => $amount ) );

            if ( ! empty( $buyer_email ) ) {
                $order->set_billing_email( $buyer_email );

                $user = get_user_by( 'email', $buyer_email );
                if ( $user ) {
                    $order->set_customer_id( $user->ID );
                }
            }

            if ( ! empty( $buyer_name ) ) {
                $name_parts = explode( ' ', $buyer_name, 2 );
                $order->set_billing_first_name( $name_parts[0] );
                if ( isset( $name_parts[1] ) ) {
                    $order->set_billing_last_name( $name_parts[1] );
                }
            }

            $order->set_payment_method( 'btcpay' );
            $order->set_payment_method_title( 'Bitcoin (BTCPay)' );

            $order->set_total( $amount );

            $order->update_meta_data( '_btcpay_invoice_id', $invoice_id );
            $order->update_meta_data( '_donation_amount', $amount );

            if ( isset( $invoice_data['metadata']['orderId'] ) ) {
                $order->update_meta_data( '_btcpay_order_id', sanitize_text_field( $invoice_data['metadata']['orderId'] ) );
            }

            $order->add_order_note(
                sprintf(
                    'Donation received via BTCPay Server. Invoice ID: %s',
                    $invoice_id
                )
            );

            $order->save();

            do_action( 'btcpay_donation_order_created', $order->get_id(), $invoice_data );

            return $order->get_id();

        } catch ( Exception $e ) {
            return new WP_Error( 'order_creation_failed', $e->getMessage() );
        }
    }

    /**
     * Update an existing order status.
     *
     * @param int    $order_id   The order ID.
     * @param string $new_status The new status.
     * @param string $note       Optional order note.
     * @return bool True on success.
     */
    public function update_order_status( $order_id, $new_status, $note = '' ) {
        $order = wc_get_order( $order_id );

        if ( ! $order ) {
            return false;
        }

        $order->update_status( $new_status, $note );

        return true;
    }
}
