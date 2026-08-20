<?php
// 公開ページ用の初期化
require_once __DIR__ . '/initialize_public.php';

get_header();
?>

<div class="site-wrapper">
  <div> <!--  class="kiin-container" -->
    <main class="forgot-password-page">

      <h1>パスワードをお忘れですか？</h1>

      <div class="form-wrapper">
        <?php if (!empty($_SESSION['forgot_error'])): ?>
          <div class="error-message"><?php echo htmlspecialchars($_SESSION['forgot_error'], ENT_QUOTES, 'UTF-8'); ?></div>
          <?php unset($_SESSION['forgot_error']); ?>
        <?php endif; ?>

        <?php if (!empty($_SESSION['forgot_success'])): ?>
          <div class="success-message"><?php echo htmlspecialchars($_SESSION['forgot_success'], ENT_QUOTES, 'UTF-8'); ?></div>
          <?php unset($_SESSION['forgot_success']); ?>
        <?php endif; ?>

        <form method="post" action="<?php echo home_url('/send-password-reset'); ?>">
          <div class="form-group">
            <label for="email">ご登録のメールアドレス</label>
            <input type="email" name="email" id="email" required>
          </div>

          <button type="submit" class="kiin-btn kiin-btn--secondary">再設定リンクを送信</button>
        </form>
        <span class="spacer-sm"></span>


        <p><a href="<?php echo home_url('/kiin-login-member'); ?>">ログインページに戻る</a></p>

      </div>

    </main>
  </div>
</div>

<?php get_footer(); ?>
