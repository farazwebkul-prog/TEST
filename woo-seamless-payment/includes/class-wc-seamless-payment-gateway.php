<?php

if (!defined('ABSPATH')) {
    exit;
}

class WC_Seamless_Payment_Gateway extends WC_Payment_Gateway {
    
    public function __construct() {
        $this->id = 'seamless_payment';
        $this->icon = WOO_SEAMLESS_PAYMENT_PLUGIN_URL . 'assets/images/upi-icon.png';
        $this->has_fields = true;
        $this->method_title = 'Seamless Payment (UPI)';
        $this->method_description = 'Accept UPI payments via Seamless Payment Gateway';
        
        // Initialize settings
        $this->init_form_fields();
        $this->init_settings();
        
        // Define user set variables
        $this->title = $this->get_option('title');
        $this->description = $this->get_option('description');
        $this->enabled = $this->get_option('enabled');
        $this->merchant_key_create = $this->get_option('merchant_key_create');
        $this->merchant_key_validate = $this->get_option('merchant_key_validate');
        $this->testmode = $this->get_option('testmode');
        
        // Actions
        add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
        add_action('wp_enqueue_scripts', array($this, 'payment_scripts'));
    }
    
    public function init_form_fields() {
        $this->form_fields = array(
            'enabled' => array(
                'title' => 'Enable/Disable',
                'type' => 'checkbox',
                'label' => 'Enable Seamless Payment',
                'default' => 'yes'
            ),
            'title' => array(
                'title' => 'Title',
                'type' => 'text',
                'description' => 'This controls the title which the user sees during checkout.',
                'default' => 'UPI Payment',
                'desc_tip' => true,
            ),
            'description' => array(
                'title' => 'Description',
                'type' => 'textarea',
                'description' => 'Payment method description that the customer will see on your checkout.',
                'default' => 'Pay securely via UPI using any UPI app.',
                'desc_tip' => true,
            ),
            'merchant_key_create' => array(
                'title' => 'Merchant Key (Create)',
                'type' => 'text',
                'description' => 'Your merchant key for creating transactions.',
                'default' => '$2y$10$dummyMerchantKeyCreate1234567890abcd',
                'desc_tip' => true,
            ),
            'merchant_key_validate' => array(
                'title' => 'Merchant Key (Validate)',
                'type' => 'text',
                'description' => 'Your merchant key for validating transactions.',
                'default' => '$2y$10$dummyMerchantKeyValidate0987654321xyz',
                'desc_tip' => true,
            ),
            'testmode' => array(
                'title' => 'Test mode',
                'type' => 'checkbox',
                'label' => 'Enable test mode',
                'default' => 'yes',
                'description' => 'Place the payment gateway in test mode using test API keys.',
            )
        );
    }
    
    public function payment_fields() {
        if ($this->description) {
            echo wpautop(wp_kses_post($this->description));
        }
        
        // Include payment fields template
        include WOO_SEAMLESS_PAYMENT_PLUGIN_PATH . 'templates/payment-fields.php';
    }
    
    public function process_payment($order_id) {
        $order = wc_get_order($order_id);
        
        // Mark as on-hold (we're waiting for the payment)
        $order->update_status('pending', __('Awaiting UPI payment', 'woo-seamless-payment'));
        
        // Reduce stock levels
        wc_reduce_stock_levels($order_id);
        
        // Remove cart
        WC()->cart->empty_cart();
        
        // Return thankyou redirect
        return array(
            'result' => 'success',
            'redirect' => $this->get_return_url($order)
        );
    }
    
    public function payment_scripts() {
        if (!is_checkout() || !$this->is_available()) {
            return;
        }
    }
    
