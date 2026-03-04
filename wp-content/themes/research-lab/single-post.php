<?php get_header(); ?>

<main id="single-post">
  <?php if (have_posts()):
    while (have_posts()):
      the_post(); ?>
      <article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
        <h1><?php the_title(); ?></h1>
        <p class="post-meta">
          Posted on <?php echo get_the_date(); ?> by <?php the_author(); ?>
        </p>
        <div class="entry-content">
          <?php the_content(); ?>
        </div>
      </article>
    <?php endwhile; endif; ?>
</main>

<?php get_footer(); ?>

