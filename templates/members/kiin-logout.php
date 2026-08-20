<?php
// セッション開始
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// セッション変数を全てクリア


// 管理者代理ログイン解除
if (
    !empty($_SESSION['impersonate_mode']) &&
    !empty($_SESSION['admin_backup'])
) {

    $_SESSION = $_SESSION['admin_backup'];

    unset($_SESSION['admin_backup']);
    unset($_SESSION['impersonate_mode']);

    echo '<script>window.close();</script>';
    exit;
}



$_SESSION = [];

// セッションを完全に破棄（cookieも含む）
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// セッション破棄
session_destroy();

// 初期画面（トップページなど）にリダイレクト
header("Location: " . home_url('/'));
exit;



