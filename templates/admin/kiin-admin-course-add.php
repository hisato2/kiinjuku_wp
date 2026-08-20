<?php
/* Template Name: 講座追加フォーム */
require_once(ABSPATH . 'wp-admin/includes/file.php');
require_once(ABSPATH . 'wp-admin/includes/media.php');
require_once(ABSPATH . 'wp-admin/includes/image.php');

// ✅ POST処理は get_header() の前に配置
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['course_title'])) {
    global $wpdb;

    // 初期化
    $speaker1_image = '';
    $speaker2_image = '';

   // アップロード共通設定
$upload_dir_relative = '/wp-content/themes/kiin/assets/img/';
$upload_dir_absolute = ABSPATH . $upload_dir_relative;

// ディレクトリが存在しなければ作成
if (!file_exists($upload_dir_absolute)) {
    mkdir($upload_dir_absolute, 0755, true);
}



// 講師1写真のアップロード処理
if (!empty($_FILES['speaker1_image']['name'])) {
    $filename1 = basename($_FILES['speaker1_image']['name']);
    $target_path1 = $upload_dir_absolute . $filename1;

    // 同名ファイルの上書き防止
    $i = 1;
    $file_parts1 = pathinfo($filename1);
    while (file_exists($target_path1)) {
        $filename1 = $file_parts1['filename'] . '-' . $i . '.' . $file_parts1['extension'];
        $target_path1 = $upload_dir_absolute . $filename1;
        $i++;
    }

    if (move_uploaded_file($_FILES['speaker1_image']['tmp_name'], $target_path1)) {
        $speaker1_image = $upload_dir_relative . $filename1; // 相対パスで保存
    } else {
        $_SESSION['error'] = '講師1画像アップロードに失敗しました。';
    }
}

// 講師2写真のアップロード処理
if (!empty($_FILES['speaker2_image']['name'])) {
    $filename2 = basename($_FILES['speaker2_image']['name']);
    $target_path2 = $upload_dir_absolute . $filename2;

    // 同名ファイルの上書き防止
    $i = 1;
    $file_parts2 = pathinfo($filename2);
    while (file_exists($target_path2)) {
        $filename2 = $file_parts2['filename'] . '-' . $i . '.' . $file_parts2['extension'];
        $target_path2 = $upload_dir_absolute . $filename2;
        $i++;
    }

    if (move_uploaded_file($_FILES['speaker2_image']['tmp_name'], $target_path2)) {
        $speaker2_image = $upload_dir_relative . $filename2; // 相対パスで保存
    } else {
        $_SESSION['error'] = '講師2画像アップロードに失敗しました。';
    }
}

$result = $wpdb->insert('courses', array(
    'year'            => sanitize_text_field($_POST['year']),
    'code'            => sanitize_text_field($_POST['code']),
    'category'        => sanitize_text_field($_POST['category']),
    'title'           => sanitize_text_field($_POST['course_title']),
    'date'            => sanitize_text_field($_POST['course_date']),
    'time_slot'       => sanitize_text_field($_POST['time_slot']),       // ✅追加
    'lecture_time'    => sanitize_text_field($_POST['lecture_time']),    // ✅追加
    'course_format'   => sanitize_text_field($_POST['course_format']),   // ✅追加
    'course_fee'      => sanitize_text_field($_POST['course_fee']),      // ✅追加
    'speaker'         => sanitize_text_field($_POST['speaker']),
    'position'        => sanitize_text_field($_POST['position']),
    'profile'         => sanitize_textarea_field($_POST['profile']),
    'description'     => sanitize_textarea_field($_POST['description']),
    'keywords'        => sanitize_text_field($_POST['keywords']),
    'speaker1_image'  => sanitize_text_field($speaker1_image),
    'speaker2_image'  => sanitize_text_field($speaker2_image),
    'status'  => sanitize_text_field($_POST['status']),

    

));



    if ($result !== false) {
        wp_redirect(home_url('/course-list'));
        exit;
    } else {
        $_SESSION['error'] = '❌ 登録に失敗しました。' . esc_html($wpdb->last_error);
    }
}

get_header(); // ← HTML 出力はここからスタート

// 現在の西暦から今年度・来年度を取得
$current_year = (int) date('Y');
$next_year = $current_year + 1;
?>

<div class="site-wrapper">
    <div class="kiin-container">
        <?php    
$nav = get_template_directory() . '/templates/parts/mypage-nav.php';
if (file_exists($nav)) { include $nav; }
?>

        <main class="course-edit">

            <h2>新規講座登録</h2>
            <form method="POST" enctype="multipart/form-data">
                <label>年度：
                    <select name="year" required>
                        <option value="">選択してください</option>
                        <option value="<?php echo $current_year; ?>"><?php echo $current_year; ?></option>
                        <option value="<?php echo $next_year; ?>"><?php echo $next_year; ?></option>
                    </select>
                </label><br>

                <label>カテゴリ：
                    <select name="category" required>
                        <option value="">選択してください</option>
                        <option value="女性のエンパワーメントとリーダーシップ講座">E：女性のエンパワーメントとリーダーシップ講座</option>
                        <option value="プロフェッショナルレクチャー">P：プロフェッショナルレクチャー</option>
                        <option value="ビジネス講座">B：ビジネス講座</option>
                    </select>
                </label><br>

                <label>コード：<input type="text" name="code" required></label><br>

                <label>日付：<input type="text" name="course_date"></label><br>

                <label>講座名：<input type="text" name="course_title" required></label><br>

                <label>時間帯：<input type="text" name="time_slot"></label><br>

                <label>講座時間：<input type="text" name="lecture_time"></label><br>

                <label>講座形式：
                    <select name="course_format">
                        <option value="">選択してください</option>
                        <option value="対面">対面</option>
                        <option value="オンライン">オンライン</option>
                        <option value="対面・オンライン">対面・オンライン</option>
                    </select>
                </label><br>

                <label>受講料（円）：<input type="text" name="course_fee"></label><br>

                <label>募集中／修了

                    <select name="status">
                        <option value="open">募集中</option>
                        <option value="closed">終了</option>
                    </select>

                </label><br>

                <label>講師：<input type="text" name="speaker"></label><br>
                <label>肩書（役職）：<input type="text" name="position"></label><br>
                <label>講師プロフィール：<textarea name="profile"></textarea></label><br>
                <label>講座内容：<textarea name="description"></textarea></label><br>
                <label>キーワード：<input type="text" name="keywords"></label><br>


                <span class="spacer-ss"></span>
                <label>講師1写真：<input type="file" name="speaker1_image" accept="image/*"></label><br>
                <label>講師2写真：<input type="file" name="speaker2_image" accept="image/*"></label><br>

                <span class="spacer-ss"></span>

                <p style="text-align:center; margin-top:18px;">
                    <button type="submit" class="btn primary">講座を追加</button>
                </p>

                <p style="text-align:center;">
                    <a class="kiin-btn kiin-btn--secondary" href="<?php echo esc_url( home_url('/course-list') ); ?>">講座一覧に戻る</a>
                </p>

            </form>

        </main>
    </div>
</div>

<span class="spacer-ss"></span>
<?php get_footer(); ?>