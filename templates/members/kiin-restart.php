<?php
// 公開ページ用の初期化
require_once __DIR__ . '/initialize_public.php';

// セッション安全開始
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

get_header();
?>

<style>
  /* ページ全体のスタイル調整 */
  .password-setup-container {
    max-width: 800px;
    margin: 40px auto;
    padding: 0 20px;
    font-family: "Helvetica Neue", Arial, "Hiragino Kaku Gothic ProN", "Hiragino Sans", Meiryo, sans-serif;
    color: #333;
    line-height: 1.6;
  }

  .setup-header {
    text-align: center;
    margin-top: 140px;
    margin-bottom: 40px;
  }

  .setup-header h1 {
    font-size: 1.6rem;
    color: #2c3e50;
    margin-bottom: 15px;
  }

  .intro-text {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 30px;
  }

  /* ステップガイドのレイアウト */
  .step-guide {
    display: flex;
    justify-content: space-between;
    margin-bottom: 40px;
    gap: 10px;
  }

  .step-item {
    flex: 1;
    background: #fff;
    border: 1px solid #e0e0e0;
    border-top: 4px solid #b59a6d;
    padding: 15px;
    border-radius: 4px;
    text-align: center;
    position: relative;
  }

  .step-number {
    display: block;
    font-weight: bold;
    color: #b59a6d;
    font-size: 0.9rem;
    margin-bottom: 5px;
  }

  .step-title {
    font-weight: bold;
    font-size: 1rem;
  }

  /* フォーム周り */
  .form-wrapper {
    background: #fff;
    border: 1px solid #ddd;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
  }

  .form-group label {
    display: block;
    font-weight: bold;
    margin-bottom: 8px;
  }

  .form-group input {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 6px;
    box-sizing: border-box;
    font-size: 1rem;
  }

  .submit-area {
    margin-top: 25px;
    text-align: center;
  }

  .kiin-btn {
    display: inline-block;
    padding: 15px 40px;
    font-size: 1.1rem;
    font-weight: bold;
    cursor: pointer;
    transition: 0.3s;
    border-radius: 50px;
    text-decoration: none;
  }

  .kiin-btn--secondary {
    background-color: #b59a6d;
    color: white;
    border: none;
  }

  .kiin-btn--secondary:hover {
    opacity: 0.8;
  }

  .alert {
    padding: 15px;
    margin-bottom: 20px;
    border-radius: 6px;
  }
  .error-message { background: #fdeaea; color: #d9534f; border: 1px solid #f5c6cb; }
  .success-message { background: #eafaf1; color: #2ecc71; border: 1px solid #d4edda; }

  @media (max-width: 600px) {
    .step-guide { flex-direction: column; }
    .step-item { margin-bottom: 10px; }
  }


  @media (max-width: 600px) {
   .password-setup-container {
 
       padding: 30px;
    }


      .setup-header {
    text-align: center;
    margin-top: 40px;
    margin-bottom: 40px;
  }

  .setup-header h1 {
    font-size: 1.2rem;
    color: #2c3e50;
    margin-bottom: 15px;
  }

    body.page main, body.home main, body.single-post main {
        padding-left: 2rem;
        padding-right: 2rem;
    }

  }





</style>

<div class="site-wrapper">
  <main class="password-setup-container">
    
    <header class="setup-header">
      <h1>ご利用開始のためのパスワード設定</h1>
      <p>新しいウェブサイトへようこそ。まずはログイン用パスワードの設定をお願いいたします。</p>
    </header>

    <section class="intro-text">
      <p>徽音塾事務局にて、皆さまのメールアドレスを事前に登録しております。<br>
      お手続きは以下の<strong>3ステップ</strong>で完了いたします。</p>
    </section>

    <div class="step-guide">
      <div class="step-item">
        <span class="step-number">STEP 01</span>
        <div class="step-title">アドレス入力</div>
        <small>登録済みのメールアドレスを送信</small>
      </div>
      <div class="step-item">
        <span class="step-number">STEP 02</span>
        <div class="step-title">メールを確認</div>
        <small>届いたリンクをクリック</small>
      </div>
      <div class="step-item">
        <span class="step-number">STEP 03</span>
        <div class="step-title">パスワード登録</div>
        <small>設定完了・ログインへ</small>
      </div>
    </div>

    <div class="form-wrapper">
      <?php if (!empty($_SESSION['forgot_error'])): ?>
        <div class="alert error-message"><?php echo esc_html($_SESSION['forgot_error']); ?></div>
        <?php unset($_SESSION['forgot_error']); ?>
      <?php endif; ?>

      <?php if (!empty($_SESSION['forgot_success'])): ?>
        <div class="alert success-message"><?php echo esc_html($_SESSION['forgot_success']); ?></div>
        <?php unset($_SESSION['forgot_success']); ?>
      <?php endif; ?>

      <form method="post" action="<?php echo esc_url(home_url('/kiin-restart-password')); ?>">
        
        <!-- セキュリティ対策 -->
        <?php wp_nonce_field('kiin_restart_password_action', 'kiin_restart_password_nonce'); ?>

        <div class="form-group">
          <label for="email">ご登録済みのメールアドレス</label>
          <input type="email" name="email" id="email" placeholder="example@kiinjuku.jp" required autocomplete="email">
        </div>

        <div class="submit-area">
          <button type="submit" class="kiin-btn kiin-btn--secondary">パスワード設定リンクを送信する</button>
        </div>
      </form>
    </div>

    <p style="margin-top: 30px; text-align: center; font-size: 0.9rem; color: #666;">
      今後とも徽音塾ウェブサイトをご活用いただけますよう、よろしくお願い申し上げます。
    </p>

  </main>
</div>

<?php get_footer(); ?>