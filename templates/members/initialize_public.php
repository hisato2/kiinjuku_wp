<?php
// WordPress読み込み
require_once(dirname(__FILE__, 6) . '/wp-load.php');

// セッション開始
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}