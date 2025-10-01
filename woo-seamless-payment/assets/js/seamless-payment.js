(function($) {
    'use strict';
    
    class WooSeamlessPayment {
        constructor() {
            this.transactionToken = null;
            this.statusCheckInterval = null;
            this.orderId = null;
            this.init();
        }
        
        init() {
            if (typeof seamlessOrderData !== 'undefined') {
                this.orderId = seamlessOrderData.orderId;
                this.nonce = seamlessOrderData.nonce;
                this.initPaymentFlow();
            }
            
            this.bindEvents();
        }
        
        bindEvents() {
            $(document).on('click', '#check-status', (e) => this.checkTransactionStatus(e));
            $(document).on('click', '#open-upi-app', (e) => this.openUpiApp(e));
            $(document).on('click', '.copy-upi-link', (e) => this.copyUpiLink(e));
            $(document).on('click', '.retry-button', (e) => this.retryPaymentFlow(e));
        }
        
        async initPaymentFlow() {
            try {
                // Step 1: Create transaction
                await this.createTransaction();
                
                // Step 2: Get deposit details
                await this.getDepositDetails();
                
                // Step 3: Start status polling
                this.startStatusPolling();
                
            } catch (error) {
                this.showError(error);
            }
        }
        
        async createTransaction() {
            this.showLoading();
            
            try {
                const response = await $.ajax({
                    url: woo_seamless_payment_ajax.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'seamless_create_order_transaction',
                        nonce: this.nonce,
                        order_id: this.orderId
                    }
                });
                
                if (response.success) {
                    this.transactionToken = response.data.token;
                    return response.data.token;
                } else {
                    throw new Error(response.data.message);
                }
            } catch (error) {
                throw new Error(error.responseJSON?.data?.message || 'Failed to create transaction');
            }
        }
        
        async getDepositDetails() {
            if (!this.transactionToken) {
                throw new Error('No transaction token available');
            }
            
            try {
                const response = await $.ajax({
                    url: woo_seamless_payment_ajax.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'seamless_get_order_deposit_details',
                        nonce: this.nonce,
                        token: this.transactionToken
                    }
                });
                
                if (response.success) {
                    this.displayPaymentDetails(response.data);
                    this.hideLoading();
                    this.showPaymentDetails();
                    return response.data;
                } else {
                    throw new Error(response.data.message);
                }
            } catch (error) {
                throw new Error(error.responseJSON?.data?.message || 'Failed to get deposit details');
            }
        }
        
        async checkTransactionStatus() {
            if (!this.transactionToken) return;
            
            const $button = $('#check-status');
            this.setButtonLoading($button, true);
            
            try {
                const response = await $.ajax({
                    url: woo_seamless_payment_ajax.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'seamless_validate_order_transaction',
                        nonce: this.nonce,
                        token: this.transactionToken,
                        order_id: this.orderId
                    }
                });
                
                if (response.success) {
                    this.updateTransactionStatus(response.data.status);
                    
                    // If payment is completed or failed, stop polling
                    if (response.data.status === 'Completed' || response.data.status === 'Failed') {
                        this.stopStatusPolling();
                        
                        // Reload page after successful payment to update order status
                        if (response.data.status === 'Completed') {
                            setTimeout(() => {
                                window.location.reload();
                            }, 2000);
                        }
                    }
                } else {
                    throw new Error(response.data.message);
                }
            } catch (error) {
                this.showError(error.responseJSON?.data?.message || 'Failed to check status');
            } finally {
                this.setButtonLoading($button, false);
            }
        }
        
        displayPaymentDetails(details) {
            // Set QR code (using placeholder since API returns dummy data)
            $('#seamless-qr-image').attr('src', 'https://via.placeholder.com/250x250/4361ee/ffffff?text=Scan+QR+Code');
            
            // Set UPI link
            const upiLink = details.upi_link || 'upi://pay?pa=merchant@upi&pn=ZookPe&am=' + details.amount;
            $('#seamless-upi-link').attr('href', upiLink).text(upiLink);
            
            // Set amount if different
            if (details.amount) {
                $('#seamless-amount').text('₹' + details.amount);
            }
        }
        
        updateTransactionStatus(status) {
            const $statusIndicator = $('#status-indicator');
            const $statusText = $statusIndicator.find('.status-text');
            const $statusIcon = $statusIndicator.find('.status-icon');
            const $statusDescription = $('.status-description');
            
            // Remove all status classes
            $statusIndicator.removeClass('status-pending status-completed status-failed');
            
            // Update based on status
            switch (status) {
                case 'Completed':
                    $statusIndicator.addClass('status-completed');
                    $statusText.text('Payment Completed');
                    $statusDescription.text('Your payment has been successfully processed. Thank you!');
                    break;
                    
                case 'Failed':
                    $statusIndicator.addClass('status-failed');
                    $statusText.text('Payment Failed');
                    $statusDescription.text('The payment failed. Please try again or contact support.');
                    break;
                    
                default:
                    $statusIndicator.addClass('status-pending');
                    $statusText.text('Payment Pending');
                    $statusDescription.text('We are waiting for your payment confirmation. This may take a few moments.');
                    break;
            }
        }
        
        startStatusPolling() {
            // Check status every 10 seconds
            this.statusCheckInterval = setInterval(() => {
                this.checkTransactionStatus();
            }, 10000);
        }
        
        stopStatusPolling() {
            if (this.statusCheckInterval) {
                clearInterval(this.statusCheckInterval);
                this.statusCheckInterval = null;
            }
        }
        
        openUpiApp(e) {
            e.preventDefault();
            const upiLink = $('#seamless-upi-link').attr('href');
            if (upiLink) {
                window.open(upiLink, '_blank');
            }
        }
        
        copyUpiLink(e) {
            e.preventDefault();
            const upiLink = $('#seamless-upi-link').text();
            const $button = $(e.target);
            
            navigator.clipboard.writeText(upiLink).then(() => {
                const originalText = $button.text();
                $button.text('Copied!');
                
                setTimeout(() => {
                    $button.text(originalText);
                }, 2000);
            }).catch(err => {
                console.error('Failed to copy: ', err);
                this.showError('Failed to copy UPI link');
            });
        }
        
        retryPaymentFlow(e) {
            e.preventDefault();
            this.hideError();
            this.initPaymentFlow();
        }
        
        showLoading() {
            $('.payment-loading').show();
            $('#seamless-payment-error').hide();
            $('#seamless-payment-details').hide();
        }
        
        hideLoading() {
            $('.payment-loading').hide();
        }
        
        showPaymentDetails() {
            $('#seamless-payment-details').show();
        }
        
        showError(message) {
            $('#seamless-payment-error').find('.error-message').text(message);
            $('#seamless-payment-error').show();
            $('.payment-loading').hide();
            $('#seamless-payment-details').hide();
        }
        
        hideError() {
            $('#seamless-payment-error').hide();
        }
        
        setButtonLoading($button, isLoading) {
            if (isLoading) {
                $button.addClass('loading').prop('disabled', true);
            } else {
                $button.removeClass('loading').prop('disabled', false);
            }
        }
    }
    
    // Initialize when document is ready
    $(document).ready(() => {
        new WooSeamlessPayment();
    });
    
})(jQuery);