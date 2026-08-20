<?php
/**
 * Template: Personal Receipt（個人請求書）
 */
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

if (!defined('ABSPATH')) {
  require_once dirname(__DIR__, 4) . '/wp-load.php';
}



global $wpdb;

$user_id = intval($_SESSION['user_id'] ?? 0);
$selected_codes = $_POST['courses'] ?? [];

if (!$user_id || empty($selected_codes)) {
  die('不正なアクセスです。');
}

$placeholders = implode(',', array_fill(0, count($selected_codes), '%s'));
$sql = $wpdb->prepare(
  "SELECT cp.*, c.title, c.course_fee 
   FROM course_participation cp
   LEFT JOIN courses c ON cp.course_code = c.code AND cp.fiscal_year = c.year
   WHERE cp.user_id = %d AND cp.course_code IN ($placeholders)",
  array_merge([$user_id], $selected_codes)
);


// SQL結果取得
$rows = $wpdb->get_results($sql);
if (empty($rows) && !in_array('ENTRY_FEE', $selected_codes)) {
  die('講座情報が見つかりません。');
}

// 入塾料が含まれていた場合は追加
if (in_array('ENTRY_FEE', $selected_codes)) {
  $entry_fee_obj = (object)[
    'title' => '入塾料',
    'course_fee' => 1100,
    'full_name' => $rows[0]->full_name ?? '(受講者名不明)',
  ];
  $rows[] = $entry_fee_obj;
}


$is_partial = isset($_POST['is_partial_payment']) && $_POST['is_partial_payment'] === '1';
if ($is_partial) {
    kiin_notify_admin_partial_payment($user_id, $rows);
}




$user_name = $rows[0]->full_name ?? '(受講者名不明)';
$total = array_sum(array_map(fn($r) => (int)$r->course_fee, $rows));

$stamp_url = get_template_directory_uri() . '/assets/img/事務局印1.png';
?>

<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <title>請求書 - <?php echo esc_html($user_name); ?> 様</title>
  <style>
    body { font-family: "Noto Sans JP", sans-serif; background: #f8f9fa; margin: 0; padding: 0; }
    .invoice-wrapper {
      width: 210mm; margin: 20mm auto; padding: 20mm;
      background: white; color: #000; position: relative;
    }
    .sender {
      position: absolute; top: 20mm; right: 20mm;
      text-align: right; font-size: 10pt; line-height: 1.5;
    }
    .stamp {
      position: absolute; top: 25px; right: 110px;
      width: 100px; height: 100px; opacity: 0.9;
    }
    h1 { text-align: center; margin-bottom: 20px; font-size: 20pt; }
    .corp-info { margin-bottom: 20px; line-height: 1.8; }
    table {
      width: 100%; border-collapse: collapse; margin-top: 20px;
    }
    th, td {
      border: 1px solid #ccc; padding: 6px 10px;
    }
    th { background: #f0f0f0; }
    td.right { text-align: right; }
    .total { margin-top: 20px; text-align: right; font-size: 12pt; }
    .note { font-size: 9pt; color: #64748b; margin-top: 10px; }
    .bank-info {
      margin-top: 25px; border-top: 2px solid #333;
      padding-top: 10px; font-size: 10pt;
    }
    .bank-info table { border: none; width: auto; margin-top: 8px; }
    .bank-info td { border: none; padding: 2px 8px; }
    @media print {
      .no-print { display: none !important; }
      body { background: white; }
    }
    .btn {
      display: inline-block; margin: 20px auto; padding: 10px 20px;
      background: #007bff; color: white; border: none;
      border-radius: 6px; cursor: pointer; font-size: 14px;
    }
    .btn:hover { background: #0056b3; }
  </style>
</head>
<body>

<div class="invoice-wrapper">
  <img src="<?php echo esc_url($stamp_url); ?>" class="stamp" alt="事務局印">
  <div class="sender">
    <strong>お茶大女性リーダー育成塾<br>徽音塾　事務局</strong><br>
    〒112-8610 東京都文京区大塚2-1-1<br>
    E-MAIL：kiin-le@cc.ocha.ac.jp
  </div>
  <h1>請求書</h1>
  <div class="corp-info">
    <strong><?php echo esc_html($user_name); ?> 様</strong>
  </div>
  <p>下記の通り受講料を請求いたします。</p>

  <table>
    <tr><th>講座名</th><th>金額</th></tr>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?php echo esc_html($r->title); ?></td>
        <td class="right"><?php echo number_format((int)$r->course_fee); ?>円</td>
      </tr>
    <?php endforeach; ?>
  </table>

  <div class="total">
    <strong>合計金額：<?php echo number_format($total); ?>円</strong>
  </div>

  <div class="note">
    ※ 本請求書に基づき、下記口座へお振込みをお願いいたします。
  </div>

  <div class="bank-info">
    <table>
      <tr><td>銀行名・支店名</td><td>三菱UFJ銀行・本店</td></tr>
      <tr><td>口座種類</td><td>普通</td></tr>
      <tr><td>口座番号</td><td>0311702</td></tr>
      <tr><td>口座名</td><td>お茶の水女子大学</td></tr>
    </table>
  </div>
</div>

<div class="no-print" style="text-align:center;">
  <button onclick="window.print()" class="btn">PDFとして保存</button>
</div>

</body>
</html>
