<?php
/**
 * WooCommerce override: Checkout form
 * Original: woocommerce/templates/checkout/form-checkout.php
 */

defined('ABSPATH') || exit;

// Non-logged-in users: show login/registration prompt if enabled
if (!is_user_logged_in()) {
  woocommerce_checkout_login_form();
  woocommerce_checkout_coupon_form();
}

get_header();
?>

<main id="checkout-page">

  <?php wc_print_notices(); ?>

  <?php do_action('woocommerce_before_checkout_form', $checkout); ?>

  <form name="checkout" method="post" class="checkout woocommerce-checkout"
    action="<?php echo esc_url(wc_get_checkout_url()); ?>" enctype="multipart/form-data">

    <?php if ($checkout->get_checkout_fields()): ?>

      <?php do_action('woocommerce_checkout_before_customer_details'); ?>

      <div class="col2-set" id="customer_details">

        <div class="col-1">
          <?php do_action('woocommerce_checkout_billing'); ?>
        </div>

        <div class="col-2">
          <?php do_action('woocommerce_checkout_shipping'); ?>
        </div>

      </div>

      <?php do_action('woocommerce_checkout_after_customer_details'); ?>

    <?php endif; ?>

    <?php do_action('woocommerce_checkout_before_order_review_heading'); ?>

    <h3 id="order_review_heading"><?php esc_html_e('Your order', 'woocommerce'); ?></h3>

    <?php
    /**
     * Hook: woocommerce_checkout_before_order_review
     * Our functions.php adds a compliance notice here.
     */
    do_action('woocommerce_checkout_before_order_review');
    ?>

    <div id="order_review" class="woocommerce-checkout-review-order">
      <?php
      /**
       * Hook: woocommerce_checkout_order_review
       * Default callbacks:
       * - woocommerce_checkout_order_review()  priority 10  (order table + payment methods)
       */
      do_action('woocommerce_checkout_order_review');
      ?>
    </div>

    <?php do_action('woocommerce_checkout_after_order_review'); ?>

  </form>

  <?php do_action('woocommerce_after_checkout_form', $checkout); ?>

</main>

<?php get_footer(); ?>

