<?php
// templates/public/kiin-handout.php （重複関数の定義はしない）
if (session_status() === PHP_SESSION_NONE) { session_start(); }
global $wpdb;

$cid = isset($_GET['cid']) ? (int) $_GET['cid'] : 0;
$n   = isset($_GET['n'])   ? (int) $_GET['n']   : 0;
$k   = isset($_GET['k'])   ? (string) $_GET['k'] : '';
if ($cid<=0 || $n<1 || $n>5 || $k==='') { status_header(400); exit('Bad Request'); }

if (empty($_SESSION['user_id'])) {
  $redirect = add_query_arg(null, null);
  wp_safe_redirect( home_url('/kiin-login-member') . '?redirect=' . rawurlencode($redirect) );
  exit;
}
if (!wp_verify_nonce($k, 'dl_handout_' . $cid . '_' . $n)) {
  status_header(403); exit('Forbidden (invalid token)');
}

$colF = "handout{$n}_file";
$sql  = $wpdb->prepare("SELECT id, code, year, {$colF} AS file FROM courses WHERE id=%d", $cid);
$c    = $wpdb->get_row($sql, ARRAY_A);
if (!$c || empty($c['file'])) { status_header(404); exit('Not Found'); }

// 受講者チェック（管理者はスキップ）
$is_admin = (($_SESSION['is_admin'] ?? 'No') === 'Yes');
if (!$is_admin) {
  $user_id = (int) ($_SESSION['user_id'] ?? 0);
  $enrolled = $wpdb->get_var(
    $wpdb->prepare(
      "SELECT 1 FROM course_participation WHERE user_id=%d AND course_code=%s LIMIT 1",
      $user_id, (string)$c['code']
    )
  );
  if (!$enrolled) { status_header(403); exit('Not enrolled'); }
}

// 物理パスへ
$path = kiin_content_url_to_path($c['file']); // <- functions.php 側の共通ヘルパー
if (!$path || !file_exists($path)) { status_header(404); exit('File missing'); }

// kiin-uploads 配下のみ許可
$allowed = wp_normalize_path(WP_CONTENT_DIR . '/kiin-uploads/');
if (strpos(wp_normalize_path($path), $allowed) !== 0) {
  status_header(403); exit('Forbidden');
}

// 配布
$basename = basename($path);
$mime = 'application/octet-stream';
$ft   = wp_check_filetype($basename);
if (!empty($ft['type'])) $mime = $ft['type'];

nocache_headers();
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
$dl = rawurlencode($basename);
header('Content-Disposition: attachment; filename="' . $basename . '"; filename*=UTF-8\'\'' . $dl);
readfile($path);
exit;
