<?php
ob_start(); // ← ★これを追加（最重要）

session_start();
require_once __DIR__ . '/initialize.php';

 
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
  wp_redirect(home_url('/kiin-login-member'));
  exit;
}



$current_corporate_code = $_SESSION['user_id'];

// メール送信関数
function kiin_notify_corporate_participant_count($corporate, $fiscal_year, $first_half, $second_half) {

    if ($_SESSION['DEBUG_MODE'] === True){
        $to_admin = DEBUG_MAIL; 
    }else{
        $to_admin = KIIN_ADMIN_EMAIL; 
    }


  $subject_admin = "【徽音塾】法人参加予定者数の連絡";

  $body_admin = "法人・団体担当者より参加予定者数の連絡がありました。\n\n";
  $body_admin .= "【開催年度】{$fiscal_year} 年度\n";
  $body_admin .= "【法人・団体名】{$corporate['corporate_name']}\n";
  $body_admin .= "【担当者】{$corporate['last_name']} {$corporate['first_name']}\n";
  $body_admin .= "【メールアドレス】{$corporate['email']}\n\n";
  $body_admin .= "【参加予定人数】\n";
  $body_admin .= "上半期：{$first_half} 名\n";
  $body_admin .= "下半期：{$second_half} 名\n";

  wp_mail($to_admin, $subject_admin, $body_admin);

  // 担当者への確認メール
  $to_user = $corporate['email'];
  $subject_user = "【徽音塾】参加予定者数のご連絡を承りました";
  $body_user = "{$corporate['last_name']} {$corporate['first_name']} 様\n\n";
  $body_user .= "以下の内容で参加予定者数のご連絡を承りました。\n\n";
  $body_user .= "【開催年度】{$fiscal_year} 年度\n";
  $body_user .= "【法人・団体名】{$corporate['corporate_name']}\n";
  $body_user .= "【参加予定人数】\n";
  $body_user .= "上半期：{$first_half} 名\n";
  $body_user .= "下半期：{$second_half} 名\n";
  $body_user .= "\n────────────────────\n";
  $body_user .= "※このメールは自動送信です\n";

  wp_mail($to_user, $subject_user, $body_user);
}
get_header(); 
// -----------------------------
// 出力処理
// -----------------------------
global $wpdb;
$table = 'corporate_list';
$corporate = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE corporate_code = %s", $current_corporate_code), ARRAY_A);

// ★送信完了フラグ
$is_submitted = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $fiscal_year = trim($_POST['fiscal_year'] ?? '');
  $first_half = intval($_POST['first_half'] ?? 0);
  $second_half = intval($_POST['second_half'] ?? 0);

  kiin_notify_corporate_participant_count($corporate, $fiscal_year, $first_half, $second_half);

  $is_submitted = true;
}
?>


<?php if (!$corporate): ?>
  <div class="notice notice-error">
    <p>法人情報が見つかりません。ページを再読み込みするか、サポートまでご連絡ください。</p>
  </div>
  <?php get_footer(); ?>
  <?php exit; ?>
<?php endif; ?>

<div class="site-wrapper">
  <div>

    <?php
    $nav = get_template_directory() . '/templates/parts/mypage-nav.php';
    if (file_exists($nav)) { include $nav; }
    ?>

    <main>
      <h2>参加予定者数の連絡</h2>
      <p><strong>法人・団体名：</strong><?= esc_html($corporate['corporate_name']) ?></p>

      <?php if ($is_submitted): ?>

        <div class="notice-message">
          事務局に以下の内容で通知しました。<br><br>
          【開催年度】<?= esc_html($fiscal_year) ?>年度<br>
          【上半期】<?= esc_html($first_half) ?>名<br>
          【下半期】<?= esc_html($second_half) ?>名
        </div>

        <div class="form-group text-center" style="margin-top:20px;">
          <a href="<?= esc_url(home_url('/kiin-mypage')) ?>" class="kiin-btn kiin-btn--primary">
            OK（マイページへ戻る）
          </a>
        </div>

      <?php else: ?>

        <form method="post" class="form-wrapper">

          <?php
          $default_year = isset($_SESSION['edit_year']) ? intval($_SESSION['edit_year']) : date('Y');
          $next_year = $default_year + 1;
          ?>

          <label class="form-label">開催年度</label>
          <select name="fiscal_year" class="form-control" required>
            <option value="<?= $default_year ?>" selected>
              <?= $default_year ?>年度
            </option>
            <option value="<?= $next_year ?>">
              <?= $next_year ?>年度
            </option>
          </select>

          <div class="form-group">
            <label class="form-label">上半期 参加予定人数</label>
            <input type="number" name="first_half" class="form-control" min="0" required>
          </div>

          <div class="form-group">
            <label class="form-label">下半期 参加予定人数</label>
            <input type="number" name="second_half" class="form-control" min="0" required>
          </div>

          <div class="form-group text-center">
            <button type="submit" class="kiin-btn kiin-btn--primary"  <?= !empty($_SESSION['impersonate_mode']) ? 'disabled' : ''; ?>>事務局へ連絡</button>
          </div>
        </form>

      <?php endif; ?>

    </main>
  </div>
</div>
<?php get_footer(); ?>