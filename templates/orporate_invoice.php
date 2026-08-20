<?php
/**
 * Template: Mail Receipt (法人領収書)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// WordPressルートパスを themes/kiin/templates/corporate_receipt.php から逆算

if (!defined('ABSPATH')) {
    require_once dirname(__DIR__, 4) . '/wp-load.php';
}



global $wpdb;

// =======================
// POSTデータ受け取り
// =======================
$corp_code = sanitize_text_field($_POST['corp_code'] ?? '');
if ($corp_code === '') {
    die('法人・団体コードが指定されていません。');
}

// =======================
// データ取得（JOINで講座金額も取得）
// =======================
$sql = $wpdb->prepare("
  SELECT 
    cp.corporate_name,
    cp.corporate_code,
    cp.full_name,
    c.title AS course_title,
    c.course_fee,
    cp.payment_date
  FROM course_participation cp
  LEFT JOIN courses c
    ON cp.course_code = c.code
    AND cp.fiscal_year = c.year
  WHERE cp.corporate_code = %s
  ORDER BY cp.full_name ASC
", $corp_code);

$rows = $wpdb->get_results($sql);

if (empty($rows)) {
    die('該当する法人データが見つかりません。');
}

$corp_name = $rows[0]->corporate_name ?: '(名称不明)';
$payment_date = $rows[0]->payment_date ? date('Y年n月j日', strtotime($rows[0]->payment_date)) : date('Y年n月j日');
$total = array_sum(array_map(fn ($r) => (int)$r->course_fee, $rows)) + 1100; // 入塾料含む

$stamp_url = get_template_directory_uri() . '/assets/img/事務局印1.png';
?>

<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>領収書 - <?php echo esc_html($corp_name); ?></title>
<style>
  body {
    font-family: "Noto Sans JP", "Yu Gothic", sans-serif;
    background: #f8f9fa;
    margin: 0;
    padding: 0;
  }

  .invoice-wrapper {
    width: 210mm;
    margin: 20mm auto;
    padding: 20mm;
    background: white;
    color: #000;
    position: relative;
  }

  /* 差出人情報 */
  .sender {
    position: absolute;
    top: 20mm;
    right: 20mm;
    text-align: right;
    font-size: 10pt;
    line-height: 1.5;
  }

  .sender strong {
    font-size: 11pt;
  }

  /* 印鑑 */
  .stamp {
    position: absolute;
    top: 25px;
    right: 110px;
    width: 100px;
    height: 100px;
    opacity: 0.9;
    pointer-events: none;
  }

  h1 {
    text-align: center;
    margin-bottom: 20px;
    font-size: 20pt;
  }

  .corp-info {
    margin-bottom: 20px;
    line-height: 1.8;
  }

  table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
  }

  th, td {
    border: 1px solid #ccc;
    padding: 6px 10px;
  }

  th {
    background: #f0f0f0;
  }

  td.right {
    text-align: right;
  }

  .total {
    margin-top: 20px;
    text-align: right;
    font-size: 12pt;
  }

  .note {
    font-size: 10pt;
    color: #333;
    margin-top: 10px;
    line-height: 1.6;
  }

  .bank-info {
    margin-top: 25px;
    border-top: 2px solid #333;
    padding-top: 10px;
    font-size: 10pt;
  }

  .bank-info td {
    border: none;
    padding: 2px 8px;
  }

  @media print {
    .no-print { display: none !important; }
    body { background: white; }
  }

  .btn {
    display: inline-block;
    margin: 20px auto;
    padding: 10px 20px;
    background: #007bff;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 14px;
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

  <h1>領収書</h1>

  <div class="corp-info">
    <strong><?php echo esc_html($corp_name); ?>　御中</strong><br>
    （法人・団体コード：<?php echo esc_html($corp_code); ?>）
  </div>

  <p>下記の通り受講料を領収いたしました。</p>
  <p>受領日：<?php echo esc_html($payment_date); ?></p>

  <table>
    <tr><th>受講者</th><th>講座名</th><th>金額</th></tr>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?php echo esc_html($r->full_name."様"); ?></td>
        <td><?php echo esc_html($r->course_title); ?></td>
        <td class="right"><?php echo number_format((int)$r->course_fee); ?>円</td>
      </tr>
    <?php endforeach; ?>
    <tr>
      <td colspan="2" class="right">入塾料</td>
      <td class="right">1,100円</td>
    </tr>
  </table>

  <div class="total">
    <strong>合計金額：<?php echo number_format($total); ?>円</strong>
  </div>

  <div class="note">
    ※ 本領収書は上記金額を確かに受領したことを証明するものです。
  </div>

</div>

<div class="no-print" style="text-align:center;">
  <button onclick="window.print()" class="btn">PDFとして保存</button>
</div>

</body>
</html>
