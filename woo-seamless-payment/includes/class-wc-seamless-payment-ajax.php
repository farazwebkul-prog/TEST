<?php

if (!defined('ABSPATH')) {
    exit;
}

class WC_Seamless_Payment_Ajax_Handler {
    
    public function __construct() {
        add_action('wp_ajax_seamless_create_order_transaction', array($this, 'create_order_transaction'));
        add_action('wp_ajax_nopriv_seamless_create_order_transaction', array($this, 'create_order_transaction'));
        
        add_action('wp_ajax_seamless_get_order_deposit_details', array($this, 'get_order_deposit_details'));
        add_action('wp_ajax_nopriv_seamless_get_order_deposit_details', array($this, 'get_order_deposit_details'));
        
        add_action('wp_ajax_seamless_validate_order_transaction', array($this, 'validate_order_transaction'));
        add_action('wp_ajax_nopriv_seamless_validate_order_transaction', array($this, 'validate_order_transaction'));
    }
    
    public function create_order_transaction() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'woo_seamless_payment_nonce')) {
            wp_send_json_error('Security verification failed');
        }
        
        $order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
        
        if (!$order_id) {
            wp_send_json_error('Order ID is required');
        }
        
        $order = wc_get_order($order_id);
        
        if (!$order) {
            wp_send_json_error('Order not found');
        }
        
        try {
            $token = WC_Seamless_Payment_Gateway::create_transaction($order);
            
            wp_send_json_success(array(
                'token' => $token,
                'message' => 'Transaction created successfully'
            ));
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => $e->getMessage()
            ));
        }
    }
    
    public function get_order_deposit_details() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'woo_seamless_payment_nonce')) {
            wp_send_json_error('Security verification failed');
        }
        
        $token = isset($_POST['token']) ? sanitize_text_field($_POST['token']) : '';
        
        if (empty($token)) {
            wp_send_json_error('Token is required');
        }
        
        try {
            $details = WC_Seamless_Payment_Gateway::get_deposit_details($token);
            
            wp_send_json_success(array(
                'qr_code' => $details['qr'],
                'upi_link' => $details['link'],
                'amount' => $details['amount'],
                'message' => 'Deposit details fetched successfully'
            ));
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => $e->getMessage()
            ));
        }
    }
    
    public function validate_order_transaction() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'woo_seamless_payment_nonce')) {
            wp_send_json_error('Security verification failed');
        }
        
        $token = isset($_POST['token']) ? sanitize_text_field($_POST['token']) : '';
        $order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
        
        if (empty($token)) {
            wp_send_json_error('Token is required');
        }
        
        try {
            $status_data = WC_Seamless_Payment_Gateway::validate_transaction($token);
            
            // Update order status based on payment status
            if ($order_id) {
                $order = wc_get_order($order_id);
                
                if ($order && $status_data['status'] === 'Completed') {
                    $order->payment_complete();
                    $order->add_order_note('UPI payment completed via Seamless Payment.');
                } elseif ($order && $status_data['status'] === 'Failed') {
                    $order->update_status('failed', 'UPI payment failed via Seamless Payment.');
                }
            }
            
            wp_send_json_success(array(
                'status' => $status_data['status'],
                'details' => $status_data['details'],
                'message' => 'Transaction status fetched successfully'
            ));
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => $e->getMessage()
            ));
        }
    }
}