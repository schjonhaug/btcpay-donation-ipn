# BTCPay Donation IPN

A WordPress plugin that receives BTCPay Server Pay Button webhooks and creates WooCommerce donation orders compatible with [wc-donation-platform](https://wordpress.org/plugins/flavor-flavor/).

## How It Works

1. User clicks BTCPay Pay Button on your site and pays in Bitcoin
2. BTCPay Server sends a webhook to your WordPress site when payment settles
3. Plugin verifies the webhook signature and fetches invoice details from BTCPay API
4. Plugin creates a WooCommerce order using your donation product
5. Order appears in WooCommerce reports and wc-donation-platform analytics

## Requirements

- WordPress 5.8+
- PHP 7.4+
- WooCommerce 5.0+
- BTCPay Server instance
- (Optional) wc-donation-platform plugin

## Installation

1. Download the plugin zip file
2. In WordPress admin, go to **Plugins → Add New → Upload Plugin**
3. Upload the zip file and activate

## Configuration

### BTCPay Server Setup

1. Go to your store's **Settings → API Keys**
2. Create an API key with `btcpay.store.canviewinvoices` permission
3. Go to **Settings → Webhooks**
4. Create a webhook with:
   - **Payload URL**: `https://yoursite.com/wp-json/btcpay-donation/v1/ipn`
   - **Events**: Select `Invoice Settled`
5. Note the webhook secret

### WordPress Setup

1. Go to **WooCommerce → BTCPay Donation IPN**
2. Enter your BTCPay Server URL (e.g., `https://btcpay.example.com`)
3. Enter your Store ID
4. Enter your API Key
5. Enter your Webhook Secret
6. Select your donation product
7. Save settings

## Features

- HMAC-SHA256 webhook signature verification
- Duplicate order prevention (won't create duplicates for the same invoice)
- Automatic order creation with "completed" status
- Stores BTCPay invoice ID as order metadata
- Debug logging (when WP_DEBUG is enabled)

## Hooks

### Actions

- `btcpay_donation_order_created` - Fired after an order is created
  ```php
  do_action( 'btcpay_donation_order_created', $order_id, $invoice_data );
  ```

## Troubleshooting

### Webhook not working

1. Verify the webhook URL is accessible: visit `https://yoursite.com/wp-json/btcpay-donation/v1/ipn` in your browser (should return an error, confirming the endpoint exists)
2. Check that your webhook secret matches in both BTCPay and WordPress
3. Enable `WP_DEBUG` and `WP_DEBUG_LOG` to see plugin logs

### Orders not appearing

1. Verify your API key has the correct permission
2. Check that the donation product exists and is published
3. Review the debug log for error messages

## License

MIT License

Copyright (c) 2025

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
