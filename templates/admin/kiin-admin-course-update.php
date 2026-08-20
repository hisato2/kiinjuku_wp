<?php
/* Template Name: 講座更新フォーム */

require_once(ABSPATH . 'wp-admin/includes/file.php');
require_once(ABSPATH . 'wp-admin/includes/media.php');
require_once(ABSPATH . 'wp-admin/includes/image.php');

global $wpdb;
$table_name = 'courses';

// ===== ヘルパ（functions.php未実装でも動作するよう同梱） =====
if (!function_exists('kiin_uploads_dir_url')) {
    function kiin_uploads_dir_url($year)
    {
        $year = preg_replace('/\D/', '', (string)$year);
        if ($year === '') {
            $year = date('Y');
        }
        $dir = WP_CONTENT_DIR . "/kiin-uploads/{$year}";
        $url = content_url("kiin-uploads/{$year}");
        if (!is_dir($dir)) {
            wp_mkdir_p($dir);
        }
        return [$dir, $url];
    }
}
if (!function_exists('kiin_sanitize_code')) {
    function kiin_sanitize_code($code)
    {
        $code = strtoupper((string)$code);
        return preg_replace('/[^A-Z0-9_-]/', '', $code);
    }
}
if (!function_exists('kiin_course_basename')) {
    function kiin_course_basename($course_code, $suffix, $ext)
    {
        $course_code = kiin_sanitize_code($course_code);
        $suffix = preg_replace('/[^A-Za-z0-9_-]/', '', (string)$suffix);
        $ext = strtolower(preg_replace('/[^A-Za-z0-9]/', '', (string)$ext));
        return "{$course_code}-{$suffix}." . $ext;
    }
}

if (!function_exists('kiin_save_uploaded_file')) {
    function kiin_save_uploaded_file(array $file, $dest_dir, $dest_url, $basename)
    {
        if (!is_dir($dest_dir)) {
            wp_mkdir_p($dest_dir);
        }

        $tmp = $file['tmp_name'] ?? '';
        if (!$tmp || !is_uploaded_file($tmp)) return null;

        $dest_path = trailingslashit($dest_dir) . $basename;

        // 同名ファイルがあれば削除
        if (file_exists($dest_path)) @unlink($dest_path);

        if (!@move_uploaded_file($tmp, $dest_path)) return null;

        @chmod($dest_path, 0644);

        // フルURLではなく相対パスを返す
        $relative_path = str_replace(home_url(), '', trailingslashit($dest_url) . $basename);
        return $relative_path;
    }
}


// ===== データ取得 =====
$course_id = isset($_POST['id']) ? intval($_POST['id']) : (isset($_GET['id']) ? intval($_GET['id']) : 0);
$course    = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $course_id), ARRAY_A);



// ===== 講座削除処理 =====
if (isset($_POST['delete_course']) && $_POST['delete_course'] == '1') {
    $deleted = $wpdb->delete($table_name, ['id' => $course_id], ['%d']);

    if ($deleted !== false) {
        wp_safe_redirect(home_url('/course-list?deleted=1'));
        exit;
    } else {
        echo "<p>講座の削除に失敗しました。</p>";
    }
}






