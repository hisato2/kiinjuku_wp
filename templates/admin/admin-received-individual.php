<?php

/**
 * Template Name: Admin Received Individual
 */



if (isset($_GET['export_csv']) && $_GET['export_csv'] == '1') {

    global $wpdb;

    $filename = 'individual_payment_' . date('Ymd_His') . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $fp = fopen('php://output', 'w');

    // UTF-8 BOM
    fwrite($fp, "\xEF\xBB\xBF");

    // ヘッダー
    fputcsv($fp, [
        '名前',
        '申込講座',
        '受講料',
        'キャンセル',
        '入金状況',
        '合計金額'
    ]);

    $sql = "
        SELECT
            cp.id,
            cp.full_name,
            cp.user_id,
            cp.course_code,
            cp.course_title,
            cp.payment_date,
            cp.cancellation_date,
            sl.entry_fee,
            c.course_fee
        FROM course_participation cp
        LEFT JOIN courses c
            ON cp.course_code = c.code
            AND cp.fiscal_year = c.year
        LEFT JOIN student_list sl
            ON cp.user_id = sl.id
        WHERE cp.participation_type IN ('New_Individual', 'Enrolled_Individual')
        ORDER BY cp.full_name ASC, cp.course_code ASC
    ";

    $results = $wpdb->get_results($sql);

    if ($wpdb->last_error) {
        die($wpdb->last_error);
    }

    // ============================
    // 人ごとの集計
    // ============================
    $summary = [];

    foreach ($results as $row) {

        if (!isset($summary[$row->full_name])) {

            $summary[$row->full_name] = [
                'course_total'      => 0,
                'has_active_course' => false,
                'entry_fee'         => $row->entry_fee,
            ];
        }

        // キャンセルされていない講座のみ加算
        if (empty($row->cancellation_date)) {

            $summary[$row->full_name]['course_total']
                += (int)$row->course_fee;

            $summary[$row->full_name]['has_active_course'] = true;
        }
    }

    // ============================
    // CSV出力
    // ============================
    $current_name = '';

    foreach ($results as $row) {

        // 人が変わったら最初に入塾料行を出力
        if ($current_name !== $row->full_name) {

            $info = $summary[$row->full_name];

            $is_noneed =
                ($info['entry_fee'] === 'Noneed')
                || !$info['has_active_course'];

            $entry_fee = $is_noneed ? 0 : 1100;

            $entry_cancel = $is_noneed ? '支払い不要' : '';

            $entry_status = $is_noneed
                ? '支払い不要'
                : '未入金';

            $total = $info['course_total'] + $entry_fee;

            fputcsv($fp, [

                $row->full_name,

                '入塾料',

                $entry_fee,

                $entry_cancel,

                $entry_status,

                $total

            ]);

            $current_name = $row->full_name;
        }

        // ----------------------------
        // 講座行
        // ----------------------------
        $display_fee = empty($row->cancellation_date)
            ? (int)$row->course_fee
            : 0;

        $cancel_text = !empty($row->cancellation_date)
            ? $row->cancellation_date
            : '';

        fputcsv($fp, [

            '',

            $row->course_title,

            $display_fee,

            $cancel_text,

            !empty($row->payment_date)
                ? $row->payment_date
                : '未入金',

            ''

        ]);
    }

    fclose($fp);
    exit;
}



if (session_status() === PHP_SESSION_NONE) {
    session_start();
}



global $wpdb;



