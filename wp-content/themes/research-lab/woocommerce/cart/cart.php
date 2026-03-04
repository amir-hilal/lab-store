<?php
/**
 * WooCommerce override: Cart page
 * Original: woocommerce/templates/cart/cart.php
 */

defined('ABSPATH') || exit;

get_header();
?>

<main id="cart-page">

  <?php wc_print_notices(); ?>

  <?php
  /**
   * Hook: woocommerce_before_cart
   * Our functions.php adds a compliance note here.
   */
  do_action('woocommerce_before_cart');
  ?>

  <form class="woocommerce-cart-form" action="<?php echo esc_url(wc_get_cart_url()); ?>" method="post">

    <?php do_action('woocommerce_before_cart_table'); ?>

    <table class="shop_table shop_table_responsive cart woocommerce-cart-form__contents">
      <thead>
        <tr>
          <th class="product-remove">&nbsp;</th>
          <th class="product-thumbnail">&nbsp;</th>
          <th class="product-name"><?php esc_html_e('Product', 'woocommerce'); ?></th>
          <th class="product-price"><?php esc_html_e('Price', 'woocommerce'); ?></th>
          <th class="product-quantity"><?php esc_html_e('Quantity', 'woocommerce'); ?></th>
          <th class="product-subtotal"><?php esc_html_e('Subtotal', 'woocommerce'); ?></th>
        </tr>
      </thead>
      <tbody>
        <?php do_action('woocommerce_before_cart_contents'); ?>

        <?php foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item): ?>
          <?php
          $_product = apply_filters('woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key);
          $product_id = apply_filters('woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key);

          if ($_product && $_product->exists() && $cart_item['quantity'] > 0 && apply_filters('woocommerce_cart_item_visible', true, $cart_item, $cart_item_key)):
            $product_permalink = apply_filters('woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink($cart_item) : '', $cart_item, $cart_item_key);
            ?>
            <tr
              class="<?php echo esc_attr(apply_filters('woocommerce_cart_item_class', 'cart_item', $cart_item, $cart_item_key)); ?>">

              <td class="product-remove">
                <?php echo apply_filters('woocommerce_cart_item_remove_link', sprintf(
                  '<a href="%s" class="remove" aria-label="%s" data-product_id="%s" data-cart_item_key="%s">&times;</a>',
                  esc_url(wc_get_cart_remove_url($cart_item_key)),
                  esc_attr__('Remove this item', 'woocommerce'),
                  esc_attr($product_id),
                  esc_attr($cart_item_key)
                ), $cart_item_key); ?>
              </td>

              <td class="product-thumbnail">
                <?php $thumbnail = apply_filters('woocommerce_cart_item_thumbnail', $_product->get_image(), $cart_item, $cart_item_key); ?>
                <?php if ($product_permalink): ?>
                  <a href="<?php echo esc_url($product_permalink); ?>"><?php echo $thumbnail; ?></a>
                <?php else: ?>
                  <?php echo $thumbnail; ?>
                <?php endif; ?>
              </td>

              <td class="product-name">
                <?php echo $product_permalink ? sprintf('<a href="%s">%s</a>', esc_url($product_permalink), wp_kses_post($_product->get_name())) : wp_kses_post($_product->get_name()); ?>
                <?php echo wc_get_formatted_cart_item_data($cart_item); ?>
              </td>

              <td class="product-price">
                <?php echo apply_filters('woocommerce_cart_item_price', WC()->cart->get_product_price($_product), $cart_item, $cart_item_key); ?>
              </td>

              <td class="product-quantity">
                <?php
                $product_quantity = woocommerce_quantity_input([
                  'input_name' => "cart[{$cart_item_key}][qty]",
                  'input_value' => $cart_item['quantity'],
                  'max_value' => $_product->get_max_purchase_quantity(),
                  'min_value' => '0',
                  'product_name' => $_product->get_name(),
                ], $_product, false);
                echo apply_filters('woocommerce_cart_item_quantity', $product_quantity, $cart_item_key, $cart_item);
                ?>
              </td>

              <td class="product-subtotal">
                <?php echo apply_filters('woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal($_product, $cart_item['quantity']), $cart_item, $cart_item_key); ?>
              </td>

            </tr>
          <?php endif; ?>
        <?php endforeach; ?>

        <?php do_action('woocommerce_cart_contents'); ?>

        <tr>
          <td colspan="6" class="actions">
            <?php if (wc_coupons_enabled()): ?>
              <div class="coupon">
                <label for="coupon_code"><?php esc_html_e('Coupon:', 'woocommerce'); ?></label>
                <input type="text" name="coupon_code" id="coupon_code" value=""
                  placeholder="<?php esc_attr_e('Coupon code', 'woocommerce'); ?>">
                <button type="submit" class="button" name="apply_coupon"
                  value="<?php esc_attr_e('Apply coupon', 'woocommerce'); ?>">
                  <?php esc_attr_e('Apply coupon', 'woocommerce'); ?>
                </button>
                <?php do_action('woocommerce_cart_coupon'); ?>
              </div>
            <?php endif; ?>

            <button type="submit" class="button" name="update_cart"
              value="<?php esc_attr_e('Update cart', 'woocommerce'); ?>">
              <?php esc_html_e('Update cart', 'woocommerce'); ?>
            </button>

            <?php do_action('woocommerce_cart_actions'); ?>
            <?php wp_nonce_field('woocommerce-cart', 'woocommerce-cart-nonce'); ?>
          </td>
        </tr>

        <?php do_action('woocommerce_after_cart_contents'); ?>
      </tbody>
    </table>

    <?php do_action('woocommerce_after_cart_table'); ?>

  </form>

  <div class="cart-collaterals">
    <?php
    /**
     * Hook: woocommerce_cart_collaterals
     * Default: woocommerce_cross_sell_display(), woocommerce_cart_totals()
     */
    do_action('woocommerce_cart_collaterals');
    ?>
  </div>

  <?php do_action('woocommerce_after_cart'); ?>

</main>

<?php get_footer(); ?>

