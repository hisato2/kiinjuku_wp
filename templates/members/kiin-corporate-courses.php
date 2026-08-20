<?php
/**
 * Template Name: 法人申込講座一覧（色分け対応）
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


if (empty($_SESSION['corporate_code'])) {
    wp_redirect(home_url('/'));
    exit;
}

$corporate_code = $_SESSION['corporate_code'];

global $wpdb;
$pdo = kiin_pdo();



/* =========================================
   請求書・領収書取得
========================================= */

$doc = $wpdb->get_row(
  $wpdb->prepare(
    "SELECT
      invoice_request, invoice_link, invoice_sent_date,
      receipt_request, receipt_link, receipt_sent_date,
      invoice_request2, invoice_link2, invoice_sent_date2,
      receipt_request2, receipt_link2, receipt_sent_date2
    FROM corporate_list
    WHERE corporate_code = %s",
    $corporate_code
  ),
  ARRAY_A
);

$first_invoice_link  = $doc['invoice_link'] ?? '';
$first_invoice_date  = $doc['invoice_sent_date'] ?? '';

$first_receipt_link  = $doc['receipt_link'] ?? '';
$first_receipt_date  = $doc['receipt_sent_date'] ?? '';

$second_invoice_link = $doc['invoice_link2'] ?? '';
$second_invoice_date = $doc['invoice_sent_date2'] ?? '';

$second_receipt_link = $doc['receipt_link2'] ?? '';
$second_receipt_date = $doc['receipt_sent_date2'] ?? '';


$has_invoice =
    !empty($first_invoice_link) ||
    !empty($first_receipt_link) ||
    !empty($second_invoice_link) ||
    !empty($second_receipt_link);
    

// 申込データ取得
$stmt = $pdo->prepare("
    SELECT *
    FROM course_participation
    WHERE corporate_code = :corp_code
      AND fiscal_year = :fiscal_year
    ORDER BY email, course_code
");
$stmt->execute([
    ':corp_code'   => $corporate_code,
    ':fiscal_year' => $_SESSION['edit_year']
]);

$participations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 社員単位でまとめる
$employees_grouped = [];
$total_fee = 0;
$paid_fee  = 0;

foreach ($participations as $p) {
    $course = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT code, title, course_fee FROM courses WHERE code = %s",
            $p['course_code']
        ),
        ARRAY_A
    );

    if (!$course) continue;

    $email   = $p['email'];
    $fee     = (int)$course['course_fee'];
    $is_paid = !empty($p['payment_date']);

    if (!isset($employees_grouped[$email])) {
        $employees_grouped[$email] = [
            'name'    => $p['full_name'],
            'email'   => $email,
            'courses' => []
        ];
    }

    $employees_grouped[$email]['courses'][] = [
        'code'    => $course['code'],
        'title'   => $course['title'],
        'fee'     => $fee,
        'is_paid' => $is_paid
    ];

    $total_fee += $fee;
    if ($is_paid) {
        $paid_fee += $fee;
    }
}



get_header();
?>

<style>
.course-header-row {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 6px;
}
.course-code {
    padding: 0px 10px;
    border-radius: 2px;
    white-space: nowrap;
    color: var(--white);
}
.btn_deposit {
    display: inline-block;
    background: #007bff;
    color: white;
    padding: 6px 14px;
    border-radius: 4px;
    font-size: 14px;
    border: none;
    cursor: pointer;
    margin-right: 10px;
}
.btn_deposit:hover {
    background: #0056b3;
}


.btn_deposit2{
    display:inline-block;
    padding:6px 16px;
    background:#333;
    color:#fff;
    text-decoration:none;
    border-radius:4px;
}

</style>




<div class="site-wrapper">



    <div>
        <?php
        $nav = get_template_directory() . '/templates/parts/mypage-nav.php';
        if (file_exists($nav)) {
            include $nav;
        }
        ?>

        <main>
     <!--       <?php include get_template_directory() . '/templates/parts/edit_year_change.php'; ?>-->

            <h2>受講者一覧</h2>


            <!-- 請求書／領収書表示 -->



            <div class="kiin-invoice-grid <?php if(!$has_invoice) echo 'kiin-invoice-hidden'; ?>" id="kiinInvoiceGrid">



                <div class="kiin-head">前期請求書</div>
                <div class="kiin-head">前期領収書</div>
                <div class="kiin-head">後期請求書</div>
                <div class="kiin-head">後期領収書</div>





                <div class="invoice-box">
                    <?php render_invoice($first_invoice_link,$first_invoice_date); ?>
                </div>

                <div class="invoice-box">
                    <?php render_invoice($first_receipt_link,$first_receipt_date); ?>
                </div>

                <div class="invoice-box">
                    <?php render_invoice($second_invoice_link,$second_invoice_date); ?>
                </div>

                <div class="invoice-box">
                    <?php render_invoice($second_receipt_link,$second_receipt_date); ?>
                </div>


            </div>





            <?php if (!empty($employees_grouped)): ?>

                <?php foreach ($employees_grouped as $employee): ?>
                    <div class="employee-block" style="margin-bottom: 30px;">
                        <h3>
                            <?= esc_html($employee['name']) ?>（<?= esc_html($employee['email']) ?>）
                        </h3>

                       <table style="width:100%; border-collapse: collapse; margin-top:10px; border: 1px solid #555;">
    <thead>
        <tr style="border-bottom: 1px solid #555;">
            <th style="text-align:left; padding: 6px;">講座コード</th>
            <th style="text-align:left; padding: 6px;">タイトル</th>
            <th style="text-align:right; padding: 6px;">受講料</th>
            <th style="text-align:center; padding: 6px;">入金</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($employee['courses'] as $course): ?>
            <?php
                $code = strtoupper($course['code'][0]);
                switch ($code) {
                    case 'E': $bg_class = 'bg-green'; $text_class = 'text-green'; break;
                    case 'B': $bg_class = 'bg-blue';  $text_class = 'text-blue';  break;
                    case 'P': $bg_class = 'bg-pink';  $text_class = 'text-pink';  break;
                    default:  $bg_class = 'bg-default'; $text_class = 'text-default'; break;
                }
            ?>
            <tr style="border-bottom: 1px solid #555;">
                <td style="padding: 6px;">
                    <span class="course-code <?= esc_attr($bg_class) ?>">
                        <?= esc_html($course['code']) ?>
                    </span>
                </td>
                <td style="padding: 6px;" class="<?= esc_attr($text_class) ?>">
                    <?= esc_html($course['title']) ?>
                </td>
                <td style="text-align:right; padding: 6px;">
                    <?= number_format($course['fee']) ?> 円
                </td>
                <td style="text-align:center; padding: 6px;">
                    <?= $course['is_paid'] ? '済' : '未' ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
                    </div>
                <?php endforeach; ?>
<div class="action-footer" style="margin-top: 24px; text-align: right;">
    <div><strong>合計金額：</strong><?= number_format($total_fee) ?> 円</div>
    <div><strong>入金済：</strong><?= number_format($paid_fee) ?> 円</div>
    <div><strong>未入金：</strong><span style="color: red;"><?= number_format($total_fee - $paid_fee) ?> 円</span></div>
</div>

            <?php else: ?>
                <p>現在、法人内での講座申込はありません。</p>
            <?php endif; ?>

        </main>
    </div>
</div>

<span class="spacer-md"></span>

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