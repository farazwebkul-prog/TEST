WooCommerce Seamless Payment Gateway
A WordPress plugin that integrates WooCommerce with Seamless Payment APIs for UPI payments. This plugin adds a new payment method that allows customers to pay via UPI using QR codes or UPI links.

🚀 Features
✅ WooCommerce Integration - Seamless integration with WooCommerce checkout

✅ UPI Payments - Support for QR code and UPI link payments

✅ Real-time Status Tracking - Automatic polling of payment status

✅ Responsive Design - Works on both mobile and desktop

✅ Admin Configuration - Easy setup through WooCommerce settings

✅ Order Management - Automatic order status updates

✅ Error Handling - Comprehensive error handling and user feedback

✅ Security - Nonce verification and data sanitization

📋 Prerequisites
Before installation, ensure your environment meets these requirements:

WordPress 5.0 or higher

WooCommerce 5.0 or higher

PHP 7.4 or higher

SSL Certificate (recommended for production)

🛠 Installation
Method 1: Manual Installation
Download the plugin files and create the directory structure:

bash
cd /wp-content/plugins/
mkdir woo-seamless-payment
Upload all plugin files to the created directory:

bash
woo-seamless-payment/
├── woo-seamless-payment.php
├── includes/
│   ├── class-wc-seamless-payment-gateway.php
│   ├── class-wc-seamless-payment-ajax.php
│   └── class-wc-seamless-payment-thankyou.php
├── assets/
│   ├── css/
│   │   └── seamless-payment.css
│   └── js/
│       └── seamless-payment.js
└── templates/
    └── payment-fields.php
Activate the plugin:

Go to WordPress Admin → Plugins → Installed Plugins

Find "WooCommerce Seamless Payment Gateway"

Click "Activate"

Method 2: ZIP Installation
Create a ZIP file of the plugin folder

Upload via WordPress Admin:

Go to Plugins → Add New → Upload Plugin

Choose the ZIP file and click "Install Now"

Click "Activate Plugin"

⚙️ Configuration
Step 1: Configure Payment Gateway
Navigate to WooCommerce → Settings → Payments

Find "Seamless Payment (UPI)" in the payment methods list

Click "Manage" to configure settings

Step 2: Set Up Merchant Keys
Configure the following settings:

Setting	Default Value	Description
Enable/Disable	✅ Checked	Enable the payment method
Title	UPI Payment	Display name during checkout
Description	Pay securely via UPI using any UPI app.	Checkout description
Merchant Key (Create)	$2y$10$dummyMerchantKeyCreate1234567890abcd	For creating transactions
Merchant Key (Validate)	$2y$10$dummyMerchantKeyValidate0987654321xyz	For validating transactions
Test Mode	✅ Checked	Use sandbox environment
Step 3: Save Changes
Click "Save changes" to apply the configuration.

🔧 Environment Setup
WordPress Configuration
Ensure your wp-config.php has proper settings:

php
// WordPress Debug (optional, for development)
define('WP_DEBUG', false);
define('WP_DEBUG_LOG', false);
define('WP_DEBUG_DISPLAY', false);

// Force SSL on checkout (recommended)
define('FORCE_SSL_CHECKOUT', true);

// Increase memory limit if needed
define('WP_MEMORY_LIMIT', '256M');
Server Requirements
PHP Version: 7.4 or higher

PHP Extensions:

cURL

JSON

MBstring (recommended)

WordPress Permalinks: Must be enabled

Memory Limit: 128MB or higher

API Environment
The plugin uses these Seamless Payment API endpoints:

API	Endpoint	Purpose
Create Transaction	https://sandboxtest.space/en/purchase/create-transaction	Initiate payment
Get Deposit Details	https://sandboxtest.space/en/purchase/get-deposit-details	Get QR code & UPI link
Validate Transaction	https://sandboxtest.space/api/v1/validate-transaction	Check payment status
🧪 Testing the Integration
1. Create Test Product
Go to Products → Add New

Create a simple product with price (e.g., ₹10.00)

Publish the product

2. Test Checkout Flow
Add product to cart and proceed to checkout

Fill in customer details (name, address, email)

Select "UPI Payment" as payment method

Place order - you'll be redirected to thank you page

3. Complete Payment Process
On the thank you page, you should see:

✅ QR Code for scanning

✅ UPI Link for direct app opening

✅ Payment Instructions

✅ Status Indicator (initially "Pending")

4. Test Payment Status
The plugin automatically polls for status every 10 seconds

Manual status check via "Check Status" button

Order status updates automatically when payment completes

🔄 Payment Flow
Customer selects UPI Payment at checkout

WooCommerce creates order with "Pending" status

Plugin generates transaction token via Seamless API

QR Code & UPI Link displayed on thank you page

Customer completes payment via UPI app

Plugin polls for payment status

Order status updates automatically upon payment completion

🐛 Troubleshooting
Common Issues
Issue	Solution
Payment method not showing	Verify plugin activation, WooCommerce settings, and currency (INR)
API errors	Check merchant keys, server HTTPS requests, and API endpoint accessibility
QR code not displaying	Check browser console for errors, ensure assets load properly
Status not updating	Verify AJAX functionality, nonce validation, and order ID passing
Debug Mode
Enable debug logging in wp-config.php:

php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
Check logs at /wp-content/debug.log for detailed errors.

Server Connectivity Test
Check if your server can reach the API endpoints:

bash
curl -I https://sandboxtest.space/en/purchase/create-transaction
📁 File Structure
text
woo-seamless-payment/
├── woo-seamless-payment.php                 # Main plugin file
├── includes/
│   ├── class-wc-seamless-payment-gateway.php    # Payment gateway class
│   ├── class-wc-seamless-payment-ajax.php       # AJAX handler
│   └── class-wc-seamless-payment-thankyou.php   # Thank you page handler
├── assets/
│   ├── css/
│   │   └── seamless-payment.css             # Stylesheets
│   └── js/
│       └── seamless-payment.js              # JavaScript functionality
└── templates/
    └── payment-fields.php                   # Checkout payment fields
🔐 Security Notes
Always use SSL in production environments

Keep WordPress and WooCommerce updated

Regularly rotate merchant keys in production

Monitor transaction logs for suspicious activity

The plugin includes nonce verification for all AJAX requests

📞 Support
For issues or questions:

Check the troubleshooting section above

Verify WooCommerce and WordPress versions are compatible

Ensure all plugin files are correctly uploaded

Check server error logs for PHP errors

Verify API credentials are correct

📝 Changelog
Version 1.0.0
Initial release

WooCommerce integration

UPI payment support

Real-time status tracking

Responsive design

📄 License
This plugin is licensed under GPL v2 or later.
.

🚨 Important Notes
This plugin uses sandbox/test environment by default

For production use, replace dummy merchant keys with live keys from Seamless Payment

Test thoroughly before going live

Ensure compliance with local payment regulations

🔗 Useful Links
WooCommerce Documentation

WordPress Plugin Handbook

Seamless Payment API Documentation

