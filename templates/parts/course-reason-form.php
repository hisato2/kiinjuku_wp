<?php
if (empty($course) || empty($participation)) {
    return;
}

$today       = date('Y年m月d日');
$course_date = $course['date'] ?? '';
$is_editable = (mb_substr($course_date , 0, 11) >= $today);

?>

<section class="lec_area reason-area">
    <div class="reason-wrap">
        <div class="course-reason">

            <label class="reason-label">
                <strong>【あなたの受講理由】</strong>
            </label>

            <?php if ($is_editable): ?>
                <!-- 編集可能（講座前） -->
                <form method="post">
                    <?php wp_nonce_field('save_reason_' . $course_code); ?>
                    <textarea
                        name="reason_for_participation"
                        id="reason_for_participation"
                        rows="6"><?= esc_textarea($current_reason) ?></textarea>

                    <div class="kiin-form-submit">
                        <button type="submit" class="kiin-btn kiin-btn--primary"  <?= !empty($_SESSION['impersonate_mode']) ? 'disabled' : ''; ?>>登録する</button>
                    </div>


                </form>

            <?php else: ?>
                <!-- 表示のみ（講座後） -->
                <div class="reason-readonly" style="padding:10px; border-radius:6px;">
                    <?php if (!empty($current_reason)): ?>
                        <?= nl2br(esc_html($current_reason)) ?>
                    <?php else: ?>
                        <span style="color:#777;">受講理由は登録されていません。</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        </div>
    </div>
</section>
