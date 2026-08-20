<?php if (!empty($course)): ?>
<section class="assignment-text"
    style="padding:12px; border:1px solid #ccc; border-radius:6px; margin-bottom:20px;">
    <strong style="display:block; margin-bottom:6px;">【課題】</strong>
    <?php if (!empty($course['assignment_text'])): ?>
    <p><?= nl2br(esc_html($course['assignment_text'])) ?></p>
    <?php else: ?>
    <p>この講座には課題が設定されていません。</p>
    <?php endif; ?>
</section>




<h3>課題提出</h3>
<section class="assignment-upload" style="padding:12px; border:1px solid #ccc; border-radius:6px;">


<form class="assignment-upload-form" enctype="multipart/form-data">

<input type="hidden" name="code" value="<?= esc_attr($course['code'] ?? '') ?>">

<input type="file" name="report_file" required>


<button type="submit" class="kiin-btn kiin-btn--primary kiin-btn--sm" <?= !empty($_SESSION['impersonate_mode']) ? 'disabled' : ''; ?>>
<?= (!empty($status)) ? '再提出する' : '提出する'; ?>
</button>

</form>




<div id="upload-message" style="margin-top:10px;"></div>




    <?php
        if (isset($_GET['upload_result'])):
            $msg = match ($_GET['upload_result']) {
                'success'       => 'レポートを提出しました。',
                'invalid_type'  => 'PDF または Word ファイルのみ提出可能です。',
                'invalid_course'=> '講座が見つかりません。',
                'upload_fail'   => 'アップロードに失敗しました。',
                default         => 'ファイルの提出に失敗しました。',
            };
        ?>
    <div class="notice-message"><?= esc_html($msg) ?></div>
    <?php endif; ?>


</section>
<?php endif; ?>
