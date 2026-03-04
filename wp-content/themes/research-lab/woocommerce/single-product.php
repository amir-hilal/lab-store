<?php
/**
 * WooCommerce override: Single product page
 * Original: woocommerce/templates/single-product.php
 */

defined('ABSPATH') || exit;

get_header();
?>

<main id="single-product">

  <?php
  woocommerce_breadcrumb();
  wc_print_notices();
  ?>

  <?php while (have_posts()): ?>
    <?php the_post(); ?>

    <?php do_action('woocommerce_before_single_product'); ?>

    <article id="product-<?php the_ID(); ?>" <?php wc_product_class(); ?>>

      <div class="product-images">
        <?php
        /**
         * Hook: woocommerce_before_single_product_summary
         * Default callbacks (in order):
         * - woocommerce_show_product_sale_flash()  priority 10
         * - woocommerce_show_product_images()      priority 20
         */
        do_action('woocommerce_before_single_product_summary');
        ?>
      </div>

      <div class="product-summary">
        <?php
        /**
         * Hook: woocommerce_single_product_summary
         * Default callbacks (in priority order):
         * - woocommerce_template_single_title()        priority 5
         * - woocommerce_template_single_rating()       priority 10
         * - woocommerce_template_single_price()        priority 10
         * - woocommerce_template_single_excerpt()      priority 20
         * - woocommerce_template_single_add_to_cart()  priority 30
         * - woocommerce_template_single_meta()         priority 40
         * - woocommerce_template_single_sharing()      priority 50
         *
         * Our functions.php also adds "Research Use Only" at priority 6.
         */
        do_action('woocommerce_single_product_summary');
        ?>
      </div>

      <div class="product-tabs">
        <?php
        /**
         * Hook: woocommerce_after_single_product_summary
         * Default callbacks:
         * - woocommerce_output_product_data_tabs()       priority 10
         * - woocommerce_upsell_display()                 priority 15
         * - woocommerce_output_related_products()        priority 20
         */
        do_action('woocommerce_after_single_product_summary');
        ?>
      </div>

    </article>

    <?php do_action('woocommerce_after_single_product'); ?>

  <?php endwhile; ?>

</main>

<?php get_footer(); ?>

