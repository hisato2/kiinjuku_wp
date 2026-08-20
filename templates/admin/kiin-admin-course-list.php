<?php
/**
 * Template Name: Course Guide
 */


if (session_status() === PHP_SESSION_NONE) { session_start(); }





$isAdmin       = (($_SESSION['is_admin'] ?? 'No') === 'Yes');
$isCorpContact = (($_SESSION['is_corporate_contact'] ?? 'No') === 'Yes');

global $wpdb;

/** 並び替え（ホワイトリスト） */
$sort = isset($_GET['sort']) ? sanitize_key($_GET['sort']) : 'date';
$order_by = ($sort === 'code') ? 'code ASC' : 'date ASC';

/** 取得 */

$edit_year = $_SESSION['edit_year']; // セッションから取得
$courses = $wpdb->get_results(
    $wpdb->prepare("SELECT * FROM courses WHERE year = %d ORDER BY {$order_by}", $edit_year),
    ARRAY_A
);



get_header();

/** マイページナビ（存在すれば） */
$nav = get_template_directory() . '/templates/parts/mypage-nav.php';
if (file_exists($nav)) { include $nav; }
?>

<!-- handoutリンクの見た目（チップ風） -->
<style>
.course-handouts {
    margin-top: 10px;
}

.course-handouts__title {
    display: block;
    margin-bottom: 6px;
    color: #334155;
    font-weight: 600;
}

.course-handouts__list {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.doc-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 12px;
    border: 1px solid #e2e8f0;
    border-radius: 999px;
    background: #fff;
    color: #0f172a;
    text-decoration: none;
    box-shadow: 0 1px 1px rgba(0, 0, 0, .02);
    transition: background .15s ease, border-color .15s ease, transform .02s ease;
}

.doc-chip:hover {
    background: #f8fafc;
    border-color: #94a3b8;
}

.doc-chip:active {
    transform: translateY(1px);
}

.doc-chip__icon {
    width: 16px;
    height: 16px;
    display: block;
}

.doc-chip__ext {
    font-size: 12px;
    padding: 2px 6px;
    border-radius: 999px;
    background: #eef2ff;
    color: #3730a3;
}


.profile-container {
    display: flex;
    flex-direction: column;
    gap: 2rem;
}

.speaker-profile-wrapper {
    display: flex;
    flex-direction: row;
    gap: 1rem;
    flex-wrap: wrap;
}



/* =======================
   終了ステータス
   ======================= */

.course-status-red {
  color: red;
  
  text-align: center;
}

.course-status-hold {
  color: #ff8c00;
  text-align: center;
}

</style>

