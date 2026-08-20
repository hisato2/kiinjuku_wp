<?php
require_once __DIR__ . '/initialize_public.php';

if (!empty($_GET['redirect'])) {
  $_SESSION['redirect_after_login'] = $_GET['redirect'];
}

kiin_enqueue_password_toggle();

?>

<?php
// =============================
// ログインページ
// =============================
get_header();

// エラーメッセージ
$error_message = '';
if (!empty($_SESSION['login_error'])) {
  $error_message = $_SESSION['login_error'];
  unset($_SESSION['login_error']);
}

?>
<style>
h2 {
    color: var(--congress-title);
}
</style>




<main class="login-page">

    <div class="site-wrapper">

        <!--  class="kiin-container" -->
        <div class="form-wrapper form-wrapper-left">
            <h2>ログイン</h2>
            <?php if ($error_message): ?>
            <div class="error-message"><?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <?php endif; ?>

            <form method="post"
                action="<?php echo get_template_directory_uri(); ?>/templates/members/kiin-login-process.php">


                <div class="form-group">

                    <label for="email">メールアドレス</label>
                    <input type="email" name="email" id="email" required>

                </div>


                <div class="form-group">
                    <label class="form-label">パスワード(英数文字6文字以上)</label>

                    <div class="kiin-password-wrapper">
                        <input type="password"
                            name="password"
                            class="form-control kiin-password-input"
                            autocomplete="new-password"
                            required>

                        <button type="button"
                                class="kiin-password-toggle">
                            👁
                        </button>
                    </div>
                </div>
                              

                <button class="kiin-btn kiin-btn--primary" type="submit">ログイン</button>


            </form>

            <span class="spacer-s0"></span>
            <!-- 🔽 パスワード再設定リンクを追加 -->

            <p><a class="kiin-link-text" href="<?php echo home_url('/forgot_password'); ?>">パスワードをお忘れですか？</a>
            </p>
            <span class="spacer-s0"></span>
            <div class="register-section">
                <p>はじめての方は</p>

                <a class="kiin-btn kiin-btn--secondary" href="<?php echo home_url('/register'); ?>">新規登録</a>
            </div>
        </div>


    </div>
</main>
<?php get_footer(); ?>