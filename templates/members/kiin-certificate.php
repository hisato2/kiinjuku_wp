<?php
/**
 * 修了証表示テンプレート
 * ファイル名：kiin-certificate.php
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


global $wpdb;

if (!isset($_SESSION['edit_year'])) {
    $_SESSION['edit_year'] = (int)date('Y');
}

$edit_year = intval($_SESSION['edit_year']);


if (!defined('ABSPATH')) {
    require_once dirname(__DIR__, 4) . '/wp-load.php';
}

global $wpdb;




$course_id = sanitize_text_field($_POST['course_id'] ?? '');
$user_id   = intval($_POST['user_id'] ?? 0);


if (empty($course_id) || empty($user_id)) {
    die('必要なパラメータが不足しています。');
}

/**
 * 講座情報取得
 */

$sql = $wpdb->prepare(
    "
    SELECT *
    FROM courses
    WHERE year = %s
    AND code = %s
    ",
    $edit_year,
    $course_id
);




$course = $wpdb->get_row($sql, ARRAY_A);


if (!$course) {
    die('講座情報が見つかりません。');
}

/**
 * 受講者情報取得
 */
$user = $wpdb->get_row(
    $wpdb->prepare(
        "
        SELECT *
        FROM student_list
        WHERE id = %d
        ",
        $user_id
    ),
    ARRAY_A
);

if (!$user) {
    die('受講者情報が見つかりません。');
}

/**
 * 修了情報取得
 */


$sql = $wpdb->prepare(
    "
    SELECT *
    FROM course_participation
    WHERE user_id = %d
    AND fiscal_year = %s
    AND course_code = %s
    ",
    $user_id,
    $edit_year,
    $course_id
);




$participation = $wpdb->get_row($sql, ARRAY_A);




if (!$participation) {
    die('受講情報が見つかりません。');
}

/**
 * 表示用データ
 */
$user_name = trim(($user['last_name'] ?? '') . ' ' . ($user['first_name'] ?? ''));

$course_title = $course['title'] ?? '';
$speaker_name = $course['speaker'] ?? '';
$comment      = $participation['comment'] ?? '';
$status       = $participation['report_status'] ?? '';

$certificate_sent_date = $participation['certificate_sent_date'] ?? '';

$today = '';

if (!empty($certificate_sent_date)) {

    $timestamp = strtotime($certificate_sent_date);

    if ($timestamp) {
        $today = date_i18n('Y年n月j日', $timestamp);
    }

}

if (empty($today)) {
    $today = '----年--月--日';
}
/**
 * 講座区分
 */
$course_prefix = strtoupper(substr($course_id, 0, 1));

$category_name = '';

switch ($course_prefix) {
    case 'E':
        $category_name = '女性のエンパワーメントとリーダーシップ講座';
        break;

    case 'P':
        $category_name = 'プロフェッショナルレクチャー';
        break;

    case 'B':
        $category_name = 'ビジネス講座';
        break;

    default:
        $category_name = '講座';
        break;
}

/**
 * 判定表示
 */
$judge_text = '合格（修了認定）';

if ($status !== '承認') {
    $judge_text = '未認定';
}

?>

<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>修了証 - <?php echo esc_html($user_name); ?></title>

<style>

body{
    margin:0;
    padding:0;
    background:#f3f4f6;
      font-family: "Yu Mincho", "Hiragino Mincho ProN", serif;
    color:#111827;
}

.certificate-wrapper{
    width:210mm;
    min-height:297mm;
    margin:20mm auto;
    background:#fff;
    padding:22mm;
    box-sizing:border-box;
    position:relative;
}

.header-date{
    text-align:right;
    font-size:11pt;
    margin-bottom:30px;
}

.receiver{
    font-size:14pt;
    margin-bottom:30px;
}

.sender{
    text-align:right;
    line-height:1.8;
    font-size:11pt;
    margin-bottom:40px;
}

.title{
    text-align:center;
    font-size:16pt;
    letter-spacing:0.2em;
    margin-bottom:30px;
    font-weight:nomal;
}

.lead{
     line-height:1.5;
    margin-bottom:30px;
    font-size:12pt;
}

