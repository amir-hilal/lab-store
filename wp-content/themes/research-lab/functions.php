<?php
error_log("PARENT functions.php loaded");

// -------------------------------------------------------
// Theme Setup
// -------------------------------------------------------
add_action('after_setup_theme', function () {
  add_theme_support('woocommerce');
  add_theme_support('wc-product-gallery-zoom');
  add_theme_support('wc-product-gallery-lightbox');
  add_theme_support('wc-product-gallery-slider');

  register_nav_menus([
    'primary' => __('Primary Menu', 'research-lab'),
  ]);
});

// -------------------------------------------------------
// WooCommerce: Single Product — compliance notice
// Priority 6 places it above the product title (priority 5)
// -------------------------------------------------------
add_action('woocommerce_single_product_summary', function () {
  echo '<p style="color:red;">Research Use Only - Not For Human Consumption</p>';
}, 6);

// -------------------------------------------------------
// WooCommerce: Shop page banners
// -------------------------------------------------------
add_action('woocommerce_before_shop_loop', function () {
  echo '<div class="shop-notice">Licensed research institutions only.</div>';
}, 20);

// -------------------------------------------------------
// WooCommerce: Cart messaging
// -------------------------------------------------------
add_action('woocommerce_before_cart', function () {
  echo '<p class="cart-compliance-note">All orders are subject to compliance review.</p>';
});

// -------------------------------------------------------
// WooCommerce: Checkout compliance notice
// -------------------------------------------------------
add_action('woocommerce_checkout_before_order_review', function () {
  echo '<p class="checkout-notice" style="color:red;">By placing this order you confirm institutional research use only.</p>';
});

// -------------------------------------------------------
// CUSTOM PRODUCT FIELD: Purity Level (%)
// -------------------------------------------------------

// STEP 1 — ADMIN: Render the input field inside the
//   "General" tab of the Edit Product screen.
//   Hook fires after the standard General fields (price, etc.)
// -------------------------------------------------------
add_action('woocommerce_product_options_general_product_data', function (): void {

  woocommerce_wp_text_input([
    'id'          => '_purity_level',          // meta key used to store/retrieve
    'label'       => __('Purity Level (%)', 'research-lab'),
    'description' => __('Enter the purity percentage, e.g. 99.5', 'research-lab'),
    'desc_tip'    => true,                     // shows description as a tooltip (?)
    'type'        => 'number',
    'custom_attributes' => [
      'min'  => '0',
      'max'  => '100',
      'step' => '0.1',
    ],
  ]);
});

// STEP 2 — ADMIN: Save the value when the product is published/updated.
//   Hook fires after WooCommerce processes the product post meta.
//   $post_id is the product's WP post ID.
// -------------------------------------------------------
add_action('woocommerce_process_product_meta', function (int $post_id): void {

  $purity = isset($_POST['_purity_level'])
    ? sanitize_text_field($_POST['_purity_level'])
    : '';

  update_post_meta($post_id, '_purity_level', $purity);
});

// STEP 3 — FRONTEND: Display the value on the single product page.
//   Priority 11 places it just after the product rating (priority 10)
//   and before the price (priority 10, but rating runs first).
//   Wraps in a check so nothing renders if the field is empty.
// -------------------------------------------------------
add_action('woocommerce_single_product_summary', function (): void {

  global $post;

  $purity = get_post_meta($post->ID, '_purity_level', true);

  if ($purity !== '') {
    echo '<p class="product-purity-level">'
       . '<strong>' . esc_html__('Purity Level:', 'research-lab') . '</strong> '
       . esc_html($purity) . '%'
       . '</p>';
  }
}, 11);
