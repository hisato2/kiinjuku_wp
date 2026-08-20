<?php
/**
 * 管理者：受講者詳細
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['user_id']) || ($_SESSION['is_admin'] ?? '') !== 'Yes') {
    wp_safe_redirect(home_url('/kiin-login-member'));
    exit;
}



$edit_year = (int)$_SESSION['edit_year'];


global $wpdb;

$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
if (!$user_id) {
    wp_die('不正なアクセスです');
}
/* =========================
 * 基本情報
 * ========================= */
$student = $wpdb->get_row(
    $wpdb->prepare(
        "SELECT 
            sl.*, 
            cl.corporate_name AS joined_corporate_name
         FROM student_list sl
         LEFT JOIN corporate_list cl ON sl.corporate_code = cl.corporate_code
         WHERE sl.id = %d",
        $user_id
    ),
    ARRAY_A
);


if (!$student) {
    wp_die('受講者が見つかりません');
}

/* =========================
 * 受講講座情報（修正版）
 * ========================= */
$courses_sql = "
SELECT
    cp.course_code,
    cp.course_title,
    cp.payment_date,
    cp.cancellation_date,
    cp.reason_for_participation,
    cp.report_status,
    c.course_fee,
    cp.corporate_name
FROM course_participation cp
LEFT JOIN courses c
    ON cp.course_code = c.code
   AND cp.fiscal_year = c.year
    WHERE
        cp.user_id = %d
        AND cp.participation_type IN ('New_Individual', 'Enrolled_Individual')
    ORDER BY cp.course_code ASC
";

$courses = $wpdb->get_results(
    $wpdb->prepare($courses_sql, $user_id),
    ARRAY_A
);


// 年齢計算
$age = '';
if (!empty($student['birth_date'])) {
    try {
        $birth = new DateTime($student['birth_date']);
        $today = new DateTime();
        $age   = $today->diff($birth)->y . '歳';
    } catch (Exception $e) {
        $age = '';
    }
}

$address_parts = [];

if (!empty($student['postal_code'])) {
    $address_parts[] = '〒' . $student['postal_code'];
}

if (!empty($student['prefecture'])) {
    $address_parts[] = $student['prefecture'];
}

// 今後、市区町村などが増えてもここに足せる
$address = implode(' ', $address_parts);



?>


<style>
/* 受講中の講座テーブル専用の罫線 */
.admin-learner-detail .admin-table {
  border-collapse: collapse;
  border: 1px solid #6b6b6b;        /* ← テーブル全体を囲う枠 */
}

.admin-learner-detail .admin-table th,
.admin-learner-detail .admin-table td {

  border: 1px solid #6b6b6b;        /* ← 行・列の細い罫線 */
  padding: 6px 8px;
}

.admin-learner-detail .admin-table thead th {
  background: #f8fafc;           /* 見出しを少しだけ区別 */
  font-weight: 600;
}

.admin-learner-detail .admin-table {
  width: 80%;
  table-layout: fixed;
}

.admin-learner-detail .admin-table th {
  width: 100px;
  white-space: nowrap;
}

.admin-learner-detail .admin-table td {
/*  width: auto;*/

  width: 600px;

}

⑤ 保存手順

</style>


<?php
get_header();

$nav = get_template_directory() . '/templates/parts/mypage-nav.php';
if (file_exists($nav)) {
    include $nav;
}
?>

