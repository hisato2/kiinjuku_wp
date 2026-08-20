<?php

/**
 * Template Name: 管理者：講座受講者一覧
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}



global $wpdb;

if (!isset($_SESSION['edit_year'])) {
    $_SESSION['edit_year'] = (int)date('Y');
}

$edit_year = intval($_SESSION['edit_year']);

// 1. 講座情報を取得（SQL内で全件数と受講者数を算出）
// 申込者が0人の場合も考慮し、COUNTではなくSUMでレコードの有無を判定します
$courses = $wpdb->get_results(
    $wpdb->prepare(
        "SELECT
            c.*,
            SUM(CASE WHEN cp.id IS NOT NULL THEN 1 ELSE 0 END) AS total_applications,
            SUM(CASE WHEN cp.id IS NOT NULL AND (cp.cancellation_date IS NULL OR cp.cancellation_date = '') THEN 1 ELSE 0 END) AS total_participants
        FROM courses c
        LEFT JOIN course_participation cp
            ON cp.course_code = c.code
            AND cp.fiscal_year = c.year
        WHERE c.year = %d
        GROUP BY c.id
        ORDER BY c.date ASC",
        $edit_year
    ),
    ARRAY_A
);

// 受講者を全部先に取得（N+1対策）
$all_participants = $wpdb->get_results(
    $wpdb->prepare(
        "SELECT cp.*, sl.prefecture, sl.current_occupation
         FROM course_participation cp
         LEFT JOIN student_list sl ON cp.email = sl.email
         WHERE fiscal_year = %d
         AND (cp.cancellation_date IS NULL OR cp.cancellation_date = '')
         ORDER BY cp.id ASC",
        $edit_year
    ),
    ARRAY_A
);

/**
 * course_codeごとに整理
 */
$participants_by_course = [];
foreach ($all_participants as $participant) {
    $participants_by_course[(string)($participant['course_code'] ?? '')][] = $participant;
}






if (isset($_GET['export_csv']) && $_GET['export_csv'] == '1') {

    $csv_course_code = sanitize_text_field($_GET['course_code'] ?? '');

    if ($csv_course_code === '') {
        exit;
    }

    // CSV用の講座情報だけ取得（通常表示用の $course は使わない）
    $csv_course = $wpdb->get_row(
        $wpdb->prepare(
            "
            SELECT *
            FROM courses
            WHERE code = %s
            AND year = %s
            LIMIT 1
            ",
            $csv_course_code,
            $edit_year
        ),
        ARRAY_A
    );





    $csv_rows = $wpdb->get_results(
        $wpdb->prepare(
            "
                SELECT
                    course_participation.*,
                    student_list.prefecture,
                    student_list.current_occupation
                FROM course_participation
                LEFT JOIN student_list
                    ON course_participation.email = student_list.email
                WHERE course_participation.course_code = %s
                AND course_participation.fiscal_year = %s
                AND (
                    course_participation.cancellation_date IS NULL
                    OR course_participation.cancellation_date = ''
                )
                ORDER BY course_participation.id ASC
                ",
            $csv_course_code,
            $edit_year
        ),
        ARRAY_A
    );


/* --- 【追加】CSV用の全申込者数と受講者数を取得 ---*/
    $stats = $wpdb->get_row(
        $wpdb->prepare(
            "
            SELECT
                COUNT(id) AS total_applications,
                SUM(CASE WHEN cancellation_date IS NULL OR cancellation_date = '' THEN 1 ELSE 0 END) AS total_participants
            FROM course_participation
            WHERE course_code = %s
            AND fiscal_year = %s
            ",
            $csv_course_code,
            $edit_year
        ),
        ARRAY_A
    );

    $total_app = (int)($stats['total_applications'] ?? 0);
    $total_part = (int)($stats['total_participants'] ?? 0);
    $total_cancel = max(0, $total_app - $total_part);
    // ----------------------------------------------




    $filename = 'participants_' . $csv_course_code . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $fp = fopen('php://output', 'w');
    fwrite($fp, "\xEF\xBB\xBF");

    fputcsv($fp, ['講座コード', 'タイトル', '講師名']);

    fputcsv($fp, [
        $csv_course['code'] ?? $csv_course_code,
        $csv_course['title'] ?? '',
        $csv_course['speaker'] ?? ''
    ]);

fputcsv($fp, [
        ($csv_course['date'] ?? '') . ' ／ 申込者：' . $total_app . '名（うちキャンセル：' . $total_cancel . '名）受講者：' . $total_part . '名'
    ]);

    fputcsv($fp, []);

    fputcsv($fp, [
        '番号',
        '名前',
        '年齢',
        '居住区',
        '職業',
        '参加区分',
        '法人団体名',
        '卒業生の有無',
        'メールアドレス',
        '参加形式',
        '受講理由',
        '講師からのコメント',
        'レポートの評価',
        '修了証発行日'
    ]);

    $i = 1;

    foreach ($csv_rows as $row) {
        $age = '';

        if (!empty($row['birth_date']) && strtotime($row['birth_date']) !== false) {
            $birth = new DateTime($row['birth_date']);
            $today = new DateTime();
            $age = $today->diff($birth)->y;
        }

        $participation_type_label =
            ($row['participation_type'] ?? '') === 'New_Individual' ? '個人' : (($row['participation_type'] ?? '') === 'Enrolled_Individual' ? '塾生' : (($row['participation_type'] ?? '') === 'Corporate' ? '法人' : (($row['participation_type'] ?? '') === 'Organization' ? '団体' : ($row['participation_type'] ?? ''))));

        $is_alumni_label =
            ($row['is_alumni'] ?? '') === 'Yes' ? '卒業生' : (($row['is_alumni'] ?? '') === 'No' ? '卒業生ではない' : ($row['is_alumni'] ?? ''));

        $attendance_type_label =
            ($row['attendance_type'] ?? '') === 'online' ? 'オンライン' : (($row['attendance_type'] ?? '') === 'face' ? '対面' : ($row['attendance_type'] ?? ''));

        fputcsv($fp, [
            $i,
            $row['full_name'] ?? '',
            $age,
            $row['prefecture'] ?? '',
            $row['current_occupation'] ?? '',

            $participation_type_label,

            $row['corporate_name'] ?? '',

            $is_alumni_label,

            $row['email'] ?? '',

            $attendance_type_label,

            $row['reason_for_participation'] ?? '',
            $row['comment'] ?? '',
            $row['report_status'] ?? '',
            $row['certificate_sent_date'] ?? ''
        ]);

        $i++;
    }

    fclose($fp);
    exit;
}




