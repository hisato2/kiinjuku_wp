<?php

/**
 * Template Name: Course Guide
 */
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

// $_SESSION['user_type'] が未定義なら空文字をセット
if (!isset($_SESSION['user_type'])) {
    $_SESSION['user_type'] = '';
}

// フィルターパラメータ取得
$sort     = isset($_GET['sort']) ? sanitize_key($_GET['sort']) : 'date';
$method   = isset($_GET['method']) ? sanitize_key($_GET['method']) : 'all';
$duration = isset($_GET['duration']) ? sanitize_key($_GET['duration']) : 'all';
$recruit  = isset($_GET['recruit']) ? sanitize_key($_GET['recruit']) : 'all';

$orderBy = ($sort === 'code') ? 'code ASC, date ASC' : 'date ASC, code ASC';

$whereConditions = [];

// 開催方法
if ($method === 'online') {
    $whereConditions[] = "course_format LIKE '%オンライン%'";
} elseif ($method === 'offline') {
    $whereConditions[] = "course_format LIKE '%対面%'";
}

// 講義時間
if ($duration === '90') {
    $whereConditions[] = "lecture_time LIKE '%90%'";
} elseif ($duration === '180') {
    $whereConditions[] = "lecture_time LIKE '%180%'";
}
// 募集中フィルター（NULLも含む）
if ($recruit === 'yes') {
    $whereConditions[] = "(status IS NULL OR (status != 'closed' AND status != 'on hold'))";
}


  $whereConditions[] = "year = " . intval($_SESSION['edit_year']);




// WHERE句
$whereClause = '';
if (!empty($whereConditions)) {
    $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
}

global $wpdb;
$query = "SELECT * FROM courses {$whereClause} ORDER BY {$orderBy}";
$courses = $wpdb->get_results($query, ARRAY_A);



?>


<span id="kiin_page_top"></span>







<style>


/* =======================
   共通レイアウト・ユーティリティ
   ======================= */

.internal-menu {
}

.course-content {
    padding-right: 0.2rem !important;
    padding-left: 0.2rem !important;
}

#courses_list {
    margin-top: 50px;
}

.list-disp-m11 {
    display: none !important;
}

.list-content-p {
    display: block;
}

.list-content-m {
    display: none !important;
}

.lec_area {
  scroll-margin-top: 190px;
}

/* レスポンシブ小画面 */
@media (max-width: 465px) {
    .list-content-p {
        display: none !important;
    }
    .list-content-m {
        display: block !important;
    }

    .course-catalog-title {
        font-weight: 400;
        font-size: 1.0em;
        margin: 2px 0 2px;
    }

    .course-keywords {
        font-size: 0.9em;
    }

    h3 {
       font-size: 0.8rem !important;
    }

    .banner-label {
       font-weight: 400;
       font-size: 0.9rem;
       margin-bottom: 2px;
       border-radius: 10px;
       padding: 2px 8px;
       width: 70px;
       margin-right: 0.2rem;
    }
}

/* =======================
   講座テーブルレイアウト
   ======================= */

.card-container {
  width: 100%;
}

.internal-menu2 {
  margin-bottom: 0;
}

.course-row-wrapper {
  display: table;
  width: 100%;
  table-layout: fixed;
  border-spacing: 0;
}

.course-row {
  display: table-row;
}

.td-box {
  display: table-cell;
  padding: 4px 4px;
  line-height: 1.2;
  vertical-align: top;
  word-break: break-word;
  text-align: left;
  border-bottom: 1px solid #ccc;
  border-right: 1px solid #ccc;
}

/* 行の左罫線 */
.course-row .td-box:first-child {
  border-left: 1px solid #ccc;
}

/* 最初の行の上罫線 */
.course-row-wrapper:first-child .td-box {
  border-top: 1px solid #ccc;
}

/* 各列の固定幅 */
.course-row .td-box:nth-child(1) { width: 48px; }
.course-row .td-box:nth-child(2) { width: 15%; }
.course-row .td-box:nth-child(3) { width: 10%; }
.course-row .td-box:nth-child(4) { width: 10%; }
.course-row .td-box:nth-child(5) { width: 37%; }
.course-row .td-box:nth-child(6) { width: 12%; }
.course-row .td-box:nth-child(7) { width: 42px; }



/* =======================
   色指定（サブタイトルを含む）
   ======================= */

