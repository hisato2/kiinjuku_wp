<!DOCTYPE html>
<html <?php language_attributes(); ?>>

      <?php stop("このテンプレートは使用していません");?>

<head>
  <meta charset="<?php bloginfo('charset'); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php bloginfo('name'); ?></title>
  <?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
  <header class="top-header">
    <nav class="main-nav">
      <?php wp_nav_menu(array('theme_location' => 'main')); ?>
    </nav>
  </header>
  <main>
    <?php
    if (have_posts()) {
      while (have_posts()) {
        the_post();
        the_title('<h2>', '</h2>');
        the_content();
      }
    }
    ?>
  </main>
  <footer class="site-footer">
    <p>&copy; <?php echo date('Y'); ?> <?php bloginfo('name'); ?></p>
  </footer>

  <?php wp_footer(); ?>
</body>

</html>