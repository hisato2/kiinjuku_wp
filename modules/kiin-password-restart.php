<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}



if ($_SERVER['REQUEST_METHOD'] === 'POST') {





    $email = trim($_POST['email'] ?? '');

    if (empty($email)) {
        $_SESSION['forgot_error'] = 'メールアドレスを入力してください。';
        wp_redirect(home_url('/kiin-restart'));
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['forgot_error'] = '正しいメールアドレスを入力してください。';
        wp_redirect(home_url('/kiin-restart'));
        exit;
    }

    $pdo = Database::connect();

    // まず student_list を検索
    $stmt = $pdo->prepare("SELECT id, 'student' AS user_type FROM student_list WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);




    // なければ corporate_list を検索
    if (!$user) {
        $stmt = $pdo->prepare("SELECT corporate_code AS id, 'corporate' AS user_type FROM corporate_list WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    }





    if (!$user) {
        $_SESSION['forgot_error'] = 'このメールアドレスは登録されていません。事務局までお問合せください。';
        wp_redirect(home_url('/kiin-restart'));
        exit;
    }

    // トークン生成
    $token = bin2hex(random_bytes(16));

    // トークン保存（該当テーブルごとに処理）
    if ($user['user_type'] === 'student') {
        $stmt = $pdo->prepare("UPDATE student_list SET reset_token = ? WHERE id = ?");
    } else {
        $stmt = $pdo->prepare("UPDATE corporate_list SET reset_token = ? WHERE corporate_code = ?");
    }
    $stmt->execute([$token, $user['id']]);

    // リセットURL生成
    $reset_url = home_url('/kiin-start/?token=' . urlencode($token) . '&type=' . $user['user_type']);

    // メール内容（本番は wp_mail 使用）
    $subject = '【徽音塾】塾生の方で初めてご利用される方パスワード設定リンク';
    $message = "以下のリンクからパスワードを設定してください。\n\n" . $reset_url;
    $headers = ['Content-Type: text/plain; charset=UTF-8'];

   wp_mail($email, $subject, $message, $headers); // 本番用

     //デバッグ用画面表示（ローカル用）
     //echo '<div class="test-email-output">';
     //echo '<h2>※ ローカル環境のため、メールは送信されません</h2>';
     //echo '<p><strong>送信先:</strong> ' . htmlspecialchars($email) . '</p>';
     //echo '<p><strong>件名:</strong> ' . htmlspecialchars($subject) . '</p>';
     //echo '<p><strong>本文:</strong><br>' . nl2br(htmlspecialchars($message)) . '</p>';
     //echo '</div>';
     //exit;


        $_SESSION['forgot_error'] = 'メールアドレス宛に、パスワード設定リンクをお送りしました。';
        wp_redirect(home_url('/kiin-restart'));
        exit;

}



?>