/** ── 認証 ── */
if (empty($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? home_url('/');
    wp_safe_redirect(home_url('/kiin-login-member'));
    exit;
}

/** ── 入金・取消（講座＋入塾料の一括処理） ── */
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['bulk_items'], $_POST['bulk_action'], $_POST['user_id'])
) {
    $user_id    = intval($_POST['user_id']);
    $bulk_items = sanitize_text_field(wp_unslash($_POST['bulk_items']));
    $action     = ($_POST['bulk_action'] === 'cancel') ? 'cancel' : 'pay';

    $items = array_filter(array_map('trim', explode(',', $bulk_items)));

    $course_ids        = [];
    $include_entry_fee = false;

    foreach ($items as $item) {
        // "course:123" or "entry:entry"
        [$type, $value] = array_pad(explode(':', $item, 2), 2, '');
        if ($type === 'course' && ctype_digit($value)) {
            $course_ids[] = (int) $value;
        } elseif ($type === 'entry') {
            $include_entry_fee = true;
        }
    }

    $today = current_time('Y-m-d');

    if (!empty($course_ids)) {
        $placeholders = implode(',', array_fill(0, count($course_ids), '%d'));

        if ($action === 'pay') {
            // 選択された講座を入金
            $sql = "UPDATE course_participation SET payment_date = %s WHERE id IN ($placeholders)";
            $wpdb->query($wpdb->prepare($sql, array_merge([$today], $course_ids)));
        } else {
            // 選択された講座を取消（未入金状態に戻す）
            $sql = "UPDATE course_participation SET payment_date = NULL WHERE id IN ($placeholders)";
            $wpdb->query($wpdb->prepare($sql, $course_ids));
        }
    }



    if ($include_entry_fee) {
        if ($action === 'pay') {
            $wpdb->update(
                'student_list',
                [
                    'entry_fee' => $today,
                    'participation_type' => 'Enrolled_Individual'
                ],
                ['id' => $user_id],
                ['%s', '%s'],
                ['%d']
            );
        } else {
            // 取消 → Unpaid に戻す + 参加種別も初期化
            $wpdb->update(
                'student_list',
                [
                    'entry_fee' => 'Unpaid',
                    'participation_type' => 'New_Individual'
                ],
                ['id' => $user_id],
                ['%s', '%s'],
                ['%d']
            );
        }
    }








    // =============================
    // メール送信（今回支払った分だけ）
    // =============================
    if ($action === 'pay') {

        // メール送信用データを準備
        $paid_items = [];

        // ① 講座
        foreach ($course_ids as $cid) {
            $course = $wpdb->get_row(
                $wpdb->prepare(
                    "
                    SELECT cp.id, cp.course_code, cp.course_title, c.course_fee, cp.attendance_type
                    FROM course_participation cp
                    LEFT JOIN courses c
                        ON cp.course_code = c.code
                        AND cp.fiscal_year = c.year
                    WHERE cp.id = %d
                    ",
                    $cid
                ),
                ARRAY_A
            );





            if ($course) {
                $course['fee'] = (int)$course['course_fee'];
                $course['type'] = 'course';
                $paid_items[] = $course;
            }
        }

        // ② 入塾料
        if ($include_entry_fee) {
            $paid_items[] = [
                'type'  => 'entry',
                'fee'   => 1100,
                'title' => '入塾料',
            ];
        }

        // ③ メール送信実行
        kiin_send_bulk_payment_confirmation_email($user_id, $paid_items);
    }











    wp_safe_redirect($_SERVER['REQUEST_URI']);
    exit;
}




/** ── フィルター取得 ── */
$show_unpaid_only = isset($_GET['unpaid']) && $_GET['unpaid'] === '1';
$name_keyword     = isset($_GET['name']) ? trim(sanitize_text_field($_GET['name'])) : '';

/** ── 講座データ取得 ── */
$sql = "
  SELECT
    cp.id,
    cp.full_name,
    cp.user_id,
    cp.course_code,
    cp.course_title,
    cp.payment_date,
    cp.cancellation_date,
    c.course_fee,
    sl.entry_fee
  FROM course_participation cp
  LEFT JOIN courses c
    ON cp.course_code = c.code
    AND cp.fiscal_year = c.year
  LEFT JOIN student_list sl
   ON cp.user_id = sl.id    
  WHERE cp.participation_type IN ('New_Individual', 'Enrolled_Individual')
  ORDER BY cp.full_name ASC, cp.course_code ASC
";
$results = $wpdb->get_results($sql);



