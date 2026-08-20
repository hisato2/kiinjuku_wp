<?php
require_once get_template_directory() . '/modules/Database.php';
global $wpdb;
session_start();

if (!isset($_SESSION['user_id'])) {
    wp_safe_redirect(home_url('/kiin-login-member'));
    exit;
}

// ─────────────── 更新処理 ───────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'], $_POST['column'], $_POST['value'])) {
    ob_start();
    ob_clean();
    header('Content-Type: text/plain; charset=UTF-8');

    $id = intval($_POST['id']);
    $column = sanitize_text_field($_POST['column']);
    $value = sanitize_text_field($_POST['value']);
    $allowed_columns = ['is_admin', 'participation_type', 'corporate_code', 'is_alumni'];

    if (in_array($column, $allowed_columns, true)) {
        $result = $wpdb->update('student_list', [$column => $value], ['id' => $id]);
        if ($result !== false) {
            echo 'OK';
        } else {
            echo 'DB_UPDATE_FAILED';
        }
    } else {
        echo 'INVALID_COLUMN';
    }

    ob_end_flush();
    exit;
}

// ─────────────── データ取得 ───────────────
$students = $wpdb->get_results("
    SELECT id, is_admin, participation_type, corporate_code, last_name,first_name, email, is_alumni, birth_date
    FROM student_list
", ARRAY_A);


// デバッグ出力
error_log("会員取得: " . count($students) . "件");




?>

<?php get_header(); ?>

<?php
$nav = get_template_directory() . '/templates/parts/mypage-nav.php';
if (file_exists($nav)) { include $nav; }
?>

<div class="site-wrapper">
    <div class="kiin-admin-container">
        <main>
          
  <h2>会員リスト</h2>
            <div class="member-table-wrapper">
              
                <table>
                    <thead>
                        <tr>
                            <th width="200px">氏名</th>
                            <th width="100px">管理者</th>
                            <th width="200px">区分</th>
                            <th width="150px">法人・団体コード</th>
                            <th width="350px">メール</th>
                            <th width="100px">卒業生</th>
                            <th>生年月日</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($students)): ?>
                        <tr><td colspan="7">※ データが存在しません。</td></tr>
                    <?php else: ?>
                        <?php foreach ($students as $s): ?>
                        <tr>
    <td class="td_set"><?= esc_html($s['last_name'] . $s['first_name']) ?></td>
    <td class="td_set"><?= esc_html($s['is_admin']) ?></td>
    <td class="td_set"><?= esc_html($s['participation_type']) ?></td>
    <td class="td_set"><?= esc_html($s['corporate_code']) ?></td>
    <td class="td_set"><?= esc_html($s['email']) ?></td>
    <td class="td_set"><?= esc_html($s['is_alumni']) ?></td>
    <td class="td_set"><?= esc_html($s['birth_date']) ?></td>
</tr>

                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</div>

<?php get_footer(); ?>

<style>
.member-table-wrapper table {
    margin: 0 auto;
    border-collapse: collapse;
    width: 90%;
}
.member-table-wrapper th,
.member-table-wrapper td {
    border: 1px solid #ccc;
    text-align: center;
}
.member-table-wrapper th {
    background-color: #f5f5f5;
    font-weight: bold;
}
.member-table-wrapper tr:nth-child(even) {
    background-color: #fafafa;
}
.member-table-wrapper tr:hover {
    background-color: #eaeaea;
}
.height_set {
    padding: 0px 16px !important;
    margin-bottom: 0px !important;
}
.td_set {
    height: 40px;
    vertical-align: middle !important;
    text-align: left !important;
    padding-left: 1rem;
}
</style>

<script>
function updateValue(id, column, value) {
    const formData = new FormData();
    formData.append('id', id);
    formData.append('column', column);
    formData.append('value', value);

    fetch(location.href, {
        method: 'POST',
        body: formData
    })
    .then(res => res.text())
    .then(msg => {
        if (msg.trim() !== 'OK') {
            alert('更新に失敗しました: ' + msg);
        }
    })
    .catch(err => {
        console.error('通信エラー：', err);
        alert('通信エラーが発生しました');
    });
}
</script>
