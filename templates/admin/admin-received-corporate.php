<?php

/**
 * Template: Admin Received Corporate
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}




$edit_year = (int)$_SESSION['edit_year'];
global $wpdb;

/* 認証 */
if (empty($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? home_url('/');
    wp_safe_redirect(home_url('/kiin-login-member'));
    exit;
}

if (isset($_GET['export_csv']) && $_GET['export_csv'] == '1') {

    global $wpdb;

    $corp_code = sanitize_text_field($_GET['corp'] ?? '');

    $filename = 'corporate_payment_' . $corp_code . "_" . date('Ymd_His') . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $fp = fopen('php://output', 'w');

    // UTF-8 BOM
    fwrite($fp, "\xEF\xBB\xBF");

    // ヘッダー
    fputcsv($fp, [
        '法人名',
        '名前',
        '申込講座',
        '受講料',
        '合計金額',
        '入金チェック',
        '未入金総額'
    ]);

    $sql = "
        SELECT
            cp.id,
            cp.corporate_code,
            cl.corporate_name,
            cp.full_name,
            cp.course_code,
            c.title AS course_title,
            c.course_fee,
            cp.payment_date,
            cp.cancellation_date
        FROM course_participation cp

        LEFT JOIN courses c
            ON cp.course_code = c.code
            AND cp.fiscal_year = c.year

        LEFT JOIN corporate_list cl
            ON cp.corporate_code = cl.corporate_code

        WHERE cp.participation_type = 'Corporate'
            AND cp.fiscal_year = %d
            AND cp.corporate_code = %s

        ORDER BY
            c.date ASC,
            cp.full_name ASC
    ";

    $results = $wpdb->get_results(
        $wpdb->prepare(
            $sql,
            $edit_year,
            $corp_code
        )
    );

    // 合計金額・未入金総額
    $total = 0;
    $unpaid_total = 0;

    foreach ($results as $row) {

        // キャンセルは集計対象外
        if (!empty($row->cancellation_date)) {
            continue;
        }

        $fee = (int)$row->course_fee;

        $total += $fee;

        if (empty($row->payment_date)) {
            $unpaid_total += $fee;
        }
    }

    $first = true;

    foreach ($results as $row) {

        fputcsv($fp, [

            $row->corporate_name,

            $row->full_name,

            $row->course_title,

            number_format((int)$row->course_fee),

            $first ? number_format($total) : '',

            !empty($row->payment_date)
                ? $row->payment_date
                : '未入金',

            $first ? number_format($unpaid_total) : ''

        ]);

        $first = false;
    }

    fclose($fp);
    exit;
}



/* POST: 入金処理 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_payment_ids'])) {
    $ids = array_filter(array_map('intval', explode(',', $_POST['bulk_payment_ids'])));
    if (!empty($ids)) {
        $today = current_time('Y-m-d');
        $place = implode(',', array_fill(0, count($ids), '%d'));
        $sql = "UPDATE course_participation 
            SET payment_date = %s 
            WHERE id IN ($place)";
        $wpdb->query($wpdb->prepare($sql, array_merge([$today], $ids)));
        wp_safe_redirect($_SERVER['REQUEST_URI']);
        exit;
    }
}

/* データ取得 */
$sql = "
SELECT
  cp.id,
  cp.corporate_code,
  cl.corporate_name AS corporate_name,
  cp.full_name,
  cp.course_code,
  c.title AS course_title,
  c.date AS course_date,
  c.course_fee,
  cp.payment_date,
  cp.cancellation_date,
  cp.fiscal_year
FROM course_participation cp
LEFT JOIN courses c
  ON cp.course_code = c.code
  AND cp.fiscal_year = c.year
LEFT JOIN corporate_list cl
  ON cp.corporate_code = cl.corporate_code
WHERE cp.participation_type = 'Corporate'
  AND cp.fiscal_year = %d
ORDER BY
  cp.corporate_code ASC,
  c.date ASC,
  cp.full_name ASC
";

$results = $wpdb->get_results($wpdb->prepare($sql, $edit_year));

/* グループ化 */
$grouped = [];



foreach ($results as $row) {

    $corp_key   = $row->corporate_code ?: '(未設定)';
    $course_key = $row->course_code . '|' . $row->course_date;



    
    if (!isset($grouped[$corp_key])) {
        $grouped[$corp_key] = [
            'corporate_name' => $row->corporate_name ?: '(名称不明)',
            'courses' => []
        ];
    }

    if (!isset($grouped[$corp_key]['courses'][$course_key])) {
        $grouped[$corp_key]['courses'][$course_key] = [
            'course_title' => $row->course_title,
            'course_code'  => $row->course_code,
            'course_date'  => $row->course_date,
            'course_fee'   => (int)$row->course_fee,
            'participants' => [],
            'payment_ids'  => [],
            'allPaid'      => true
        ];
    }

    $grouped[$corp_key]['courses'][$course_key]['participants'][] = [
        'id'                => $row->id,
        'full_name'         => $row->full_name,
        'payment_date'      => $row->payment_date,
        'cancellation_date' => $row->cancellation_date
    ];


    $grouped[$corp_key]['courses'][$course_key]['payment_ids'][] = $row->id;

    if (empty($row->payment_date)) {
        $grouped[$corp_key]['courses'][$course_key]['allPaid'] = false;
    }
}

/* =========================================================
 * ここから修正
 * corporate_list を最初に一括取得し、corporate_code をキーにインデックス化
 * 以後の表示判定・書類情報取得はこのインデックスだけを使う
 * ループ内で get_row() は使わない
 * ========================================================= */
$corporate_rows = $wpdb->get_results(
    "
  SELECT
    corporate_code,
    corporate_name,    
    invoice_request, invoice_link, invoice_sent_date,
    receipt_request, receipt_link, receipt_sent_date,
    invoice_request2, invoice_link2, invoice_sent_date2,
    receipt_request2, receipt_link2, receipt_sent_date2
  FROM corporate_list
  ",
    ARRAY_A
);

$corporate_index = [];

if (!empty($corporate_rows)) {
    foreach ($corporate_rows as $corp_row) {
        $index_code = $corp_row['corporate_code'] ?? '';
        if ($index_code === '') {
            continue;
        }
        $corporate_index[$index_code] = $corp_row;
    }
}

/* =========================================================
 * 表示対象の法人件数を別変数で集計
 * corporate_list に存在する法人だけ数える
 * $grouped の構造自体は変更しない
 * ========================================================= */
$visible_corporate_count = 0;

foreach ($grouped as $corp_code => $corp_data) {
    if (!isset($corporate_index[$corp_code])) {
        continue;
    }
    $visible_corporate_count++;
}

?>
<style>
    .corp-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: #f1f5f9;
        padding: 15px;
        border-radius: 8px;
        margin-top: 40px;
    }

    .corp-summary {
        display: flex;
        align-items: center;
        gap: 30px;
    }

    .unpaid strong {
        color: #dc2626;
        font-size: 18px;
    }

    .current-payment strong {
        color: #2563eb;
        font-size: 18px;
    }

    .btn-payment-submit {
        background: #2563eb;
        color: #fff;
        padding: 12px 20px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
    }

    .btn-payment-submit:disabled {
        background: #94a3b8;
        cursor: not-allowed;
    }

    .btn-payment-submit:hover:not(:disabled) {
        background: #1d4ed8;
    }
