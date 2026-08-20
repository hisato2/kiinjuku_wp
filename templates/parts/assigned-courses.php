<?php
if (!isset($_SESSION['user_id'])) {
    return;
}

global $wpdb;

$user_id = $_SESSION['user_id']; // 例: "2025E01"
$year = substr($user_id, 0, 4);
$code = substr($user_id, 4);

// 講座情報取得
$course = $wpdb->get_row(
    $wpdb->prepare(
        "SELECT * FROM courses WHERE code = %s AND year = %s",
        $code,
        $year
    ),
    ARRAY_A
);

// 申込者情報取得
$participants = $wpdb->get_results(
    $wpdb->prepare(
        "SELECT * 
         FROM course_participation 
         WHERE course_code = %s 
         AND fiscal_year = %s
         AND (cancellation_date IS NULL OR cancellation_date = '')",
        $code,
        $year
    ),
    ARRAY_A
);
$count = count($participants);

// ===== 参加形式ごとの人数集計 =====
$online_count  = 0;
$onsite_count  = 0;

foreach ($participants as $p) {
    $type = $p['attendance_type'] ?? '';

    if ($type === 'online' || $type === 'オンライン') {
        $online_count++;
    } else {
        $onsite_count++;
    }
}

// 色分け用カラー
$first = strtoupper(substr($code, 0, 1));
switch ($first) {
    case 'E': $set_color = '--course_e'; break;
    case 'B': $set_color = '--course_b'; break;
    case 'P': $set_color = '--course_p'; break;
    default:  $set_color = '--course_o'; break;
}
?>

<?php if ($course): ?>

<section class="lec_area" id="<?= esc_attr($course['code']) ?>">
    <div class="lec_text">

        <!-- 講座ヘッダー（既存完全転用） -->
        <div class="course-header" style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">

            <div class="course-code-box"
                 style="background-color: <?= 'var(' . esc_attr($set_color) . ')' ?>;
                        border-radius:8px;
                        padding:6px 14px;
                        color:#fff;
                        font-weight:bold;
                        display:inline-block;
                        white-space:nowrap;">
                <?= esc_html($course['code'] ?? '') ?>
            </div>

            <div class="course-title"
                 style="color: <?= 'var(' . esc_attr($set_color) . ')' ?>;
                        font-size:1.6rem;
                        font-weight:bold;
                        margin:0;">
                <?= esc_html($course['title'] ?? '') ?>
            </div>

        </div>

        <!-- メタ情報 -->
        <div style="margin-top:8px;">
            <?= esc_html($course['date'] ?? '') ?>　
            <?= esc_html($course['time_slot'] ?? '') ?>　
            <?= esc_html($course['lecture_time'] ?? '') ?>　
            <?= number_format((int)($course['course_fee'] ?? 0)) ?>円　
            参加形式：
            <span>
                <?= esc_html($course['course_format'] ?? '') ?>
            </span>
        </div>

        <!-- 講師名 -->
        <?php
        $speaker_line = trim(($course['speaker'] ?? '') . ($course['position'] ?? ''));
        if ($speaker_line !== ''):
        ?>
            <div class="course-speaker">
                <?= esc_html($speaker_line) ?>
            </div>
        <?php endif; ?>

        <!-- キーワード -->
        <?php if (!empty($course['keywords'])): ?>
            <div class="course-keywords">
                [キーワード] <?= esc_html($course['keywords']) ?>
            </div>
        <?php endif; ?>

        <hr class="lec_info"
            style="border-top:1px solid <?= 'var(' . esc_attr($set_color) . ')' ?>;">

        <!-- 講義内容 -->
        <p>
            <strong>【講義内容】</strong><br>
            <?= nl2br(esc_html($course['description'] ?? '')) ?>
        </p>

        <!-- 参加者人数 -->
        <div style="margin-top:20px; font-weight:bold;">
            申込者数：<?= esc_html($count) ?>名
            （オンライン：<?= esc_html($online_count) ?>名 ／
              対面：<?= esc_html($onsite_count) ?>名）
        </div>

    </div>
</section>

<?php endif; ?>