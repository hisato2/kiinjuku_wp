<?php
if (empty($course) || empty($participation)) {
    return;
}

global $wpdb;

// 日付判定
$today       = date('Y年m月d日');
$course_date = $course['date'] ?? '';
$is_editable = (mb_substr($course_date, 0, 11) >= $today);

// POST処理
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_course'])) {

    // nonceチェック
    if (!isset($_POST['_wpnonce']) || !wp_verify_nonce($_POST['_wpnonce'], 'cancel_course_' . $participation['id'])) {
        return;
    }

    $participant_id = intval($participation['id']);

    // キャンセル日（←日付のみ）
    $cancel_date = current_time('Y-m-d');

    // DB更新
    $updated = $wpdb->update(
        'course_participation',
        [
            'cancellation_date' => $cancel_date
        ],
        [
            'id' => $participant_id
        ]
    );

    // ★ 更新成功時のみメール送信
    if ($updated !== false) {
        kiin_notify_admin_of_course_cancellation($course, $participation);
    }

    // マイページへリダイレクト
    wp_safe_redirect(home_url('/kiin-mypage'));
    exit;
}
?>

<?php if ($is_editable): ?>
<section style="text-align:right; margin-top:20px;">

    <form method="post" onsubmit="return confirm('本当にこの講座をキャンセルしますか？');">

        <?php wp_nonce_field('cancel_course_' . $participation['id']); ?>

        <button type="submit" name="cancel_course" class="kiin-btn kiin-btn--danger2 kiin-btn--sm" <?= !empty($_SESSION['impersonate_mode']) ? 'disabled' : ''; ?>>
            この講座をキャンセルします
        </button>

    </form>

</section>
<?php endif; ?>