/** ── グルーピング ── */
$grouped = [];
foreach ($results as $row) {
    if ($name_keyword !== '' && mb_strpos($row->full_name, $name_keyword) === false) {
        continue;
    }

    if ($show_unpaid_only) {

    $course_is_paid = !empty($row->payment_date);

    $entry_fee_is_unpaid =
        $row->entry_fee === null
        || trim((string)$row->entry_fee) === ''
        || $row->entry_fee === 'Unpaid';

    if ($course_is_paid && !$entry_fee_is_unpaid) {
        continue;
    }
    }


    $uid = $row->user_id;


    if (!isset($grouped[$uid])) {
        $effective_entry_fee_status = $wpdb->get_var(
            $wpdb->prepare("SELECT entry_fee FROM student_list WHERE id = %d", $uid)
        );

        $grouped[$uid] = [
            'name'             => $row->full_name,
            'courses'          => [],
            'entry_fee_status' => $effective_entry_fee_status,
        ];
    }



    $grouped[$uid]['courses'][] = $row;
}



?>





<style>
    .show-details {
        color: #38528aff;
        /* 濃いめの青 */
        text-decoration: none;
        /* アンダーラインを消す */
        font-size: 12px;
        cursor: pointer;
        transition: opacity 0.2s ease;
    }

    .show-details:hover {

        opacity: 0.75;
        /* ホバー時に少し透明感を出す */
    }



    .show-document {
        color: #38528aff;
        /* 濃いめの青 */
        text-decoration: none;
        /* アンダーラインを消す */
        font-size: 12px;
        cursor: pointer;
        transition: opacity 0.2s ease;
    }

    .show-document:hover {

        opacity: 0.75;
        /* ホバー時に少し透明感を出す */
    }
</style>






<style>
    .admin-table th,
    .admin-table td {
        border: 1px solid #6b6b6b !important;
    }
</style>



<style>
    #payment-details-popup {
        display: none;
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        /* 画面中央に配置 */
        width: 90%;
        max-width: 600px;
        max-height: 80vh;
        /* 画面の高さの80%までに制限 */
        background: #fff;
        border: 2px solid #333;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.5);
        z-index: 9999;
        padding: 40px 20px 20px;
        /* 上部にボタン用の余白 */
        overflow-y: auto;
        /* 中身が溢れたらスクロールさせる */
    }

    /* 閉じるボタンをポップアップの右上に固定 */
    #payment-details-popup .close-btn {
        position: absolute;
        top: 10px;
        right: 15px;
        background: #eee;
        padding: 5px 15px;
        cursor: pointer;
        font-weight: bold;
        border: 1px solid #ccc;
        border-radius: 4px;
    }

    #payment-details-popup .close-btn:hover {
        background: #ddd;
    }
</style>


<?php
get_header();
$nav = get_template_directory() . '/templates/parts/mypage-nav.php';
if (file_exists($nav)) {
    include $nav;
}

