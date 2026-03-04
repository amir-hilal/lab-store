<?php get_header(); ?>

<main id="front-page">
  <section class="hero">
    <h1><?php bloginfo('name'); ?></h1>
    <p><?php bloginfo('description'); ?></p>
    <a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">Browse Products</a>
  </section>

  <?php if (have_posts()):
    while (have_posts()):
      the_post(); ?>
      <div class="page-content">
        <?php the_content(); ?>
      </div>
    <?php endwhile; endif; ?>
</main>

<?php get_footer(); ?>