/* サブタイトル色（通常 and hover） */
.list-e .course-subtitle-text,
.course-link:hover .list-e .course-subtitle-text {
  color: var(--course_e) !important;
}

.list-b .course-subtitle-text,
.course-link:hover .list-b .course-subtitle-text {
  color: var(--course_b) !important;
}

.list-p .course-subtitle-text,
.course-link:hover .list-p .course-subtitle-text {
  color: var(--course_p) !important;
}

.list-o .course-subtitle-text,
.course-link:hover .list-o .course-subtitle-text {
  color: var(--course_o) !important;
}




/* =======================
   テキスト・タイトル関連
   ======================= */

.course-title {
  font-weight: 400 !important;
  white-space: normal;
  word-break: break-word;
  overflow-wrap: break-word;
  display: block;
  max-width: 100%;
}

/* 強調用 */
.course-title-bold {
  font-weight: bold;
}

/* 小サブテキスト */
.sub {
  font-size: 0.9em;
  color: #555;
}

/* =======================
   リンク全体のホバー制御
   ======================= */

.course-link {
  display: block;
  color: inherit;
  text-decoration: none;
  transition: background-color 0.3s ease, color 0.3s ease;
}

.course-link:hover {
  background-color: #f0f0f0;
  
  color: inherit;
}


/* タイトルホバー時の強調 */
.course-link:hover .course-title,
.course-link:hover .course-title-bold {
  font-weight: bold;
  text-decoration: none;
}

/* =======================
   サブタイトル（デフォルト）
   ======================= */

.course-subtitle-text {
  font-size: 0.9em;
  display: block;
  color: inherit;
}

/* =======================
   コースコードバッジ
   ======================= */