?>
<div class="site-wrapper">



    <?php include get_template_directory() . '/templates/parts/edit_year_change.php'; ?>



    <div class="kiin-admin-container">
        <main class="admin-learner-list">
            <header class="admin-toolbar admin-toolbar--stacked">
                <h2>個人入金管理
                    <small style="font-weight:normal;color:#64748b;">
                        （全<?php echo number_format(count($results)); ?>件表示）</small>
                </h2>
            </header>



            <div style="text-align:right; margin-bottom:15px;"><a href="?export_csv=1" class="kiin-btn kiin-btn--primary kiin-btn--sm">CSV出力</a></div>



            <form method="get" style="margin: 12px 0; display: flex; gap: 16px; align-items: center; flex-wrap: wrap;">
                <label style="display: flex; align-items: center; gap: 4px;">
                    <input type="checkbox" name="unpaid" value="1" <?php checked($show_unpaid_only); ?>> 未入金者のみ表示
                </label>
                <label>
                    <input type="text"
                        name="name"
                        placeholder="氏名で検索"
                        value="<?php echo esc_attr($name_keyword); ?>"
                        class="input input--md">
                </label>


                <button type="submit" class="kiin-btn kiin-btn--primary kiin-btn--sm">絞り込み</button>
                <?php if ($show_unpaid_only || $name_keyword !== '') : ?>
                    <a href="<?php echo esc_url(home_url('/admin-received-individual')); ?>" class="kiin-btn btn_kiin-btn kiin-btn--danger2 kiin-btn--sm">リセット</a>
                <?php endif; ?>


            </form>

            <section class="table-wrap" id="list">

                <table class="admin-table" style="width:100%; border-collapse:collapse; border:1px solid #333;">

                    <!--<table class="admin-table" style="width:100%; border-collapse:collapse;">-->

                    <?php if (empty($grouped)): ?>
                        <tbody>
                            <tr>
                                <td colspan="7" style="text-align:center; padding:12px;">該当データがありません。</td>
                            </tr>
                        </tbody>
                    <?php else: ?>






                        <!--<table class="admin-table" style="width:100%; border-collapse:collapse;">-->
                        <thead style="border-bottom: 1px solid #333;">
                            <tr>
                                <th width="120px">氏名</th>
                                <th>申込講座</th>
                                <th width="110px">受講料</th>
                                <th width="120px">入金状況</th>
                                <th width="100px">選択</th>
                                <th width="160px">合計金額</th>
                                <th width="100px">一括操作</th>
                                <th width="120px">請求書</th>
                                <th width="120px">領収書</th>
                                <th width="100px">一括初期化</th>
                            </tr>
                        </thead>

                        <?php foreach ($grouped as $user_id => $data): ?>




                            <?php
                            // 1回のSQLで全てのカラムを取得
                            $student_data = $wpdb->get_row(
                                $wpdb->prepare(
                                    "SELECT receipt_request, receipt_link,receipt_sent_date, invoice_request, invoice_link,invoice_sent_date FROM student_list WHERE id = %d",
                                    $user_id
                                )
                            );

                            if ($student_data) {
                                // それぞれの変数にセット
                                $receipt_request = $student_data->receipt_request;
                                $receipt_link    = $student_data->receipt_link;
                                $invoice_request = $student_data->invoice_request;
                                $invoice_link    = $student_data->invoice_link;

                                // フラグ判定（要求なら true、それ以外は false）
                                $has_receipt_request = ($receipt_request === '要求');
                                $has_invoice_request = ($invoice_request === '要求');


                                $has_receipt_clea = ($receipt_link != '');
                                $has_invoice_clea = ($invoice_link != '');



                                // 変数の初期化（データがない場合の未定義エラー防止）
                                $receipt_link = $student_data->receipt_link ?? '';
                                $invoice_link = $student_data->invoice_link ?? '';

                                // 変数の初期化（データがない場合の未定義エラー防止）
                                $receipt_date = $student_data->receipt_sent_date ?? '';
                                $invoice_date = $student_data->invoice_sent_date ?? '';
                            } else {
                                // データが見つからなかった場合の初期化（必要に応じて）
                                $has_receipt_request = false;
                                $has_invoice_request = false;
                            }
                            ?>






                            <?php
                            $effective_entry_fee_status = $data['entry_fee_status'];

                            $courses = $data['courses'] ?? [];

                            // ==============================
                            // 全講座キャンセル判定
                            // ==============================
                            $is_all_courses_cancelled = !empty($courses);

                            foreach ($courses as $course) {
                                // cancellation_date が空なら受講する講座がある
                                if (empty($course->cancellation_date)) {
                                    $is_all_courses_cancelled = false;
                                    break;
                                }
                            }

                            // ==============================
                            // 画面用の入塾料ステータス
                            // （DBは変更しない）
                            // ==============================
                            $effective_entry_fee_status = $effective_entry_fee_status;

                            if ($is_all_courses_cancelled) {
                                $effective_entry_fee_status = 'Noneed';
                            }

                            // ==============================
                            // 入塾料状態
                            // ==============================
                            $is_entry_unpaid = (
                                $effective_entry_fee_status === 'Unpaid'
                                || is_null($effective_entry_fee_status)
                                || $effective_entry_fee_status === ''
                            );

                            $is_entry_paid = preg_match(
                                '/^\d{4}-\d{2}-\d{2}$/',
                                (string)$effective_entry_fee_status
                            ) === 1;

                            $course_count = count($courses) + 1; // +1 = 入塾料行

                            // ==============================
                            // 初期合計
                            // （未入金かつキャンセルされていない講座のみ）
                            // ==============================
                            $initial_total = 0;

                            if ($is_entry_unpaid) {
                                $initial_total += 1100;
                            }

                            foreach ($courses as $c) {
                                if (
                                    empty($c->payment_date)
                                    && empty($c->cancellation_date)
                                ) {
                                    $initial_total += (int)$c->course_fee;
                                }
                            }
                            ?>






                            <tbody class="user-block" data-user-id="<?php echo esc_attr($user_id); ?>">
                                <!-- 入塾料 行 -->
                                <tr style="border-top:1px solid #333;">
                                    <td rowspan="<?php echo $course_count; ?>" style="vertical-align: top;">
                                        <?php echo esc_html($data['name']); ?>
                                    </td>
                                    <td>入塾料</td>



                                    <!--     <td style="text-align: right;">1,100円</td>-->

                                    <td style="text-align: right;">

                                        <?php
                                        echo '1,100円';
                                        ?>

                                    </td>

                                    <td style="text-align: center;">
                                        <?php
                                        if ($is_entry_unpaid) {
                                            echo '<span style="color:red;">未入金</span>';
                                        } elseif ($is_entry_paid) {
                                            echo esc_html($effective_entry_fee_status);
                                        } else {
                                            echo esc_html($effective_entry_fee_status);
                                        }
                                        ?>
                                    </td>
                                    <td style="text-align:center;">
                                        <!-- 入塾料チェックボックス -->
                                        <input
                                            type="checkbox"
                                            class="payment-item"
                                            data-fee="1100"
                                            data-item-type="entry"
                                            value="entry"
                                            <?php checked($is_entry_unpaid); ?>
                                            <?php echo ($effective_entry_fee_status === 'Noneed') ? 'disabled' : ''; ?>
                                        >
                                    </td>



                                    <!-- 合計金額（rowspan） -->
                                    <td rowspan="<?php echo $course_count; ?>" style="text-align: right; vertical-align: top;">
                                        <div>
                                            <strong class="user-total"><?php echo number_format($initial_total); ?>円</strong>
                                        </div>

                                        <div>
                                            <a href="#" class="show-details" data-user-id="<?php echo esc_attr($user_id); ?>">支払内訳</a>
                                        </div>

                                    </td>

                                    <!-- 一括操作（rowspan） -->
                                    <td rowspan="<?php echo $course_count; ?>" style="text-align: center; vertical-align: top;">
                                        <form method="post" action="" class="bulk-form">
                                            <input type="hidden" name="user_id" value="<?php echo esc_attr($user_id); ?>">
                                            <input type="hidden" name="bulk_items" class="bulk-items" value="">
                                            <div style="display:flex; flex-direction:column; gap:4px; align-items:center;">
                                                <button type="submit" name="bulk_action" value="pay" class="btn_deposit">入金</button>
                                                <button type="submit" name="bulk_action" value="cancel" class="btn_deposit">取消</button>
                                            </div>
                                        </form>
                                    </td>




                                    <!-- 請求書欄 -->










                                    <!-- 請求書欄 -->
                                    <td rowspan="<?php echo $course_count; ?>" style="text-align: center; vertical-align: top;">


                                        <?php if ($has_receipt_request): ?>

                                            <div style="display:flex; flex-direction:column; gap:4px; align-items:center;">

                                                <input
                                                    type="file"
                                                    id="receipt-<?php echo esc_attr($user_id); ?>"
                                                    class="upload-receipt"
                                                    data-user-id="<?php echo esc_attr($user_id); ?>"
                                                    data-user-name="<?php echo esc_attr($data['name']); ?>"
                                                    style="position:absolute; left:-9999px;"
                                                >



                                                <label
                                                    for="receipt-<?php echo esc_attr($user_id); ?>"
                                                    class="btn-select-file btn_deposit">
                                                    選択
                                                </label>

                                                <div class="selected-file-name" style="font-size:12px; color:#666;">
                                                    未選択
                                                </div>

                                                <button
                                                    type="button"
                                                    class="kiin-btn btn_deposit btn-upload-receipt">
                                                    アップロード
                                                </button>

                                            </div>

                                        <?php else: ?>

                                            <?php if (!empty($receipt_link)): ?>

                                                <?php
                                                $full_receipt_url = home_url('/' . ltrim($receipt_link, '/'));
                                                ?>

                                                <a
                                                    href="<?php echo esc_url($full_receipt_url); ?>"
                                                    target="_blank"
                                                    class="btn_deposit2"
                                                    style="display:inline-block; margin-top:0.2rem;">
                                                    表示
                                                </a>
                                                <button
                                                    type="button"
                                                    class="kiin-btn kiin-btn--danger2 kiin-btn--sm btn-delete-document"
                                                    data-user-id="<?php echo esc_attr($user_id); ?>"
                                                    data-document-type="receipt">
                                                    削除
                                                </button>



                                                <br>

                                                <?php echo $receipt_date; ?>

                                            <?php endif; ?>

                                        <?php endif; ?>
                                    </td>



                                    <!-- 請求書欄 -->
                                    <td rowspan="<?php echo $course_count; ?>" style="text-align: center; vertical-align: top;">
                                        <?php if ($has_invoice_request): ?>

                                            <div style="display:flex; flex-direction:column; gap:4px; align-items:center;">

                                                <input
                                                    type="file"
                                                    id="invoice-<?php echo esc_attr($user_id); ?>"
                                                    class="upload-invoice"
                                                    data-user-id="<?php echo esc_attr($user_id); ?>"
                                                    data-user-name="<?php echo esc_attr($data['name']); ?>"
                                                    style="position:absolute; left:-9999px;">

                                                <label
                                                    for="invoice-<?php echo esc_attr($user_id); ?>"
                                                    class="btn-select-file btn_deposit">
                                                    選択
                                                </label>

                                                <div class="selected-file-name" style="font-size:12px; color:#666;">
                                                    未選択
                                                </div>

                                                <button
                                                    type="button"
                                                    class="kiin-btn btn_deposit btn-upload-invoice">
                                                    アップロード
                                                </button>

                                            </div>

                                        <?php else: ?>

                                            <?php if (!empty($invoice_link)): ?>

                                                <?php
                                                $full_invoice_url = home_url('/' . ltrim($invoice_link, '/'));
                                                ?>

                                                <a
                                                    href="<?php echo esc_url($full_invoice_url); ?>"
                                                    target="_blank"
                                                    class="btn_deposit2"
                                                    style="display:inline-block; margin-top:0.2rem;">
                                                    表示
                                                </a>


                                                <button
                                                    type="button"
                                                    class="kiin-btn kiin-btn--danger2 kiin-btn--sm btn-delete-document"
                                                    data-user-id="<?php echo esc_attr($user_id); ?>"
                                                    data-document-type="invoice">
                                                    削除
                                                </button>




                                                <br>

                                                <?php echo $invoice_date; ?>

                                            <?php endif; ?>

                                        <?php endif; ?>
                                    </td>




                                    <td rowspan="<?php echo $course_count; ?>" style="text-align: center; vertical-align: top;">

                                        <?php if ($has_receipt_clea || $has_invoice_clea): ?>

                                            <button
                                                type="button"
                                                class="kiin-btn kiin-btn--danger2 kiin-btn--sm btn-reset-document"
                                                data-user-id="<?php echo esc_attr($user_id); ?>"
                                                style="margin-top:4px;">
                                                初期化
                                            </button>
                                        <?php endif; ?>

                                    </td>

                                </tr>






                                <!-- 講座行 -->
                                <?php foreach ($courses as $course): ?>



                                    <?php
                                    $is_paid   = !empty($course->payment_date);
                                    $is_unpaid = empty($course->payment_date);

                                    $status_label = $is_paid
                                        ? esc_html($course->payment_date)
                                        : '<span style="color:red;">未入金</span>';

                                    $color_class = kiin_get_course_color_class($course->course_code ?? '');

                                    ?>



                                    <tr>
                                        <td>


                                            <div class="kiin-course-header <?= esc_attr($color_class) ?>">

                                                <div class="kiin-course-code-box">
                                                    <?= esc_html($course->course_code ?? '') ?>
                                                </div>

                                                <div class="kiin-course-title">
                                                    <?= esc_html($course->course_title ?? '') ?>
                                                </div>
                                            </div>

                                        </td>
                                        <td style="text-align: right;">
                                            <?php if (!empty($course->cancellation_date)): ?>
                                                キャンセル<br>
                                                <?php echo esc_html($course->cancellation_date); ?>
                                            <?php else: ?>
                                                <?php echo number_format((int) $course->course_fee); ?>円
                                            <?php endif; ?>
                                        </td>

                                        <td style="text-align: center;">
                                            <?php if (!empty($course->cancellation_date)): ?>
                                                <!-- キャンセル時は空欄 -->
                                            <?php else: ?>
                                                <?php echo $status_label; ?>
                                            <?php endif; ?>
                                        </td>

                                        <td style="text-align:center;">
                                            <input
                                                type="checkbox"
                                                class="payment-item"
                                                data-fee="<?php echo (int) $course->course_fee; ?>"
                                                data-item-type="course"
                                                value="<?php echo $course->id; ?>"
                                                <?php checked($is_unpaid); ?>
                                                <?php if (!empty($course->cancellation_date)) echo 'disabled'; ?>>
                                        </td>


                                    </tr>
                                <?php endforeach; ?>
                            </tbody>




                        <?php endforeach; ?>

                    <?php endif; ?>
                </table>




            </section>





        </main>
    </div>