<div class="site-wrapper">
  <div class="kiin-admin-container">

    
    
      <main class="admin-learner-detail">

      <h2>受講者詳細</h2>

      <!-- 基本情報 -->
      <section class="card">
        <h3>基本情報</h3>
        <table class="admin-table">
          <tr>
            <th>氏名</th>
            <td><?php echo esc_html($student['last_name'].' '.$student['first_name'].'（'.$student['last_name_kana'].' '.$student['first_name_kana'].'）'); ?>
          </td>
          </tr>
          <tr>
            <th>メール</th>
            <td><?php echo esc_html($student['email']); ?></td>
          </tr>
          <tr>



          
          <tr>
            <th>年齢</th>
            <td>
              <?php echo $age !== '' ? esc_html($age) : '—'; ?>
            </td>
          </tr>

          <tr>
            <th>住所</th>
            <td>
              <?php echo $address !== '' ? esc_html($address) : '—'; ?>
            </td>
          </tr>



        <tr>
        <th>本学学生区分</th>
        <td>

            <label>
            <input type="radio"
                    name="is_alumni"
                    value="No"
                    <?php checked($student['is_alumni'], 'No'); ?>>
            一般
            </label>

            <label style="margin-left:12px;">
            <input type="radio"
                    name="is_alumni"
                    value="Yes"
                    <?php checked($student['is_alumni'], 'Yes'); ?>>
            卒業生
            </label>

            <button
            type="button"
            class="kiin-update-alumni kiin-btn kiin-btn--sm kiin-btn--secondary"
            data-user="<?php echo intval($student['id']); ?>"
            style="margin-left:12px;">
            更新
            </button>

        </td>
        </tr>

          

          <!-- 受講生区分 -->
          <tr>
            <th>受講生区分</th>
            <td>
              <div class="participation-selector">
                <label><input type="radio" name="participation_type" value="New_Individual" <?php checked($student['participation_type'], 'New_Individual'); ?> onclick="toggleCorporateField(false)"> 初回受講</label>
                <label style="margin-left:12px;"><input type="radio" name="participation_type" value="Enrolled_Individual" <?php checked($student['participation_type'], 'Enrolled_Individual'); ?> onclick="toggleCorporateField(false)"> 塾生</label>
                <label style="margin-left:12px;"><input type="radio" name="participation_type" value="Organization" <?php checked($student['participation_type'], 'Organization'); ?> onclick="toggleCorporateField(false)"> 団体受講</label>
                <label style="margin-left:12px;"><input type="radio" name="participation_type" value="Corporate" id="type_corporate" <?php checked($student['participation_type'], 'Corporate'); ?> onclick="toggleCorporateField(true)"> 法人受講</label>

                <!-- 法人コード入力欄（連動表示） -->
                <div id="corporate_info_field" style="margin-top: 10px; padding: 10px; background: #f0f4f8; border-radius: 4px; <?php echo ($student['participation_type'] === 'Corporate') ? '' : 'display: none;'; ?>">
                  <label style="font-weight: bold; font-size: 0.9em;">
                    法人コード (6桁数字): 
                    <input type="text" id="corporate_code" name="corporate_code" 
                           value="<?php echo esc_attr($student['corporate_code'] ?? ''); ?>" 
                           maxlength="6" pattern="\d{6}" placeholder="123456" 
                           style="width: 80px; padding: 2px 5px;">
                  </label>
                </div>

                <div style="margin-top:10px;">
                  <button type="button" 
                          class="kiin-update-participation kiin-btn kiin-btn--sm kiin-btn--secondary" 
                          data-user="<?php echo intval($student['id']); ?>">
                    受講区分を更新
                  </button>
                </div>
              </div>
            </td>
          </tr>

          <!-- 法人コード -->
          <tr>
            <th>法人コード</th>
            <td>
              <?php echo !empty($student['corporate_code']) ? esc_html($student['corporate_code']) : '—'; ?>
            </td>
          </tr>

          <!-- 法人名 -->
          <tr>
            <th>法人名</th>
<td>
              <?php echo !empty($student['joined_corporate_name']) ? esc_html($student['joined_corporate_name']) : '—'; ?>
            </td>
          </tr>

          <!-- 管理者区分（既存のまま） -->
          

          <tr>
            <th>管理者区分</th>
                <td>

                <label>
                <input type="radio" name="admin_role" value="No"
                <?php checked($student['is_admin'], 'No'); ?>>
                一般
                </label>

                <label style="margin-left:12px;">
                <input type="radio" name="admin_role" value="Yes"
                <?php checked($student['is_admin'], 'Yes'); ?>>
                管理者
                </label>

                <button
                class=" kiin-update-admin kiin-btn kiin-btn--sm kiin-btn--secondary "
                data-user="<?php echo intval($student['id']); ?>"
                style="margin-left:12px;">
                更新
                </button>
                </td>
          </tr>


        </table>
      </section>

      <!-- 受講講座 -->
      <section class="card" style="margin-top:24px;">
        <h3>受講中の講座</h3>

        <?php if (empty($courses)): ?>
          <p>受講中の講座はありません。</p>
        <?php else: ?>
          <table class="admin-table">
          <thead>
          <tr>
            <th>講座</th>
            <th>受講料</th>
            <th>入金状況</th>
            <th>受講理由</th>
            <th>課題提出</th>
          </tr>
        </thead>

          
          
        
        <tbody>
        <?php foreach ($courses as $c): ?>
          <tr>

            <td>
              <?php echo esc_html($c['course_code'].'：'.$c['course_title']); ?>
            </td>

            <td style="text-align:right;">
                <?php if (!empty($c['cancellation_date'])): ?>
                    キャンセル<br>
                    <?php echo esc_html($c['cancellation_date']); ?>
                <?php else: ?>
                    <?php echo number_format((int)($c['course_fee'] ?? 0)); ?>円
                <?php endif; ?>
            </td>

           <td style="text-align:center;">
                <?php if (!empty($c['cancellation_date'])): ?>


                <?php elseif (empty($c['payment_date'])): ?>

                    <span style="color:red;">未入金</span>

                <?php else: ?>

                    <?= esc_html($c['payment_date']) ?>

                <?php endif; ?>
            </td>

            

            <td style="text-align:center;">

                <?php if (!empty($c['cancellation_date'])): ?>


                <?php else: ?>
                        <?php
                        $reason = trim((string)($c['reason_for_participation'] ?? ''));
                        echo ($reason !== '')
                        ? '済'
                        : '<span style="color:#999;">未</span>';
                        ?>



                <?php endif; ?>






            </td>

            <td style="text-align:center;">



                <?php if (!empty($c['cancellation_date'])): ?>


                <?php else: ?>
                        <?php
                        $status = trim((string)($c['report_status'] ?? ''));
                        echo ($status !== '')
                        ? esc_html($status)
                        : '<span style="color:#999;">未提出</span>';
                        ?>


                <?php endif; ?>







            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>


          </table>
        <?php endif; ?>
      </section>

      <div style="margin-top:24px;">
        <a href="<?php echo esc_url(home_url('/admin-learner-list')); ?>" class="kiin-btn kiin-btn--secondary">
          一覧へ戻る
        </a>
      </div>

    </main>
  </div>
</div>

<?php get_footer(); ?>