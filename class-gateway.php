<?php
if (!defined('ABSPATH')) {
    exit;
}

class Payera_Gateway extends WC_Payment_Gateway
{
    public function __construct()
    {
        $this->id = 'payera_gateway';
        $this->method_title = __('Payera', 'payera_gateway');
        $this->method_description = __('Payment via Payera.', 'payera_gateway');
        $this->has_fields = false;
        $this->supports = array('products');

        $this->init_form_fields();
        $this->init_settings();

        $this->title = $this->get_option('title', __('Payera', 'payera_gateway'));
        $this->description = $this->get_option('description', '');
        $this->enabled = $this->get_option('enabled', 'no');
        $this->public_key = trim($this->get_option('public_key', ''));
        $this->secret_key = trim($this->get_option('secret_key', ''));
        $this->test_public_key = trim($this->get_option('test_public_key', ''));
        $this->test_secret_key = trim($this->get_option('test_secret_key', ''));
        $this->site_name = $this->get_option('site_name', get_bloginfo('name') ?: 'My Store');
        $this->product_code = $this->get_option('product_code', 'paypal');
        $this->testmode = 'yes' === $this->get_option('testmode', 'yes');

        $this->success_url = $this->get_option('success_url', wc_get_endpoint_url('order-received', '', wc_get_checkout_url()));
        $this->failure_url = $this->get_option('failure_url', wc_get_checkout_url());
        $this->cancel_url = $this->get_option('cancel_url', wc_get_checkout_url());


       /* add_action('woocommerce_thankyou_' . $this->id, array($this, 'clear_cart_on_success'));*/
        add_action('init', array($this, 'init_webhook'));

        add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
    }

    public function init_form_fields()
    {
        $this->form_fields = array(
            'enabled' => array(
                'title' => __('Enable', 'payera_gateway'),
                'type' => 'checkbox',
                'label' => __('Enable gateway', 'payera_gateway'),
                'default' => 'no',
            ),

            'title' => array(
                'title' => __('Title', 'payera_gateway'),
                'type' => 'text',
                'default' => __('Payera Gateway', 'payera_gateway'),
            ),

            'description' => array(
                'title' => __('Description', 'payera_gateway'),
                'type' => 'textarea',
                'default' => __('Pay with Payera', 'payera_gateway'),
            ),

            'site_name' => array(
                'title' => __('Site Name', 'payera_gateway'),
                'type' => 'text',
                'description' => __('Site name to display on Payera payment page', 'payera_gateway'),
                'desc_tip' => true,
                'default' => get_bloginfo('name') ?: 'My Store',
            ),

            'public_key' => array(
                'title' => __('Public Key', 'payera_gateway'),
                'type' => 'text',
                'description' => __('From Payera Merchant', 'payera_gateway'),
                'desc_tip' => true,
            ),

            'secret_key' => array(
                'title' => __('Secret Key', 'payera_gateway'),
                'type' => 'password', // Changed to password type for security
                'description' => __('From Payera Merchant', 'payera_gateway'),
                'desc_tip' => true,
            ),

            'test_public_key' => array(
                'title' => __('Test Public Key', 'payera_gateway'),
                'type' => 'text',
                'description' => __('From Payera Merchant (Test Mode)', 'payera_gateway'),
                'desc_tip' => true,
            ),

            'test_secret_key' => array(
                'title' => __('Test Secret Key', 'payera_gateway'),
                'type' => 'password', // Changed to password type for security
                'description' => __('From Payera Merchant (Test Mode)', 'payera_gateway'),
                'desc_tip' => true,
            ),

            'testmode' => array(
                'title' => __('Test Mode', 'payera_gateway'),
                'type' => 'checkbox',
                'label' => __('Enable test mode', 'payera_gateway'),
                'default' => 'yes',
            ),
        );
    }


    public function is_available()
    {
        if ('yes' !== $this->enabled) {
            return false;
        }

        if ($this->testmode) {
            if (empty($this->test_public_key) || empty($this->test_secret_key)) {
                return false;
            }
        } else {
            if (empty($this->public_key) || empty($this->secret_key)) {
                return false;
            }
        }

        return parent::is_available();
    }

    public function maybe_paid_status($status, $order_id, $order)
    {
        if ($order && $this->id === $order->get_payment_method()) {
            return 'completed'; // or 'processing' depending on your needs
        }
        return $status;
    }