</style>

<style>
    /* テーブル全体のスタイル */
    .my-table {
        margin-left: 60px;
        /* 左側に30pxの余白 */
        margin-right: auto;
        /* 右側は自動（デフォルト） */
        border-collapse: collapse;
        /* 枠線の重ね合わせ */
    }

    /* セルの見た目（調整用） */
    .my-table td,
    .my-table th {
        border: 1px solid #ccc;
        padding: 8px;
    }
</style>

<style>
    .corp-select-btn {
        padding: 10px 18px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        cursor: pointer;
        border-radius: 6px;
        transition: all 0.2s ease;
        font-weight: 500;
    }

    /* ホバー */
    .corp-select-btn:hover {
        background: #e2e8f0;
    }

    /* 選択中 */
    .corp-select-btn.is-active {
        background: #2563eb !important;
        color: #fff;
        border-color: #2563eb !important;
        font-weight: 600;
        box-shadow: 0 3px 8px rgba(37, 99, 235, 0.3);
    }


    .course-block {
        margin-top: 3rem;
    }

    .course-block-date {
        margin-left :4.0rem;
    }
</style>

<link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/css/back-to-top.css">

<?php
get_header();



$nav = get_template_directory() . '/templates/parts/mypage-nav.php';
if (file_exists($nav)) {
    include $nav;
}


