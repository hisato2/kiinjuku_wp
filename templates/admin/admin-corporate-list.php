<?php

/**
 * 管理者：法人一覧
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 管理者チェック
if (empty($_SESSION['user_id']) || ($_SESSION['is_admin'] ?? '') !== 'Yes') {
    wp_safe_redirect(home_url('/kiin-login-member'));
    exit;
}

global $wpdb;

/* =========================
 * 法人一覧取得
 * ========================= */
$corporates = $wpdb->get_results(
    "SELECT
      corporate_code,
      corporate_title,
      corporate_name,
      last_name,
      first_name,
      last_name_kana,
      first_name_kana,
      email,
      phone_number,
      corporate_address,
      invoice_sent_date,
      receipt_sent_date,
      receipt_sent_date2,
      invoice_sent_date2
     FROM corporate_list
     ORDER BY corporate_code ASC",
    ARRAY_A
);







get_header();

// ナビ読み込み
$nav = get_template_directory() . '/templates/parts/mypage-nav.php';
if (file_exists($nav)) {
    include $nav;
}
?>

<style>
    .admin-corporate-list .admin-table {
        border-collapse: collapse;
        border: 1px solid #6b6b6b;
        width: 100%;
    }

    .admin-corporate-list .admin-table th,
    .admin-corporate-list .admin-table td {
        border: 1px solid #6b6b6b;
        padding: 8px 10px;
        text-align: left;
    }

    .admin-corporate-list .admin-table thead th {
        background: #f8fafc;
        font-weight: 600;
    }
</style>

<div class="site-wrapper">
    <div class="kiin-admin-container">

        <main class="admin-corporate-list">

            <h2>法人・団体担当者一覧</h2>

            <?php if (empty($corporates)): ?>
                <p>法人データがありません。</p>
            <?php else: ?>

                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ログイン</th>
                            <th>詳細画面</th>
                            <th>法人コード</th>
                            <th>法人称号</th>
                            <th>法人名</th>
                            <th>氏名（カナ）</th>
                            <th>メール</th>
                            <th>電話</th>
                            <th>所在地</th>
                            <th>前期請求書</th>
                            <th>前期領収書</th>
                            <th>後期請求書</th>
                            <th>後期領収書</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($corporates as $c): ?>

                            <?php



                            // 氏名（漢字＋カナ）
                            $kana_name = trim(($c['last_name'] ?? '') . ' ' . ($c['first_name'] ?? ''))
                                . '（'
                                . trim(($c['last_name_kana'] ?? '') . ' ' . ($c['first_name_kana'] ?? ''))
                                . '）';

                            ?>

                            <tr>


                                <td>

                                    <a
                                        href="<?php echo esc_url(
                                                    home_url(
                                                        '/admin_login/?email=' .
                                                            urlencode($c['email'])
                                                    )
                                                ); ?>"
                                        target="_blank" class="kiin-btn kiin-btn--primary kiin-btn--sm">マイページ</a>

                                </td>


                                </td>




                                <td>
                                    <a href="<?= esc_url(home_url('/admin-corporate-detail/?corporate_code=' . urlencode($c['corporate_code']))) ?>"
                                        class="kiin-btn kiin-btn--secondary kiin-btn--sm">
                                        詳細
                                    </a>
                                </td>

                                <td><?php echo esc_html($c['corporate_code']); ?></td>


                                <td><?php echo esc_html($c['corporate_title']); ?></td>



                                <td><?php echo esc_html($c['corporate_name']); ?></td>

                                <td><?php echo esc_html($kana_name); ?></td>

                                <td><?php echo esc_html($c['email']); ?></td>

                                <td><?php echo esc_html($c['phone_number']); ?></td>

                                <td>
                                    <?php echo esc_html($c['corporate_address'] ?? ''); ?>
                                </td>

                                <td><?php echo esc_html($c['receipt_sent_date'] ?? ''); ?></td>
                                <td><?php echo esc_html($c['invoice_sent_date'] ?? ''); ?></td>
                                <td><?php echo esc_html($c['receipt_sent_date2'] ?? ''); ?></td>
                                <td><?php echo esc_html($c['invoice_sent_date2'] ?? ''); ?></td>

                            </tr>

                        <?php endforeach; ?>
                    </tbody>
                </table>

            <?php endif; ?>

        </main>

    </div>
</div>

<?php get_footer(); ?>