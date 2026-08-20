<?php
/*
Template Name: サインアップページ
*/
get_header();
?>
<div class="site-wrapper"> <!-- ← 追加開始 -->
  <div> <!--  class="kiin-container" -->

    <main>
      <?php
      // POSTでemailなら登録処理、GET時はメール入力画面
      include get_template_directory() . '/modules/register-email.php';
      ?>
    </main>
  </div>
</div>
<?php get_footer(); ?>