.section-title{
    text-align:center;
    font-weight:nomal;
    margin:20px 0 20px;
    font-size:10pt;
}

.result-table{
    width:100%;
    border-collapse:collapse;
    margin-top:20px;
}




.result-table th,
.result-table td{
    border:1px solid #444;
    padding:6px 6px;
    vertical-align:top;
    font-size:11pt;
}

.result-table th{
  /*  width:180px;*/
    background:#f8fafc;
    text-align:left;
}

.footer-note{
    margin-top:20px;
    font-size:9pt;
    line-height:1.2;
}

.contact{
    margin-top:40px;
    font-size:10pt;
    border-top:1px solid #ccc;
    padding-top:20px;
    text-align: right;
}


.print-btn{
    text-align:center;
    margin:30px 0;
}

.print-btn button{
    background:#2563eb;
    color:#fff;
    border:none;
    border-radius:8px;
    padding:12px 24px;
    cursor:pointer;
    font-size:14px;
}

.print-btn button:hover{
    background:#1d4ed8;
}

@media print{

    body{
        background:#fff;
    }

    .print-btn{
        display:none;
    }

    .certificate-wrapper{
        margin:0;
        width:100%;
        min-height:auto;
        box-shadow:none;
    }
}


.nobr {
  white-space: nowrap;
}



</style>
</head>

<body>

<div class="certificate-wrapper">

    <div class="header-date">
        <?php echo esc_html($today); ?>
    </div>

    <div class="receiver">
        <?php echo esc_html($user_name); ?> 様
    </div>

    <div class="sender">
        国立大学法人お茶の水女子大学<br>
        お茶大女性リーダー育成塾：徽音塾事務局
    </div>

    <div class="title">
        科目修了判定結果について
    </div>

    <div class="lead">
        　このたびは、<?php echo esc_html($edit_year); ?>年度お茶大女性リーダー育成塾：徽音塾を受講頂きましてまことにありがとうございました。<br>
        　ご提出いただきましたレポートを担当講師が確認し、科目修了の判定を行いました。結果は下記の通りです。<br>
        　今後とも徽音塾をなにとぞよろしくお願い申し上げます。
    </div>

    <div class="section-title">
        記
    </div>

    <table class="result-table">
        <tr>
            <th>講座区分</th>
            <td><?php echo esc_html($category_name); ?></td>
        </tr>

        <tr>
            <th>受講科目</th>
            <td>
                【<?php echo esc_html($course_id); ?>】
                <?php echo esc_html($course_title); ?>
            </td>
        </tr>

        <tr>
            <th>担当講師</th>
            <td><?php echo esc_html($speaker_name); ?></td>
        </tr>

        <tr>
            <th>科目修了判定</th>
            <td><?php echo esc_html($judge_text); ?></td>
        </tr>

        <tr>
            <th><span class="nobr">レポートコメント</span></th>
            <td>
                <?php echo nl2br(esc_html($comment)); ?>
            </td>
        </tr>
    </table>

    <div class="footer-note">

        ＜備考＞<br>

        ＊判定結果やレポートコメントの内容に対するお問い合わせは受け付けておりません。<br>

        ＊各講座において以下の要件を満たすと修了認定を受けた科目名を記載した講座修了証が発行されます。<br>

        　・女性のエンパワーメントとリーダーシップ講座<br>
        　　【講座修了要件】2科目以上の修了認定を得ること。<br>

        　・プロフェッショナルレクチャー<br>
        　　【講座修了要件】2科目以上の修了認定を得ること。<br>

        　・ビジネス講座<br>
        　　【講座修了要件】2科目以上の修了認定を得ること。<br>

        ＊上記3講座の修了証が発行されますと、
        徽音塾が提供する講座をおおむね修了したことを示す全体修了証が発行されます。

    </div>

    <div class="contact">
        【本件にかかわる問い合わせ】お茶大女性リーダー育成塾：徽音塾事務局<br>
        E-MAIL：kiin-le@cc.ocha.ac.jp
    </div>

</div>

<div class="print-btn">
    <button onclick="window.print()">
        PDFとして保存
    </button>
</div>

</body>
</html>