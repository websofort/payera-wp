<?php

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

final class Payera_Gateway_Blocks extends AbstractPaymentMethodType
{

    private $gateway;
    protected $name = 'payera_gateway';

    public function initialize()
    {
        $this->settings = get_option('woocommerce_payera_gateway_settings', []);
        $this->gateway = new Payera_Gateway();
    }

    public function is_active()
    {
        return $this->gateway->is_available();
    }

    public function get_payment_method_script_handles()
    {
        wp_register_script(
            'payera_gateway-blocks-integration',
            plugin_dir_url(__FILE__) . 'checkout.js',
            [
                'wc-blocks-registry',
                'wc-settings',
                'wp-element',
                'wp-html-entities',
                'wp-i18n',
            ],
            filemtime(plugin_dir_path(__FILE__) . 'checkout.js'), // Use file modification time for versioning
            true
        );

        if (function_exists('wp_set_script_translations')) {
            wp_set_script_translations('payera_gateway-blocks-integration', 'payera-gateway');
        }

        return ['payera_gateway-blocks-integration'];
    }

    public function get_payment_method_data()
    {
        return [
            'title' => $this->gateway->title,
            'description' => $this->gateway->description,
            'supports' => array_filter($this->gateway->supports, [$this->gateway, 'supports']),
            'testmode' => $this->gateway->testmode,
            'icons' => $this->get_payment_icons(),
        ];
    }

    /**
     * Get payment method icons
     */
    private function get_payment_icons()
    {
        return [
            'visa' => [
                'src' => 'https://cdn.jsdelivr.net/npm/simple-icons@v9/icons/visa.svg',
                'alt' => __('Visa', 'payera-gateway')
            ],
            'mastercard' => [
                'src' => 'https://cdn.jsdelivr.net/npm/simple-icons@v9/icons/mastercard.svg',
                'alt' => __('Mastercard', 'payera-gateway')
            ],
            'amex' => [
                'src' => 'https://cdn.jsdelivr.net/npm/simple-icons@v9/icons/americanexpress.svg',
                'alt' => __('American Express', 'payera-gateway')
            ]
        ];
    }
}

?>