    public function process_payment($order_id)
    {
        $order = wc_get_order($order_id);

        $customer_email = $order->get_billing_email();
        $customer_firstname = $order->get_billing_first_name();
        $customer_lastname = $order->get_billing_last_name();
        $customer_mobile = $order->get_billing_phone();

        $initialAmount = $order->get_total();
        $site_logo_url = 'https://payera.de/assets/images/logo_icon/logo.png';

        $public_key = $this->testmode ? $this->test_public_key : $this->public_key;
        $secret_key = $this->testmode ? $this->test_secret_key : $this->secret_key;

        $endpoint = $this->testmode ? 'https://payera.de/test/payment/initiate' : 'https://payera.de/payment/initiate';

        $billingInfo = array(
            'address_one' => trim((string) $order->get_billing_address_1()),
            'address_two' => trim((string) $order->get_billing_address_2()),
            'area'        => '',
            'city'        => trim((string) $order->get_billing_city()),
            'sub_city'    => '',
            'state'       => trim((string) $order->get_billing_state()),
            'postcode'    => trim((string) $order->get_billing_postcode()),
            'country'     => trim((string) $order->get_billing_country()),
            'others'      => '',
        );

        $shippingInfo = array(
            'address_one' => trim((string) $order->get_shipping_address_1()),
            'address_two' => trim((string) $order->get_shipping_address_2()),
            'area'        => '',
            'city'        => trim((string) $order->get_shipping_city()),
            'sub_city'    => '',
            'state'       => trim((string) $order->get_shipping_state()),
            'postcode'    => trim((string) $order->get_shipping_postcode()),
            'country'     => trim((string) $order->get_shipping_country()),
            'others'      => '',
        );

        $payload = array(
            'public_key' => $public_key,
            'gateway_methods' => ['StripeV3'],
            'identifier' => 'Order #' . $order->get_order_number(),
            'currency' => $order->get_currency(),
            'amount' => $initialAmount,
            'details' => 'Order #' . $order->get_order_number(),
            'ipn_url' => get_site_url() . '/checkout/order-received/' . esc_attr($order_id) . '/?key=' . $order->get_order_key(),
            'success_url' => add_query_arg(
                array(
                    'wc-api' => strtolower(get_class($this)),
                    'order_id' => $order_id
                ),
                home_url('/')
            ),
            'cancel_url' => $order->get_cancel_order_url_raw(),
            'site_name' => $this->site_name,
            'site_logo' => $site_logo_url,
            'checkout_theme' => 'dark',
            'payment_mode' => 'payment',
            'automatic_redirect' => 1,
            'customer' => [
                'first_name' => !empty($customer_firstname) ? $customer_firstname : '',
                'last_name' => !empty($customer_lastname) ? $customer_lastname : '',
                'email' => !empty($customer_email) ? $customer_email : '',
                'mobile' => !empty($customer_mobile) ? $customer_mobile : 'N/A',
            ],
            'billing_info'  => $billingInfo,
            'shipping_info' => $shippingInfo,
        );

        $args = array(
            'method' => 'POST',
            'timeout' => 30,
            'headers' => array(
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ),
            'body' => wp_json_encode($payload),
        );

        $response = wp_remote_post($endpoint, $args);

        if (is_wp_error($response)) {
            wc_add_notice(__('Payment failed. Please try again.', 'payera_gateway'), 'error');
            wc_get_logger()->error('[PayeraGateway] HTTP Error: ' . $response->get_error_message());
            return array('result' => 'fail');
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);

        if ($code < 200 || $code >= 300 || empty($body) || $body['status'] !== 'success') {
            wc_add_notice(__('The payment could not be initiated.', 'payera_gateway'), 'error');
            wc_get_logger()->error('[PayeraGateway] Bad response: ' . print_r(array('code' => $code, 'body' => $body), true));
            return array('result' => 'fail');
        }

        $redirect = '';
        if (isset($body['redirect_url']) && filter_var($body['redirect_url'], FILTER_VALIDATE_URL)) {
            $redirect = $body['redirect_url'];
        } elseif (isset($body['payment_url']) && filter_var($body['payment_url'], FILTER_VALIDATE_URL)) {
            $redirect = $body['payment_url'];
        } elseif (isset($body['redirectUrl']) && filter_var($body['redirectUrl'], FILTER_VALIDATE_URL)) {
            $redirect = $body['redirectUrl'];
        } elseif (!empty($body['links']) && is_array($body['links'])) {
            foreach ($body['links'] as $link) {
                if (isset($link['rel'], $link['href']) && strtolower($link['rel']) === 'redirect' && filter_var($link['href'], FILTER_VALIDATE_URL)) {
                    $redirect = $link['href'];
                    break;
                }
            }
        }

        if (isset($body['trx'])) {
            $transaction_id = $body['trx'];
            $order->update_meta_data('_payera_transaction_id', sanitize_text_field($transaction_id));
        }

        if (isset($body['status'])) {
            $order->update_meta_data('_payera_status', sanitize_text_field($body['status']));
        }

        $order->update_status('pending', __('Awaiting Payera payment', 'payera_gateway'));
        $order->save();


        if ($redirect) {
            return array(
                'result' => 'success',
                'redirect' => $redirect,
            );
        }

        return array(
            'result' => 'success',
            'redirect' => $this->get_return_url($order),
        );
    }

