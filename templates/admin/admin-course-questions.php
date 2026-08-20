<?php
/**
 * Template: Admin Course Questions
 */

if (session_status() === PHP_SESSION_NONE) { session_start(); }


$edit_year = (int)$_SESSION['edit_year'];

global $wpdb;

if (empty($_SESSION['user_id'])) {
  $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? home_url('/');
  wp_safe_redirect(home_url('/kiin-login-member'));
  exit;
}

$code = isset($_GET['code']) ? sanitize_text_field(wp_unslash($_GET['code'])) : '';
$mode = ($code !== '') ? 'detail' : 'index';

$courseHeader = null;
$rows = [];
$list = [];



if ($mode === 'detail') {

  $courseHeader = $wpdb->get_row(
    $wpdb->prepare("
      SELECT c.* 
      FROM courses c 
      WHERE c.code = %s 
      AND c.year = %d
    ", $code, $edit_year),
    ARRAY_A
  );

  if (!$courseHeader) {
    $courseHeader = $wpdb->get_row(
      $wpdb->prepare("
        SELECT 
          course_code AS code, 
          MAX(course_title) AS title,
          MAX(speaker) AS speaker
        FROM course_participation 
        WHERE course_code = %s
        AND fiscal_year = %d
      ", $code, $edit_year),
      ARRAY_A
    );
  }

  $rows = $wpdb->get_results(
    $wpdb->prepare("
      SELECT 
        full_name,
        corporate_name,
        birth_date,
        reason_for_participation
      FROM course_participation
      WHERE course_code = %s
      AND fiscal_year = %d
      AND reason_for_participation IS NOT NULL
      AND TRIM(reason_for_participation) <> ''
      ORDER BY id ASC
    ", $code, $edit_year),
    ARRAY_A
  );

} else {

  // ★★★★★ 修正ここ ★★★★★


$list = $wpdb->get_results(

  $wpdb->prepare("
    SELECT
      cp.course_code AS code,
      MAX(cp.course_title) AS title,
      MAX(c.speaker) AS speaker,
      COUNT(*) AS total_entries,
      SUM(
        CASE 
          WHEN cp.reason_for_participation IS NOT NULL 
          AND TRIM(cp.reason_for_participation) <> '' 
          THEN 1 ELSE 0 
        END
      ) AS question_count

    FROM course_participation cp
    LEFT JOIN courses c 
      ON c.code = cp.course_code
     AND c.year = cp.fiscal_year

    WHERE cp.fiscal_year = %d
    AND (cp.cancellation_date IS NULL OR cp.cancellation_date = '')

    GROUP BY cp.course_code
    ORDER BY cp.course_code ASC
  ", $edit_year),
  ARRAY_A
);

}

get_header();




?>


<div class="site-wrapper">

<?php 
    $nav = get_template_directory() . '/templates/parts/mypage-nav.php';
    if (file_exists($nav)) { include $nav; }



  include get_template_directory() . '/templates/parts/edit_year_change.php'; ?>

  <div class="kiin-admin-container">

    <main>

      <header class="page-header">
        <?php if ($mode === 'detail'): ?>
        <h1>受講理由一覧（詳細）</h1>
        <?php else: ?>
        <h1>受講理由一覧</h1>
        <?php endif; ?>
      </header>

      <?php if ($mode === 'detail'): ?>

      <?php
        $c = $courseHeader ?: ['code'=>$code, 'title'=>'', 'speaker'=>''];
        $color_class = kiin_get_course_color_class((string)$c['code']);

      ?>




        <section>

              <div class="kiin-course-header <?= esc_attr($color_class) ?>">
                  
                  <div class="kiin-course-code-box">
                      <?= esc_html($c['code'] ?? '') ?>
                  </div>

                  <div class="kiin-course-title">
                      <?= esc_html($c['title'] ?? '') ?>
                  </div>


                  <?php if (!empty($c['speaker'])): ?>
                  <span class="muted" style="margin-left:10px;">
                    （<?= esc_html($c['speaker']); ?>）
                  </span>
                  <?php endif; ?>

              </div>


              <?php if (!empty($rows)): ?>

              <section >

                <?php foreach ($rows as $p): ?>

                  <div style="margin-top:15px; padding-bottom:10px; border-bottom:1px solid #5e5e5e;">



                  <?php
                  $age = '';
                  if (!empty($p['birth_date']) && strtotime($p['birth_date']) !== false) {
                      $birth = new DateTime($p['birth_date']);
                      $today = new DateTime();
                      $age = $today->diff($birth)->y;
                  }
                  ?>

                  <strong>
                    <?= esc_html($p['full_name']) ?>

                    </strong>
                    

                    <?php if ($age !== ''): ?>
                      （<?= esc_html($age) ?>才）
                    <?php endif; ?>


                      <?php if (!empty($p['corporate_name'])): ?>
                        <?= esc_html($p['corporate_name']) ?>
                      <?php endif; ?>


                    <div style="margin-top:8px;">
                      <strong>申込理由：</strong><br>
                      <?= nl2br(esc_html($p['reason_for_participation'])) ?>
                    </div>

                  </div>

                <?php endforeach; ?>

              </section>

              <?php else: ?>

              <p style="margin-top:20px;">受講目的はまだ登録されていません。</p>

              <?php endif; ?>






            <div class="actions">
                <a class="kiin-btn kiin-btn--secondary" href="<?= esc_url(home_url('/course-questions')); ?>">
                  一覧に戻る
                </a>
            </div>
      </section>



























      <?php else: ?>

      <section>

        <div class="course-list">

          <?php foreach ($list as $row):



        

        $color_class = kiin_get_course_color_class((string)$row['code']);
        $detailUrl  = add_query_arg(['code' => $row['code']], home_url('/course-questions'));

?>



          <div style="margin-top:15px; padding-bottom:10px; border-bottom:1px solid #5e5e5e;">


          <div class="course-group">


          
              <div class="actions">
                <a class="kiin-btn kiin-btn--primary kiin-btn--sm" href="<?= esc_url($detailUrl); ?>">
                  受講理由閲覧
                </a>
              </div>

              
              <div class="kiin-course-header <?= esc_attr($color_class) ?>">
                  
                  <div class="kiin-course-code-box">
                      <?= esc_html($row['code'] ?? '') ?>
                  </div>

                  <div class="kiin-course-title">
                      <?= esc_html($row['title'] ?? '') ?>
                  </div>


                  <?php if (!empty($row['speaker'])): ?>
                  <span class="muted" style="margin-left:10px;">
                    （<?= esc_html($row['speaker']); ?>）
                  </span>
                  <?php endif; ?>

              </div>

         
              <div class="muted" style="font-size:14px;">
                申込合計：<?= number_format((int)$row['total_entries']); ?> 件
                <span class="count-pill">質問数：<?= number_format((int)$row['question_count']); ?></span>
              </div>

  
            </div>

            </div>

          <?php endforeach; ?>

        </div>

      </section>

      <?php endif; ?>

    </main>
  </div>
</div>


<script>

// =============================
// 編集年度を設定します
// =============================

function updateYear() {
    const yearSelect = document.getElementById('year-select');
    const year = yearSelect.value;
    
    // 処理中に何度も変更されないよう一時的に無効化（任意）
    yearSelect.disabled = true;

    const formData = new FormData();
    formData.append('action', 'set_edit_year');
    formData.append('edit_year', year);

    fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById('current-year').innerText = year;
            // 成功したことがわかるように少し工夫（アラートはお好みで）
            alert('対象年度を ' + year + ' に更新しました');
            location.reload(); // ✅ ← これでリロードされます
        } else {
            alert('更新に失敗しました');
        }
    })
    .catch(error => {
        console.error('Error:', error);
    })
    .finally(() => {
        // セレクトボックスを再度有効化
        yearSelect.disabled = false;
    });
}
</script>


<?php get_footer(); ?>