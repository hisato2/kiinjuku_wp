<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}



$edit_year = (int)$_SESSION['edit_year'];


global $wpdb;


if (!isset($_SESSION['user_id'])) {
    wp_safe_redirect(home_url('/kiin-login-member'));
    exit;
}


$table = 'instructor_list';


// POSTリクエスト処理（approval_status の更新）
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'], $_POST['value'])) {
    ob_start();
    ob_clean();
    header('Content-Type: text/plain; charset=UTF-8');

    $id = intval($_POST['id']);
    $value = sanitize_text_field($_POST['value']);
    $allowed_values = ['approved', 'pending'];

    if (in_array($value, $allowed_values, true)) {

        // 現在の状態取得
        $current = $wpdb->get_var(
            $wpdb->prepare("SELECT approval_status FROM instructor_list WHERE id = %d", $id)
        );

        // DB更新
        $wpdb->update($table, ['approval_status' => $value], ['id' => $id]);

        // 初回approvedのみメール送信
        if ($current !== 'approved' && $value === 'approved') {
            kiin_send_instructor_approval_email($id);
        }

        echo 'OK';
    } else {
        echo 'INVALID_VALUE';
    }


    ob_end_flush();
    exit;
}


// 年度ごとに取得
$instructors = $wpdb->get_results(
    $wpdb->prepare(
        "SELECT * FROM $table WHERE academic_year = %d",
        $edit_year
    ),
    ARRAY_A
);


?>

<?php get_header(); ?>



<style>
    .instructor-table-wrapper table {
        width: 95%;
        margin: 20px auto;
        border-collapse: collapse;
    }

    .instructor-table-wrapper th,
    .instructor-table-wrapper td {
        border: 1px solid #ccc;
        padding: 10px;
        text-align: center;
    }

    .instructor-table-wrapper td:nth-child(5),
    .instructor-table-wrapper td:nth-child(6),
    .instructor-table-wrapper td:nth-child(7) {
        text-align: left;
    }

    .instructor-table-wrapper th {
        background: #f0f0f0;
    }
</style>


<?php

/** マイページナビ（存在すれば） */

$nav = get_template_directory() . '/templates/parts/mypage-nav.php';
if (file_exists($nav)) {
    include $nav;
}
?>


<?php include get_template_directory() . '/templates/parts/edit_year_change.php'; ?>


<div class="site-wrapper">
    <div class="kiin-admin-container">
        <main>
            <h2>講師一覧</h2>
            <div class="instructor-table-wrapper">
                <table>
                    <tr>
                        <th>ログイン</th>
                        <th>年度</th>
                        <th>コースコード</th>
                        <th>氏名</th>
                        <th>ふりがな</th>
                        <th width="400px">所属</th>
                        <th>電話</th>
                        <th>メール</th>
                        <th>承認状態</th>
                    </tr>
                    <?php foreach ($instructors as $i): ?>
                        <tr>
                            <td>
                                <a
                                    href="<?php echo esc_url(
                                                home_url(
                                                    '/admin_login/?email=' .
                                                        urlencode($i['email'])
                                                )
                                            ); ?>"
                                    target="_blank" class="kiin-btn kiin-btn--primary kiin-btn--sm">マイページ</a>

                            </td>



                            <td><?= esc_html($i['academic_year']) ?></td>
                            <td><?= esc_html($i['course_code']) ?></td>

                            <td>
                                <?= esc_html($i['last_name'] ?? '') ?>
                                <?= esc_html($i['first_name'] ?? '') ?>
                            </td>
                            <td>
                                <?= esc_html($i['last_name_kana'] ?? '') ?>
                                <?= esc_html($i['first_name_kana'] ?? '') ?>
                            </td>

                            <td><?= esc_html($i['department']) ?></td>
                            <td><?= esc_html($i['phone']) ?></td>
                            <td><?= esc_html($i['email']) ?></td>
                            <td>
                                <select onchange="updateApprovalStatus(<?= $i['id'] ?>, this.value)">
                                    <option value="pending" <?= $i['approval_status'] === 'pending' ? 'selected' : '' ?>>pending</option>
                                    <option value="approved" <?= $i['approval_status'] === 'approved' ? 'selected' : '' ?>>approved</option>
                                </select>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        </main>
    </div>
</div>



<?php get_footer(); ?>

<script>
    function updateYear() {
        const yearSelect = document.getElementById('year-select');
        const year = yearSelect.value;

        yearSelect.disabled = true;

        const formData = new FormData();
        formData.append('action', 'set_edit_year');
        formData.append('edit_year', year);

        fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert('対象年度を ' + year + ' に更新しました');
                    location.reload();
                } else {
                    alert('更新に失敗しました');
                }
            })
            .finally(() => {
                yearSelect.disabled = false;
            });
    }
</script>





<script>
    function updateApprovalStatus(id, value) {

        const formData = new FormData();
        formData.append('id', id);
        formData.append('value', value);

        fetch(location.href, {
                method: 'POST',
                body: formData
            })
            .then(function(res) {
                return res.text();
            })
            .then(function(msg) {

                // ===== デバッグ表示 =====
                //console.log("▼サーバーからの返答");
                //console.log(msg);

                //alert(msg); // ← ここで画面に出る

                // ===== エラーチェック =====
                if (msg.trim() !== 'OK') {
                    console.error("エラー内容:", msg);
                }
            })
            .catch(function(err) {
                console.error('更新エラー：', err);
                alert('通信エラーが発生しました');
            });
    }
</script>