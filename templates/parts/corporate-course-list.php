<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['corporate_code'])) {
    return;
}

$corporate_code = $_SESSION['corporate_code'];

global $wpdb;
$pdo = kiin_pdo();

// 年度
$fiscal_year = $_SESSION['edit_year'] ?? date('Y');

// ===== データ取得 =====
$stmt = $pdo->prepare("
    SELECT *
    FROM course_participation
    WHERE corporate_code = :corp_code
      AND fiscal_year = :fiscal_year
    ORDER BY email, course_code
");
$stmt->execute([
    ':corp_code'   => $corporate_code,
    ':fiscal_year' => $fiscal_year
]);

$participations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ===== グループ化 =====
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
    if ($is_paid) $paid_fee += $fee;
}
?>

<h2>受講者一覧</h2>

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


                            $color_class = kiin_get_course_color_class($course['code'] ?? '');



                        ?>


                                <tr style="border-bottom: 1px solid #555;">




                                    <td style="padding: 6px;">
                                        <div class="kiin-course-header <?= esc_attr($color_class) ?>">

                                            <div class="kiin-course-code-box">
                                                <?= esc_html($course['code'] ?? '') ?>
                                            </div>
                                        </div>

                                    </td>
                                    <td style="padding: 6px;">


                                        <div class="kiin-course-header <?= esc_attr($color_class) ?>">
                                            <div class="kiin-course-title">
                                                <?= esc_html($course['title'] ?? '') ?>
                                            </div>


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

    <div style="margin-top: 24px; text-align: right;">
        <div><strong>合計：</strong><?= number_format($total_fee) ?> 円</div>
        <div><strong>入金済：</strong><?= number_format($paid_fee) ?> 円</div>
        <div><strong>未入金：</strong>
            <span style="color:red;">
                <?= number_format($total_fee - $paid_fee) ?> 円
            </span>
        </div>
    </div>

<?php else: ?>
    <p>現在、法人内での講座申込はありません。</p>
<?php endif; ?>