</div>




<!--<div id="payment-details-popup" style="display:none; position:fixed; top:20%; left:50%; transform:translateX(-50%); padding:20px; background:white; border:1px solid #ccc; box-shadow:0 0 10px rgba(0,0,0,0.2); z-index:9999;">
  <div id="payment-details-content"></div>
  <button onclick="document.getElementById('payment-details-popup').style.display='none'" style="margin-top:10px;">閉じる</button>
</div>-->


<div id="payment-details-popup">
    <span class="close-btn" onclick="document.getElementById('payment-details-popup').style.display='none'">閉じる</span>
    <div id="payment-details-content">
    </div>
</div>




<script>
    document.addEventListener("DOMContentLoaded", () => {
        // ユーザーごとに処理
        const userBlocks = document.querySelectorAll("tbody.user-block");

        userBlocks.forEach(userBlock => {
            const checkboxes = userBlock.querySelectorAll(".payment-item");
            const totalDisplay = userBlock.querySelector(".user-total");
            const bulkForm = userBlock.querySelector(".bulk-form");
            const bulkItemsInput = userBlock.querySelector(".bulk-items");

            if (!checkboxes.length || !totalDisplay || !bulkForm || !bulkItemsInput) {
                return;
            }




            // 合計金額を更新（チェックONの項目だけ）
            const updateTotal = () => {
                let total = 0;

                checkboxes.forEach(cb => {
                    if (cb.checked && !cb.disabled) {
                        const fee = parseInt(cb.dataset.fee || "0", 10);
                        if (!Number.isNaN(fee)) {
                            total += fee;
                        }
                    }
                });

                totalDisplay.textContent = total.toLocaleString() + "円";
            };

            // ✅ 初期状態（PHP側の checked() に合わせて再計算）
            updateTotal();

            // チェックの変更で都度合計を更新
            checkboxes.forEach(cb => {
                cb.addEventListener("change", updateTotal);
            });

            // 入金／取消ボタン押下時
            bulkForm.addEventListener("submit", (e) => {
                const selected = [];

                checkboxes.forEach(cb => {
                    if (cb.checked) {
                        const itemType = cb.dataset.itemType;
                        const value = cb.value;
                        if (itemType && value) {
                            // "course:123", "entry:entry" 形式にする
                            selected.push(itemType + ":" + value);
                        }
                    }
                });

                if (selected.length === 0) {
                    e.preventDefault();
                    alert("少なくとも1つの項目をチェックしてください。");
                    return;
                }

                // hidden に選択一覧を設定
                bulkItemsInput.value = selected.join(",");
            });
        });
    });