?>

<?php include get_template_directory() . '/templates/parts/edit_year_change.php'; ?>

<div class="site-wrapper">
    <div class="kiin-admin-container">
        <main class="admin-learner-list">

            <h2>法人入金管理</h2>
            <sapn style="font-weight:normal;color:#64748b;">
                全<?php echo number_format($visible_corporate_count); ?>法人：法人を選択してください。
                </span>

                <!-- 法人選択ナビ -->
                <div style="margin:20px 0; display:flex; gap:10px; flex-wrap:wrap;">
                    <?php foreach ($grouped as $corp_code => $corp_data): ?>
                        <?php
                        /* 修正：corporate_list に存在しない法人はナビに出さない */
                        if (!isset($corporate_index[$corp_code])) {
                            continue;
                        }
                        ?>

                        <button
                            type="button"
                            class="corp-select-btn"
                            data-target="corp-<?php echo esc_attr($corp_code); ?>"
                            data-corp-name="<?php echo esc_attr($corp_data['corporate_name']); ?>"
                            style="padding:12px 22px; border:1px solid #ccc; background:#fff; cursor:pointer;">
                            <?php echo esc_html($corp_data['corporate_name']); ?>
                        </button>



                    <?php endforeach; ?>
                </div>

                <?php foreach ($grouped as $corp_code => $corp_data): ?>
                    <?php
                    /* 修正：corporate_list に存在しない法人は本文にも出さない */
                    if (!isset($corporate_index[$corp_code])) {
                        continue;
                    }
                    ?>
                    <div class="corp-block" id="corp-<?php echo esc_attr($corp_code); ?>" style="display:none;">

                        <!-- ここから既存の法人表示ロジックそのまま -->

                        <?php
                        // 法人未入金総額
                        $corp_unpaid_total = 0;
                        foreach ($corp_data['courses'] as $c) {
                            foreach ($c['participants'] as $pp) {
                                if (empty($pp['payment_date']) && empty($pp['cancellation_date'])) {
                                    $corp_unpaid_total += (int)$c['course_fee'];
                                }
                            }
                        }

                        /* 修正：ループ内 get_row() をやめて、事前生成したインデックスから取得 */
                        $doc = $corporate_index[$corp_code] ?? [];

                        if (!$doc) {
                            $doc = [];
                        }

                /* =========================================================
                        * 追加：リンクが1つでも存在するかチェック
                * ========================================================= */
                        $has_any_link = false;

                        $link_fields = [
                            'receipt_link',
                            'invoice_link',
                            'receipt_link2',
                            'invoice_link2'
                        ];

                        foreach ($link_fields as $field) {
                            if (!empty($doc[$field])) {
                                $has_any_link = true;
                                break;
                            }
                        }
                        ?>

                        <!-- 請求書／領収書 -->



                        <?php $corp_name = $corp_data['corporate_name'] ?? '';?>



                        <div style="text-align:right; margin-bottom:15px;">
                            <a href="?export_csv=1&corp=<?php echo urlencode($corp_code); ?>" class="kiin-btn kiin-btn--primary kiin-btn--sm">CSV出力</a>
                        </div>


                
                        <div style="display:flex; justify-content:flex-end; gap:30px; margin:10px 0 20px 0; flex-wrap:wrap;">

                            <div>
                                <div>前期 請求書</div>
                                <?php
                                render_doc_block($corp_code,$corp_name, 'receipt' ,1, $doc['receipt_link'] ?? '', $doc['receipt_sent_date'] ?? ''); ?>
                            </div>

                            <div>
                                <div>前期 領収書</div>
                                <?php
                                render_doc_block($corp_code,$corp_name, 'invoice', 1, $doc['invoice_link'] ?? '', $doc['invoice_sent_date'] ?? ''); ?>
                            </div>

                            <div>
                                <div>後期 請求書</div>
                                <?php
                                render_doc_block($corp_code,$corp_name, 'receipt',2, $doc['receipt_link2'] ?? '', $doc['receipt_sent_date2'] ?? ''); ?>
                            </div>

                            <div>
                                <div>後期 領収書</div>
                                <?php

                                render_doc_block($corp_code,$corp_name,'invoice',  2, $doc['invoice_link2'] ?? '', $doc['invoice_sent_date2'] ?? ''); ?>
                            </div>

                            <?php if ($has_any_link): ?>
                                <div>
                                    <div>一括初期化</div>
                                    <button class="kiin-btn kiin-btn--danger2 kiin-btn--sm kiin-invoice-reset"
                                        data-course="<?php echo intval($corp_code); ?>">
                                        初期化
                                    </button>
                                </div>
                            <?php endif; ?>

                        </div>

                        <form method="post" class="corp-payment-form">

                            <h3 class="corp-header">
                                <div class="corp-name">
                                    <?php echo esc_html($corp_data['corporate_name']); ?>
                                </div>

                                <div class="corp-summary">
                                    <div class="unpaid">
                                        未入金総額：
                                        <strong><?php echo number_format($corp_unpaid_total); ?>円</strong>
                                    </div>

                                    <div class="current-payment">
                                        今回入金分：
                                        <strong><span class="corp-total-amount">0</span>円</strong>
                                    </div>

                                    <button type="submit" class="btn-payment-submit" disabled>
                                        入金処理
                                    </button>

                                </div>
                            </h3>

                            <input type="hidden" name="bulk_payment_ids" class="bulk_payment_ids">

                            <?php foreach ($corp_data['courses'] as $course): ?>

                                <?php


                                $courseTotal = 0;

                                foreach ($course['participants'] as $pp) {
                                    if (!empty($pp['cancellation_date'])) {
                                        continue; // キャンセルは除外
                                    }
                                    $courseTotal += (int)$course['course_fee'];
                                }



                                $code = (string)($course['course_code'] ?? '');

                                $color_class = kiin_get_course_color_class($course['course_code'] ?? '');

                                ?>


                                <div class="course-block" data-course-total="<?php echo $courseTotal; ?>"
                                    data-payment-ids="<?php echo implode(',', $course['payment_ids']); ?>">

                                    <div class="kiin-course-header <?= esc_attr($color_class) ?>">
                                        <div class="kiin-course-code-box">
                                            <?= esc_html($course['course_code'] ?? '') ?>
                                        </div>

                                        <div class="kiin-course-title">
                                            <?= esc_html($course['course_title'] ?? '') ?>
                                        </div>
                                    </div>

                                </div>

                                <!-- 開催日 -->
                                <span class="course-date" style="margin-left:4rem; color:#666; font-size:0.9em;">
                                    <?php echo esc_html($course['course_date'] ?? ''); ?>
                                </span>


                                <table class="my-table admin-table">
                                    <thead>
                                        <tr>
                                            <th style="text-align:left;">受講者</th>
                                            <th style="text-align:right;">受講料</th>
                                            <th style="text-align:right;">合計</th>
                                            <th style="text-align:center;">入金チェック</th>
                                        </tr>
                                    </thead>
                                    <tbody>

                                        <?php foreach ($course['participants'] as $index => $p): ?>
                                            <?php
                                            $isPaid = !empty($p['payment_date']);

                                            $statusColor = $isPaid ? '#2d519e' : '#b67575';
                                            $isCancelled = !empty($p['cancellation_date']);

                                            ?>

                                            <tr style="<?php echo $isCancelled ? 'background:#f1f5f9; color:#999;' : ''; ?>">
                                                <td style="color:<?php echo $statusColor; ?>;">
                                                    <?php echo esc_html($p['full_name']); ?>
                                                </td>

                                                <td style="text-align:right;">

                                                    <?php if ($isCancelled): ?>
                                                        <div style="color:#000; font-size:12px; line-height:1.4;">

                                                            キャンセル<br>
                                                            <?php echo esc_html($p['cancellation_date']); ?>
                                                        </div>
                                                    <?php else: ?>
                                                        <?php echo number_format($course['course_fee']); ?>円
                                                    <?php endif; ?>


                                                </td>

                                                <td style="text-align:right;">
                                                    <?php if ($index === 0): ?>
                                                        <?php echo number_format($courseTotal); ?>円
                                                    <?php endif; ?>
                                                </td>

                                                <td style="text-align:center;">
                                                    <?php if ($index === 0 && !$course['allPaid']): ?>



                                                        <input type="checkbox" class="course-payment-check"
                                                            data-payment-ids="<?php echo esc_attr(implode(',', $course['payment_ids'])); ?>"
                                                            data-course-total="<?php echo esc_attr($courseTotal); ?>"
                                                            <?php if ($courseTotal == 0): ?>disabled<?php endif; ?>>

                                                    <?php elseif ($index === 0 && $course['allPaid']): ?>
                                                        <span style="color:#2563eb;">✓ 入金済</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>

                                        <?php endforeach; ?>
                                    </tbody>
                                </table>

                            <?php endforeach; ?>

                        </form>
                    </div>
                <?php endforeach; ?>

        </main>
    </div>