// ===== 更新処理 =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $course_id) {


    $is_course_edit    = isset($_POST['course_edit_submit']);
    $is_handout_upload = isset($_POST['handout_upload_submit']);



    $is_assignment     = isset($_POST['assignment_submit']);




    if (
        !$is_course_edit &&
        !$is_handout_upload &&
        !$is_assignment
    ) {
        return;
    }





    // 既存値（画像）
    $speaker1_image = $course['speaker1_image'] ?? '';
    $speaker2_image = $course['speaker2_image'] ?? '';

    // 既存値（handout）
    $handout_files = [
        1 => $course['handout1_file']  ?? '',
        2 => $course['handout2_file']  ?? '',
        3 => $course['handout3_file']  ?? '',
        4 => $course['handout4_file']  ?? '',
        5 => $course['handout5_file']  ?? '',
    ];
    $handout_titles = [
        1 => $course['handout1_title'] ?? '',
        2 => $course['handout2_title'] ?? '',
        3 => $course['handout3_title'] ?? '',
        4 => $course['handout4_title'] ?? '',
        5 => $course['handout5_title'] ?? '',
    ];

    // 年度・コード（保存先とファイル名に利用）
    $year        = sanitize_text_field($_POST['course_year'] ?? date('Y'));
    $course_code = sanitize_text_field($_POST['code'] ?? '');
    $code_for_fn = kiin_sanitize_code($course_code);



    // 保存先
    list($dest_dir, $dest_url) = kiin_uploads_dir_url($year);




    /*　講師写真///////////////////////////////////////////*/
    /*　//////////////////////////////////////////////////////*/
    /*　//////////////////////////////////////////////////////*/
    /*　//////////////////////////////////////////////////////*/

    if ($is_course_edit) {

        // ====== 講師写真 削除 ======
        if (!empty($_POST['delete_speaker1']) && $speaker1_image) {
            if ($p = kiin_content_url_to_path($speaker1_image)) {
                if (file_exists($p)) @unlink($p);
            }
            $speaker1_image = '';
        }

        if (!empty($_POST['delete_speaker2']) && $speaker2_image) {
            if ($p = kiin_content_url_to_path($speaker2_image)) {
                if (file_exists($p)) @unlink($p);
            }
            $speaker2_image = '';
        }

        // ====== 講師写真 アップロード ======
        $img_ext_ok = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (!empty($_FILES['speaker1_image']['name'])) {
            $ext = strtolower(pathinfo($_FILES['speaker1_image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $img_ext_ok, true)) {
                $basename = kiin_course_basename($code_for_fn, 'pic01', $ext);
                if ($url = kiin_save_uploaded_file($_FILES['speaker1_image'], $dest_dir, $dest_url, $basename)) {
                    $speaker1_image = str_replace(home_url(), '', esc_url_raw($url));
                }
            }
        }

        if (!empty($_FILES['speaker2_image']['name'])) {
            $ext = strtolower(pathinfo($_FILES['speaker2_image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $img_ext_ok, true)) {
                $basename = kiin_course_basename($code_for_fn, 'pic02', $ext);
                if ($url = kiin_save_uploaded_file($_FILES['speaker2_image'], $dest_dir, $dest_url, $basename)) {
                    $speaker2_image = str_replace(home_url(), '', esc_url_raw($url));
                }
            }
        }
    }




/*
|--------------------------------------------------------------------------
| ボタン別更新処理
|--------------------------------------------------------------------------
*/

if ($is_course_edit) {

    /*
    |--------------------------------------------------------------------------
    | 1. 講座情報更新
    |--------------------------------------------------------------------------
    */

    $data = [
        'year'           => $year,
        'code'           => $course_code,
        'category'       => sanitize_text_field($_POST['category'] ?? ''),
        'title'          => sanitize_text_field($_POST['title'] ?? ''),
        'date'           => sanitize_text_field($_POST['date'] ?? ''),
        'time_slot'      => sanitize_text_field($_POST['time_slot'] ?? ''),
        'lecture_time'   => sanitize_text_field($_POST['lecture_time'] ?? ''),
        'course_format'  => sanitize_text_field($_POST['course_format'] ?? ''),
        'course_fee'     => sanitize_text_field($_POST['course_fee'] ?? ''),
        'speaker'        => sanitize_text_field($_POST['speaker'] ?? ''),
        'position'       => sanitize_text_field($_POST['position'] ?? ''),
        'profile'        => sanitize_textarea_field($_POST['profile'] ?? ''),
        'description'    => sanitize_textarea_field($_POST['description'] ?? ''),
        'keywords'       => sanitize_text_field($_POST['keywords'] ?? ''),
        'status'         => sanitize_text_field($_POST['status'] ?? ''),
        'speaker1_image' => $speaker1_image,
        'speaker2_image' => $speaker2_image,
    ];

    $updated = $wpdb->update(
        'courses',
        $data,
        ['id' => intval($course_id)]
    );

    if ($updated === false) {
        wp_die(
            'courses テーブルの更新に失敗しました。<br>' .
            esc_html($wpdb->last_error)
        );
    }

} elseif ($is_handout_upload) {

    /*
    |--------------------------------------------------------------------------
    | 2. 資料アップロード
    |--------------------------------------------------------------------------
    */

    $doc_ext_ok = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx'];

    for ($n = 1; $n <= 5; $n++) {

        $title_key = "handout{$n}_title";
        $del_key   = "delete_handout_{$n}";
        $file_key  = "handout_{$n}";

        // タイトル取得
        $handout_titles[$n] = sanitize_text_field(
            $_POST[$title_key] ?? $handout_titles[$n]
        );

        // 削除処理
        if (!empty($_POST[$del_key]) && !empty($handout_files[$n])) {

            if ($p = kiin_content_url_to_path($handout_files[$n])) {
                if (file_exists($p)) {
                    @unlink($p);
                }
            }

            $handout_files[$n] = '';
        }

        // アップロード
        if (!empty($_FILES[$file_key]['name'])) {

            $ext = strtolower(
                pathinfo(
                    $_FILES[$file_key]['name'],
                    PATHINFO_EXTENSION
                )
            );

            if (in_array($ext, $doc_ext_ok, true)) {

                $basename = kiin_course_basename(
                    $code_for_fn,
                    'handout' . sprintf('%02d', $n),
                    $ext
                );

                if ($url = kiin_save_uploaded_file(
                    $_FILES[$file_key],
                    $dest_dir,
                    $dest_url,
                    $basename
                )) {

                    $handout_files[$n] = str_replace(
                        home_url(),
                        '',
                        esc_url_raw($url)
                    );

                    if (empty($handout_titles[$n])) {
                        $handout_titles[$n] =
                            strtoupper($code_for_fn) .
                            ' 資料' .
                            $n;
                    }
                }
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | 資料情報をDB更新
    |--------------------------------------------------------------------------
    */

    $h_data = [];

    for ($n = 1; $n <= 5; $n++) {

        $h_data["handout{$n}_file"]  = $handout_files[$n];
        $h_data["handout{$n}_title"] = $handout_titles[$n];

    }

    $updated = $wpdb->update(
        'courses',
        $h_data,
        ['id' => intval($course_id)]
    );

    if ($updated === false) {
        wp_die(
            '資料情報の更新に失敗しました。<br>' .
            esc_html($wpdb->last_error)
        );
    }

} elseif ($is_assignment) {

    /*
    |--------------------------------------------------------------------------
    | 3. 課題提示
    |--------------------------------------------------------------------------
    */

    $updated = $wpdb->update(
        'courses',
        [
            'assignment_text' => sanitize_textarea_field(
                $_POST['assignment_text'] ?? ''
            )
        ],
        [
            'year' => $year,
            'code' => $course_code
        ]
    );

    if ($updated === false) {
        wp_die(
            '課題の更新に失敗しました。<br>' .
            esc_html($wpdb->last_error)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 課題通知日更新
    |--------------------------------------------------------------------------
    */

    $updated = $wpdb->update(
        'course_participation',
        [
            'newInfo' => date_i18n('Y年n月j日')
        ],
        [
            'course_code' => $course_code,
            'fiscal_year' => $year
        ]
    );

    if ($updated === false) {
        wp_die(
            '受講者通知日の更新に失敗しました。<br>' .
            esc_html($wpdb->last_error)
        );
    }

}

/*
|--------------------------------------------------------------------------
| 完了後リダイレクト
|--------------------------------------------------------------------------
*/

$back_url = $_SERVER['HTTP_REFERER'] ?? home_url('/course-list');

wp_safe_redirect($back_url);
exit;

} // ← POST更新処理の終了

// ===== 表示（GET時はフォームページへ誘導など任意） =====
echo '<p>不正なアクセスです。</p>';