    public function init_webhook() {
        add_action('woocommerce_api_' . strtolower(get_class($this)), array($this, 'handle_webhook'));
    }

    public function handle_webhook() {
        $raw_body = file_get_contents('php://input');
        $data = json_decode($raw_body, true);


        $wc_order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : null;

        if (!$data || !isset($data['orderId'])) {
            if ($wc_order_id) {

                $order = wc_get_order($wc_order_id);
                if (!$order) {
                    wp_die('WooCommerce order not found', 'Webhook Error', array('response' => 404));
                }

                $payera_transaction_id = $order->get_meta('_payera_transaction_id');
                if (!$payera_transaction_id) {
                    wp_die('Payera transaction ID not found in WooCommerce order', 'Webhook Error', array('response' => 400));
                }
                $amount = (int)$order->get_total();
                $identifier = 'Order #' . $order->get_order_number();
                $order_details = $this->checkPayeraPayment($payera_transaction_id,$amount,$identifier);
                if (!$order_details) {
                    wp_die('Failed to fetch payment details from Payera', 'Webhook Error', array('response' => 500));
                }
                $data = $order_details;
            } else {
                wp_die('Invalid webhook data and no order ID provided', 'Webhook Error', array('response' => 400));
            }
        }

        if ($wc_order_id) {
            $order = wc_get_order($wc_order_id);
            if (!$order) {
                wp_die('WooCommerce order not found', 'Webhook Error', array('response' => 404));
            }
        } else {
            $orders = wc_get_orders(array(
                'meta_key' => '_payera_transaction_id',
                'meta_value' => $data['trx'],
                'limit' => 1
            ));

            if (empty($orders)) {
                wp_die('Order not found', 'Webhook Error', array('response' => 404));
            }
            $order = $orders[0];
        }

        $order_id = $order->get_id();
        $current_status = $order->get_status();

        if (in_array($current_status, array('processing', 'completed'))) {
            wp_redirect(get_site_url() . '/checkout/order-received/' . esc_attr($order_id) . '/?key=' . $order->get_order_key());
            exit;
        }

        $payment_status = isset($data['status']) ? $data['status'] : '';

        switch ($payment_status) {
            case 'success':
                $order->payment_complete();
                $order->update_status('processing', __('Payment completed via Payera webhook.', 'payera_gateway'));
                $order->add_order_note( __( 'Payera payment confirmed.', 'payera_gateway' ) );

                wp_redirect(get_site_url() . '/checkout/order-received/' . esc_attr($order_id) . '/?key=' . $order->get_order_key());
                exit;

            case 'initiate':
            case 'cancel':
                $order->update_status('pending', __('Payment failed via Payera webhook.', 'payera_gateway'));
                $order->add_order_note(sprintf(__('Payera payment failed. Status: %s', 'payera_gateway'), $payment_status));

                wp_redirect(wc_get_checkout_url());
                exit;

            default:
                $order->update_status('pending', __('Payment status updated via Nexi Pay webhook.', 'payera_gateway'));
                $order->add_order_note(sprintf(__('Payera payment status: %s', 'payera_gateway'), $payment_status));

                wp_redirect(get_site_url() . '/checkout/order-pay/' . esc_attr($order_id) . '/?pay_for_order=true&key=' . $order->get_order_key());
                exit;
        }
    }

    private function checkPayeraPayment($trx, $amount, $identifier) {
        $endpoint = $this->testmode ?
            "https://payera.de/test/test/payment/verify-payment" :
            "https://payera.de/payment/verify-payment";

        $customKey = $amount . $identifier;
        $secretKey = $this->testmode ? $this->test_secret_key : $this->secret_key;
        $mySignature = strtoupper(hash_hmac('sha256', $customKey, $secretKey));
        $public_key = $this->testmode ? $this->test_public_key : $this->public_key;

        $payload = array(
            'trx' => $trx,
            'identifier' => $customKey,
            'signature' => $mySignature,
            'public_key' => $public_key,
            'paymentType' => $this->testmode ? 'test' : 'live',
        );

        $args = array(
            'method' => 'POST',
            'timeout' => 30,
            'headers' => array(
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'X-Requested-With' => 'XMLHttpRequest',
            ),
            'body' => wp_json_encode($payload),

        );

        $response = wp_remote_post($endpoint, $args);

        if (is_wp_error($response)) {
            wc_get_logger()->error('[PayeraGateway] Verify Payment HTTP Error: ' . $response->get_error_message());
            return false;
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $decoded_body = json_decode($body, true);

        if ($code === 419) {
            wc_get_logger()->error('[PayeraGateway] CSRF Error - Check Laravel CSRF exemption');
            return false;
        }

        if ($code < 200 || $code >= 300 || empty($decoded_body)) {
            wc_get_logger()->error('[PayeraGateway] Bad response code or empty body');
            return false;
        }

        return $decoded_body;
    }
}