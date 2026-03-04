<?php get_header(); ?>

<main id="blog-index">
  <h1>Latest Posts</h1>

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

