# kiin-notice-mail.php（完全差し替え版）

```php
<?php
/**
 * Template Name: 講座お知らせメール送信
 */




if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

global $wpdb;

if (!isset($_SESSION['edit_year'])) {
    $_SESSION['edit_year'] = (int)date('Y');
}

$edit_year = intval($_SESSION['edit_year']);

$sort = isset($_GET['sort'])
    ? sanitize_key($_GET['sort'])
    : 'date';

$order_by = ($sort === 'code')
    ? 'c.code ASC'
    : 'c.date ASC';

$courses = $wpdb->get_results(
    $wpdb->prepare(
        "
        SELECT
            c.*,

            COALESCE(cp_summary.online_count, 0) AS online_count,
            COALESCE(cp_summary.onsite_count, 0) AS onsite_count,
            COALESCE(cp_summary.total_count, 0) AS total_count

        FROM courses c

        LEFT JOIN (
            SELECT
                course_code,
                fiscal_year,

                SUM(
                    CASE
                        WHEN attendance_type = 'online'
                        OR attendance_type = 'オンライン'
                        THEN 1
                        ELSE 0
                    END
                ) AS online_count,

                SUM(
                    CASE
                        WHEN attendance_type = 'online'
                        OR attendance_type = 'オンライン'
                        THEN 0
                        ELSE 1
                    END
                ) AS onsite_count,

                COUNT(id) AS total_count

            FROM course_participation

            WHERE cancellation_date IS NULL
               OR cancellation_date = ''

            GROUP BY course_code, fiscal_year
        ) cp_summary
            ON cp_summary.course_code = c.code
            AND cp_summary.fiscal_year = c.year

        WHERE c.year = %d

        ORDER BY {$order_by}
        ",
        $edit_year
    ),
    ARRAY_A
);

get_header();
?>

<style>
.kiin-notice-wrapper {
    width: 100%;
}

.kiin-notice-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 24px;
}

.kiin-notice-table th,
.kiin-notice-table td {
    border: 1px solid #ddd;
    padding: 12px;
    vertical-align: middle;
}

.kiin-notice-table th {
    background: #f5f5f5;
    font-weight: bold;
}

.kiin-notice-course {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.kiin-notice-code {
    color: #fff;
    padding: 6px 12px;
    border-radius: 6px;
    font-weight: bold;
}

.kiin-notice-title {
    font-weight: bold;
    font-size: 1rem;
}

.kiin-notice-send-btn {
    border: none;
    background: var(--congress-title);
    color: #fff;
    padding: 10px 16px;
    border-radius: 6px;
    cursor: pointer;
}

.kiin-notice-send-btn:hover {
    opacity: 0.9;
}

.kiin-notice-send-btn:disabled {
    background: #aaa;
    cursor: not-allowed;
}

.kiin-notice-message {
    margin-top: 20px;
    padding: 14px 18px;
    border-radius: 6px;
    display: none;
}

.kiin-notice-message.success {
    display: block;
    background: #e6f4ea;
    border: 1px solid #b7e1b0;
    color: #1e8e3e;
}

.kiin-notice-message.error {
    display: block;
    background: #fdecea;
    border: 1px solid #f5c2c0;
    color: #d93025;
}

@media screen and (max-width: 768px) {

    .kiin-notice-table,
    .kiin-notice-table thead,
    .kiin-notice-table tbody,
    .kiin-notice-table tr,
    .kiin-notice-table th,
    .kiin-notice-table td {
        display: block;
        width: 100%;
    }

    .kiin-notice-table thead {
        display: none;
    }

    .kiin-notice-table tr {
        border: 1px solid #ddd;
        margin-bottom: 20px;
        padding: 10px;
    }

    .kiin-notice-table td {
        border: none;
        padding: 8px 0;
    }

    .kiin-notice-table td::before {
        content: attr(data-label);
        display: block;
        font-weight: bold;
        margin-bottom: 4px;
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

            <div style="margin-bottom:20px; text-align:right;">

                <a
                    class="kiin-btn kiin-btn--deposit kiin-btn--sm"
                    href="<?php echo esc_url(add_query_arg('sort', 'date')); ?>"
                >
                    日付順
                </a>

                <a
                    class="kiin-btn kiin-btn--deposit kiin-btn--sm"
                    href="<?php echo esc_url(add_query_arg('sort', 'code')); ?>"
                >
                    コード順
                </a>

            </div>

            <h2>講座お知らせメール送信</h2>

            <div
                id="kiinNoticeMailMessage"
                class="kiin-notice-message"
            ></div>

            <?php if (!empty($courses)): ?>

                <table class="kiin-notice-table">

                    <thead>
                        <tr>
                            <th>講座コード / タイトル</th>
                            <th>日付</th>
                            <th>時間</th>
                            <th>人数</th>
                            <th>送信</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($courses as $course): ?>

                        <?php
                        $course_id = intval($course['id'] ?? 0);

                        $code = (string)($course['code'] ?? '');
                        $title = (string)($course['title'] ?? '');
                        $date = (string)($course['date'] ?? '');

                        $time_slot = (string)($course['time_slot'] ?? '');
                        $lecture_time = (string)($course['lecture_time'] ?? '');

                        $online_count = intval($course['online_count'] ?? 0);
                        $onsite_count = intval($course['onsite_count'] ?? 0);
                        $total_count = intval($course['total_count'] ?? 0);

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

                        $is_past = false;

                        if ($date !== '' && strtotime($date) !== false) {

                            $today = date('Y-m-d');

                            $course_date = date(
                                'Y-m-d',
                                strtotime($date)
                            );

                            $is_past = ($today > $course_date);
                        }
                        ?>

                        <tr>

                            <td data-label="講座">

                                <div class="kiin-notice-course">

                                    <div
                                        class="kiin-notice-code"
                                        style="background: var(<?php echo esc_attr($set_color); ?>);"
                                    >
                                        <?php echo esc_html($code); ?>
                                    </div>

                                    <div
                                        class="kiin-notice-title"
                                        style="color: var(<?php echo esc_attr($set_color); ?>);"
                                    >
                                        <?php echo esc_html($title); ?>
                                    </div>

                                </div>

                            </td>

                            <td data-label="日付">
                                <?php echo esc_html($date); ?>
                            </td>

                            <td data-label="時間">
                                <?php
                                echo esc_html(
                                    trim($time_slot . ' ' . $lecture_time)
                                );
                                ?>
                            </td>

                            <td data-label="人数">

                                対面 <?php echo esc_html($onsite_count); ?>人
                                <br>
                                オンライン <?php echo esc_html($online_count); ?>人
                                <br>
                                計 <?php echo esc_html($total_count); ?>人

                            </td>

                            <td data-label="送信">

                            <button
                                type="button"
                                class="kiin-notice-send-btn"

                                data-course-code="<?php echo esc_attr($code); ?>"
                                data-fiscal-year="<?php echo esc_attr($edit_year); ?>"
                                data-course-title="<?php echo esc_attr($title); ?>"
                                data-course-date="<?php echo esc_attr($date); ?>"
                                data-lecture-time="<?php echo esc_attr(trim($time_slot . ' ' . $lecture_time)); ?>"
                                data-zoom-url="<?php echo esc_attr($course['zoom_url'] ?? ''); ?>"

                                <?php disabled($is_past || $total_count === 0); ?>
                            >
                                お知らせ送信
                            </button>
                                                            <?php if ($is_past): ?>

                                    <div style="margin-top:8px; color:#d93025; font-size:0.85rem;">
                                        開講日を過ぎています
                                    </div>

                                <?php endif; ?>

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

document.addEventListener('DOMContentLoaded', function(){

    const buttons = document.querySelectorAll(
        '.kiin-notice-send-btn'
    );

    buttons.forEach(function(button){

        button.addEventListener('click', async function(){

            if (button.disabled) {
                return;
            }

            button.disabled = true;

            button.textContent = '送信中...';

            try {

                const formData = new FormData();

                formData.append(
                    'action',
                    'kiin_send_course_notice_mail'
                );

                formData.append(
                    'course_code',
                    button.dataset.courseCode
                );

                formData.append(
                    'fiscal_year',
                    button.dataset.fiscalYear
                );

                formData.append(
                    'course_title',
                    button.dataset.courseTitle
                );

                formData.append(
                    'course_date',
                    button.dataset.courseDate
                );

                formData.append(
                    'lecture_time',
                    button.dataset.lectureTime
                );

                formData.append(
                    'zoom_url',
                    button.dataset.zoomUrl
                );

                const response = await fetch(
                    "<?php echo esc_url(admin_url('admin-ajax.php')); ?>",
                    {
                        method: 'POST',
                        body: formData
                    }
                );

                const result = await response.json();

                if (result.success) {

                    alert(
                        '講座お知らせメールを送信しました。\n\n'
                        +
                        '講座名：'
                        +
                        button.dataset.courseTitle
                        +
                        '\n'
                        +
                        '送信人数：'
                        +
                        result.data.send_count
                        +
                        '名'
                    );

                } else {

                    alert(
                        result.data.message ||
                        '送信に失敗しました。'
                    );
                }

            } catch (error) {

                console.error(error);



                alert(
                    'ここで通信エラーが発生しました。'
                );

            } finally {

                button.disabled = false;

                button.textContent = 'お知らせ送信';

            }

        });

    });

});
</script>

<?php get_footer(); ?>