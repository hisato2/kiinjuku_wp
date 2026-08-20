<?php

/**
 * Template: Kiin Admin Student List
 * URL: /kiin-admin-course-list
 *
 * 目的：
 * - student_list を基点とした受講者管理一覧
 * - フルネーム表示
 * - 請求書／領収書の「要求状況」「作成・送付状況」を可視化
 * - 管理者が漏れを防ぐための一覧
 *
 * ※ 詳細画面（受講講座・入金状況）は後から実装
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$edit_year = (int)($_SESSION['edit_year'] ?? 0);

global $wpdb;

/* =========================
 * 認証チェック
 * ========================= */
if (empty($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? home_url('/');
    wp_safe_redirect(home_url('/kiin-login-member'));
    exit;
}

/* =========================
 * パラメータの取得・サニタイズ
 * ========================= */
$keyword     = isset($_GET['keyword']) ? sanitize_text_field(wp_unslash($_GET['keyword'])) : '';
$type_filter = isset($_GET['type'])    ? sanitize_text_field(wp_unslash($_GET['type']))    : '';

/* =========================
 * WHERE 条件とプレースホルダー用引数の組み立て
 * ========================= */
$whereParts = [];
$queryArgs  = []; // SQL引数を格納する配列

// 1. 管理者（is_admin = 'Yes'）は一覧に出さない
$whereParts[] = "(sl.is_admin IS NULL OR sl.is_admin <> 'Yes')";

// 2. 氏名キーワード（曖昧検索）
if ($keyword !== '') {
    $whereParts[] = "(sl.last_name LIKE %s OR sl.first_name LIKE %s)";
    $like = '%' . $wpdb->esc_like($keyword) . '%';
    $queryArgs[] = $like;
    $queryArgs[] = $like;
}

// 3. participation_type 絞り込み
$allowed_types = ['New_Individual', 'Enrolled_Individual', 'Corporate', 'Organization'];
if (in_array($type_filter, $allowed_types, true)) {
    $whereParts[] = "sl.participation_type = %s";
    $queryArgs[] = $type_filter;
}

// すべての条件を AND で結合して WHERE 句を生成
$whereSql = $whereParts ? 'WHERE ' . implode(' AND ', $whereParts) : '';


/* =========================
 * データ一覧の取得
 * ========================= */
$sql = "
    SELECT
        sl.id,
        sl.last_name,
        sl.first_name,
        sl.email,
        sl.participation_type,
        sl.is_alumni,
        sl.invoice_request,
        sl.invoice_link,
        sl.invoice_sent_date,
        sl.receipt_request,
        sl.receipt_link,
        sl.receipt_sent_date,
        sl.corporate_code,
        cl.corporate_name AS joined_corporate_name
    FROM student_list sl
    LEFT JOIN corporate_list cl ON sl.corporate_code = cl.corporate_code
    {$whereSql}
    ORDER BY sl.last_name ASC, sl.first_name ASC
";



// プレースホルダーと引数を安全に結合してSQLを実行
$sqlPrepared = !empty($queryArgs) ? $wpdb->prepare($sql, $queryArgs) : $sql;
$rows = $wpdb->get_results($sqlPrepared, ARRAY_A);

/* =========================
 * 総件数の取得（SQLを使わず、配列の要素数を直接カウント）
 * ========================= */
$total = is_array($rows) ? count($rows) : 0;


/* =========================
 * 表示
 * ========================= */
get_header();
$nav = get_template_directory() . '/templates/parts/mypage-nav.php';
if (file_exists($nav)) {
    include $nav;
}
?>

<div class="site-wrapper">
    <div class="kiin-admin-container">
        <main class="admin-learner-list">

            <header class="admin-toolbar admin-toolbar--stacked">
                <h2>
                    受講者一覧
                    <small style="font-weight:normal;color:#64748b;">
                        （<?php echo number_format($total); ?>件）
                    </small>
                </h2>

                <!-- 検索フォーム -->
                <section class="admin-panel">
                    <form method="get" action="" class="filters">
                        <!-- キーワード検索時も現在の区分（type）を維持する -->
                        <?php if ($type_filter !== ''): ?>
                            <input type="hidden" name="type" value="<?php echo esc_attr($type_filter); ?>">
                        <?php endif; ?>

                        <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;">
                            <label style="display:flex;align-items:center;gap:8px;">
                                <span style="min-width:80px;">キーワード</span>
                                <input
                                    type="text"
                                    name="keyword"
                                    value="<?php echo esc_attr($keyword); ?>"
                                    placeholder="例：田中"
                                    class="input input--md"
                                    style="width:240px;margin-top:1.0rem;">
                            </label>

                            <button type="submit" class="kiin-btn kiin-btn--primary">
                                再表示
                            </button>

                            <a class="kiin-btn kiin-btn--danger2" href="<?php echo esc_url(strtok($_SERVER['REQUEST_URI'], '?')); ?>">
                                リセット
                            </a>
                        </div>
                    </form>
                </section>
            </header>

            <span class="spacer-md"></span>

            <!-- 区分絞り込みボタン -->
            <section class="table-wrap">
                <div style="margin-bottom:20px; display:flex; gap:10px; flex-wrap:wrap; align-items: center;">

                    <!-- 「全体」ボタン（typeパラメータを消して初期状態に戻すためのリンク） -->
                    <?php
                    $all_url = remove_query_arg('type');
                    ?>
                    <a href="<?php echo esc_url($all_url); ?>" class="button <?php echo $type_filter === '' ? 'active' : ''; ?>" style="text-decoration: none; text-align: center;">
                        全体
                    </a>

                    <!-- その他の区分ボタン -->
                    <form method="get" action="" style="display:flex; gap:10px; margin:0;">
                        <?php if ($keyword !== ''): ?>
                            <input type="hidden" name="keyword" value="<?php echo esc_attr($keyword); ?>">
                        <?php endif; ?>

                        <button type="submit" name="type" value="New_Individual" class="kiin-btn kiin-btn--sm kiin-btn--primary <?php echo $type_filter === 'New_Individual' ? 'active' : ''; ?>">
                            初回
                        </button>
                        <button type="submit" name="type" value="Enrolled_Individual" class="kiin-btn  kiin-btn--sm kiin-btn--primary <?php echo $type_filter === 'Enrolled_Individual' ? 'active' : ''; ?>">
                            塾生
                        </button>
                        <button type="submit" name="type" value="Corporate" class="kiin-btn  kiin-btn--sm kiin-btn--primary <?php echo $type_filter === 'Corporate' ? 'active' : ''; ?>">
                            法人
                        </button>
                        <button type="submit" name="type" value="Organization" class="kiin-btn  kiin-btn--sm kiin-btn--primary <?php echo $type_filter === 'Organization' ? 'active' : ''; ?>">
                            団体
                        </button>
                    </form>
                </div>

                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ログイン</th>
                            <th>選択</th>
                            <th>氏名</th>
                            <th>メール</th>
                            <th>受講区分</th>
                            <th>法人名</th>
                            <th>本学学生区分</th>
                            <th>請求書要求</th>
                            <th>請求書作成・送付</th>
                            <th>領収書要求</th>
                            <th>領収書作成・送付</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr>
                                <td colspan="10">該当データがありません。</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($rows as $r): ?>
                                <?php
                                $fullName = trim(($r['last_name'] ?? '') . ' ' . ($r['first_name'] ?? ''));

                                $invoiceRequested = !empty($r['invoice_request']);
                                $invoiceSent      = !empty($r['invoice_sent_date']);


                                $receiptRequested = !empty($r['receipt_request']);
                                $receiptSent      = !empty($r['receipt_sent_date']);

                                // 受講区分変換
                                $participation_map = [
                                    'New_Individual'      => '初回',
                                    'Enrolled_Individual' => '塾生',
                                    'Corporate'           => '法人',
                                    'Organization'        => '団体',
                                ];
                                $participation_type = $participation_map[$r['participation_type'] ?? ''] ?? ($r['participation_type'] ?? '');

                                // 本学学生区分変換
                                $alumni_map = [
                                    'Yes' => '卒業生',
                                    'No'  => '卒業生でない',
                                ];
                                $is_alumni = $alumni_map[$r['is_alumni'] ?? ''] ?? ($r['is_alumni'] ?? '');
                                ?>
                                <tr>


                                    <td>
                                        <a
                                            href="<?php echo esc_url(
                                                        home_url(
                                                            '/admin_login/?email=' .
                                                                urlencode($r['email'])
                                                        )
                                                    ); ?>"
                                            target="_blank" class="kiin-btn kiin-btn--primary kiin-btn--sm">マイページ</a>

                                    </td>





                                    <td>
                                        <a href="<?php echo esc_url(home_url('/learner-detail?user_id=' . (int)$r['id'])); ?>" class="kiin-btn kiin-btn--secondary kiin-btn--sm" style="display:inline-block;">
                                            受講者詳細
                                        </a>
                                    </td>


                                    <td><?php echo esc_html($fullName); ?></td>
                                    <td><?php echo esc_html($r['email'] ?? ''); ?></td>
                                    <td><?php echo esc_html($participation_type); ?></td>
                                    <td><?php echo esc_html($r['joined_corporate_name'] ?? '-'); ?></td>
                                    <td><?php echo esc_html($is_alumni); ?></td>
                                    
                                    <td><?php echo esc_html($r['receipt_request'] ?? ''); ?></td>
                                    <td>
                                        <?php if (($r['receipt_request'] ?? '') === '要求'): ?>
                                            <?php echo $receiptSent ? '送付済' : '未作成'; ?>
                                            <?php if ($receiptSent): ?>
                                                <div style="font-size:.85em;color:#64748b;">
                                                    <?php echo esc_html($r['receipt_sent_date']); ?>
                                                </div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                
                                    <td><?php echo esc_html($r['invoice_request'] ?? ''); ?></td>
                                    <td>
                                        <?php if (($r['invoice_request'] ?? '') === '要求'): ?>
                                            <?php echo $invoiceSent ? '送付済' : '未作成'; ?>
                                            <?php if ($invoiceSent): ?>
                                                <div style="font-size:.85em;color:#64748b;">
                                                    <?php echo esc_html($r['invoice_sent_date']); ?>
                                                </div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                
                                
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>
        </main>
    </div>
</div>

<script>
    function updateYear() {
        const yearSelect = document.getElementById('year-select');
        if (!yearSelect) return;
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

<?php get_footer(); ?>