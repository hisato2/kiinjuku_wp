<?php
/* Template Name: 固定ページ */
get_header();
?>

<div class="site-wrapper">
  <div> <!--  class="kiin-container" -->
    <?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
      <div class="page-content">
        <?php the_content(); ?>
      </div>
    <?php endwhile; endif; ?>
  </div>
</div>

<?php
get_footer();