<?php

/**
 * Template Name: 講師用：受講者リスト
 */

session_start();
if (!isset($_SESSION['user_id'])) {
    wp_safe_redirect(home_url('/kiin-login-member'));
    exit;
}

function fix_assignment_url($path)
{
    return esc_url(home_url('/') . ltrim($path, '/'));
}

global $wpdb;

$user_id = $_SESSION['user_id'];
$year = substr($user_id, 0, 4);
$code = substr($user_id, 4);

$course = $wpdb->get_row(
    $wpdb->prepare(
        "SELECT * FROM courses WHERE code = %s AND year = %s",
        $code,
        $year
    ),
    ARRAY_A
);

/* =========================
   コメント・ステータス更新
========================= */

$update_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['participant_id'])) {

    $participant_id = intval($_POST['participant_id']);
    $newinfo_date = date_i18n('Y年n月j日');

    $data = [
        'newinfo' => $newinfo_date
    ];

    if (!empty($_POST['action'])) {

        $action = sanitize_text_field($_POST['action']);

        if ($action === 'approve') $data['report_status'] = '承認';
        if ($action === 're_submit') $data['report_status'] = '要再提出';
        if ($action === 'in_review') $data['report_status'] = '審査中';
    }

    if (isset($_POST['comment_text'])) {
        $data['comment'] = sanitize_textarea_field($_POST['comment_text']);
    }

    $updated = $wpdb->update(
        'course_participation',
        $data,
        ['id' => $participant_id]
    );

    if ($updated !== false) {
        $update_message = 'データを更新しました。';
    } else {
        $update_message = '更新に失敗しました。';
    }
}

/* =========================
   受講者取得
========================= */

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

/* 人数集計 */

$online_count = 0;
$onsite_count = 0;

foreach ($participants as $p) {

    $type = $p['attendance_type'] ?? '';

    if ($type === 'online' || $type === 'オンライン') {
        $online_count++;
    } else {
        $onsite_count++;
    }
}

/* カラー */

$first = strtoupper(substr($code, 0, 1));

switch ($first) {

    case 'E':
        $set_color = '--course_e';
        break;
    case 'B':
        $set_color = '--course_b';
        break;
    case 'P':
        $set_color = '--course_p';
        break;
    default:
        $set_color = '--course_o';
}

$format = $course['course_format'] ?? '';

$type_color = '#333';

if ($format === 'オンライン' || $format === 'online') $type_color = '#2b6cb0';
elseif ($format === '対面' || $format === 'offline' || $format === 'onsite') $type_color = '#c05621';
elseif ($format === 'ハイブリッド') $type_color = '#2f855a';

get_header();
?>

<style>
    .comment-edit-icon {
        cursor: pointer;
        margin-left: 8px;
        font-size: 0.95em;
    }

    .comment-area {
        display: none;
        margin-top: 8px;
    }

    .comment-area textarea {
        width: 100%;
        max-width: 720px;
        padding: 8px;
    }


    .participant-header {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }


    form.course-card {
        padding: 10px;
    }
</style>

<span class="spacer-md"></span>

<div class="site-wrapper">

    <div>

        <?php include get_template_directory() . '/templates/parts/mypage-nav.php'; ?>

        <span class="spacer-sm"></span>

        <main>

            <?php if ($course): ?>

                <section id="participants" class="participant-list">

                    <h3>受講者リスト</h3>

                    <div style="margin:10px 0">
                        合計：<?= esc_html($count) ?>名　
                        オンライン：<?= esc_html($online_count) ?>　
                        対面：<?= esc_html($onsite_count) ?>
                    </div>

                    <?php foreach ($participants as $p): ?>

                        <?php
                        $comment_text = $p['comment'] ?? '';
                        $report_status = $p['report_status'] ?? '未提出';
                        ?>

                        <div class="participant-item">

                            <form method="post" class="course-card">

                                <input type="hidden" name="participant_id" value="<?= esc_attr($p['id']) ?>">

                                <div class="participant-header">

                                    <strong><?= esc_html($p['full_name']) ?></strong>

                                    <?php if (!empty($p['student_assignment'])): ?>

                                        <a href="<?= fix_assignment_url($p['student_assignment']) ?>" target="_blank">
                                            📎 提出された課題を閲覧
                                        </a>

                                        <span class="status-label">
                                            ステータス：<?= esc_html($report_status) ?>
                                        </span>







                                        <button
                                            type="submit"
                                            class="kiin-btn kiin-btn--danger2 kiin-btn--sm"
                                            name="action"
                                            value="re_submit"
                                            onclick="return confirm('この課題を「要再提出」にします。よろしいですか？');"
                                            <?= !empty($_SESSION['impersonate_mode']) ? 'disabled' : ''; ?>>
                                            要再提出
                                        </button>

                                        <button
                                            type="submit"
                                            class="kiin-btn kiin-btn--primary kiin-btn--sm"
                                            name="action"
                                            value="approve"
                                            onclick="return confirm('この課題を「承認」にします。よろしいですか？');"
                                            <?= !empty($_SESSION['impersonate_mode']) ? 'disabled' : ''; ?>>
                                            承認
                                        </button>




                                    <?php endif; ?>

                                </div>

                                <div style="margin-top:8px">
                                    <strong>申込理由：</strong>
                                    <?= nl2br(esc_html($p['reason_for_participation'] ?? '')) ?>
                                </div>

                                <div class="participant-comment-display" id="comment-display-<?= $p['id'] ?>">
                                    <div style="margin-top:8px">
                                        <strong>講師からのコメント：</strong>

                                        <span class="comment-text">
                                            <?php if ($comment_text !== ''): ?>
                                                <?= nl2br(esc_html($comment_text)) ?>
                                            <?php else: ?>
                                                なし
                                            <?php endif; ?>
                                        </span>
                                        <span class="comment-edit-icon toggle-comment" data-id="<?= $p['id'] ?>">✏️</span>

                                    </div>

                                    <div class="comment-area" id="comment-area-<?= $p['id'] ?>">
                                        <textarea name="comment_text"><?= esc_textarea($comment_text) ?></textarea>
                                        <button type="submit" name="save_comment" value="1" <?= !empty($_SESSION['impersonate_mode']) ? 'disabled' : ''; ?>>コメント登録</button>
                                    </div>
                                </div>

                            </form>

                        </div>

                    <?php endforeach; ?>

                </section>

            <?php endif; ?>

        </main>

    </div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.toggle-comment').forEach(function(btn) {
            btn.addEventListener('click', function() {
                const id = this.dataset.id;
                const area = document.getElementById('comment-area-' + id);
                if (!area) return;
                if (area.style.display === 'block') {
                    area.style.display = 'none';
                } else {
                    area.style.display = 'block';
                }
            });
        });
    });
</script>

<?php get_footer(); ?>