<?php
/**
 * Plugin Name: Lab PayTabs Gateway
 * Plugin URI:  https://paytabs.com
 * Description: WooCommerce payment gateway for PayTabs – supports USD, LBP and EUR with sandbox mode.
 * Version:     1.0.0
 * Author:      Lab Store
 * Text Domain: lab-paytabs
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) {
  exit;
}

// -------------------------------------------------------
// 1. BOOTSTRAP
//    Wait until WooCommerce has registered WC_Payment_Gateway
//    before declaring our class, then register the gateway.
// -------------------------------------------------------
add_action('plugins_loaded', function (): void {

  if (!class_exists('WC_Payment_Gateway')) {
    return; // WooCommerce not active – bail silently.
  }

  // -------------------------------------------------------
  // 2. GATEWAY CLASS
  // -------------------------------------------------------
  class Lab_PayTabs_Gateway extends WC_Payment_Gateway
  {

    /** PayTabs hosted-payment endpoint. */
    const API_ENDPOINT = 'https://secure.paytabs.com/payment/request';

    // Admin-panel field keys
    const FIELD_PROFILE_ID = 'profile_id';
    const FIELD_SERVER_KEY = 'server_key';
    const FIELD_CURRENCY = 'currency';
    const FIELD_SANDBOX = 'sandbox';
    const FIELD_TITLE = 'title';
    const FIELD_DESCRIPTION = 'description';

    public function __construct()
    {

      $this->id = 'lab_paytabs';
      $this->icon = ''; // URL to a gateway logo, if any.
      $this->has_fields = false;
      $this->method_title = __('PayTabs', 'lab-paytabs');
      $this->method_description = __('Accept payments via PayTabs hosted checkout (Lebanon – USD/LBP/EUR).', 'lab-paytabs');

      // Load admin settings.
      $this->init_form_fields();
      $this->init_settings();

      // Map settings to properties.
      $this->enabled = $this->get_option('enabled', 'yes');
      $this->title = $this->get_option(self::FIELD_TITLE);
      $this->description = $this->get_option(self::FIELD_DESCRIPTION);

      // Save admin settings.
      add_action(
        'woocommerce_update_options_payment_gateways_' . $this->id,
        [$this, 'process_admin_options']
      );

      // IPN / callback endpoint.
      add_action('woocommerce_api_lab_paytabs_ipn', [$this, 'handle_ipn']);
    }

    // -------------------------------------------------------
    // 3. ADMIN SETTINGS FIELDS
    // -------------------------------------------------------
    public function init_form_fields(): void
    {

      $this->form_fields = [

        'enabled' => [
          'title' => __('Enable/Disable', 'lab-paytabs'),
          'type' => 'checkbox',
          'label' => __('Enable PayTabs Gateway', 'lab-paytabs'),
          'default' => 'yes',
        ],

        self::FIELD_TITLE => [
          'title' => __('Title', 'lab-paytabs'),
          'type' => 'text',
          'description' => __('Payment method title displayed to the customer at checkout.', 'lab-paytabs'),
          'default' => __('Pay with PayTabs', 'lab-paytabs'),
          'desc_tip' => true,
        ],

        self::FIELD_DESCRIPTION => [
          'title' => __('Description', 'lab-paytabs'),
          'type' => 'textarea',
          'description' => __('Short description shown beneath the payment method title.', 'lab-paytabs'),
          'default' => __('Secure hosted payment page powered by PayTabs.', 'lab-paytabs'),
          'desc_tip' => true,
        ],

        self::FIELD_PROFILE_ID => [
          'title' => __('Profile ID', 'lab-paytabs'),
          'type' => 'text',
          'description' => __('Your PayTabs merchant profile ID.', 'lab-paytabs'),
          'default' => '',
          'desc_tip' => true,
        ],

        self::FIELD_SERVER_KEY => [
          'title' => __('Server Key', 'lab-paytabs'),
          'type' => 'password',
          'description' => __('Your PayTabs server / secret key.', 'lab-paytabs'),
          'default' => '',
          'desc_tip' => true,
        ],

        self::FIELD_CURRENCY => [
          'title' => __('Currency', 'lab-paytabs'),
          'type' => 'select',
          'description' => __('Currency sent to PayTabs for the transaction.', 'lab-paytabs'),
          'default' => 'USD',
          'options' => [
            'USD' => __('US Dollar (USD)', 'lab-paytabs'),
            'LBP' => __('Lebanese Pound (LBP)', 'lab-paytabs'),
            'EUR' => __('Euro (EUR)', 'lab-paytabs'),
          ],
          'desc_tip' => true,
        ],

        self::FIELD_SANDBOX => [
          'title' => __('Sandbox Mode', 'lab-paytabs'),
          'type' => 'checkbox',
          'label' => __('Enable sandbox / test mode', 'lab-paytabs'),
          'description' => __('When enabled, orders are processed against the PayTabs sandbox environment.', 'lab-paytabs'),
          'default' => 'yes',
          'desc_tip' => true,
        ],
      ];
    }

    // -------------------------------------------------------
    // 4. PROCESS PAYMENT
    //    Called by WooCommerce when the customer submits the
    //    checkout form and this gateway is selected.
    // -------------------------------------------------------
    public function process_payment($order_id): array
    {

      $order = wc_get_order($order_id);

      if (!$order) {
        wc_add_notice(
          __('Order not found. Please try again.', 'lab-paytabs'),
          'error'
        );
        return ['result' => 'fail'];
      }

      $profile_id = $this->get_option(self::FIELD_PROFILE_ID);
      $server_key = $this->get_option(self::FIELD_SERVER_KEY);
      $currency = $this->get_option(self::FIELD_CURRENCY, 'USD');
      $is_sandbox = $this->get_option(self::FIELD_SANDBOX) === 'yes';

      if (empty($profile_id) || empty($server_key)) {
        wc_add_notice(
          __('Payment gateway is not configured. Please contact the store administrator.', 'lab-paytabs'),
          'error'
        );
        return ['result' => 'fail'];
      }

      // Build customer details from the billing address.
      $first_name = $order->get_billing_first_name();
      $last_name = $order->get_billing_last_name();
      $full_name = trim($first_name . ' ' . $last_name);

      $customer_details = [
        'name' => $full_name ?: 'N/A',
        'email' => $order->get_billing_email(),
        'phone' => $order->get_billing_phone(),
        'street1' => $order->get_billing_address_1(),
        'city' => $order->get_billing_city(),
        'state' => $order->get_billing_state(),
        'zip' => $order->get_billing_postcode(),
        'country' => $order->get_billing_country(),
        'ip' => $order->get_customer_ip_address() ?: '127.0.0.1',
      ];

      // Callback (IPN) and return (thank-you) URLs.
      $callback_url = add_query_arg(
        'wc-api',
        'lab_paytabs_ipn',
        trailingslashit(home_url())
      );
      $return_url = $this->get_return_url($order);

      // Request payload.
      $payload = [
        'profile_id' => (int) $profile_id,
        'tran_type' => 'sale',
        'tran_class' => 'ecom',
        'cart_id' => (string) $order_id,
        'cart_currency' => $currency,
        'cart_amount' => (float) $order->get_total(),
        'cart_description' => sprintf(
          /* translators: order number */
          __('Order #%s from %s', 'lab-paytabs'),
          $order->get_order_number(),
          get_bloginfo('name')
        ),
        'callback' => $callback_url,
        'return' => $return_url,
        'customer_details' => $customer_details,
      ];

      // Add sandbox flag when test mode is active.
      if ($is_sandbox) {
        $payload['tran_class'] = 'ecom'; // keep class; sandbox is controlled by credentials
        // PayTabs sandbox uses the same endpoint but sandbox credentials.
        // You can add a custom note to the order for clarity.
        $order->add_order_note(__('[PayTabs] Sandbox mode active.', 'lab-paytabs'));
      }

      // Call the PayTabs API.
      $response = wp_remote_post(self::API_ENDPOINT, [
        'method' => 'POST',
        'timeout' => 45,
        'headers' => [
          'Authorization' => $server_key,
          'Content-Type' => 'application/json',
        ],
        'body' => wp_json_encode($payload),
      ]);

      // Handle HTTP / connection errors.
      if (is_wp_error($response)) {
        wc_add_notice(
          sprintf(
            /* translators: %s: error message */
            __('Payment failed: %s', 'lab-paytabs'),
            $response->get_error_message()
          ),
          'error'
        );
        $order->add_order_note(
          sprintf(__('[PayTabs] API connection error: %s', 'lab-paytabs'), $response->get_error_message())
        );
        return ['result' => 'fail'];
      }

      $http_code = wp_remote_retrieve_response_code($response);
      $raw_body = wp_remote_retrieve_body($response);
      $body = json_decode($raw_body, true);

      // Log the response for debugging (only visible in WC debug log).
      wc_get_logger()->debug(
        sprintf('[PayTabs] create-page response (order %d): %s', $order_id, $raw_body),
        ['source' => 'lab-paytabs']
      );

      // Validate API response.
      if ($http_code !== 200 || empty($body['redirect_url'])) {
        $error_msg = $body['message'] ?? __('Unexpected response from payment gateway.', 'lab-paytabs');
        wc_add_notice(
          sprintf(__('Payment failed: %s', 'lab-paytabs'), $error_msg),
          'error'
        );
        $order->add_order_note(
          sprintf(__('[PayTabs] API error (HTTP %d): %s', 'lab-paytabs'), $http_code, $raw_body)
        );
        return ['result' => 'fail'];
      }

      // Mark order as pending whilst awaiting PayTabs confirmation.
      $order->update_status(
        'pending',
        __('[PayTabs] Awaiting payment confirmation.', 'lab-paytabs')
      );

      // Reduce stock levels immediately (WC standard behaviour for hosted gateways).
      wc_reduce_stock_levels($order_id);

      // Empty the cart.
      WC()->cart->empty_cart();

      // Redirect the customer to the PayTabs hosted payment page.
      return [
        'result' => 'success',
        'redirect' => esc_url_raw($body['redirect_url']),
      ];
    }

    // -------------------------------------------------------
    // 5. IPN / CALLBACK HANDLER
    //    Registered on: woocommerce_api_lab_paytabs_ipn
    //    URL: https://yoursite.com/?wc-api=lab_paytabs_ipn
    //
    //    PayTabs posts a JSON body with at minimum:
    //      cart_id          – our WC order ID
    //      response_status  – A (approved), D (declined),
    //                         H (on-hold), E (error)
    // -------------------------------------------------------
    public function handle_ipn(): void
    {

      $raw = file_get_contents('php://input');
      $data = json_decode($raw, true);

      wc_get_logger()->debug(
        '[PayTabs] IPN received: ' . $raw,
        ['source' => 'lab-paytabs']
      );

      if (empty($data['cart_id'])) {
        status_header(400);
        exit('Missing cart_id');
      }

      $order_id = absint($data['cart_id']);
      $order = wc_get_order($order_id);

      if (!$order) {
        status_header(404);
        exit('Order not found');
      }

      // Prevent replaying already-completed orders.
      if ($order->is_paid()) {
        status_header(200);
        exit('Already processed');
      }

      $status = strtoupper(trim($data['response_status'] ?? ''));
      $transaction_ref = $data['tran_ref'] ?? '';

      switch ($status) {

        case 'A': // Approved
          $order->payment_complete($transaction_ref);
          $order->add_order_note(
            sprintf(
              __('[PayTabs] Payment approved. Transaction ref: %s', 'lab-paytabs'),
              $transaction_ref
            )
          );
          break;

        case 'D': // Declined
          $order->update_status(
            'failed',
            __('[PayTabs] Payment declined by the payment gateway.', 'lab-paytabs')
          );
          break;

        case 'H': // Held for review
          $order->update_status(
            'on-hold',
            __('[PayTabs] Payment is on hold pending review.', 'lab-paytabs')
          );
          break;

        case 'E': // Error
        default:
          $order->update_status(
            'failed',
            sprintf(
              __('[PayTabs] Payment error. Status: %s. Raw: %s', 'lab-paytabs'),
              $status,
              wp_json_encode($data)
            )
          );
          break;
      }

      status_header(200);
      exit('OK');
    }
  } // end class Lab_PayTabs_Gateway

  // -------------------------------------------------------
  // 6. REGISTER THE GATEWAY WITH WOOCOMMERCE
  // -------------------------------------------------------
  add_filter('woocommerce_payment_gateways', function (array $gateways): array {
    $gateways[] = 'Lab_PayTabs_Gateway';
    return $gateways;
  });

}); // end plugins_loaded

