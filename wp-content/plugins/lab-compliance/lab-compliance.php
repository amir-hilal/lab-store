<?php
/**
 * Plugin Name: Lab Compliance
 * Description: Adds compliance fields and checkout validation.
 */

if (!defined('ABSPATH'))
  exit;

// -------------------------------------------------------
// 1. ADD COMPLIANCE FIELD TO CHECKOUT
//    Hook: woocommerce_checkout_fields
//    Injects a checkbox into the billing fields group.
// -------------------------------------------------------
add_filter('woocommerce_checkout_fields', function (array $fields): array {

  $fields['billing']['billing_research_acknowledgement'] = [
    'type' => 'checkbox',
    'label' => __('I confirm this order is for institutional research use only and not for human consumption.', 'lab-compliance'),
    'required' => false, // we validate manually in step 2
    'class' => ['form-row-wide'],
    'priority' => 120,   // renders after standard billing fields
  ];

  return $fields;
});

// -------------------------------------------------------
// 2. VALIDATE THE FIELD BEFORE ORDER IS PLACED
//    Hook: woocommerce_checkout_process
//    Runs server-side when the checkout form is submitted.
//    Calling wc_add_notice() with 'error' blocks the order.
// -------------------------------------------------------
add_action('woocommerce_checkout_process', function (): void {

  // Checkbox: present in POST only when checked (value '1'), absent when unchecked
  if (empty($_POST['billing_research_acknowledgement'])) {
    wc_add_notice(
      __('You must confirm institutional research use only to place this order.', 'lab-compliance'),
      'error'
    );
  }
});

// -------------------------------------------------------
// 3. SAVE TO ORDER META
//    Hook: woocommerce_checkout_update_order_meta
//    Fires after validation passes and the order is created.
//    Stores the checkbox value on the WC_Order object.
// -------------------------------------------------------
add_action('woocommerce_checkout_update_order_meta', function (int $order_id): void {

  $value = !empty($_POST['billing_research_acknowledgement']) ? 'yes' : 'no';
  update_post_meta($order_id, '_billing_research_acknowledgement', $value);
});

// -------------------------------------------------------
// 4. DISPLAY SAVED VALUE IN ADMIN ORDER VIEW
//    Hook: woocommerce_admin_order_data_after_billing_address
//    Makes the compliance acknowledgement visible inside
//    WP Admin → WooCommerce → Orders → (order).
// -------------------------------------------------------
add_action('woocommerce_admin_order_data_after_billing_address', function (WC_Order $order): void {

  $value = get_post_meta($order->get_id(), '_billing_research_acknowledgement', true);

  echo '<p><strong>' . esc_html__('Research Use Acknowledged:', 'lab-compliance') . '</strong> '
    . esc_html($value === 'yes' ? 'Yes' : 'No')
    . '</p>';
});
