<?php
/**
 * Template: Admin Zoom URL Editor (一括保存対応版)
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }

global $wpdb;

/** ▼ 管理者チェック */
$isAdmin = (($_SESSION['is_admin'] ?? 'No') === 'Yes');
if (!$isAdmin) {
    wp_safe_redirect(home_url('/'));
    exit;
}

/** ▼ 年度 */
$edit_year = $_SESSION['edit_year'] ?? date('Y');

/** ▼ 保存処理（全件一括） */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['zoom_bulk_save'])) {

    check_admin_referer('zoom_bulk_update', 'zoom_nonce');

    // POST の zoom_url が配列で来る
    $zoom_data = $_POST['zoom_url'] ?? [];

    foreach ($zoom_data as $code => $url) {

        $clean_code = sanitize_text_field($code);
        $clean_url  = trim(sanitize_text_field($url));

        // 年度とコードで更新
        $wpdb->update(
            'courses',
            ['zoom_url' => $clean_url],
            ['year' => $edit_year, 'code' => $clean_code],
            ['%s'],
            ['%d', '%s']
        );
    }

    wp_safe_redirect($_SERVER['REQUEST_URI']);
    exit;
}

/** ▼ 講座一覧取得 */
$courses = $wpdb->get_results(
    $wpdb->prepare("
        SELECT id, year, code, title, zoom_url
        FROM courses
        WHERE year = %d
        ORDER BY code ASC
    ", $edit_year),
    ARRAY_A
);

get_header();

/** マイページナビ */
$nav = get_template_directory() . '/templates/parts/mypage-nav.php';
if (file_exists($nav)) { include $nav; }
?>

<style>
.zoom-wrapper {
    border: 2px solid #cbd5e1;
    border-radius: 8px;
    padding: 20px;
    background: #f1f5f9;
    margin-bottom: 30px;
}
.zoom-item {
    margin-bottom: 18px;
    padding: 10px 0;
    border-bottom: 1px solid #e2e8f0;
}
.zoom-title {
    font-weight: bold;
    margin-bottom: 6px;
    font-size: 17px;
}
.zoom-input {
    width: 100%;
    padding: 7px;
    font-size: 15px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
}
.zoom-save-btn {
    margin-top: 20px;
    padding: 8px 20px;
    background: #2563eb;
    color: #fff;
    border: none;
    border-radius: 6px;
    cursor: pointer;
}
.zoom-save-btn:hover {
    background: #1e40af;
}
</style>

<div class="site-wrapper">
    <div class="kiin-container">




        <main>

  <?php include get_template_directory() . '/templates/parts/edit_year_change.php'; ?>


            <h2>Zoom URL 管理（<?= esc_html($edit_year) ?>年度）</h2>
            <p>年度と講座コードで Zoom URL を管理します。</p>

            <?php if (empty($courses)): ?>
                <p>講座がありません。</p>
            <?php else: ?>

            <!-- ▼ 全体をひとつの箱で囲む -->
            <form method="post">
                <?php wp_nonce_field('zoom_bulk_update', 'zoom_nonce'); ?>

                <div class="zoom-wrapper">

                    <?php foreach ($courses as $c): ?>
                        <div class="zoom-item">

                            <!-- 1行目：コード＋タイトル -->
                            <div class="zoom-title">
                                <?= esc_html($c['code']) ?> ： <?= esc_html($c['title']) ?>
                            </div>

                            <!-- 2行目：URL 入力欄 -->
                            <input
                                type="text"
                                name="zoom_url[<?= esc_attr($c['code']) ?>]"
                                class="zoom-input"
                                placeholder="https://us05web.zoom.us/..."
                                value="<?= esc_attr($c['zoom_url'] ?? '') ?>"
                            >
                        </div>
                    <?php endforeach; ?>

                </div>




                <p style="text-align:center; margin-top:18px;">
                <!-- 一括保存 -->
                <button type="submit" name="zoom_bulk_save" class="kiin-btn kiin-btn--primary">
                    一括保存する
                </button>
                </p>



            </form>

            <?php endif; ?>

        </main>
    </div>
</div>

<span class="spacer-md"></span>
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