</div>

<!-- トップへ戻るボタン -->
<div id="backToTop">
    <span>▲ 上に戻る</span>
</div>



<script>
    document.addEventListener("DOMContentLoaded", function() {

        document.querySelectorAll(".corp-payment-form").forEach(function(form) {

            const submitBtn = form.querySelector(".btn-payment-submit");
            const hiddenInput = form.querySelector(".bulk_payment_ids");

            if (!submitBtn || !hiddenInput) {
                return;
            }

            function updateButtonState() {

                let ids = [];
                let total = 0;

                form.querySelectorAll(".course-payment-check").forEach(function(cb) {

                    if (cb.checked) {

                        const paymentIds = (cb.dataset.paymentIds || "")
                            .split(",")
                            .filter(Boolean);

                        const courseTotal = parseInt(cb.dataset.courseTotal || "0", 10);

                        ids = ids.concat(paymentIds);
                        total += courseTotal;

                    }

                });

                const totalDisplay = form.querySelector(".corp-total-amount");

                if (totalDisplay) {
                    totalDisplay.textContent = total.toLocaleString();
                }

                if (ids.length > 0) {

                    submitBtn.disabled = false;
                    hiddenInput.value = ids.join(",");

                } else {

                    submitBtn.disabled = true;
                    hiddenInput.value = "";

                }

            }

            form.querySelectorAll(".course-payment-check").forEach(function(cb) {

                cb.addEventListener("change", function() {

                    updateButtonState();

                });

            });

            form.addEventListener("submit", function(e) {

                console.log("🔥 submit fired");

                if (!hiddenInput.value) {

                    e.preventDefault();

                    alert("入金する講座をチェックしてください。");

                    return;
                }

                if (!confirm("選択した講座を入金処理します。よろしいですか？")) {

                    e.preventDefault();

                }

            });

            updateButtonState();

        });

    });
