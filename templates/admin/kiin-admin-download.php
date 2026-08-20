<?php
// テンプレート：管理者向け ダウンロードエンドポイント（CSV / PDF）
// URL 例：/kiin-admin-download?act=csv_participation&fy=2025&_dl=NONCE

if (session_status() === PHP_SESSION_NONE) { session_start(); }
global $wpdb;

// 1) 権限チェック：管理者のみ
if (($_SESSION['is_admin'] ?? 'No') !== 'Yes') {
  status_header(403);
  exit('Forbidden');
}

// 2) Nonce（GETパラメータ）
$nonce = $_GET['_dl'] ?? '';
if (!$nonce || !wp_verify_nonce($nonce, 'kiin_download')) {
  status_header(400);
  exit('Bad Request (nonce)');
}

// 3) アクション振り分け
$act = isset($_GET['act']) ? sanitize_key($_GET['act']) : '';

// 共通：キャッシュさせない
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

switch ($act) {
  // --------------------------------------------
  // CSV: 受講申込一覧をCSV出力（任意でFY/コース/法人・団体で絞り込み）
  // --------------------------------------------
  case 'csv_participation': {
    $fy          = isset($_GET['fy'])      ? preg_replace('/\D/', '', (string)$_GET['fy']) : ''; // 2025 など
    $courseCode  = isset($_GET['course'])  ? sanitize_text_field($_GET['course']) : '';
    $corpCode    = isset($_GET['corp'])    ? sanitize_text_field($_GET['corp'])   : '';

    $where = [];
    $args  = [];

    if ($fy !== '')          { $where[] = 'fiscal_year = %s';     $args[] = $fy; }
    if ($courseCode !== '')  { $where[] = 'course_code = %s';     $args[] = $courseCode; }
    if ($corpCode !== '')    { $where[] = 'corporate_code = %s';  $args[] = $corpCode; }

    $whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';
    $sql = "
      SELECT id, user_id, participation_type, corporate_code, full_name, email, is_alumni,
             course_code, course_title,
             payment_date, invoice_sent_date, receipt_sent_date, cancellation_date,
             attended, report_status, fiscal_year, created_at, updated_at
        FROM course_participation
      {$whereSql}
      ORDER BY course_code ASC, full_name ASC
    ";
    $sql = $args ? $wpdb->prepare($sql, $args) : $sql;
    $rows = $wpdb->get_results($sql, ARRAY_A);

    $filename = sprintf(
      'participations_%s_%s.csv',
      ($fy !== '' ? $fy : 'all'),
      gmdate('Ymd_His')
    );

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    // Excel対策のBOM
    echo "\xEF\xBB\xBF";

    $fp = fopen('php://output', 'w');
    // ヘッダ行（お好みで英名に変えてOK）
    fputcsv($fp, [
      'ID','UserID','区分','法人・団体コード','氏名','メール','卒業生',
      '受講コード','講座名','入金日','請求書発送日','領収書発送日','キャンセル日',
      '受講','レポート評価','年度','作成日時','更新日時'
    ]);
    foreach ($rows as $r) {
      fputcsv($fp, [
        $r['id'],
        $r['user_id'],
        $r['participation_type'],
        $r['corporate_code'],
        $r['full_name'],
        $r['email'],
        $r['is_alumni'],
        $r['course_code'],
        $r['course_title'],
        $r['payment_date']      ?: '',
        $r['invoice_sent_date'] ?: '',
        $r['receipt_sent_date'] ?: '',
        $r['cancellation_date'] ?: '',
        $r['attended'],
        $r['report_status'],
        $r['fiscal_year'],
        $r['created_at'],
        $r['updated_at'],
      ]);
    }
    fclose($fp);
    exit;
  }

  // --------------------------------------------
  // PDF: 請求書（例）cp_id 指定
  // dompdfがあればPDF、無ければ印刷用HTMLにフォールバック
  // URL: /kiin-admin-download?act=invoice_pdf&cp_id=123&_dl=...
  // --------------------------------------------
  case 'invoice_pdf': {
    $cp_id = isset($_GET['cp_id']) ? max(0, (int)$_GET['cp_id']) : 0;
    if ($cp_id <= 0) { status_header(400); exit('Bad Request (cp_id)'); }

    // 参加情報
    $cp = $wpdb->get_row(
      $wpdb->prepare("SELECT * FROM course_participation WHERE id = %d", $cp_id),
      ARRAY_A
    );
    if (!$cp) { status_header(404); exit('Not Found'); }

    // 講座情報（受講料など必要なら）
    $course = $wpdb->get_row(
      $wpdb->prepare("SELECT * FROM courses WHERE code = %s", $cp['course_code']),
      ARRAY_A
    );
    $amount = isset($course['course_fee']) ? (int)$course['course_fee'] : 0;

    $title   = '請求書';
    $nowYmd  = date_i18n('Y-m-d');
    $html = '
      <html><head><meta charset="UTF-8">
      <style>
        body { font-family: DejaVu Sans, "Noto Sans JP", sans-serif; font-size: 12px; }
        h1 { font-size: 18px; margin: 0 0 12px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #333; padding: 6px; }
        .right { text-align: right; }
        .mt { margin-top: 10px; }
      </style></head><body>
        <h1>' . esc_html($title) . '</h1>
        <div>発行日：' . esc_html($nowYmd) . '</div>
        <div class="mt">宛名：' . esc_html($cp['full_name']) . ' 様</div>
        ' . (!empty($cp['corporate_code']) ? '<div>法人・団体コード：' . esc_html($cp['corporate_code']) . '</div>' : '') . '
        <div class="mt">講座名：' . esc_html($cp['course_title']) . '（' . esc_html($cp['course_code']) . '）</div>
        <table class="mt">
          <tr><th>項目</th><th class="right">金額 (円)</th></tr>
          <tr><td>受講料</td><td class="right">' . number_format($amount) . '</td></tr>
          <tr><td class="right">合計</td><td class="right">' . number_format($amount) . '</td></tr>
        </table>
        <div class="mt">備考：振込手数料はご負担ください。</div>
      </body></html>
    ';

    $filename = 'invoice_' . $cp_id . '.pdf';

    if (class_exists('\\Dompdf\\Dompdf')) {
      // dompdf 経由で PDF 生成
      $dompdf = new \Dompdf\Dompdf(['isRemoteEnabled' => true]);
      $dompdf->loadHtml($html, 'UTF-8');
      $dompdf->setPaper('A4', 'portrait');
      $dompdf->render();
      header('Content-Type: application/pdf');
      header('Content-Disposition: attachment; filename="' . $filename . '"');
      echo $dompdf->output();
      exit;
    } else {
      // フォールバック：印刷用HTML
      header('Content-Type: text/html; charset=UTF-8');
      echo $html . '<script>window.print();</script>';
      exit;
    }
  }

  // --------------------------------------------
  // PDF: 領収書（仕様は請求書と同様に調整）
  // URL: /kiin-admin-download?act=receipt_pdf&cp_id=123&_dl=...
  // --------------------------------------------
  case 'receipt_pdf': {
    $cp_id = isset($_GET['cp_id']) ? max(0, (int)$_GET['cp_id']) : 0;
    if ($cp_id <= 0) { status_header(400); exit('Bad Request (cp_id)'); }

    $cp = $wpdb->get_row(
      $wpdb->prepare("SELECT * FROM course_participation WHERE id = %d", $cp_id),
      ARRAY_A
    );
    if (!$cp) { status_header(404); exit('Not Found'); }

    $course = $wpdb->get_row(
      $wpdb->prepare("SELECT * FROM courses WHERE code = %s", $cp['course_code']),
      ARRAY_A
    );
    $amount    = isset($course['course_fee']) ? (int)$course['course_fee'] : 0;
    $paidDate  = !empty($cp['payment_date']) ? $cp['payment_date'] : date_i18n('Y-m-d');

    $title  = '領収書';
    $html = '
      <html><head><meta charset="UTF-8">
      <style>
        body { font-family: DejaVu Sans, "Noto Sans JP", sans-serif; font-size: 12px; }
        h1 { font-size: 18px; margin: 0 0 12px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #333; padding: 6px; }
        .right { text-align: right; }
        .mt { margin-top: 10px; }
      </style></head><body>
        <h1>' . esc_html($title) . '</h1>
        <div>発行日：' . esc_html(date_i18n('Y-m-d')) . '</div>
        <div class="mt">宛名：' . esc_html($cp['full_name']) . ' 様</div>
        ' . (!empty($cp['corporate_code']) ? '<div>法人・団体コード：' . esc_html($cp['corporate_code']) . '</div>' : '') . '
        <div class="mt">但し　' . esc_html($cp['course_title']) . '（' . esc_html($cp['course_code']) . '）　受講料として</div>
        <table class="mt">
          <tr><th>受領金額</th><th>受領日</th></tr>
          <tr><td class="right">' . number_format($amount) . ' 円</td><td>' . esc_html($paidDate) . '</td></tr>
        </table>
        <div class="mt">上記正に領収いたしました。</div>
      </body></html>
    ';

    $filename = 'receipt_' . $cp_id . '.pdf';

    if (class_exists('\\Dompdf\\Dompdf')) {
      $dompdf = new \Dompdf\Dompdf(['isRemoteEnabled' => true]);
      $dompdf->loadHtml($html, 'UTF-8');
      $dompdf->setPaper('A4', 'portrait');
      $dompdf->render();
      header('Content-Type: application/pdf');
      header('Content-Disposition: attachment; filename="' . $filename . '"');
      echo $dompdf->output();
      exit;
    } else {
      header('Content-Type: text/html; charset=UTF-8');
      echo $html . '<script>window.print();</script>';
      exit;
    }
  }

  default:
    status_header(400);
    exit('Bad Request (unknown act)');
}
