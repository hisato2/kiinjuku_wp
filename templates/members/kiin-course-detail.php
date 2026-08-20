<?php

/**
 * Template Name: Course Detail
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


$edit_year = $_SESSION['edit_year'];



// 未ログインはリダイレクト
if (empty($_SESSION['user_id'])) {
    wp_safe_redirect(home_url('/kiin-login-member'));
    exit;
}

$isAdmin = (($_SESSION['is_admin'] ?? 'No') === 'Yes');
global $wpdb;

// コードパラメータ取得
$code = isset($_GET['code']) ? sanitize_text_field($_GET['code']) : '';



if ($code === '') {
    wp_die('講座コードが指定されていません。');
}

// 講座データ取得
$course = $wpdb->get_row(
    $wpdb->prepare(
        "SELECT * FROM courses 
                WHERE code = %s 
                AND year = %s",
        $code,
        $edit_year
    ),
    ARRAY_A
);

$user_id = (int)($_SESSION['user_id'] ?? 0);
$course_code = (string)($course['code'] ?? '');

$participation = $wpdb->get_row(
    $wpdb->prepare(
        "SELECT 
            id, 
            payment_date, 
            reason_for_participation, 
            attendance_type, 
            newInfo,
            report_status,
            student_assignment,
            comment,
            certificate_sent_date            
        FROM course_participation
        WHERE user_id = %d 
        AND course_code = %s
        AND fiscal_year = %s
        LIMIT 1",
        $user_id,
        $course_code,
        $edit_year
    ),
    ARRAY_A
);


$is_paid = !empty($participation['payment_date'] ?? null);
$current_reason = $participation['reason_for_participation'] ?? '';
$selected_type = $participation['attendance_type'] ?? ''; // 'online' or 'onsite'

$status       = $participation['report_status'] ?? '';
$current_file = $participation['student_assignment'] ?? '';
$comment      = $participation['comment'] ?? '';



// ▼ 追加：newInfo を「既読」に更新（nullや日付のときのみ）
if (!empty($participation)) {
    $current_info = $participation['newInfo'] ?? null;
    if ($current_info !== '既読') {
        $wpdb->update(
            'course_participation',
            ['newInfo' => '既読'],
            ['user_id' => $user_id, 'course_code' => $course_code],
            ['%s'],
            ['%d', '%s']
        );
    }
}

// POST処理（受講理由の保存）
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reason_for_participation'])) {
    check_admin_referer('save_reason_' . $course_code);
    $new_reason = sanitize_textarea_field($_POST['reason_for_participation']);
    if (!empty($participation)) {
        $wpdb->update(
            'course_participation',
            ['reason_for_participation' => $new_reason],
            ['id' => $participation['id']],
            ['%s'],
            ['%d']
        );
    }
    wp_safe_redirect(add_query_arg('code', $course_code, home_url('/kiin-mypage')));
    exit;
}


get_header();
// マイページナビ
$nav = get_template_directory() . '/templates/parts/mypage-nav.php';
if (file_exists($nav)) {
    include $nav;
}
?>
<div class="site-wrapper">
    <div class="kiin-container">
        <main class="page-aboutus">
            <?php if (!empty($course)): ?>
                <?php
                // コード色判定
                $first_letter = strtoupper(substr($code, 0, 1));
                $set_color = match ($first_letter) {
                    'E' => "var(--course_e)",
                    'B' => "var(--course_b)",
                    'P' => "var(--course_p)",
                    default => "var(--course_o)",
                };

                // handout資料一覧
                $handouts = [];
                for ($i = 1; $i <= 5; $i++) {
                    $file  = trim((string)($course["handout{$i}_file"]  ?? ''));
                    $title = trim((string)($course["handout{$i}_title"] ?? ''));
                    if ($file !== '') {
                        $title = $title ?: "資料{$i}";
                        $url = function_exists('kiin_handout_url')
                            ? kiin_handout_url((int)$course['id'], $i)
                            : $file;
                        $handouts[] = ['title' => $title, 'url' => $url];
                    }
                }
                ?>


                <span class="spacer-sm"></span>

                <section class="lec_area" id="<?= esc_attr($course['code']) ?>">
                    <div class="lec_text">
                        <!-- 講座基本情報 -->



                        <div class="course-header" style="display:flex; align-items:flex-start;">
                            <div class="course-code-box" style="background-color: <?= esc_attr($set_color) ?>;">
                                <span class="letter"><?= esc_html($course['code'] ?? '') ?></span>
                            </div>

                            <div style="flex:1; min-width:0;">

                                <span
                                    class="course-title"
                                    style="
                                        color: <?= esc_attr($set_color) ?>;
                                        display:block;
                                        white-space:normal;
                                        overflow-wrap:anywhere;
                                        word-break:break-word;
                                        line-height:1.5;
                                    "
                                >
                                    <?= esc_html($course['title'] ?? '') ?>
                                </span>

                                <strong><?= esc_html($course['speaker'] ?? '') ?></strong>

                            </div>
                        </div>



                        <div class="course-header">
                            <div>
                                <?= esc_html($course['date'] ?? '') ?>　
                                <?= esc_html($course['time_slot'] ?? '') ?>　
                                <?= esc_html($course['lecture_time'] ?? '') ?>　
                                <?= number_format((int)($course['course_fee'] ?? 0)) ?>円　

                                参加形式：
                                <span class="label"
                                    style="color: <?= ($selected_type === 'online') ? '#2196f3' : '#ec6391'; ?>;">
                                    <?= ($selected_type === 'online') ? 'オンライン' : '対面'; ?>
                                </span>
                            </div>
                        </div>




                        <!-- タイトル -->

                        <?php $speaker_line = trim(($course['position'] ?? '')); ?>
                        <?php if ($speaker_line !== ''): ?>
                            <div class="course-speaker"><?= esc_html($speaker_line) ?></div>
                        <?php endif; ?>

                        <!-- キーワード -->
                        <?php if (!empty($course['keywords'])): ?>
                            <div class="course-keywords">[キーワード] <?= esc_html($course['keywords']) ?></div>
                        <?php endif; ?>






                        <hr class="lec_info" style="border-top:1px solid <?= esc_attr($set_color) ?>;">

                        <!-- 講義内容 -->
                        <p><strong>【講義内容】</strong><br><?= nl2br(esc_html($course['description'] ?? '')) ?></p>

                        <!-- handouts -->
                        <?php if ($is_paid && !empty($handouts)): ?>
                            <div class="course-handouts">
                                <strong class="course-handouts__title">詳細資料</strong>
                                <div class="course-handouts__list">
                                    <?php foreach ($handouts as $h): ?>
                                        <?php $path = parse_url($h['url'], PHP_URL_PATH) ?? '';
                                        $ext  = strtoupper(pathinfo($path, PATHINFO_EXTENSION) ?: 'DOC');
                                        ?>
                                        <a class="doc-chip" href="<?= esc_url($h['url']) ?>" target="_blank" rel="noopener">
                                            <span><?= esc_html($h['title']) ?></span>
                                            <span class="doc-chip__ext"><?= esc_html($ext) ?></span>
                                        </a>
                                        
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php elseif (!empty($handouts)): ?>
                            <div class="course-handouts">
                                <strong class="course-handouts__title">詳細資料</strong>
                                <p style="color:#a34216; font-size:1.0em;">※ この資料は入金確認後に閲覧できます。</p>
                            </div>
                        <?php endif; ?>

                        <hr class="lec_divider">




                        <!-- 講師プロフィール -->
                        <div class="profile-container">
                            <div class="profile-photo">
                                <?php if (!empty($course['speaker1_image'])): ?>
                                    <img class="lecturer" src="<?php echo esc_url(kiin_full_image_url($course['speaker1_image'])); ?>" alt="講師1写真">
                                <?php endif; ?>
                                <?php if (!empty($course['speaker2_image'])): ?>
                                    <br>
                                    <img class="lecturer" src="<?php echo esc_url(kiin_full_image_url($course['speaker2_image'])); ?>" alt="講師2写真">
                                <?php endif; ?>
                            </div>
                            <div class="profile-text">
                                <p><strong>【講師プロフィール】</strong><br><?= nl2br(esc_html($course['profile'] ?? '')) ?></p>
                            </div>
                        </div>
                    </div>
                </section>



                <?php include get_template_directory() . '/templates/parts/course-cancel-form.php'; ?>



                <?php include get_template_directory() . '/templates/parts/course-reason-form.php'; ?>



                <?php include get_template_directory() . '/templates/parts/course-assignment-upload.php'; ?>



                <?php if (!empty($status)): ?>
                    <section class="assignment-status"
                        style="margin:20px 0; padding:12px; border-radius:6px;
                            border:1px solid #ccc;
                            background-color:
                            <?= match ($status) {
                                '未提出'   => '#f5f5f5',
                                '提出済'   => '#e3f2fd',
                                '審査中'   => '#fff8e1',
                                '要再提出' => '#fdecea',
                                '承認'     => '#e8f5e9',
                                default    => '#ffffff',
                            }; ?>">

                        <strong>【ステータス】</strong>
                        <span style="
                            font-weight:bold;
                            color:
                            <?= match ($status) {
                                '要再提出' => '#c62828',
                                '承認'     => '#2e7d32',
                                default    => '#333',
                            }; ?>">
                            <?= esc_html($status) ?>
                        </span>
                        <?php if (!empty($current_file)): ?>
                            　<a href="<?= kiin_safe_file_url($current_file) ?>" target="_blank" class="btn_deposit2">提出した課題の表示</a>
                        <?php endif; ?>
                        <?php if (!empty($comment)): ?>
                            <div style="margin-top:10px;">
                                <strong>先生からのコメント：</strong><br>
                                <?= nl2br(esc_html($comment)) ?>
                            </div>
                        <?php endif; ?>

                    </section>





                <?php endif; ?>



                <?php if (!empty($participation['certificate_sent_date'])): ?>

                    <section
                        class="certificate-result"
                        style="
                        margin:20px 0;
                        padding:16px;
                        border:1px solid #c8e6c9;
                        background:#f1f8e9;
                        border-radius:8px;
                    ">

                        <p style="margin-bottom:12px;">
                            科目修了判定結果は以下のボタンから確認いただけます。
                        </p>

                        <form
                            method="post"
                            action="<?php echo esc_url(home_url('/kiin-certificate')); ?>"
                            target="_blank"
                            style="display:inline-block;">

                            <input
                                type="hidden"
                                name="course_id"
                                value="<?php echo esc_attr($code); ?>">

                            <input
                                type="hidden"
                                name="user_id"
                                value="<?php echo intval($user_id); ?>">

                            <button
                                type="submit"
                                class="kiin-btn kiin-btn--secondary">
                                科目修了判定結果表示
                            </button>

                        </form>

                    </section>

                <?php endif; ?>



                <!-- 課題の表示と、課題ファイルアップロード部分の実装 -->

            <?php else: ?>
                <p>該当する講座が見つかりません。</p>
            <?php endif; ?>
            <div class="back-link" style="text-align: center; margin-top: 15px;">
                <a href="<?= esc_url(home_url('/kiin-mypage')) ?>" class="kiin-btn kiin-btn--secondary">戻る</a>
            </div>
            <span ID="sec4" class="spacer-md"></span>
        </main>
    </div><!-- kiin-container -->
</div>

<?php get_footer(); ?>