</script>





<script>
    document.addEventListener('DOMContentLoaded', function() {

        console.log('法人切り替えJS開始');

        const buttons = document.querySelectorAll('.corp-select-btn');
        const blocks = document.querySelectorAll('.corp-block');

        console.log('法人ボタン数:', buttons.length);
        console.log('法人ブロック数:', blocks.length);

        // 初期状態


        const savedCorp = localStorage.getItem("selected_corporation_code");

        blocks.forEach(function(block) {

            block.style.display = 'none';

        });

        if (savedCorp) {

            console.log('保存法人復元:', savedCorp);

            const targetBlock = document.getElementById('corp-' + savedCorp);

            if (targetBlock) {

                targetBlock.style.display = 'block';


                buttons.forEach(function(btn) {

                    btn.style.background = '#fff';
                    btn.style.color = '#333';

                });

                const activeBtn = document.querySelector(
                    '.corp-select-btn[data-target="corp-' + savedCorp + '"]'
                );

                if (activeBtn) {

                    activeBtn.style.background = '#333';
                    activeBtn.style.color = '#fff';

                }

            }

        } else {

            if (blocks[0]) {

                blocks[0].style.display = 'block';

            }

        }




        // ボタンクリック
        buttons.forEach(function(button) {

            button.addEventListener('click', function() {

                console.log('法人ボタンクリック');

                const targetId = this.dataset.target;

                console.log('切替対象:', targetId);





                // 全非表示
                blocks.forEach(function(block) {

                    block.style.display = 'none';

                });





                // ボタン状態リセット
                buttons.forEach(function(btn) {

                    btn.style.background = '#fff';
                    btn.style.color = '#333';

                });





                // 対象表示
                const target = document.getElementById(targetId);

                const corpCode = targetId.replace('corp-', '');

                const corpName = this.dataset.corpName;



                localStorage.setItem(
                    "selected_corporation_code",
                    corpCode
                );

                if (target) {

                    target.style.display = 'block';

                    this.style.background = '#333';
                    this.style.color = '#fff';

                    console.log('表示成功');

                } else {

                    console.log('対象ブロックなし');

                }

            });

        });

    });
</script>

<?php get_footer(); ?>