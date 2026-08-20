<?php
/**
 * Template Name: Selected Courses
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


ini_set('display_errors', 1);
error_reporting(E_ALL);

/*$_SESSION['edit_year']="2026";*/
$edit_year = $_SESSION['edit_year'];


if (empty($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? home_url('/');
    wp_safe_redirect(home_url('/kiin-login-member'));
    exit;
}

global $wpdb;
$user_id = (int)$_SESSION['user_id'];
$pdo = kiin_pdo();
$isCorporate = ($_SESSION['participation_type'] ?? '') === 'Corporate';

$notices = $errors = $inserted = $skipped = [];


// -------------------------------
// POST処理（参加形式をこの画面から取得）
// -------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_admin_referer('selected_courses', '_kiin_nonce');

    $course_ids = array_unique(array_filter(array_map('intval', (array)($_POST['course_ids'] ?? []))));

    // 🔥 ラジオボタン attendance_CODE から参加形式を取り出す
    $attendance_types = [];
    foreach ($_POST as $key => $value) {
        if (preg_match('/^attendance_(.+)$/', $key, $matches)) {
            $attendance_types[$matches[1]] = $value; // code => face/online
        }
    }


    if ($course_ids) {

        $stmtGetCourse = $pdo->prepare("SELECT * FROM courses WHERE id = :id AND year = :year");

        $stmtExists = $pdo->prepare("SELECT 1 FROM course_participation WHERE user_id=:uid AND course_code=:code LIMIT 1");
        $stmtInsert = $pdo->prepare("INSERT INTO course_participation (
            user_id, participation_type, corporate_code,
            corporate_title, corporate_name,
            full_name, email, is_alumni, birth_date,
            course_code, course_title, fiscal_year,
            attendance_type
        ) VALUES (
            :user_id, :participation_type, :corporate_code,
            :corporate_title, :corporate_name,
            :full_name, :email, :is_alumni, :birth_date,
            :course_code, :course_title, :fiscal_year,
            :attendance_type
        )");

        $total_fee = 0;
        $pdo->beginTransaction();

        foreach ($course_ids as $cid) {
            $stmtGetCourse->execute([
                ':id' => $cid,
                ':year' => $edit_year
            ]);

            $course = $stmtGetCourse->fetch(PDO::FETCH_ASSOC);
            if (!$course) {
                $errors[] = "ID {$cid} のコースが見つかりません。";
                continue;
            }

            // 🔥 ラジオボタンで選んだ参加形式
            $attendance_type = $attendance_types[$course['code']] ?? null;
            if (!$attendance_type) {
                $errors[] = "{$course['code']} の参加形式が指定されていません。";
                continue;
            }

            // ===== 既存チェック =====
            $stmtExists->execute([
                ':uid' => $user_id,
                ':code' => $course['code']
            ]);
            $exists = $stmtExists->fetchColumn();

            if ($exists) {
                // ===== UPDATE（ここでprepareする）=====
                $stmtUpdate = $pdo->prepare("UPDATE course_participation SET
                    participation_type = :participation_type,
                    corporate_code = :corporate_code,
                    corporate_title = :corporate_title,
                    corporate_name = :corporate_name,
                    full_name = :full_name,
                    email = :email,
                    is_alumni = :is_alumni,
                    birth_date = :birth_date,
                    course_title = :course_title,
                    fiscal_year = :fiscal_year,
                    attendance_type = :attendance_type,
                    cancellation_date = NULL
                WHERE user_id = :user_id AND course_code = :course_code");

                $ok = $stmtUpdate->execute([
                    ':user_id' => $user_id,
                    ':participation_type' => $_SESSION['participation_type'] ?? 'New_Individual',
                    ':corporate_code' => $isCorporate ? ($_SESSION['corporate_code'] ?? null) : null,
                    ':corporate_title' => $isCorporate ? ($_SESSION['corporate_title'] ?? '') : null,
                    ':corporate_name' => $isCorporate ? ($_SESSION['corporate_name'] ?? '') : null,
                    ':full_name' => $_SESSION['user_full_name'] ?? '',
                    ':email' => $_SESSION['user_email'] ?? '',
                    ':is_alumni' => (($_SESSION['is_alumni'] ?? 'No') === 'Yes') ? 'Yes' : 'No',
                    ':birth_date'  => $_SESSION['birth_date'] ?? null,
                    ':course_code' => $course['code'],
                    ':course_title' => $course['title'],
                    ':fiscal_year' => $course['year'],
                    ':attendance_type' => $attendance_type,
                ]);

                if ($ok) {
                    $inserted[] = "更新：{$course['code']}：{$course['title']}";
                    $total_fee += (int)$course['course_fee'];


                } else {
                    $errors[] = "{$course['code']} の更新に失敗しました。";
                }

            } else {
                // ===== INSERT =====
                $ok = $stmtInsert->execute([
                    ':user_id' => $user_id,
                    ':participation_type' => $_SESSION['participation_type'] ?? 'New_Individual',
                    ':corporate_code' => $isCorporate ? ($_SESSION['corporate_code'] ?? null) : null,
                    ':corporate_title' => $isCorporate ? ($_SESSION['corporate_title'] ?? '') : null,
                    ':corporate_name' => $isCorporate ? ($_SESSION['corporate_name'] ?? '') : null,
                    ':full_name' => $_SESSION['user_full_name'] ?? '',
                    ':email' => $_SESSION['user_email'] ?? '',
                    ':is_alumni' => (($_SESSION['is_alumni'] ?? 'No') === 'Yes') ? 'Yes' : 'No',
                    ':birth_date'  => $_SESSION['birth_date'] ?? null,
                    ':course_code' => $course['code'],
                    ':course_title' => $course['title'],
                    ':fiscal_year' => $course['year'],
                    ':attendance_type' => $attendance_type,
                ]);

                if ($ok) {
                    $inserted[] = "{$course['code']}：{$course['title']}";
                    $total_fee += (int)$course['course_fee'];

                } else {
                    $errors[] = "{$course['code']} の登録に失敗しました。";
                }
            }
        }


        $pdo->commit();




        // -------------------------
        // 管理者への通知メール
        // -------------------------
        kiin_notify_admin_of_course_application(
            array_map(function ($cid) use ($pdo, $attendance_types, $edit_year) {
                $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = :id AND year = :year");
                $stmt->execute([
                    ':id' => $cid,
                    ':year' => $edit_year
                ]);

                $course = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($course) {
                    $course['attendance_type'] = $attendance_types[$course['code']] ?? '対面';
                }
                return $course;
            }, $course_ids),
            $total_fee,
            $isCorporate
        );




        if ($inserted) {
            echo '<script>
                localStorage.removeItem("selectedCourses");
                location.href = "' . esc_url(home_url('kiin-mypage')) . '";
            </script>';
            exit;
        }

        if ($skipped) {
            echo '<div class="notice notice-warning">';
            echo 'すでに申込済みの講座です: ' . esc_html(implode(' / ', $skipped));
            echo '</div>';
            echo '<script>setTimeout(function(){ location.href = "' . esc_url(home_url('kiin-mypage')) . '"; }, 3000);</script>';
            exit;
        }
    } else {
        $errors[] = 'コースが選択されていません。';
    }



}



// ----------------------
// GET：選択中コース表示
// ----------------------
$courses = [];
$total_fee = 0;

if (isset($_GET['ids']) && $_GET['ids'] !== '') {
    $ids = array_values(array_filter(array_map('intval', explode(',', $_GET['ids']))));
    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));

        $stmt = $pdo->prepare("SELECT * FROM courses WHERE id IN ($in) AND year = ?");
        $stmt->execute(array_merge($ids, [$edit_year]));


        $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}