<div class="site-wrapper">
    <div class="kiin-container">
        <main>


           <?php include get_template_directory() . '/templates/parts/edit_year_change.php'; ?>


            <!-- ▼ ソートボタン -->
            <div style="margin: 20px 0; text-align: right;">
                <a class="kiin-btn kiin-btn--deposit kiin-btn--sm " href="<?php echo esc_url( add_query_arg('sort','date') ); ?>">日付順</a>
                <a class="kiin-btn kiin-btn--deposit kiin-btn--sm " href="<?php echo esc_url( add_query_arg('sort','code') ); ?>">コード順</a>
            </div>

            <h2 id="courses_list">講座一覧</h2>

            <?php if (!empty($courses)): ?>
            <?php foreach ($courses as $course): ?>
            <?php








            $code = (string)($course['code'] ?? '');
            $first_letter = strtoupper(substr($code, 0, 1));


            $color_class = kiin_get_course_color_class($course['code'] ?? '');


     

            // ▼ handout の存在チェック＆配列化（/kiin-handout 経由の署名URLに変換）
            $handouts = [];
            for ($i = 1; $i <= 5; $i++) {
              $fileCol  = "handout{$i}_file";
              $titleCol = "handout{$i}_title";
              $file  = trim((string)($course[$fileCol]  ?? ''));
              $title = trim((string)($course[$titleCol] ?? ''));

              if ($file !== '') {
                if ($title === '') { $title = "資料{$i}"; }
                // functions.php に kiin_handout_url() がある場合はそれを使う（直リンク回避）
                if (function_exists('kiin_handout_url')) {
                  $url = kiin_handout_url((int)$course['id'], $i);
                } else {
                  // フォールバック（直リンク。後で functions.php を整備したら自然に置き換わります）
                  $url = $file;
                }
                $handouts[] = ['title' => $title, 'url' => $url];
              }
            }
          ?>


            <!-- 各講座の表示ブロック -->
            <section class="lec_area"
                id="<?php echo esc_attr($code !== '' ? $code : ('course-' . (int)$course['id'])); ?>">
                <div class="lec_text">

                    <!-- コード＋基本情報（横並び） -->

                    <div class="course-header">



                        <div class="kiin-course-header <?= esc_attr($color_class) ?>">
                            
                            <div class="kiin-course-code-box">
                                <?= esc_html($course['code'] ?? '') ?>
                            </div>

                            <div class="kiin-course-title">
                                <?= esc_html($course['title'] ?? '') ?>
                            </div>

                        </div>


                    </div>
                    <div class="course-header">


                        <div class="course-info">
                            <?php echo esc_html($course['date'] ?? ''); ?>　
                            <?php echo esc_html($course['time_slot'] ?? ''); ?>　
                            <?php echo esc_html($course['lecture_time'] ?? ''); ?>　
                            <?php
                $format = $course['course_format'] ?? '';
                $format_class = ($format === 'オンライン') ? 'label-online' : (($format === '対面・オンライン') ? 'label-hybrid' : '');
                ?>
                            <span class="label <?php echo esc_attr($format_class); ?>">
                                <?php echo esc_html($format); ?>
                            </span>
                            　<?php echo number_format((int)($course['course_fee'] ?? 0)); ?>円
                        </div>




                                    <!-- ステータス -->
                        <?php if (!empty($course['status']) && $course['status'] === 'closed'): ?>
                            <span class="course-status-red">終了</span>

                        <?php elseif (!empty($course['status']) && $course['status'] === 'on hold'): ?>
                            <span class="course-status-hold">一時停止</span>

                        <?php else: ?>
                            <span>&nbsp;</span>
                        <?php endif; ?>




                    </div>


                    <!-- キーワード -->
                    <?php if (!empty($course['keywords'])): ?>
                    <div class="course-keywords">[キーワード] <?php echo esc_html($course['keywords']); ?></div>
                    <?php endif; ?>


                    <hr class="lec_info" style="border-top: 1px solid <?php echo esc_attr($color_class); ?>;">

                    <!-- 講義内容 -->
                    <p><strong>【講義内容】</strong><br>
                        <?php echo nl2br(esc_html($course['description'] ?? '')); ?>
                    </p>

                    <!-- 詳細資料 -->
                    <?php if (!empty($handouts)): ?>
                    <div class="course-handouts">
                        <strong class="course-handouts__title">詳細資料</strong>
                        <div class="course-handouts__list">
                            <?php foreach ($handouts as $h): ?>
                            <?php
                $path = parse_url($h['url'], PHP_URL_PATH) ?? '';
                $ext  = strtoupper(pathinfo($path, PATHINFO_EXTENSION) ?: '');
                if ($ext === '') { $ext = 'DOC'; }
                ?>
                            <a class="doc-chip" href="<?php echo esc_url($h['url']); ?>" target="_blank" rel="noopener">
                                <svg class="doc-chip__icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M12 3v10m0 0 4-4m-4 4-4-4M4 17v3h16v-3" stroke="currentColor"
                                        stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <span><?php echo esc_html($h['title']); ?></span>
                                <span class="doc-chip__ext"><?php echo esc_html($ext); ?></span>
                            </a>
                            <?php endforeach; ?>
                        </div>
                        <small style="color:#64748b;">※ 資料リンクはログイン後、ダウンロード用ゲートを経由して配布されます。</small>
                    </div>
                    <?php endif; ?>

                    <hr class="lec_divider">

                    <!-- 講師プロフィール（縦に表示、見出しなし） -->
                    <div class="profile-container">
                        <?php
    $speakers = isset($course['speaker']) ? explode('/', $course['speaker']) : [''];
    $positions = isset($course['position']) ? explode('/', $course['position']) : [''];
    $profiles = isset($course['profile']) ? explode('/', $course['profile']) : [''];
    $speaker_images = [
        $course['speaker1_image'] ?? '',
        $course['speaker2_image'] ?? ''
    ];
    ?>

                        <?php for ($i = 0; $i < count($speakers); $i++): ?>
                        <div class="speaker-profile-wrapper"
                            style="display: flex; gap: 1rem; margin-bottom: 2rem; flex-wrap: wrap;">
                            <?php if (!empty($speaker_images[$i])): ?>
                            <div class="profile-photo" style="flex: 0 0 auto;">
                                <img class="lecturer"
                                    src="<?php echo esc_url(kiin_full_image_url($speaker_images[$i])); ?>"
                                    alt="講師写真<?php echo $i + 1; ?>">
                            </div>
                            <?php endif; ?>

                            <div class="profile-text" style="flex: 1;">
                                <p>
                                    <span class="speaker-name"
                                        style="font-weight: bold;"><?php echo esc_html($speakers[$i] ?? ''); ?></span><br>
                                    <?php if (!empty($positions[$i])): ?>
                                    <span class="speaker-position">［<?php echo esc_html($positions[$i]); ?>］</span><br>
                                    <?php endif; ?>
                                    <?php if (!empty($profiles[$i])): ?>
                                    <span class="speaker-profile"><?php echo nl2br(esc_html($profiles[$i])); ?></span>
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                        <?php endfor; ?>
                    </div>

                    <!-- アクション（管理者のみ編集） -->
                    <?php if ($isAdmin): ?>
                    <div class="lec_actions">
                        <button type="button" class="kiin-btn kiin-btn--deposit kiin-btn--sm " 
                            onclick="location.href='<?php echo esc_url( add_query_arg('id', (int)($course['id'] ?? 0), home_url('/course-edit')) ); ?>'">
                            編集する
                        </button>
                    </div>
                    <?php endif; ?>

                </div>
            </section>


            <?php endforeach; ?>
            <?php else: ?>
            <p>現在、掲載中の講座はありません。</p>
            <?php endif; ?>

        </main>
    </div>
</div>




<span class="spacer-ss"></span>


    <p style="text-align:center;">
        <a class="kiin-btn kiin-btn--deposit" href="<?php echo esc_url( home_url('/course-add') ); ?>">新規講座登録</a>
    </p>

<span class="spacer-ss"></span>


<script>
(function() {
    const key = "courseListScroll";

    // ページがアンロード（閉じる・リロード・遷移）される直前にスクロール位置を保存
    window.addEventListener("beforeunload", function() {
        try {
            localStorage.setItem(key, window.scrollY.toString());
            console.log("保存(beforeunload): " + window.scrollY);
        } catch (e) {
            console.log("保存エラー", e);
        }
    });

    // ページ読み込み時（DOM構築後）
    document.addEventListener("DOMContentLoaded", function() {
        const pos = localStorage.getItem(key);
        console.log("復元位置(DOMContentLoaded): ", pos);
        if (pos !== null) {
            window.scrollTo(0, parseInt(pos, 10));
            localStorage.removeItem(key);
        }
    });
})();
</script>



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