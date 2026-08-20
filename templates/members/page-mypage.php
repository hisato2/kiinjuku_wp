<?php
add_filter('body_class', function ($classes) {
    $classes[] = 'mypage-screen';
    return $classes;
});

require_once __DIR__ . '/initialize.php';



/*$_SESSION['edit_year']="2026";*/
$edit_year = $_SESSION['edit_year'];




/* =========================================================
   管理者通知関数
========================================================= */
if (!function_exists('kiin_notify_admin_location_change')) {
    function kiin_notify_admin_location_change($user_id, $course_code, $new_type)
    {
        error_log("管理者へ通知: ユーザー {$user_id} が講座 {$course_code} の参加形式を {$new_type} に変更しました。");
    }
}





/* =========================================================
   塾生用：講座取得
========================================================= */
if (!function_exists('kiin_get_student_courses')) {
    function kiin_get_student_courses($user_id, $pdo, $wpdb)
    {



        $edit_year = $_SESSION['edit_year'] ;

        $stmt = $pdo->prepare(
            "SELECT cp.*, c.date
            FROM course_participation cp
            LEFT JOIN courses c
            ON cp.course_code = c.code
            AND cp.fiscal_year = c.year
            WHERE cp.user_id = :user_id
            AND cp.fiscal_year = :fiscal_year
            AND (cp.cancellation_date IS NULL OR cp.cancellation_date = '')
            ORDER BY c.date ASC"
        );

        $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindValue(':fiscal_year', $edit_year, PDO::PARAM_STR);
        $stmt->execute();



        $participations = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $courses = [];

        foreach ($participations as $p) {
            $code = $p['course_code'];

            $edit_year = $_SESSION['edit_year'];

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
            if (!$course) {
                continue;
            }



            $report_status  = $p['report_status'] ?? '未提出';
            $needs_submission = in_array($report_status, ['未提出', '要再提出']);

            $course['paid']                      = !empty($p['payment_date']);
            $course['details_link']              = home_url('/course-detail?code=' . urlencode($course['code']));
            $course['fiscal_year']               = $p['fiscal_year'];
            $course['reason_for_participation']  = $p['reason_for_participation'] ?? '';
            $course['assignment_text']           = $p['assignment_text'] ?? '';
            $course['location_type']             = $p['attendance_type'] ?? 'online';
            $course['report_status']             = $report_status;
            $course['needs_submission']          = $needs_submission;
            $course['zoom_url']                  = $course['zoom_url'] ?? '';

            $course['course_code']               = $p['course_code'] ?? '';


            $courses[] = $course;

        }




        return $courses;
    }
}




/* =========================================================
   参加形式の変更処理
========================================================= */
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'update_location_type' &&
    ($_SESSION['user_type'] ?? '') === 'student'
) {
    $course_code = sanitize_text_field($_POST['course_code'] ?? '');
    $new_type    = sanitize_text_field($_POST['location_type'] ?? '');
    $user_id     = intval($_SESSION['user_id'] ?? 0);

    if ($course_code && in_array($new_type, ['online', 'face'], true) && $user_id) {
        global $wpdb;

        $updated = $wpdb->update(
            'course_participation',
            ['attendance_type' => $new_type],
            ['user_id' => $user_id, 'course_code' => $course_code],
            ['%s'],
            ['%d', '%s']
        );

        if ($updated !== false) {
            kiin_notify_admin_location_change($user_id, $course_code, $new_type);
            wp_redirect(add_query_arg('updated', '1', $_SERVER['REQUEST_URI']));
            exit;
        }
    }

    wp_redirect(add_query_arg('error', '1', $_SERVER['REQUEST_URI']));
    exit;
}

$user_id     = intval($_SESSION['user_id']);
$user_type   = $_SESSION['user_type'] ?? 'No';
$is_admin    = $_SESSION['is_admin'] ?? 'No';

$pdo         = kiin_pdo();
global $wpdb;
$courses     = kiin_get_student_courses($user_id, $pdo, $wpdb);


// ================================
// 書類（請求書・領収書）状態の取得
// ================================
$student_docs = $wpdb->get_row(
    $wpdb->prepare(
        "SELECT
            invoice_request,
            invoice_link,
            receipt_request,
            receipt_link
         FROM student_list
         WHERE id = %d",
        $user_id
    ),
    ARRAY_A
);


