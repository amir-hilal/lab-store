<?php
/**
 * WooCommerce override: Shop / product archive
 * Original: woocommerce/templates/archive-product.php
 */

defined('ABSPATH') || exit;

get_header();
?>

<main id="shop-archive">

  <?php do_action('woocommerce_before_main_content'); ?>

  <header class="shop-header">
    <?php
    // Page title — "Shop", category name, tag name, etc.
    woocommerce_page_title();
    ?>
  </header>

  <?php
  // Breadcrumbs
  woocommerce_breadcrumb();

  // Notices (e.g. "Product added to cart")
  wc_print_notices();

  do_action('woocommerce_before_shop_loop');
  ?>

  <?php if (woocommerce_product_loop()): ?>

    <?php
    // Sorting dropdown + result count
    woocommerce_output_all_notices();
    woocommerce_result_count();
    woocommerce_catalog_ordering();
    ?>

    <?php woocommerce_product_loop_start(); ?>

    <?php while (have_posts()):
      the_post(); ?>
      <?php wc_get_template_part('content', 'product'); ?>
    <?php endwhile; ?>

    <?php woocommerce_product_loop_end(); ?>

    <?php woocommerce_pagination(); ?>

  <?php else: ?>
    <?php do_action('woocommerce_no_products_found'); ?>
  <?php endif; ?>

  <?php do_action('woocommerce_after_shop_loop'); ?>

  <?php do_action('woocommerce_after_main_content'); ?>

</main>

<?php get_footer(); ?>

