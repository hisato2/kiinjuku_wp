    <?php get_header(); ?>
    <!-- <div class="site-wrapper"> -->
    <div class="kiin-container">
      <main class="page-aboutus">
          <?php
            if ( have_posts() ) {
              while ( have_posts() ) {
                the_post();
                the_title('<h2>', '</h2>');
                the_content();
              }
            }
          ?>
      </main>
    </div>
    <!-- </div> -->
<?php get_footer(); ?>