    public static function create_transaction($order) {
        $merchant_key = get_option('woocommerce_seamless_payment_settings')['merchant_key_create'] ?? '$2y$10$dummyMerchantKeyCreate1234567890abcd';
        
        $request_body = array(
            'merchant_key' => $merchant_key,
            'invoice' => array(
                'items' => self::get_order_items($order),
                'invoice_id' => $order->get_order_number(),
                'invoice_description' => 'Order ' . $order->get_order_number(),
                'total' => floatval($order->get_total())
            ),
            'currency_code' => $order->get_currency(),
            'ip' => self::get_client_ip(),
            'domain' => $_SERVER['HTTP_HOST'],
            'user_id' => $order->get_customer_id() ?: 'guest_' . uniqid(),
            'last_three_transactions' => array(
                array('amount' => 100, 'utr' => 'UTR1234567890'),
                array('amount' => 99, 'utr' => 'UTR1234567891'),
                array('amount' => 98, 'utr' => 'UTR1234567892')
            )
        );
        
        $response = wp_remote_post(SEAMLESS_CREATE_TRANSACTION_URL, array(
            'headers' => array(
                'Content-Type' => 'application/json',
            ),
            'body' => json_encode($request_body),
            'timeout' => 30
        ));
        
        if (is_wp_error($response)) {
            throw new Exception(__('Payment error: ', 'woo-seamless-payment') . $response->get_error_message());
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (isset($data['status']) && $data['status']) {
            // Store transaction token in order meta
            $order->update_meta_data('_seamless_transaction_token', $data['data']['token']);
            $order->save();
            
            return $data['data']['token'];
        } else {
            throw new Exception(__('Payment error: ', 'woo-seamless-payment') . ($data['error_message'] ?? 'Failed to create transaction'));
        }
    }
    
    public static function get_deposit_details($token) {
        $merchant_key = get_option('woocommerce_seamless_payment_settings')['merchant_key_create'] ?? '$2y$10$dummyMerchantKeyCreate1234567890abcd';
        
        $request_body = array(
            'merchant_key' => $merchant_key,
            'token' => sanitize_text_field($token),
            'type' => 'upi'
        );
        
        $response = wp_remote_post(SEAMLESS_GET_DEPOSIT_URL, array(
            'headers' => array(
                'Content-Type' => 'application/json',
            ),
            'body' => json_encode($request_body),
            'timeout' => 30
        ));
        
        if (is_wp_error($response)) {
            throw new Exception(__('Payment error: ', 'woo-seamless-payment') . $response->get_error_message());
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (isset($data['status']) && $data['status']) {
            return $data['data'];
        } else {
            throw new Exception(__('Payment error: ', 'woo-seamless-payment') . ($data['error_message'] ?? 'Failed to get deposit details'));
        }
    }
    
    public static function validate_transaction($token) {
        $merchant_key = get_option('woocommerce_seamless_payment_settings')['merchant_key_validate'] ?? '$2y$10$dummyMerchantKeyValidate0987654321xyz';
        
        $request_body = array(
            'token' => sanitize_text_field($token),
            'merchant_key' => $merchant_key
        );
        
        $response = wp_remote_post(SEAMLESS_VALIDATE_TRANSACTION_URL, array(
            'headers' => array(
                'Content-Type' => 'application/json',
            ),
            'body' => json_encode($request_body),
            'timeout' => 30
        ));
        
        if (is_wp_error($response)) {
            throw new Exception(__('Payment error: ', 'woo-seamless-payment') . $response->get_error_message());
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (isset($data['status']) && $data['status']) {
            return array(
                'status' => $data['transaction_status'],
                'details' => $data['txn_details']
            );
        } else {
            throw new Exception(__('Payment error: ', 'woo-seamless-payment') . ($data['error_message'] ?? 'Failed to validate transaction'));
        }
    }
    
    private static function get_order_items($order) {
        $items = array();
        
        foreach ($order->get_items() as $item) {
            $product = $item->get_product();
            $items[] = array(
                'name' => $item->get_name(),
                'price' => floatval($order->get_item_total($item, true)),
                'description' => $product ? $product->get_short_description() : '',
                'qty' => $item->get_quantity()
            );
        }
        
        // Add shipping as an item if exists
        if ($order->get_shipping_total() > 0) {
            $items[] = array(
                'name' => 'Shipping',
                'price' => floatval($order->get_shipping_total()),
                'description' => 'Shipping charges',
                'qty' => 1
            );
        }
        
        return $items;
    }
    
    private static function get_client_ip() {
        $ip = '';
        
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        
        return $ip;
    }
}