get_header();
include locate_template('templates/parts/mypage-nav.php');
?>



<div class="site-wrapper">
    <div class="kiin-container">
        <main class="course-catalog">




            <h2>選択中の講座</h2>






            <?php if ($errors): ?>
            <div class="notice notice-error">
                <?php
                foreach ($errors as $msg) {
                    echo "<div>" . esc_html($msg) . "</div>";
                }




                ?>
            </div>
            <?php endif; ?>

            <?php if (!empty($courses)): ?>
                
            <form method="post">

                <?php wp_nonce_field('selected_courses', '_kiin_nonce'); ?>

                <div class="course-list-wrapper">



                    <?php foreach ($courses as $course): ?>

                    <?php
                        $total_fee += (int)($course['course_fee'] ?? 0);


                        $first = strtoupper($course['code'][0] ?? '');




                        /*
                        $color_class = kiin_get_course_color_class($course['code'] ?? '');

                            <div class="kiin-course-header <?= esc_attr($color_class) ?>">

                                    <div class="kiin-course-code-box">
                                        <?= esc_html($course['code'] ?? '') ?>
                                    </div>

                                    <div class="kiin-course-title">
                                        <?= esc_html($course['title'] ?? '') ?>
                                        <span style="font-size:0.9em; color:#666;font-weight: normal;">
                                            （<?= esc_html($course['speaker'] ?? '') ?>）
                                        </span>

                                    </div>
                            </div>

                        */



                        $color_class = kiin_get_course_color_class($course['code'] ?? '');
                        ?>

                    <div class="course-item">

                        <!-- ★ ここが重要（header化） -->
                            <div class="kiin-course-header <?= esc_attr($color_class) ?>">

                                    <div class="kiin-course-code-box">
                                        <?= esc_html($course['code'] ?? '') ?>
                                    </div>

                            
                                    <div class="kiin-course-title">
                                        <?= esc_html($course['title'] ?? '') ?>
                                        <span style="font-size:0.9em; color:#666;font-weight: normal;">
                                            （<?= esc_html($course['speaker'] ?? '') ?>）
                                        </span>

                                    </div>


                                </div>

                               <!-- 講師（色なし・太字なし・控えめ） -->


                        <div class="course-info">


                            日付：<?= esc_html($course['date']); ?><br>
                            受講料：<?= number_format((int)$course['course_fee']); ?>円<br>

                            参加形式：

                            <?php if ($course['course_format'] === '対面・オンライン'): ?>
                            <span style="display:inline-flex; gap:1em; margin-left:5px;">
                                <label style="display:inline-flex; gap:4px; align-items:center;">
                                    <input type="radio" name="attendance_<?= $course['code']; ?>" value="face" required>
                                    <span>対面</span>
                                </label>
                                <label style="display:inline-flex; gap:4px; align-items:center;">
                                    <input type="radio" name="attendance_<?= $course['code']; ?>" value="online">
                                    <span>オンライン</span>
                                </label>
                            </span>
                            <?php elseif ($course['course_format'] === 'オンライン'): ?>
                            <span class="label">オンライン</span>
                            <input type="hidden" name="attendance_<?= $course['code']; ?>" value="online">
                            <?php else: ?>
                            <span class="label">対面</span>
                            <input type="hidden" name="attendance_<?= $course['code']; ?>" value="face">
                            <?php endif; ?>
                        </div>

                        

                        <input type="hidden" name="course_ids[]" value="<?= (int)$course['id']; ?>">



                        <button 
                            type="button" 
                            class="kiin-btn kiin-btn--danger2 kiin-btn--sm js-remove-course-item" 
                            data-id="<?= (int)$course['id']; ?>"
                        >
                            取り消す
                        </button>

                        <hr>
                    </div>




                    <?php endforeach; ?>
                </div>

                <div class="action-footer">
                    <div class="total-fee" style="text-align:right;">
                        <strong>合計金額：</strong> <?= number_format($total_fee); ?> 円

                  
                

                    </div>

                    <div class="form-group text-center" style="margin-top:12px;">
                        <button type="submit" class="kiin-btn kiin-btn--secondary">申込を確定する</button>
                        <!-- 修正中 -->
                        <a href="<?= esc_url(home_url('/course-catalog')); ?>" class="kiin-btn kiin-btn--secondary" >講座一覧へ戻る</a>
                        <!-- 修正中 -->

                    </div>
                </div>

            </form>

            <?php else: ?>
            <p>選択された講座がありません。</p>
            <?php endif; ?>
        </main>
    </div>
</div>

   <span class="spacer-md"></span>


<script>
// コース削除（この画面専用）
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.js-remove-course-item').forEach(btn => {
        btn.addEventListener('click', () => {
            const id = btn.dataset.id;

            const params = new URLSearchParams(window.location.search);

            const ids = (params.get('ids') || '')
                .split(',')
                .filter(Boolean)
                .filter(x => x !== id);

            if (ids.length > 0) {
                params.set('ids', ids.join(','));
                location.href = location.pathname + '?' + params.toString();
            } else {
                location.href = location.pathname;
            }
        });
    });
});
</script>


 
<?php get_footer(); ?>