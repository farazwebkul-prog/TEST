<?php
/**
 * Plugin Name: WooCommerce Seamless Payment Gateway
 * Plugin URI: https://example.com
 * Description: Seamless Payment Gateway integration for WooCommerce with UPI payments
 * Version: 1.0.0
 * Author: Your Name
 * License: GPL v2 or later
 * Text Domain: woo-seamless-payment
 * Requires at least: 5.0
 * Tested up to: 6.3
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Check if WooCommerce is active
if (!in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) {
    add_action('admin_notices', 'woo_seamless_payment_missing_wc_notice');
    return;
}

function woo_seamless_payment_missing_wc_notice() {
    ?>
    <div class="error">
        <p><?php _e('WooCommerce Seamless Payment Gateway requires WooCommerce to be installed and active.', 'woo-seamless-payment'); ?></p>
    </div>
    <?php
}

// Define plugin constants
define('WOO_SEAMLESS_PAYMENT_VERSION', '1.0.0');
define('WOO_SEAMLESS_PAYMENT_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WOO_SEAMLESS_PAYMENT_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('WOO_SEAMLESS_PAYMENT_PLUGIN_FILE', __FILE__);

// API Configuration
define('SEAMLESS_API_BASE', 'https://sandboxtest.space');
define('SEAMLESS_CREATE_TRANSACTION_URL', SEAMLESS_API_BASE . '/en/purchase/create-transaction');
define('SEAMLESS_GET_DEPOSIT_URL', SEAMLESS_API_BASE . '/en/purchase/get-deposit-details');
define('SEAMLESS_VALIDATE_TRANSACTION_URL', SEAMLESS_API_BASE . '/api/v1/validate-transaction');

class Woo_Seamless_Payment_Plugin {
    
    public function __construct() {
        add_action('plugins_loaded', array($this, 'init'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    public function init() {
        // Load text domain
        load_plugin_textdomain('woo-seamless-payment', false, dirname(plugin_basename(__FILE__)) . '/languages');
        
        // Include required files
        require_once WOO_SEAMLESS_PAYMENT_PLUGIN_PATH . 'includes/class-wc-seamless-payment-gateway.php';
        require_once WOO_SEAMLESS_PAYMENT_PLUGIN_PATH . 'includes/class-wc-seamless-payment-ajax.php';
        require_once WOO_SEAMLESS_PAYMENT_PLUGIN_PATH . 'includes/class-wc-seamless-payment-thankyou.php';
        
        // Initialize classes
        new WC_Seamless_Payment_Ajax_Handler();
        new WC_Seamless_Payment_ThankYou();
        
        // Add payment gateway
        add_filter('woocommerce_payment_gateways', array($this, 'add_payment_gateway'));
    }
    
    public function add_payment_gateway($gateways) {
        $gateways[] = 'WC_Seamless_Payment_Gateway';
        return $gateways;
    }
    
    public function enqueue_assets() {
        if (is_checkout() || is_wc_endpoint_url('order-received')) {
            wp_enqueue_style(
                'woo-seamless-payment-style',
                WOO_SEAMLESS_PAYMENT_PLUGIN_URL . 'assets/css/seamless-payment.css',
                array(),
                WOO_SEAMLESS_PAYMENT_VERSION
            );
            
            wp_enqueue_script(
                'woo-seamless-payment-script',
                WOO_SEAMLESS_PAYMENT_PLUGIN_URL . 'assets/js/seamless-payment.js',
                array('jquery'),
                WOO_SEAMLESS_PAYMENT_VERSION,
                true
            );
            
            // Localize script for AJAX
            wp_localize_script('woo-seamless-payment-script', 'woo_seamless_payment_ajax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('woo_seamless_payment_nonce')
            ));
        }
    }
    
    public function activate() {
        // Activation tasks
        if (!get_option('woo_seamless_payment_installed')) {
            update_option('woo_seamless_payment_installed', true);
        }
        flush_rewrite_rules();
    }
    
    public function deactivate() {
        // Deactivation tasks
        flush_rewrite_rules();
    }
}

// Initialize the plugin
new Woo_Seamless_Payment_Plugin();