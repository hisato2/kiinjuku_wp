<?php
// WordPress機能を読み込む（wp-load.php）
require_once dirname(__FILE__, 6) . '/wp-load.php';

// セッション開始（未開始時のみ）
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ログインチェック
if (empty($_SESSION['user_id']) || empty($_SESSION['user_email'])) {
    // 未ログイン → ログインページにリダイレクト
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    wp_redirect(home_url('/kiin-login-member'));
    exit;
}