</script>


<script>
    const ajaxUrl = "<?php echo admin_url('admin-ajax.php'); ?>";

    document.addEventListener("DOMContentLoaded", () => {
        const popup = document.getElementById("payment-details-popup");
        const content = document.getElementById("payment-details-content");

        // --- ① Ajaxで詳細を取得して表示する処理 ---
        document.querySelectorAll(".show-details").forEach(link => {
            link.addEventListener("click", function(e) {
                e.preventDefault();
                const uid = this.dataset.userId;
                content.innerHTML = "読み込み中...";

                fetch(ajaxUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: new URLSearchParams({
                            action: 'get_user_payment_info',
                            user_id: uid
                        })
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success && data.data) {
                            const info = data.data;
                            content.innerHTML = `
                        <strong>分割支払い通知日：</strong>${info.updated_date}<br><br>
                        <strong>支払内訳：</strong><br>${info.payment_info.replace(/\n/g, '<br>')}
                    `;
                        } else {
                            content.innerHTML = "分割支払い情報は登録されていません。<br>→ 一括支払いの可能性があります。";
                        }
                        popup.style.display = "block";
                        // 表示時に位置をリセットしたい場合はここに追加
                    })
                    .catch(error => {
                        console.error("AJAXエラー:", error);
                        content.innerHTML = "エラーが発生しました。";
                        popup.style.display = "block";
                    });
            });
        });

        // --- ② ドラッグ移動のロジック ---
        let isDragging = false;
        let offsetX, offsetY;

        // ポップアップのヘッダー部分（または全体）を掴んで動かせるようにする
        popup.addEventListener("mousedown", (e) => {
            // 閉じるボタンやテキスト入力エリアをクリックした時はドラッグしない
            if (e.target.classList.contains('close-btn') || e.target.tagName === 'SELECT' || e.target.tagName === 'INPUT') return;

            isDragging = true;
            // transformの影響を考慮した初期位置計算
            const rect = popup.getBoundingClientRect();
            offsetX = e.clientX - rect.left;
            offsetY = e.clientY - rect.top;

            popup.style.cursor = "grabbing";
        });

        document.addEventListener("mousemove", (e) => {
            if (!isDragging) return;

            // 中央固定を解除して絶対座標で動かす
            popup.style.transform = "none";
            popup.style.margin = "0";
            popup.style.left = (e.clientX - offsetX) + "px";
            popup.style.top = (e.clientY - offsetY) + "px";
        });

        document.addEventListener("mouseup", () => {
            isDragging = false;
            popup.style.cursor = "default";
        });
    });
</script>



<script>
    document.addEventListener('DOMContentLoaded', () => {

        document.querySelectorAll('.upload-receipt, .upload-invoice')
            .forEach(input => {
                input.addEventListener('change', () => {
                    console.log('選択された:', input.files[0]);
                });
            });

    });
</script>


<script>
    if (typeof hb !== 'undefined') {
        hb.open();
    }
</script>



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




<?php get_footer(); ?>