.course-code-badge,
.course-id {
  display: inline-block;
  background: #fff;
  padding: 2px 8px;
  border-radius: 999px;
  font-weight: bold;
  font-size: 0.9em;
  border: 2px solid currentColor;
  color: inherit !important;
  transition: background-color 0.3s ease, color 0.3s ease;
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



/* モバイル時テーブルを縦並びに */

@media screen and (max-width: 768px) {
  .course-row-wrapper {
    font-size: 90%;
  }

.course-row .td-box:nth-child(1) { width: 48px; }
.course-row .td-box:nth-child(2) { width: 15%; }
.course-row .td-box:nth-child(3) { width: 10%; }
.course-row .td-box:nth-child(7) { width: 42px; }

  .course-row .td-box:nth-child(4),
  .course-row .td-box:nth-child(6) {
    display: none;
  }
}



</style>



<?php
    get_header();
?>



<link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/css/back-to-top.css">
<div class="site-wrapper">
    <div class="kiin-container">
        <main class="page-aboutus">



            <?php include get_template_directory() . '/templates/parts/course-guide-nav.php';?>


        <!--一時的な設定です。######################################################################################
            <?php include get_template_directory() . '/templates/parts/edit_year_change.php'; ?>
        -->



            <?php
                // ソートリンク（現在の選択を維持）
                $base   = home_url('/course-catalog');

                $common = [];
                if (!empty($selectedIds)) {
                    $common['ids'] = implode(',', $selectedIds);
                }
                $dateUrl = add_query_arg($common + ['sort' => 'date'], $base) . '#courses_list';
                $codeUrl = add_query_arg($common + ['sort' => 'code'], $base) . '#courses_list';
            ?>
            <section ID="courses_list" class="list_course">
                <div class="filter-bar">
                    <!-- 表示順 -->
                    <div class="filter-group">
                        <div class="course-dropdown" data-key="sort" id="orderDropdown">
                            <span>表示順</span>
                            <span class="link-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48">
                                    <polyline points="30 21 24 27 18 21" />
                                </svg>
                            </span>
                            <div class="course-options">
                                <div data-value="date">日付順</div>
                                <div data-value="code">コード順</div>
                            </div>
                        </div>
                    </div>
                    <!-- 開催方法 -->
                    <div class="filter-group">
                        <div class="course-dropdown" id="methodDropdown">
                            <span>開催方法</span>
                            <span class="link-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48">
                                    <polyline points="30 21 24 27 18 21" />
                                </svg>
                            </span>
                            <div class="course-options">
                                <div data-value="online">オンライン</div>
                                <div data-value="offline">対面</div>
                                <div data-value="all">すべて</div>
                            </div>
                        </div>
                    </div>
                    <!-- 講義時間 
                    <div class="filter-group">
                        <div class="course-dropdown" id="durationDropdown">
                            <span>講義時間</span>
                            <span class="link-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48">
                                    <polyline points="30 21 24 27 18 21" />
                                </svg>
                            </span>
                            <div class="course-options">
                                <div data-value="90">90分</div>
                                <div data-value="180">180分</div>
                                <div data-value="all">すべて</div>
                            </div>
                        </div>
                    </div>-->
                    <!-- 募集中ボタン -->
                    <button class="toggle-button" id="recruitingButton">募集中</button>
                </div>



                <h2>講座一覧</h2>
                <p>
                    講座の申込には
                    <a href="<?php echo esc_url(home_url('/kiin-login-member')); ?>" class="kiin-link-text">ログイン</a>
                    してください。初めての方は
                    <a href="<?php echo esc_url(home_url('/register')); ?>" class="kiin-link-text">メンバー登録</a>
                    をお願いします。
                </p>
                <div class="card-container">
                    <?php foreach ($courses as $course): ?>
                        <?php
                            $prefix = strtoupper(substr($course['code'], 0, 1));
                            switch ($prefix) {
                                case 'E': $class = 'list-e'; break;
                                case 'B': $class = 'list-b'; break;
                                case 'P': $class = 'list-p'; break;
                                default:  $class = 'list-o';
                            }
                            $titleParts = explode('—', $course['title'], 2);
                            $mainTitle = trim($titleParts[0]);
                            $subTitle = isset($titleParts[1]) ? '—' . trim($titleParts[1]) : '';
                            $dateParts = explode('・', $course['date']);                        
                            $parts = explode('年', $dateParts[0]);
                            $SdateParts = isset($parts[1]) ? $parts[1] : '';
                            $speakerParts = explode('/', $course['speaker']);
                        ?>
                        <!-- 修正後：色クラスを親要素に一括指定 -->
                        <!-- 色クラスを全体に適用 -->
                        <div class="internal-menu2 <?= $class ?>">
                            <!-- Aタグで全体を囲む -->
                            <a href="#<?= htmlspecialchars($course['code']) ?>" class="course-link">
                                <div class="course-row-wrapper">
                                    <div class="course-row">
                                        <!-- コード -->
                                        <div class="td-box">
                                            <span class="course-id"><?= htmlspecialchars($course['code']) ?></span>
                                        </div>
                                        <!-- 日付 -->
                                        <div class="td-box">
                                            <?php if (!empty($SdateParts)): ?>
                                                <div><?= htmlspecialchars($SdateParts) ?></div>
                                            <?php endif; ?>
                                            <?php if (!empty($dateParts[1])): ?>
                                                <div><?= htmlspecialchars($dateParts[1]) ?></div>
                                            <?php endif; ?>
                                        </div>
                                        <!-- 時間 -->
                                        <div class="td-box">
                                            <?php if (preg_match('/^(各講座)(.+)$/u', $course['lecture_time'], $matches)): ?>
                                                <div><?= htmlspecialchars($matches[1]) ?></div>
                                                <div><?= htmlspecialchars($matches[2]) ?></div>
                                            <?php else: ?>
                                                <div><?= htmlspecialchars($course['lecture_time']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                        <!-- 形式 -->
                                        <div class="td-box">
                                            <?php
                                            if ($course['course_format'] === '対面・オンライン') {
                                                foreach (explode('・', $course['course_format']) as $part) {
                                                    echo '<div>' . htmlspecialchars($part) . '</div>';
                                                }
                                            } else {
                                                echo '<div>' . htmlspecialchars($course['course_format']) . '</div>';
                                            }
                                            ?>
                                        </div>
                                        <!-- タイトル -->
                                        <div class="td-box">
                                        <div class="course-title <?= $class ?>">
                                            <?= htmlspecialchars($mainTitle) ?>
                                        </div>
                                        <?php if ($subTitle): ?>
                                            <!-- ↓ class を追加して色を継承 -->
                                            <div class="course-subtitle-text"><?= htmlspecialchars($subTitle) ?></div>
                                        <?php endif; ?>
                                        </div>
                                        <!-- 講師 -->
                                        <div class="td-box">
                                            <?php if (!empty($speakerParts[0])): ?><div><?= htmlspecialchars($speakerParts[0]) ?></div><?php endif; ?>
                                            <?php if (!empty($speakerParts[1])): ?><div><?= htmlspecialchars($speakerParts[1]) ?></div><?php endif; ?>
                                        </div>


                                        <!-- ステータス -->
<div class="td-box">
    <?php if (!empty($course['status']) && $course['status'] === 'closed'): ?>
        <span class="course-status-red">終了</span>

    <?php elseif (!empty($course['status']) && $course['status'] === 'on hold'): ?>
        <span class="course-status-hold">一時停止</span>

    <?php else: ?>
        <span>&nbsp;</span>
    <?php endif; ?>
</div>
                                    </div>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <section ID="sec4">
                <?php
                    $previousSelection = $_SESSION['selected_courses'] ?? [];
                    $selectedIds = isset($previousSelection['ids']) ? array_map('intval', $previousSelection['ids']) : [];
                    $attendanceTypes = $previousSelection['attendance_type'] ?? [];
                ?>
                <?php if (!empty($courses)): ?>
                    <?php foreach ($courses as $course): ?>
                        <?php
                            $code = $course['code'] ?? '';
                            $first = strtoupper(substr($code, 0, 1));
                            switch ($first) {
                                case 'E':
                                $set_color = '--course_e'; 
                                break;
                                case 'B':
                                $set_color = '--course_b'; 
                                break;
                                case 'P':
                                $set_color = '--course_p';
                                break;
                                default:
                                $set_color ='--course_o';
                                break;
                            }
                        ?>
                        <section class="lec_area" id="<?= esc_attr($course['code'] ?? ('course-' . $course['id'])) ?>">
                            <div class="course-wrapper">
                                <!-- 左：コースコード -->
                                <div class="course-code-box"
                                    style="background-color: <?= 'var(' . esc_attr($set_color) . ')' ?>;">
                                    <span class="letter"><?= esc_html($course['code'] ?? '') ?></span>
                                </div>
                                <!-- 中央：コース内容 -->
                                <div class="course-main-content">
                                    <?php
                                        $date_raw = $course['date'] ?? '';
                                        $date_cleaned = preg_replace_callback('/(\d+)年|0?(\d+)月|0?(\d+)日/u', function ($matches) {
                                            if (isset($matches[1]) && $matches[1]) return (int)$matches[1] . '年';
                                            if (isset($matches[2]) && $matches[2]) return (int)$matches[2] . '月';
                                            if (isset($matches[3]) && $matches[3]) return (int)$matches[3] . '日';
                                            
                                            return '';
                                        }, $date_raw); 
                                    ?>
                                    <div class="course-meta" style="display: flex; justify-content: space-between; align-items: center;">
                                        <h3 class="course-datetime"
                                            style="color: <?= 'var(' . esc_attr($set_color) . ')' ?>; margin: 0;">
                                            <?= esc_html($date_cleaned) ?>
                                            <?= esc_html($course['time_slot']) ?>
                                        </h3>
                 <?php
    $status = $course['status'] ?? null;

    if ($status === 'closed') {
        $status_text = '終了';
        $status_color = 'var(--red)';

    } elseif ($status === 'on hold') {
        $status_text = '一時停止';
        $status_color = '#ff8c00';

    } else {
        $status_text = '';
        $status_color = 'var(--congress-title)';
    }
?>
                                        <div class="course-status" style="color: <?= $status_color ?>;">
                                            <?= $status_text ?>
                                        </div>
                                        <?php
                                            $format_class="";
                                            $format = "";
                                            $format_class = 'label-hybrid';
                                        ?>
                                    </div>
                                    <hr class="course-divider" style="border-top: 2px solid <?= 'var(' . esc_attr($set_color) . ')' ?>;">
                                    <!-- 2段目：タイトル -->
                                    <div class="course-catalog-title" style="color: var(--log-cabin);">
                                        <?= esc_html($course['title'] ?? '') ?>
                                    </div>
                                    <!-- 3段目：キーワード -->
                                    <?php if (!empty($course['keywords'])): ?>
                                        <div class="course-keywords">
                                            <!-- 「キーワード」ラベル -->
                                            <span class="keyword-label"
                                                style="background-color: <?= 'var(' . esc_attr($set_color) . ')' ?>;">
                                                キーワード
                                            </span>
                                            <!-- キーワード表示（スラッシュ区切りのまま） -->
                                            <span style="color: var(--log-cabin); font-size: 0.9em;">
                                                <?= esc_html($course['keywords']) ?>
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                    <!-- 4段目：開催方式 -->
                                    <div class="course-banner-group">
                                    <div class="course-banner">
                                        <span class="banner-label">開催方法</span>
                                        <span class="banner-format"><?= esc_html($course['course_format'] ) ?></span>
                                    </div>
                                    <?php
                                        // 日付データを取得
                                        $date_str = $course['date'] ?? '';

                                        // 中点「・」で分割して配列に（1つだけなら配列は1要素）
                                        $parts = explode('・', $date_str);
                                        $回数 = count($parts);
                                    ?>
                                    <div class="course-banner">
                                        <span class="banner-label">回数・時間</span>
                                        <span class="banner-format">回数：<?= esc_html($回数) ?>回</span>　
                                        <span class="banner-format">講義時間：<?= esc_html($course['lecture_time']) ?></span>
                                    </div>
                                    <div class="course-banner">
                                        <span class="banner-label">受講料</span>
                                        <span class="banner-format">
                                            <?= esc_html(number_format((int)($course['course_fee'] ?? 0))) ?> 円
                                        </span>
                                    </div>
                                </div>
  <?php if (
    $_SESSION['user_type'] !== 'student'
    && $status !== 'closed'
    && $status !== 'on hold'
): ?>
    <div style="margin-top:0.5rem;">
        <a
            style="color: var(--red);"
            href="<?php echo esc_url(home_url('/kiin-login-member')); ?>"
            class="kiin-link-text"
        >
            申し込みにはログインが必要です
        </a><br>
    </div>
<?php endif; ?>
                                <!-- 詳細ボタン -->
                                <button class="toggle-details-button"
                                    style="color: <?= 'var(' . esc_attr($set_color) . ')' ?>; margin-top: 0.5rem; border: none;"
                                    onclick="toggleDetails(this)">
                                    詳細を見る
                                    <svg class="arrow-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48"
                                        width="16" height="16">
                                        <polyline points="30 21 24 27 18 21" fill="none" stroke="currentColor"
                                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                </button>
                                <?php
                                    // 安全な初期化（未定義防止）
                                    $speakers = isset($course['speaker']) ? explode('/', $course['speaker']) : [''];
                                    $positions = isset($course['position']) ? explode('/', $course['position']) : [''];
                                    $profiles = isset($course['profile']) ? explode('/', $course['profile']) : [''];
                                    $speaker_images = [
                                        $course['speaker1_image'] ?? '',
                                        $course['speaker2_image'] ?? ''
                                    ];
                                ?>
                                <!-- 詳細エリア（初期は閉じておく） -->
                                <div class="course-details">
                                    <!-- 講義内容 -->
                                    <p class="course-description">
                                        <?= nl2br(esc_html($course['description'] ?? '')) ?>
                                    </p>
                                    <?php for ($i = 0; $i < count($speakers); $i++): ?>
                                        <div class="speaker-profile-wrapper" style="margin-top: <?= $i > 0 ? '2rem' : '0' ?>;">
                                            <?php if (!empty($speaker_images[$i])): ?>
                                                <div class="speaker-photo">
                                                    <img src="<?php echo esc_url(kiin_full_image_url($speaker_images[$i])) ?>" alt="講師<?= $i + 1 ?>写真">
                                                </div>
                                            <?php endif; ?>
                                            <div class="speaker-main-info">
                                                <div class="speaker-line">
                                                    <span class="speaker_kei">講師</span>
                                                    <span class="speaker-name"><?= esc_html($speakers[$i] ?? '') ?></span>
                                                </div>

                                                <?php if (!empty($positions[$i])): ?>
                                                <div class="speaker-position">［<?= esc_html($positions[$i]) ?>］</div>
                                                <?php endif; ?>

                                                <?php if (!empty($profiles[$i])): ?>
                                                <div class="speaker-bio">
                                                    <?= nl2br(esc_html($profiles[$i])) ?>
                                                </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <!-- 右：アクション -->
                            <div class="course-sidebar">
                                <?php if (
    $_SESSION['user_type'] === 'student'
    && $status !== 'closed'
    && $status !== 'on hold'
) : ?>
    <!-- 右：アクション -->
    <button
        class="select-check-button apply-course-btn <?= ($status === 'closed' || $status === 'on hold') ? 'disabled-btn' : '' ?>"
        type="button"
        data-course-id="<?= esc_attr($course['id']) ?>"
        data-course-code="<?= esc_attr($course['code']) ?>"
        data-type="default"
        style="color: var(--congress-title);"
        <?= ($status === 'closed' || $status === 'on hold') ? 'disabled' : '' ?>
    >
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="9 12 30 28" width="60" height="60"
            style="display: block;">
            <title>申し込みボタンのアイコン</title>
            <path
                d="M34.73,16.76,22,29.49a3,3,0,0,1-4.24,0L13.27,25A3,3,0,0,0,9,25H9a3,3,0,0,0,0,4.24L17.76,38A3,3,0,0,0,22,38L39,21a3,3,0,0,0,0-4.24h0A3,3,0,0,0,34.73,16.76Z"
                fill="none"
                stroke="currentColor"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                stroke-dasharray="36 4"
            />
            <path
                d="M34.73,16.76,22,29.49a3,3,0,0,1-4.24,0L13.27,25A3,3,0,0,0,9,25H9a3,3,0,0,0,0,4.24L17.76,38A3,3,0,0,0,22,38L39,21a3,3,0,0,0,0-4.24h0A3,3,0,0,0,34.73,16.76Z"
                fill="none"
                stroke="currentColor"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                stroke-dasharray="36 4"
            />
        </svg>

        <?=
            $status === 'closed'
                ? '募集終了'
                : ($status === 'on hold' ? '一時停止' : '申し込む')
        ?>
    </button>
<?php endif; ?>
                            </div>
                            </div>
                        </section>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>現在、掲載中の講座はありません。</p>
                <?php endif; ?>
            </section>
        </main>
        <div id="course-cart" style="display:none;">
            <strong>選択中の講座：</strong>
            <ul id="cart-list"></ul>
            <div id="cart-apply-wrapper" style="margin-top: 1em; text-align: center;">
                <button id="apply-btn">申し込みに進む</button>
            </div>
        </div>
    </div>
</div>


     <span class="spacer-md"></span>





<script>
function toggleDetails(button) {
    const details = button.nextElementSibling;
    details.classList.toggle('open');
    button.classList.toggle('open');

    const spanText = button.childNodes[0];
    spanText.textContent = details.classList.contains('open') ? '閉じる' : '詳細を見る';
}
</script>


<script>
document.addEventListener('DOMContentLoaded', function() {
    const isLoggedIn = <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;
    const cartBox = document.getElementById("course-cart");
    const cartList = document.getElementById("cart-list");
    const selectedIds = new Set();
    const attendanceMap = {};





    //////////////////////////////////////////////////////////////
    //ソート処理など
    //////////////////////////////////////////////////////////////

    document.querySelectorAll('.course-dropdown').forEach(dropdown => {
        const options = dropdown.querySelector('.course-options');
        let clickTimeout;

        dropdown.addEventListener('click', (e) => {
            e.stopPropagation();
            document.querySelectorAll('.course-dropdown.open').forEach(el => {
                if (el !== dropdown) el.classList.remove('open');
            });
            dropdown.classList.toggle('open');
            dropdown.classList.add('clicked');
            clearTimeout(clickTimeout);
            clickTimeout = setTimeout(() => dropdown.classList.remove('clicked'), 600);
        });


        options.querySelectorAll('div[data-value]').forEach(option => {
            option.addEventListener('click', (e) => {
                dropdown.classList.add('clicked');
                clearTimeout(clickTimeout);
                clickTimeout = setTimeout(() => dropdown.classList.remove('clicked'),
                    600);
                setTimeout(() => dropdown.classList.remove('open'), 10);

                const selected = option.getAttribute('data-value');
                console.log('選択:', selected);
            });
        });
    });

    // 外側クリックで全部閉じる
    document.addEventListener('click', () => {
        document.querySelectorAll('.course-dropdown.open').forEach(el => el.classList.remove('open'));
    });







    // メッセージ表示関数
    function showFlashMessage(text) {
        // 既存のメッセージがあれば削除
        let oldMsg = document.querySelector(".flash-message");
        if (oldMsg) oldMsg.remove();

        const msg = document.createElement("div");
        msg.className = "flash-message";
        msg.textContent = text;
        document.body.appendChild(msg);

        // 2秒後にフェードアウト
        setTimeout(() => {
            msg.classList.add("fadeout");
            setTimeout(() => msg.remove(), 600);
        }, 2000);
    }



    function updateCartBox(courseId, code, title) {
        if ([...cartList.children].some(li => li.dataset.id === courseId)) return;

        const li = document.createElement("li");
        li.dataset.id = courseId;
        li.style.display = "flex";
        li.style.alignItems = "center";
        li.style.justifyContent = "space-between";
        li.style.marginBottom = "0.5em";

        // コースコードの先頭文字で色を決定
        const firstChar = code.charAt(0);
        let colorVar = '--course_o'; // デフォルト色
        switch (firstChar) {
            case 'E':
                colorVar = '--course_e';
                break;
            case 'B':
                colorVar = '--course_b';
                break;
            case 'P':
                colorVar = '--course_p';
                break;
        }

        // コースコード表示
        const codeSpan = document.createElement("span");
        codeSpan.textContent = code;
        codeSpan.style.backgroundColor = `var(${colorVar})`;
        codeSpan.style.color = "#fff";
        codeSpan.style.padding = "2px 6px";
        codeSpan.style.borderRadius = "6px";
        codeSpan.style.marginRight = "0.5em";
        codeSpan.style.display = "inline-block";
        codeSpan.style.fontWeight = "bold";
        codeSpan.style.fontSize = "0.9em";

        // タイトル
        const titleSpan = document.createElement("span");
        titleSpan.textContent = " " + title;

        const leftBox = document.createElement("div");
        leftBox.style.flex = "1";
        leftBox.appendChild(codeSpan);
        leftBox.appendChild(titleSpan);

        // ☒ 削除ボタン（シンプル赤字）
        const removeBtn = document.createElement("button");
        removeBtn.textContent = "☒";
        removeBtn.style.background = "transparent";
        removeBtn.style.border = "none";
        removeBtn.style.color = "red";
        removeBtn.style.fontSize = "1rem";
        removeBtn.style.cursor = "pointer";

        removeBtn.addEventListener("click", () => {
            // ✅ リストから削除
            li.remove();

            // ✅ 状態から除外
            selectedIds.delete(courseId);
            delete attendanceMap[code];

            localStorage.setItem('selectedCourses', JSON.stringify({
                ids: Array.from(selectedIds),
                types: attendanceMap
            }));

            // ✅ 「検討する」ボタンの選択解除
            const section = document.querySelector(`section [data-course-id="${courseId}"]`)?.closest(
                "section");
            if (section) {
                section.querySelectorAll(".apply-course-btn").forEach(b => b.classList.remove(
                    "selected"));
            }

            // ✅ 空になったら box を隠す
            if (cartList.children.length === 0) {
                cartBox.style.display = "none";
            }
        });

        li.appendChild(leftBox);
        li.appendChild(removeBtn);
        cartList.appendChild(li);

        cartBox.style.display = "block";
    }








    function removeFromCart(courseId) {
        const item = cartList.querySelector(`li[data-id="${courseId}"]`);
        if (item) item.remove();
        if (cartList.children.length === 0) {
            cartBox.style.display = "none";
        }
    }





    // 復元処理（localStorage）
    const stored = JSON.parse(localStorage.getItem('selectedCourses') || '{}');
    if (stored.ids) {
        stored.ids.forEach(courseId => selectedIds.add(courseId));
        Object.assign(attendanceMap, stored.types);

        stored.ids.forEach(courseId => {
            const section = document.querySelector(`.lec_area [data-course-id="${courseId}"]`)?.closest(
                'section');
            const btns = section?.querySelectorAll(".apply-course-btn") || [];
            const code = btns[0]?.dataset.courseCode;

            // ✅ タイトルは localStorage から取得
            const storedTitle = localStorage.getItem(`course_title_${code}`) || "（タイトル不明）";
            updateCartBox(courseId, code, storedTitle);

            btns.forEach(btn => {
                if (stored.types[code] && btn.dataset.type === stored.types[code]) {
                    btn.classList.add("selected");
                }
            });

            // ラジオボタン復元
            if (stored.types[code]) {
                const radio = section?.querySelector(
                    `input[name="attendance_${code}"][value="${stored.types[code]}"]`);
                if (radio) radio.checked = true;
            }
        });
    }


    // 選択ボタン処理（トグル対応）
    document.querySelectorAll(".apply-course-btn").forEach(btn => {
        btn.addEventListener("click", function() {
            const cid = btn.dataset.courseId;
            const code = btn.dataset.courseCode;
            const section = btn.closest("section");

            // タイトル取得
            const title = section.querySelector(".course-catalog-title")?.textContent.trim() ||
                "";

            // タイトルを保存（復元時に使う）
            localStorage.setItem(`course_title_${code}`, title);

            const alreadySelected = selectedIds.has(cid) && btn.classList.contains("selected");

            if (alreadySelected) {
                // 解除処理
                selectedIds.delete(cid);
                delete attendanceMap[code];
                section.querySelectorAll(".apply-course-btn").forEach(b => b.classList.remove(
                    "selected"));
                removeFromCart(cid);
            } else {
                // 選択処理
                section.querySelectorAll(".apply-course-btn").forEach(b => b.classList.remove(
                    "selected"));
                btn.classList.add("selected");
                selectedIds.add(cid);

                // 参加形式は送らないが内部維持のため残す（使わない）
                attendanceMap[code] = "未定義";

                updateCartBox(cid, code, title);
            }

            // 選択状態を保存（タイトルは別途保存）
            localStorage.setItem('selectedCourses', JSON.stringify({
                ids: Array.from(selectedIds),
                types: attendanceMap
            }));

            // サーバーへ送信（参加形式は送らない）
            fetch(location.href, {
                method: 'POST',
                body: (() => {
                    const fd = new FormData();
                    fd.append('action', 'save_selection');
                    fd.append('ids', Array.from(selectedIds).join(','));
                    return fd;
                })()
            });
        });
    });


    // 登録申請ボタン（参加形式は送らない）
    const applyBtn = document.getElementById("apply-btn");
    if (applyBtn) {
        applyBtn.onclick = function() {
            const params = new URLSearchParams();

            // ids（講座ID）だけ渡す
            params.set("ids", Array.from(selectedIds).join(","));

            // 参加形式は送らない（attendance_type は含めない）

            // 遷移
            window.location.href = "<?= esc_js(home_url('/selected-courses')); ?>?" + params.toString();
        };
    }



});
</script>


<script>
// 募集中トグルボタン
const button = document.getElementById('recruitingButton');
const url = new URL(window.location.href);

// 初期状態（URLにrecruit=yesがある）ならactiveに
if (url.searchParams.get('recruit') === 'yes') {
    button.classList.add('active');
}

button.addEventListener('click', function() {
    const isActive = button.classList.toggle('active');

    // URLクエリの更新
    if (isActive) {
        url.searchParams.set('recruit', 'yes');
    } else {
        url.searchParams.delete('recruit');
    }


    url.hash = 'courses_list'; // スクロール先を指定
    window.location.href = url.toString(); // 再読み込み
});
</script>

<!--最後に入れる ソートでリロード等を行う。 -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    const handleDropdown = (dropdownId, paramName) => {
        const dropdown = document.getElementById(dropdownId);
        if (!dropdown) return;

        const options = dropdown.querySelectorAll('.course-options div');
        options.forEach(option => {
            option.addEventListener('click', () => {
                const value = option.getAttribute('data-value');
                const url = new URL(window.location.href);
                url.searchParams.set(paramName, value);
                url.hash = 'courses_list';
                window.location.href = url.toString();
            });
        });
    };

    // 各ドロップダウン
    handleDropdown('orderDropdown', 'sort');
    handleDropdown('methodDropdown', 'method');
    handleDropdown('durationDropdown', 'duration');

    // 募集中トグル
    const recruitBtn = document.getElementById('recruitingButton');
    if (recruitBtn) {
        recruitBtn.addEventListener('click', function() {
            const url = new URL(window.location.href);
            const current = url.searchParams.get('recruit');
            const newValue = current === 'yes' ? 'all' : 'yes';
            url.searchParams.set('recruit', newValue);
            url.hash = 'courses_list';
            window.location.href = url.toString();
        });
    }
});
</script>




<!-- トップへ戻るボタン -->
<div id="backToTop">
    <span>▲ 上に戻る</span>
</div>




<!-- スクロールデバッグスクリプト -->
<script>
document.addEventListener("DOMContentLoaded", () => {
    const btn = document.getElementById("backToTop");

    if (!btn) {
        console.log("backToTop ボタンが見つかりません");
        return;
    }

    console.log("backToTop ボタンが見つかりました");

    window.addEventListener("scroll", () => {
        console.log("スクロールY:", window.scrollY);

        if (window.scrollY > 300) {
            console.log("300pxを超えました → 表示");
            btn.style.display = "block";
        } else {
            console.log("300px未満です → 非表示");
            btn.style.display = "none";
        }
    });

    // 初回スクロール状態を確認
    window.dispatchEvent(new Event("scroll"));
});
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