get_header();



?>

<style>
    .kiin-learner-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 24px;
    }

    .kiin-learner-table,
    .kiin-learner-table th,
    .kiin-learner-table td {
        border: none !important;
    }

    .kiin-learner-table th,
    .kiin-learner-table td {
        padding: 14px 10px;
        vertical-align: top;
    }

    .kiin-course-row {
        border-bottom: 1px solid #e5e5e5;
    }

    .kiin-course-box {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .kiin-course-code {
        color: #fff;
        padding: 6px 12px;
        border-radius: 6px;
        font-weight: bold;
        min-width: 72px;
        text-align: center;
    }

    .kiin-course-title {
        font-weight: bold;
        font-size: 1rem;
    }

    .kiin-detail-button {
        border: none;
        background: var(--congress-title);
        color: #fff;
        padding: 10px 16px;
        border-radius: 6px;
        cursor: pointer;
        white-space: nowrap;
    }

    .kiin-detail-button:hover {
        opacity: 0.9;
    }

    .kiin-close-button {
        border: none;
        background: #777;
        color: #fff;
        padding: 10px 16px;
        border-radius: 6px;
        cursor: pointer;
        white-space: nowrap;
    }

    .kiin-close-button:hover {
        opacity: 0.9;
    }

    .kiin-participant-area {
        display: none;
        margin-top: 20px;
        padding: 24px;
        background: #a9d3dd;
        border-radius: 10px;
    }

    .kiin-participant-item {
        border-bottom: 1px solid #ddd;
        padding: 14px 0;
    }

    .kiin-action-buttons {
        display: flex;
        gap: 10px;
        margin-top: 12px;
        flex-wrap: wrap;
    }

    .kiin-action-btn {
        border: none;
        padding: 8px 14px;
        border-radius: 6px;
        cursor: pointer;
        background: var(--congress-title);
        color: #fff;
    }

    .kiin-action-btn:hover {
        opacity: 0.9;
    }

    .kiin-course-main {
        display: flex;
        align-items: flex-start;
        gap: 14px;
    }

    .kiin-course-info {
        flex: 1;
    }

    @media screen and (max-width: 768px) {

        .kiin-course-main {
            flex-direction: column;
            align-items: flex-start;
        }

        .kiin-action-buttons {
            flex-direction: column;
            align-items: flex-start;
        }
    }
</style>


        <?php
        $nav = get_template_directory() . '/templates/parts/mypage-nav.php';

        if (file_exists($nav)) {
            include $nav;
        }
        ?>

<div class="site-wrapper">

    <div class="kiin-admin-container">


        <main>

            <h2>講座受講者一覧</h2>

            <?php if (!empty($courses)): ?>

                <table class="kiin-learner-table">

                    <tbody>

                        <?php foreach ($courses as $course): ?>

                            <?php

                            $course_id = intval($course['id']);
                            $code = (string)($course['code'] ?? '');
                            $title = (string)($course['title'] ?? '');
                            $date = (string)($course['date'] ?? '');

                            $participants = $participants_by_course[$code] ?? [];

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
                                    break;
                            }

                                                        // 申込者とキャンセル数の計算
                            $total_app = (int)($course['total_applications'] ?? 0);
                            $total_part = (int)($course['total_participants'] ?? 0);
                            $total_cancel = $total_app - $total_part;

             

           


                            ?>

                            <tr class="kiin-course-row">
                                <td>
                                    <div class="kiin-course-main">
                                        <!-- ボタンの data-target を 'course-wrap-...' に合わせる -->
                                        <button
                                            type="button"
                                            class="kiin-detail-button"
                                            data-target="course-wrap-<?php echo esc_attr($course_id); ?>">
                                            詳細
                                        </button>

                                        <div class="kiin-course-info">
                                            <div class="kiin-course-box">
                                                <div class="kiin-course-code" style="background: var(<?php echo esc_attr($set_color); ?>);">
                                                    <?php echo esc_html($code); ?>
                                                </div>
                                                <div class="kiin-course-title" style="color: var(<?php echo esc_attr($set_color); ?>);">
                                                    <?php echo esc_html($title); ?>
                                                    <?php if (!empty($course['speaker'])): ?>
                                                        <span class="course-title-speaker" style="font-size:1.1rem; font-weight:normal; margin-left:10px;">
                                                            ｜<?= esc_html($course['speaker']) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>

                                            <div style="margin-top:10px;">
                                                <?php echo esc_html($course['date'] ?? ''); ?> ／ 
                                                申込者：<?php echo $total_app; ?>名（うちキャンセル：<?php echo $total_cancel; ?>名）受講者：<?php echo $total_part; ?>名
                                            </div>
                                
                                
                                        </div>
                                    </div>



                                    <!-- IDをボタンの指定と一致させる -->
                                    <div id="course-wrap-<?php echo esc_attr($course_id); ?>" style="display:none; margin-top:15px;">
                                        <div style="display:flex; justify-content:flex-end; gap:12px; margin-bottom:12px;">
                                            <button
                                                type="button"
                                                class="kiin-close-button"
                                                data-target="course-wrap-<?php echo esc_attr($course_id); ?>">
                                                閉じる
                                            </button>



                                            <a
                                                href="?export_csv=1&course_code=<?php echo esc_attr($code); ?>"
                                                class="kiin-action-btn"
                                                style="text-decoration:none;display:inline-block;">
                                                CSV出力
                                            </a>


                                        </div>




                                        <!-- 受講者一覧エリア -->
                                        <div class="kiin-participant-area" style="display:block;"> <!-- 親が隠れるのでここはblockでOK -->
                                            <?php if (!empty($participants)): ?>


                                                <?php foreach ($participants as $participant):


                                                    $birth_date_raw = $participant['birth_date'] ?? '';
                                                    $age = '';

                                                    if (!empty($birth_date_raw) && strtotime($birth_date_raw) !== false) {
                                                        $birth = new DateTime($birth_date_raw);
                                                        $today = new DateTime();
                                                        $age = $today->diff($birth)->y;
                                                    }



                                                    // ... (変換処理などはそのまま) ...
                                                    $participation_map = [
                                                        'New_Individual'      => '初回',
                                                        'Enrolled_Individual' => '塾生',
                                                        'Corporate'           => '法人',
                                                        'Organization'        => '団体',
                                                    ];
                                                    $participation_type = $participation_map[$participant['participation_type'] ?? ''] ?? ($participant['participation_type'] ?? '');

                                                    $alumni_map = ['Yes' => '卒業生', 'No'  => '卒業生でない'];
                                                    $is_alumni = $alumni_map[$participant['is_alumni'] ?? ''] ?? ($participant['is_alumni'] ?? '');

                                                    $attendance_map = ['online'  => 'オンライン', 'face' => '対面', 'onsite'  => '対面'];
                                                    $attendance_type = $attendance_map[$participant['attendance_type'] ?? ''] ?? ($participant['attendance_type'] ?? '');
                                                ?>
                                                    <div class="kiin-participant-item" style="display:flex;justify-content:space-between;align-items:center;gap:20px;flex-wrap:wrap;">





                                                        <div style="display:flex;align-items:flex-start;gap:8px;flex-wrap:nowrap;width:100%;font-size:0.92em;">

                                                            <!-- 氏名 -->
                                                            <div style="width:140px;">

                                                                <?php
                                                                echo "<strong>" . esc_html($participant['full_name'] ?? '') . "</strong>";

                                                                if (isset($age) && $age !== '') {
                                                                    echo esc_html("（" . $age . "歳）");
                                                                } else {
                                                                    echo esc_html("（---歳）");
                                                                }
                                                                ?>

                                                            </div>

                                                            <!-- 居住地 -->
                                                            <div style="width:200px;">

                                                                <?php if (!empty($participant['prefecture'])): ?>
                                                                    居住地：<?= esc_html($participant['prefecture']) ?>
                                                                <?php endif; ?>

                                                            </div>

                                                            <!-- 職業 -->
                                                            <div style="width:140px;">

                                                                <?php if (!empty($participant['current_occupation'])): ?>
                                                                    職業：<?= esc_html($participant['current_occupation']) ?>
                                                                <?php endif; ?>

                                                            </div>

                                                            <!-- 参加区分 -->
                                                            <div style="width:100px;">

                                                                <?php echo esc_html($participation_type); ?>

                                                                <?php if (!empty($participant['corporate_name'])): ?>

                                                                    <div style="font-size:0.82em;color:#666;margin-top:2px;line-height:1.4;">
                                                                        <?php echo esc_html($participant['corporate_name']); ?>
                                                                    </div>

                                                                <?php endif; ?>

                                                            </div>

                                                            <!-- 卒業生 -->
                                                            <div style="width:160px;">
                                                                <?php echo esc_html($is_alumni); ?>
                                                            </div>

                                                            <!-- メール -->
                                                            <div style="width:240px;word-break:break-all;">
                                                                <?php echo esc_html($participant['email'] ?? ''); ?>
                                                            </div>

                                                            <!-- 参加形式 -->
                                                            <div style="width:90px;">
                                                                <?php echo esc_html($attendance_type); ?>
                                                            </div>

                                                        </div>





                                                        <div style="width:100%; margin-top:12px; line-height:1.8; word-break:break-word; overflow-wrap:anywhere;">

                                                            <div style="margin-bottom:10px;">
                                                                <strong>受講理由：</strong><br>
                                                                <?php echo nl2br(esc_html($participant['reason_for_participation'] ?? '')); ?>
                                                            </div>

                                                            <div style="margin-bottom:10px;">
                                                                <strong>講師からのコメント：</strong><br>
                                                                <?php echo nl2br(esc_html($participant['comment'] ?? '')); ?>
                                                            </div>




                                                            <div style="margin-bottom:10px;">
                                                                <strong>レポートの評価：</strong>
                                                                <?php echo esc_html($participant['report_status'] ?? '未提出'); ?>




                                                                <?php if (!empty($participant['student_assignment'])): ?>

                                                                    　<a
                                                                        class="kiin-btn kiin-btn--secondary kiin-btn--sm"
                                                                        href="<?php echo esc_url(home_url($participant['student_assignment'])); ?>"
                                                                        target="_blank"
                                                                        rel="noopener noreferrer">
                                                                        提出ファイルを開く
                                                                    </a>

                                                                <?php endif; ?>
                                                            </div>

                                                            <div class="kiin-action-buttons">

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
                                                                        value="<?php echo intval($participant['user_id']); ?>">

                                                                    <button
                                                                        type="submit"
                                                                        class="kiin-btn kiin-btn--secondary">
                                                                        科目修了判定結果確認
                                                                    </button>

                                                                </form>

                                                                <?php if (!empty($participant['certificate_sent_date'])): ?>

                                                                    <p>
                                                                        科目修了判定結果発行日：
                                                                        <?php echo esc_html(date('Y-m-d', strtotime($participant['certificate_sent_date']))); ?>
                                                                    </p>

                                                                <?php else: ?>

                                                                    <button
                                                                        type="button"
                                                                        class="kiin-btn kiin-btn--deposit kiin-issue-certificate-btn"
                                                                        data-participant-id="<?php echo intval($participant['id']); ?>">
                                                                        科目修了判定結果発行
                                                                    </button>

                                                                <?php endif; ?>

                                                            </div>



                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <p>受講者はいません。</p>
                                            <?php endif; ?>
                                        </div> <!-- .kiin-participant-area end -->
                                    </div> <!-- #course-wrap-... end -->
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            <?php else: ?>

                <p>講座がありません。</p>

            <?php endif; ?>

        </main>

    </div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {

        const detailButtons = document.querySelectorAll(
            '.kiin-detail-button'
        );

        detailButtons.forEach(function(button) {

            button.addEventListener('click', function() {

                const targetId = button.dataset.target;

                const target = document.getElementById(targetId);

                if (!target) {
                    return;
                }

                target.style.display = 'block';

            });

        });

        const closeButtons = document.querySelectorAll(
            '.kiin-close-button'
        );

        closeButtons.forEach(function(button) {

            button.addEventListener('click', function() {

                const targetId = button.dataset.target;

                const target = document.getElementById(targetId);

                if (!target) {
                    return;
                }

                target.style.display = 'none';

            });

        });

    });
</script>

<?php get_footer(); ?>