<?php get_header(); ?>

<main id="archive">
  <h1>
    <?php
    if (is_category()) {
      echo 'Category: ' . single_cat_title('', false);
    } elseif (is_tag()) {
      echo 'Tag: ' . single_tag_title('', false);
    } elseif (is_author()) {
      echo 'Author: ' . get_the_author();
    } elseif (is_date()) {
      echo get_the_date('F Y');
    } else {
      echo 'Archives';
    }
    ?>
  </h1>

  <?php if (have_posts()): ?>
    <ul class="post-list">
      <?php while (have_posts()):
        the_post(); ?>
        <li>
          <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
          <p><?php the_excerpt(); ?></p>
        </li>
      <?php endwhile; ?>
    </ul>
    <?php the_posts_pagination(); ?>
  <?php else: ?>
    <p>No posts found.</p>
  <?php endif; ?>
</main>

<?php get_footer(); ?>

