<?php
// register_email.php
?>

<div class="form-wrapper">
  <h2>サインアップ - メールアドレスを入力</h2>

  <form action="" method="POST">
    <label for="email">メールアドレス:</label>
    <input type="email" name="email" id="email" required>

    <button type="submit" class="btn">次へ</button>
  </form>

  <p style="margin-top: 10px;">
    登録済みの方は <a href="<?php echo home_url('/member'); ?>" class="btn btn-secondary">ログイン</a>
  </p>
</div>
