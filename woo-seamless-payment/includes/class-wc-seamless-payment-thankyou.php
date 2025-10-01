<?php

if (!defined('ABSPATH')) {
    exit;
}

class WC_Seamless_Payment_ThankYou {
    
    public function __construct() {
        add_action('woocommerce_thankyou_seamless_payment', array($this, 'thankyou_page'), 5);
        add_action('woocommerce_email_after_order_table', array($this, 'email_instructions'), 10, 3);
    }
    
    public function thankyou_page($order_id) {
        $order = wc_get_order($order_id);
        
        if ($order->get_payment_method() !== 'seamless_payment') {
            return;
        }
        
        // Display payment instructions and UPI details
        $this->display_payment_instructions($order);
    }
    
    public function display_payment_instructions($order) {
        ?>
        <div class="woo-seamless-payment-instructions">
            <h3><?php _e('UPI Payment Instructions', 'woo-seamless-payment'); ?></h3>
            
            <div id="seamless-payment-container">
                <div class="payment-loading">
                    <p><?php _e('Preparing your payment details...', 'woo-seamless-payment'); ?></p>
                    <div class="loading-spinner"></div>
                </div>
                
                <div id="seamless-payment-error" class="payment-error" style="display: none;">
                    <p class="error-message"></p>
                    <button class="button retry-button"><?php _e('Try Again', 'woo-seamless-payment'); ?></button>
                </div>
                
                <div id="seamless-payment-details" class="payment-details" style="display: none;">
                    <div class="payment-instructions">
                        <h4><?php _e('How to Pay', 'woo-seamless-payment'); ?></h4>
                        <ol>
                            <li><?php _e('Scan the QR code with any UPI app', 'woo-seamless-payment'); ?></li>
                            <li><?php _e('Or click the UPI link to open your payment app', 'woo-seamless-payment'); ?></li>
                            <li><?php _e('Complete the payment in your UPI app', 'woo-seamless-payment'); ?></li>
                            <li><?php _e('Return here and check your payment status', 'woo-seamless-payment'); ?></li>
                        </ol>
                    </div>
                    
                    <div class="payment-grid">
                        <div class="qr-section">
                            <h4><?php _e('Scan QR Code', 'woo-seamless-payment'); ?></h4>
                            <div class="qr-container">
                                <img id="seamless-qr-image" src="" alt="QR Code">
                            </div>
                        </div>
                        
                        <div class="upi-section">
                            <h4><?php _e('UPI Payment', 'woo-seamless-payment'); ?></h4>
                            <div class="amount-display">
                                <strong><?php _e('Amount:', 'woo-seamless-payment'); ?></strong>
                                <span id="seamless-amount"><?php echo $order->get_formatted_order_total(); ?></span>
                            </div>
                            
                            <div class="upi-link-container">
                                <a id="seamless-upi-link" href="#" class="upi-link"></a>
                                <button class="button copy-upi-link"><?php _e('Copy', 'woo-seamless-payment'); ?></button>
                            </div>
                            
                            <button id="open-upi-app" class="button alt"><?php _e('Open UPI App', 'woo-seamless-payment'); ?></button>
                        </div>
                    </div>
                    
                    <div class="payment-status">
                        <h4><?php _e('Payment Status', 'woo-seamless-payment'); ?></h4>
                        <div id="status-indicator" class="status-pending">
                            <span class="status-icon"></span>
                            <span class="status-text"><?php _e('Pending', 'woo-seamless-payment'); ?></span>
                        </div>
                        <p class="status-description"><?php _e('We are waiting for your payment confirmation. This may take a few moments.', 'woo-seamless-payment'); ?></p>
                        <button id="check-status" class="button"><?php _e('Check Status', 'woo-seamless-payment'); ?></button>
                    </div>
                </div>
            </div>
        </div>
        
        <script type="text/javascript">
            var seamlessOrderData = {
                orderId: <?php echo $order->get_id(); ?>,
                nonce: '<?php echo wp_create_nonce('woo_seamless_payment_nonce'); ?>'
            };
        </script>
        <?php
    }
    
    public function email_instructions($order, $sent_to_admin, $plain_text = false) {
        if ($sent_to_admin || $order->get_payment_method() !== 'seamless_payment' || !$order->has_status('pending')) {
            return;
        }
        
        if ($plain_text) {
            echo esc_html__('Please complete your UPI payment using the details that will be sent separately.', 'woo-seamless-payment') . "\n\n";
        } else {
            echo '<h2>' . esc_html__('UPI Payment Instructions', 'woo-seamless-payment') . '</h2>';
            echo '<p>' . esc_html__('Please complete your UPI payment using the details that will be sent separately.', 'woo-seamless-payment') . '</p>';
        }
    }
}