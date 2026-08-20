<?php

get_header();

$error = '';
$success = '';

// トークンとタイプを取得
$token = $_GET['token'] ?? '';
$type = $_GET['type'] ?? 'student';

if (!$token) {
    $error = '無効なリセットリンクです。';
} else {
    $pdo = Database::connect();

    // 対象テーブルを選択
    if ($type === 'corporate') {
        $stmt = $pdo->prepare("SELECT * FROM corporate_list WHERE reset_token = ?");
    } else {
        $stmt = $pdo->prepare("SELECT * FROM student_list WHERE reset_token = ?");
    }

    $stmt->execute([$token]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $error = 'トークンが無効か、既に使用されています。';
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $password1 = $_POST['password'] ?? '';
        $password2 = $_POST['confirm_password'] ?? '';

        if (empty($password1) || empty($password2)) {
            $error = '両方のパスワードを入力してください。';
        } elseif ($password1 !== $password2) {
            $error = 'パスワードが一致しません。';
        } elseif (strlen($password1) < 6) {
            $error = 'パスワードは6文字以上で入力してください。';
        } else {
            $hashed = password_hash($password1, PASSWORD_DEFAULT);

            if ($type === 'corporate') {
                $stmt = $pdo->prepare("UPDATE corporate_list SET password = ?, reset_token = NULL WHERE corporate_code = ?");
                $stmt->execute([$hashed, $user['corporate_code']]);
            } else {
                $stmt = $pdo->prepare("UPDATE student_list SET password = ?, reset_token = NULL WHERE id = ?");
                $stmt->execute([$hashed, $user['id']]);
            }

            $success = 'パスワードが更新されました。';
            header('Refresh: 3; URL=' . home_url('/'));
        }
    }
}
?>

<div class="site-wrapper">
    <div> <!--  class="kiin-container"- -->
        <main class="reset-password-page">
            <h1>パスワード再設定</h1>

            <?php if ($error): ?>
                <div class="error-message"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php elseif ($success): ?>
                <div class="success-message">
                    <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?><br>
                    ログインしてください。3秒後にトップページへ移動します。
                </div>
            <?php else: ?>
                <form method="post">

                    <div class="form-group">
                        <label class="form-label">パスワード(英数文字6文字以上)<br><small></small></label>

                        <div class="kiin-password-wrapper">
                            <input type="password" name="password" class="form-control kiin-password-input"
                                autocomplete="new-password">
                            <button type="button" class="kiin-password-toggle">👁</button>
                        </div>

                    </div>

                    <div class="form-group">
                        <label class="form-label">パスワード（確認）</label>

                        <div class="kiin-password-wrapper">
                            <input type="password" name="confirm_password" class="form-control kiin-password-input"
                                autocomplete="new-password">
                            <button type="button" class="kiin-password-toggle">👁</button>
                        </div>

                    </div>

                    <div class="submit-area">
                        <button type="submit" class="kiin-btn kiin-btn--secondary">パスワードを再設定する</button>
                    </div>

                </form>
            <?php endif; ?>
        </main>
    </div>
</div>

<span class="spacer-md"> </span>
<?php get_footer(); ?>