if ($user_type === "student" && $is_admin === 'No') {
    $fee_stmt = $pdo->prepare("SELECT entry_fee FROM student_list WHERE id = :user_id");
    $fee_stmt->execute(['user_id' => $user_id]);
    $entry_fee = $fee_stmt->fetchColumn();
}

?>

<style>

.link-group{
    margin: 12px 0;         /* 上下の余白 */
}



</style>


<?php


/* =========================================================
   ページの出力開始
========================================================= */
get_header();

?>

<link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/css/back-to-top.css">

<style>
    .course-list-wrapper {
        margin-bottom: 0em;
    }
</style>

<div class="site-wrapper">
            <?php include get_template_directory() . '/templates/parts/mypage-nav.php'; ?>

<div class="kiin-container">

            <main class="page-aboutus">

  

            <div class="mypage-container"></div>
            <div class="admin-mypage-container"></div>




            <section>

                <?php if ($user_type === "instructor"): ?>

                        <span class="spacer-md"></span>
                        <?php
                            include get_template_directory() . '/templates/parts/assigned-courses.php';
                    ?>
                <?php endif; ?>





                   
                <?php if ($user_type === "corporate"): ?>

                <!-- <div class="admin-mypage-container"> -->
                <div id="activity-log-container">
                
                <?php
                    include get_template_directory() . '/templates/parts/corporate-invoice-receipt-view.php';
                    ?>
                   







                <?php
                        include get_template_directory() . '/templates/parts/corporate-course-list.php';
                    ?>
                </div>
                <!-- </div> -->



                <?php endif; ?>
















                <?php if ($user_type === "student" && $is_admin === 'Yes'): ?>

                        <!-- <div class="admin-mypage-container"> -->
                        <div id="activity-log-container">
                            <?php
                                    // 初回表示用のデータ取得
                                    include get_template_directory() . '/templates/parts/db-logic.php';
                    // 見た目部分の読み込み
                    include get_template_directory() . '/templates/parts/view-activity-log.php';
                    ?>
                        </div>
                        <!-- </div> -->
                <?php endif; ?>
















                <?php if ($user_type === "student" && $is_admin === 'No'): ?>

                    <p>
                        講座の申込は
                        <a href="<?php echo esc_url(home_url('/course-catalog')); ?>"
                            class="kiin-btn kiin-btn--secondary kiin-btn--sm">講座一覧</a>から
                    </p>


                    <!-- 通知メッセージ -->
                    <?php if (!empty($_GET['updated'])): ?>
                        <div class="notice-success">参加形式を変更しました。</div>
                        <?php endif; ?>
                        <?php if (!empty($_GET['error'])): ?>
                        <div class="notice-error">変更に失敗しました。</div>
                    <?php endif; ?>

                <?php
                            $fee_stmt = $pdo->prepare("
                                SELECT entry_fee, is_alumni
                                FROM student_list
                                WHERE id = :user_id
                            ");

                            $fee_stmt->execute([
                                'user_id' => $user_id
                            ]);

                            $fee_data = $fee_stmt->fetch(PDO::FETCH_ASSOC);

                            $entry_fee = $fee_data['entry_fee'] ?? 0;
                            $is_alumni = $fee_data['is_alumni'] ?? '';
                    ?>




                <h2>お申込み講座</h2>



                <?php if (empty($_SESSION['birth_date'])): ?>
                    <div class="error-message">
                        講座受講には生年月日の登録が必要です。プロフィールを入力してください。
                        <br>
                        <a href="<?= esc_url(home_url('/profile/')) ?>" class="kiin-btn kiin-btn--deposit kiin-btn--sm">プロフィールを入力する</a>
                    </div>
                <?php endif; ?>




                <?php if (empty($courses)): ?>
                    <p>ただいま、お申込み講座はありません。</p>
                <?php else: ?>

                    <div class="course-list-wrapper">
                        <?php foreach ($courses as $course):


                            $color_class = kiin_get_course_color_class($course['course_code'] ?? '');


                            $reasonDone = trim($course['reason_for_participation']) !== '';
                            $taskDone   = !empty($course['assignment_text']);
                            $selected_type = $course['location_type'];
                            $needsSubmission = $course['needs_submission'];
                            ?>
                                        <div class="course-item">
                                            <!-- 1行目 -->
                                            <div class="course-row">







                                                <div class="kiin-course-header <?= esc_attr($color_class) ?>">
                                                    
                                                    <div class="kiin-course-code-box">
                                                        <?= esc_html($course['code'] ?? '') ?>
                                                    </div>

                                                    <div class="kiin-course-title">
                                                        <?= esc_html($course['title'] ?? '') ?>
                                                    </div>

                                                    <?= esc_html($course['speaker'] ?? '') ?>

                                                </div>





                                                        <!-- 2行目 -->
                                        <div class="course-row">
                                            <?= esc_html($course['date'] ?? '') ?>　
                                            <?= esc_html($course['time_slot'] ?? '') ?>　
                                            <?= number_format((int)($course['course_fee'] ?? 0)) ?>円
                                            <?php if (!empty($course['paid'])): ?>
                                            <span class="paid">（入金済）</span>
                                            <?php else: ?>
                                            <span class="unpaid">（未入金）</span>
                                            <?php endif; ?>
                                        </div>




                                            <div class="link-group">
                                                <a class="kiin-btn kiin-btn--deposit kiin-btn--sm" href="<?= esc_url($course['details_link']) ?>">
                                                    <span>講座詳細</span>
                                                </a>
                                            </div>
                                        </div>
                                        <?php if (!empty($course['paid'])): ?>
                                        <div><?= esc_html("講座の詳細情報（レジメ等）は講座詳細からダウンロードできます") ?></div>
                                        <?php endif; ?>



                                        <!-- 3行目 -->
                                        <div class="course-row">
                                            <div class="link-group">
                                                <!-- 参加形式変更フォーム -->
                                                <form method="post" action="" class="location-form" onsubmit="return confirmSubmit(this,
                                                                                                            this.querySelector('input[type=radio]:checked').value === 'online'
                                                                                                            ? 'オンライン' : '対面'
                                                                                                        );">

                                                    <input type="hidden" name="action" value="update_location_type">
                                                    <input type="hidden" name="course_code" value="<?= esc_attr($course['code']) ?>">

                                                    <label><input  <?= !empty($_SESSION['impersonate_mode']) ? 'disabled' : ''; ?> type="radio" name="location_type" value="online"
                                                            <?= $selected_type === 'online' ? 'checked' : '' ?>
                                                            onchange="this.form.requestSubmit();">オンライン</label>

                                                    <label><input   <?= !empty($_SESSION['impersonate_mode']) ? 'disabled' : ''; ?> type="radio" name="location_type" value="face"
                                                            <?= $selected_type === 'face' ? 'checked' : '' ?>
                                                            onchange="this.form.requestSubmit();">対面</label>
                                                </form>

                                                受講理由：
                                                <span class="mypage-link-text" style="<?= $reasonDone ? '' : 'color:red;' ?>">
                                                    <?= $reasonDone ? '済' : '未' ?>　
                                                </span>

                                                課題：
                                                <span class="mypage-link-text" style="<?= $needsSubmission ? 'color:red;' : '' ?>">
                                                    <?= esc_html($course['report_status']) ?>　
                                                </span>

                                            </div>
                                        </div>
                                        <?php if (!empty($course['paid']) && $course['location_type'] === 'online' && !empty($course['zoom_url'])): ?>
                                        <a class="btn_deposit2" href="<?= esc_url($course['zoom_url']) ?>" target="_blank">
                                            Zoomミーティングはこちらから入室してください
                                        </a>

                                        <span class="spacer-sm"></span>
                                        <?php endif; ?>


                                    
                        <?php endforeach; ?>
                    </div>



                <!--個人・塾生のみ表示する機能です-->

                <?php if (($user_type === 'student') and ($_SESSION['participation_type'] != 'Corporate')): ?>

                <div style="margin-bottom:4rem;border-top: 1px solid #ccc; padding-top: 20px;">
                    <h3>支払い方法の指定</h3>

                    <p style="color:#555;font-size:0.95em;">
                        ※ 今回お支払いする講座にチェックを入れてください。
                    </p>

                    <form method="post" action="<?php echo home_url('/personal_receipt'); ?>" target="_blank" id="partial-payment-form">

                        <input type="hidden" id="is-partial-flag" name="is_partial_payment" value="1">
                        <?php
                                                            $total = 0;
                    ?>

                        <!-- 入塾料 -->


                                            
                        <?php if (
                            ($entry_fee === 'Unpaid' || is_null($entry_fee))
                            && $is_alumni !== 'Yes'
                        ): ?>
                        <div style="margin-bottom: 8px;">
                            <label>
                                <input type="checkbox"
                                    class="course-checkbox"
                                    data-fee="1100"
                                    name="courses[]"
                                    value="入塾料"
                                    checked>
                                入塾料　1,100円
                            </label>
                        </div>

                        <?php
                        $total += 1100;
                        ?>

                        <?php endif; ?>

                        
                        <!-- 講座 -->
                        <?php foreach ($courses as $course): ?>
                        <?php if (empty($course['paid'])): ?>

                        <?php
                            $fee = (int)$course['course_fee'];
                            $total += $fee; // ★ 合計加算
                            ?>

                        <div style="margin-bottom: 8px;">
                            <label>
                                <input type="checkbox" class="course-checkbox" data-fee="<?= $fee ?>" name="courses[]"
                                    value="<?= esc_attr($course['code']) ?>" checked>
                                <?= esc_html($course['code']) ?>
                                <?= esc_html($course['title']) ?>
                                <?= number_format($fee) ?>円
                            </label>
                        </div>

                        <?php endif; ?>
                        <?php endforeach; ?>

                        <!-- ★ 合計表示（追加） -->
                        <p style="margin-top: 16px;">
                            合計：<span id="partial-total"><?= number_format($total) ?></span>円
                        </p>

                        <hr style="margin: 24px 0;">

                        <!-- 書類申請 -->
                        <h4>書類申請</h4>



                        <label style="display:block; margin-bottom:12px;">
                            <input type="checkbox" name="receipt_request" value="要求"
                                <?= ($student_docs['receipt_request'] === '要求') ? 'checked' : '' ?>>
                            請求書が必要
                        </label>


                        <label style="display:block; margin-bottom:6px;">
                            <input type="checkbox" name="invoice_request" value="要求"
                                <?= ($student_docs['invoice_request'] === '要求') ? 'checked' : '' ?>>
                            領収書が必要
                        </label>


                        <p style="margin-top:8px; font-size:0.9em; color:#666;">
                            ※選択した講座内訳と書類申請内容が事務局へ送信されます。
                        </p>

                        <button class="kiin-btn kiin-btn--primary " type="button" id="document-request-btn" <?= !empty($_SESSION['impersonate_mode']) ? 'disabled' : ''; ?>>
                            確認
                        </button>

                    </form>
                </div>

                <?php endif; ?>

                <?php endif; ?>

                <div style="margin-top: 20px; padding: 16px; border: 1px solid #ccc; background: #f9f9f9;">
                    <h4>事務局からの書類</h4>

                    <?php if ($student_docs['receipt_request'] === '承認' && !empty($student_docs['receipt_link'])): ?>
                    <p>
                        <strong>請求書：</strong>


                        <a href="<?php echo esc_url(home_url($student_docs['receipt_link'])); ?>"" target="_blank"
                            class="kiin-btn kiin-btn--deposit">
                            表示
                        </a>
                    </p>
                    <?php endif; ?>

                    <?php if ($student_docs['invoice_request'] === '承認' && !empty($student_docs['invoice_link'])): ?>
                    <p>
                        <strong>領収書：</strong>
                        <a href="<?php echo esc_url(home_url($student_docs['invoice_link'])); ?>"" target="_blank"
                            class="kiin-btn kiin-btn--deposit">
                            表示
                        </a>
                    </p>
                    <?php endif; ?>

                    <?php if (
                        ($student_docs['invoice_request'] !== '承認' || empty($student_docs['invoice_link'])) &&
                        ($student_docs['receipt_request'] !== '承認' || empty($student_docs['receipt_link']))
                    ): ?>
                    <p>現在、閲覧可能な書類はありません。</p>
                    <?php endif; ?>
                </div>
                <span class="spacer-md"></span>
                <?php endif; ?>




            </section>
        </main>
    </div>
</div>

<div id="backToTop"><span>▲ 上に戻る</span></div>

<script>
    document.addEventListener("DOMContentLoaded", () => {
        const btn = document.getElementById("backToTop");
        if (!btn) return;
        window.addEventListener("scroll", () => {
            btn.style.display = (window.scrollY > 300) ? "block" : "none";
        });
        window.dispatchEvent(new Event("scroll"));
    });
</script>

<script>
    function confirmSubmit(form, label) {
        const ok = confirm('参加形式を「' + label + '」に変更します。よろしいですか？');
        if (!ok) {
            window.location.reload();
            return false;
        }
        form.submit();
        return true;
    }
</script>




<!--【STEP 2】JavaScriptで一部支払いの表示・合計計算を制御-->

<?php get_footer(); ?>