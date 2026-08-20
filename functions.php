<?php

// =============================
// デバック用の確認処理
// フッターで表示しています。
// =============================
$GLOBALS['debug_output'] = [];

function STOP($var)
{
    $GLOBALS['debug_output'][] = [
        'label' => 'DEBUG',
        'value' => $var
    ];
}

function STOP2($var)
{
    echo $var;
    exit;
}


function STOP3($var)
{
    echo "ここまできた";
    exit;
}


// =============================
// これはコース色をもってくるコードです。
// =============================

function kiin_get_course_color_class($code)
{
    if (empty($code)) {
        return 'course-o';
    }

    // 先頭1文字取得
    $first = strtoupper(substr($code, 0, 1));

    // クラス返却
    return match ($first) {
        'E' => 'course-e',
        'B' => 'course-b',
        'P' => 'course-p',
        default => 'course-o',
    };
}

// functions.php（テーマ読み込み時に一度だけ）
require_once get_template_directory() . '/modules/Database.php';

// functions.php に追加
function kiin_pdo(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = Database::connect();
    }
    return $pdo;
}

//==========================
// セッションの有効化 ＋ 年度初期化
// =============================
add_action('init', function () {

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // 年度の初期設定（1回だけ）
    if (!isset($_SESSION['edit_year'])) {
        $month = (int)date('n');
        $year  = (int)date('Y');

        // 1〜3月は前年を年度とする
        $_SESSION['edit_year'] = ($month < 3) ? $year - 1 : $year;
    }
});


add_action('wp_footer', function () {
    if (isset($_SESSION['edit_year'])) {
        echo "<script>console.log('EDIT_YEAR:', " . intval($_SESSION['edit_year']) . ");</script>";
    }
});

// =========================================================
// 年度変更（Ajax）
// =========================================================
add_action('wp_ajax_kiin_update_year', 'kiin_update_year');
add_action('wp_ajax_nopriv_kiin_update_year', 'kiin_update_year');

function kiin_update_year()
{

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $year = intval($_POST['year'] ?? 0);

    if (!$year) {
        wp_send_json_error(['message' => '年度不正']);
    }

    $_SESSION['edit_year'] = $year;

    wp_send_json_success([
        'message' => '年度更新完了'
    ]);
}




// functions.php に追加（推奨）
// =============================
// 解決策：二重定義を防ぐ
//関数を再定義しないように、次のように function_exists() を使ってガードを付けましょう。
// =============================

if (!function_exists('kiin_full_image_url')) {
    function kiin_full_image_url($relative_path)
    {
        if (strpos($relative_path, '/wp-content') === 0) {
            return content_url(preg_replace('#^/wp-content#', '', $relative_path));
        }
        return $relative_path;
    }
}



// =============================
// Wordpressの上の黒帯を消す
// =============================

add_filter('show_admin_bar', '__return_false');


// == KIIN 独自アップロード先（年別） ===============================
function kiin_uploads_dir_url(string $year = null): array
{
    $year = preg_replace('/\D/', '', $year ?: date('Y'));
    $dir  = WP_CONTENT_DIR . '/kiin-uploads/' . $year;
    $url  = content_url('kiin-uploads/' . $year);
    $relative = '/wp-content/kiin-uploads/' . $year;
    return [$dir, $url, $relative];
}

// URL→パス（content_url 配下のみを対象）


function kiin_content_url_to_path(string $url): ?string
{
    // 相対パスの場合（先頭が /wp-content など）
    if (strpos($url, '/wp-content') === 0) {
        return ABSPATH . ltrim($url, '/');
    }

    // フルURLの場合（https://example.com/wp-content/...）
    $base = rtrim(content_url(), '/');
    if (strpos($url, $base) === 0) {
        $rel = substr($url, strlen($base)); // /kiin-uploads/2025/xxx.pdf
        return WP_CONTENT_DIR . $rel;
    }

    return null;
}


// コースコード＋任意プレフィックスで安全なファイル名を作る
function kiin_course_basename(string $course_code, string $prefix, string $ext): string
{
    $safe = preg_replace('/[^A-Za-z0-9_-]/', '', strtoupper($course_code));
    $pref = preg_replace('/[^A-Za-z0-9_-]/', '', $prefix);
    $ext  = ltrim($ext, '.');
    return "{$safe}-{$pref}." . $ext; // 例: E01-pic01.jpg
}

// 1ファイルを {kiin-uploads}/{year}/ に保存してURLを返す（成功: URL, 失敗: null）
function kiin_save_uploaded_file(array $file, string $dest_dir, string $dest_url_base, string $basename): ?string
{
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return null;
    }

    // 拡張子・MIME チェック（必要に応じて拡張）
    $ft = wp_check_filetype_and_ext($file['tmp_name'], $file['name']);
    if (empty($ft['ext'])) {
        return null;
    }

    // ユニーク名
    wp_mkdir_p($dest_dir);
    $filename = wp_unique_filename($dest_dir, $basename);
    $dest = trailingslashit($dest_dir) . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return null;
    }
    @chmod($dest, 0644);

    return trailingslashit($dest_url_base) . $filename;
}



// =============================
// ログイン状態をJSに渡す
// =============================

add_action('wp_head', function () {
    $is_logged_in = !empty($_SESSION['member_id']) ? 'true' : 'false';
    echo "<script>window.isLoggedIn = {$is_logged_in};</script>";
});







// === 直リンクを配布用エンドポイントに変換するユーティリティ ===
if (!function_exists('kiin_handout_url')) {
    function kiin_handout_url(int $course_id, int $slot): string
    {
        $nonce = wp_create_nonce('dl_handout_' . $course_id . '_' . $slot);
        return add_query_arg(
            ['cid' => $course_id, 'n' => $slot, 'k' => $nonce],
            home_url('/kiin-handout')
        );
    }
}



if (!function_exists('kiin_handout_links_from_row')) {
    /**
     * coursesテーブル1行（連想配列 or WPオブジェクト）から
     * 手元で使える「資料リンク配列」を作る（存在するスロットのみ）。
     * 返却: [['title'=>'資料タイトル','url'=>'/kiin-handout?...','slot'=>1], ...]
     */
    function kiin_handout_links_from_row($course_row): array
    {
        // 配列/オブジェクトどちらでもOKにしておく
        $get = function ($key) use ($course_row) {
            if (is_array($course_row)) {
                return $course_row[$key] ?? null;
            }
            if (is_object($course_row)) {
                return $course_row->$key ?? null;
            }
            return null;
        };

        $cid   = (int) $get('id');
        $links = [];
        foreach (range(1, 5) as $i) {
            $file  = (string) ($get("handout{$i}_file")  ?? '');
            $title = (string) ($get("handout{$i}_title") ?? '');
            if ($file === '') {
                continue;
            }

            if ($title === '') {
                // タイトル未設定ならファイル名のベースを見出しに
                $title = basename(parse_url($file, PHP_URL_PATH));
            }
            $links[] = [
                'slot'  => $i,
                'title' => $title,
                'url'   => kiin_handout_url($cid, $i),
            ];
        }
        return $links;
    }
}









// =============================
// 講座の編集する対象年度を設定する
// Ajax処理の登録
// =============================
add_action('wp_ajax_set_edit_year', 'handle_set_edit_year');
add_action('wp_ajax_nopriv_set_edit_year', 'handle_set_edit_year');

function handle_set_edit_year()
{
    if (isset($_POST['edit_year'])) {
        $_SESSION['edit_year'] = (int)$_POST['edit_year'];
        // JS側に成功を返す
        wp_send_json_success(['new_year' => $_SESSION['edit_year']]);
    } else {
        wp_send_json_error('Invalid Year');
    }
}


// =====================================================
// 管理者マイページで、受講者からの要望を一覧表示する
// Ajax処理の登録
// =====================================================

/**
 * 履歴取得用関数
 * 事務局が受講者の動きを確認するためのデータを抽出
 */

/**
 * 履歴取得用関数
 * 事務局が受講者の動き（支払い情報等のアペンド内容）を確認するためのデータを抽出
 */
/**
 * 履歴取得用関数（error_log デバッグ版）
 */
function get_payment_activity_logs($limit = 50)
{
    global $wpdb;
    $table_name = 'user_payment_info';

    error_log('==== [DB LOG] START RETRIEVAL ====');

    // 件数確認
    $count = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
    error_log('TABLE: ' . $table_name);
    error_log('TOTAL RECORDS IN DB: ' . ($count ?: '0'));

    // 取得実行
    $results = $wpdb->get_results(
        $wpdb->prepare("SELECT * FROM $table_name ORDER BY updated_date DESC,ID DESC LIMIT %d", $limit),
        ARRAY_A
    );

    if ($wpdb->last_error) {
        error_log('SQL ERROR: ' . $wpdb->last_error);
    }

    error_log('FETCHED COUNT: ' . count($results));
    error_log('==== [DB LOG] END RETRIEVAL ====');

    return $results;
}

// Ajaxのアクション登録（ログイン/非ログイン両対応）
add_action('wp_ajax_refresh_payment_log', 'handle_refresh_payment_log');
add_action('wp_ajax_nopriv_refresh_payment_log', 'handle_refresh_payment_log');

/**
 * Ajaxハンドラ
 */
function handle_refresh_payment_log()
{
    error_log('==== [AJAX] refresh_payment_log CALLED ====');

    $logs = get_payment_activity_logs(50);

    $dir = get_template_directory() . '/templates/parts/';
    if (file_exists($dir . 'log-table-part.php')) {
        include $dir . 'log-table-part.php';
    } else {
        error_log('FILE NOT FOUND: log-table-part.php');
    }

    wp_die();
}

// =============================
// CSS読込制御
// =============================
function kiin_enqueue_styles()
{
    // Googleフォント（明朝）
    wp_enqueue_style(
        'google-fonts',
        'https://fonts.googleapis.com/css2?family=Noto+Serif+JP&display=swap',
        array(),
        null
    );

    // 全体CSS
    wp_enqueue_style(
        'kiin-style',
        get_stylesheet_uri(),
        array('google-fonts'),
        filemtime(get_template_directory() . '/style.css')
    );


    // ボタンCSS 共通で使います。
    wp_enqueue_style(
        'kiin-btn',
        get_template_directory_uri() . '/assets/css/btn.css',
        array('kiin-style'),
        filemtime(get_template_directory() . '/assets/css/btn.css')
    );


    // フロントページ専用
    if (is_front_page()) {
        wp_enqueue_style(
            'front-page-style',
            get_template_directory_uri() . '/assets/css/front-page.css',
            array(),
            filemtime(get_template_directory() . '/assets/css/front-page.css')
        );
    }

    // 講座案内ページ専用
    if (is_page('course-guide')) {
        wp_enqueue_style(
            'course-guide-style',
            get_template_directory_uri() . '/assets/css/course-guide.css',
            array('kiin-style'),
            filemtime(get_template_directory() . '/assets/css/course-guide.css')
        );
    }
}






add_action('wp_enqueue_scripts', 'kiin_enqueue_styles');

/*谷谷谷谷*/

function add_front_body_class($classes)
{
    if (is_front_page()) {  // トップページのみ判定
        $classes[] = 'front-page';
    }
    return $classes;
}
add_filter('body_class', 'add_front_body_class');


// =============================
// テーマの基本機能
// =============================
function mytheme_setup()
{
    /*    add_theme_support('title-tag');*/
    add_theme_support('post-thumbnails');

    // メニュー登録
    register_nav_menus(array(
        'main'   => 'メインナビゲーション',
        'footer' => 'フッターメニュー',
    ));
}
add_action('after_setup_theme', 'mytheme_setup');
























































// =============================
// ハンバーガーメニューJS読込
// =============================
function my_theme_scripts()
{
    wp_enqueue_script(
        'hamburger-menu',
        get_template_directory_uri() . '/assets/js/hamburger.js',
        array(),
        null,
        true // フッターで読み込み
    );
}
add_action('wp_enqueue_scripts', 'my_theme_scripts');




















// =============================
// 独自ページルーティングを外部ファイルで管理
// =============================
require_once get_template_directory() . '/inc/custom-pages.php';







// ============================================
// 事務局宛て講師の登録のお知らせ
// ============================================


function kiin_notify_admin_of_instructor_registration($input)
{
    if ($_SESSION['DEBUG_MODE'] === true) {
        $to_admin = DEBUG_MAIL;
    } else {
        $to_admin = KIIN_ADMIN_EMAIL;
    }


    $subject_admin = "【徽音塾】講師の新規登録がありました";

    $body_admin  = "以下の内容で講師登録がありました。\n";
    $body_admin  = "内容を確認して、ステータスを承認してくだい。\n\n";
    $body_admin .= "【年度】" . $input['academic_year'] . "\n";
    $body_admin .= "【科目コード】" . $input['course_code'] . "\n";

    $body_admin .= "【氏名】" . $input['last_name'] . $input['first_name'] . "\n";
    $body_admin .= "【氏名（かな）】" .  $input['last_name_kana'] . $input['first_name_kana'] . "\n";


    $body_admin .= "【所属部署】" . $input['department'] . "\n";
    $body_admin .= "【電話番号】" . $input['phone'] . "\n";
    $body_admin .= "【メールアドレス】" . $input['email'] . "\n\n";
    $body_admin .= "※ステータス：未承認（pending）\n\n";
    $body_admin .= "────────────────────\n";
    $body_admin .= "自動通知メール\n";







    wp_mail($to_admin, $subject_admin, $body_admin);
}




// ============================================
// 事務局宛て法人・団体担当者のよる法人登録のお知らせ
// ============================================


function kiin_notify_admin_of_corporate_registration($input, $corporate_code)
{

    if ($_SESSION['DEBUG_MODE'] === true) {
        $to_admin = DEBUG_MAIL;
    } else {
        $to_admin = KIIN_ADMIN_EMAIL;
    }




    $subject_admin = "【徽音塾】法人・団体新規登録がありました";

    $body_admin  = "以下の内容で法人登録がありました。\n\n";
    $body_admin .= "【法人・団体コード】" . $corporate_code . "\n";
    $body_admin .= "【法人・団体名】" . $input['corporate_name'] . "\n";
    $body_admin .= "【肩書】" . $input['corporate_title'] . "\n";
    $body_admin .= "【住所】" . $input['corporate_address'] . "\n\n";

    $body_admin .= "【ご担当者氏名】" . $input['last_name'] . $input['first_name'] . "\n";
    $body_admin .= "【ご担当者氏名（かな）】" .  $input['last_name_kana'] . $input['first_name_kana'] . "\n";


    $body_admin .= "【部署】" . $input['department'] . "\n";
    $body_admin .= "【役職】" . $input['position'] . "\n";
    $body_admin .= "【電話番号】" . $input['phone_number'] . "\n";
    $body_admin .= "【メールアドレス】" . $input['email'] . "\n\n";
    $body_admin .= "────────────────────\n";
    $body_admin .= "自動通知メール\n";

    wp_mail($to_admin, $subject_admin, $body_admin);
}






function kiin_send_course_notice(
    $course_code,
    $course_title,
    $speaker_name
) {

    global $wpdb;

    $edit_year = sanitize_text_field($_SESSION['edit_year']);

    $students = $wpdb->get_results(
        $wpdb->prepare(
            "
            SELECT
                full_name,
                email
            FROM
                course_participation
            WHERE
                course_code = %s
            AND
                fiscal_year = %s
            AND
                payment_date IS NOT NULL
            AND
                payment_date <> ''
            ",
            $course_code,
            $edit_year
        )
    );

    $subject = '【徽音塾】講座情報更新のお知らせ';

    foreach ($students as $student) {

        $body =
            $student->full_name . "様\n\n" .

            "講義コード：{$course_code}\n" .
            "講義タイトル：{$course_title}\n" .
            "講師名：{$speaker_name}\n\n" .

            "講義資料または課題の登録・更新が行われました。\n" .
            "詳細はマイページよりご確認ください。\n\n" .

            "徽音塾事務局";

        if ($_SESSION['DEBUG_MODE'] === true) {

            $body =
                "[DEBUG]\n" .
                "本来送信先：" . $student->email . "\n\n" .
                $body;

            $send_to = DEBUG_MAIL;
        } else {

            $send_to = $student->email;
        }

        wp_mail(
            $send_to,
            $subject,
            $body
        );
    }

    $admin_subject =
        "【徽音塾】{$course_code} {$course_title} 更新通知";

    $admin_body =
        "講義資料または課題の登録・更新が行われました。\n\n" .

        "講義コード：{$course_code}\n" .
        "講義タイトル：{$course_title}\n" .
        "講師名：{$speaker_name}\n\n" .

        "対象年度：{$edit_year}\n" .
        "通知人数：" . count($students) . "名";

    if ($_SESSION['DEBUG_MODE'] === true) {

        $to_admin = DEBUG_MAIL;
    } else {

        $to_admin = KIIN_ADMIN_EMAIL;
    }

    wp_mail(
        $to_admin,
        $admin_subject,
        $admin_body
    );
}




















// =============================
// 事務局宛て会員登録のお知らせ
// =============================

function kiin_notify_admin_of_registration($input)
{
    if ($_SESSION['DEBUG_MODE'] === true) {
        $to_admin = DEBUG_MAIL;
    } else {
        $to_admin = KIIN_ADMIN_EMAIL;
    }


    $subject_admin = "【徽音塾】新規会員登録がありました";

    $body_admin  = "以下の内容で新規会員登録がありました。\n\n";
    $body_admin .= "【参加種別】" . $input['participation_type'] . "\n";
    $body_admin .= "【企業コード】" . $input['corporate_code'] . "\n";
    $body_admin .= "【氏名】" . $input['last_name'] . $input['first_name'] . "\n";
    $body_admin .= "【氏名（かな）】" .  $input['last_name_kana'] . $input['first_name_kana'] . "\n";
    $body_admin .= "【メールアドレス】" . $input['email'] . "\n";
    $body_admin .= "【都道府県】" . $input['prefecture'] . "\n";
    $body_admin .= "【生年月日】" . $input['birth_date'] . "\n";
    $body_admin .= "【現在の職業】" . $input['current_occupation'] . "\n";
    $body_admin .= "【同窓生か】" . ($input['is_alumni'] === 'Yes' ? 'はい' : 'いいえ') . "\n";
    $body_admin .= "【同窓情報】" . $input['alumni_details'] . "\n\n";
    $body_admin .= "────────────────────\n";
    $body_admin .= "自動通知メール\n";

    wp_mail($to_admin, $subject_admin, $body_admin);
}




// =============================
// メール送信（仮）
// =============================


// お問合せフォーム送信処理
function kiin_handle_contact_form()
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'], $_POST['name'], $_POST['message'])) {
        $name        = sanitize_text_field($_POST['name']);
        $affiliation = sanitize_text_field($_POST['affiliation']);


        if ($_SESSION['DEBUG_MODE'] === true) {
            $email = DEBUG_MAIL;
        } else {
            $email   = sanitize_email($_POST['email']);
        }



        $message     = sanitize_textarea_field($_POST['message']);

        // --- ① 入力者本人への自動返信 ---
        $subject_user = "【徽音塾】お問合せありがとうございます";
        $body_user  = "{$name} 様\n\n";
        $body_user .= "お問合せありがとうございます。\n";
        $body_user .= "おって担当からご連絡いたします。\n\n";
        $body_user .= "────────────────────\n";
        $body_user .= "徽音塾 事務局\n";

        wp_mail($email, $subject_user, $body_user);

        // --- ② 事務局への通知 ---

        if ($_SESSION['DEBUG_MODE'] === true) {
            $to_admin = DEBUG_MAIL;
        } else {
            $to_admin = KIIN_ADMIN_EMAIL;
        }


        $subject_admin = "【徽音塾】お問合せがありました";
        $body_admin  = "この人から以下のお問合せがありました。\n\n";
        $body_admin .= "お名前: {$name}\n";
        if (!empty($affiliation)) {
            $body_admin .= "会社名: {$affiliation}\n";
        }
        $body_admin .= "メールアドレス: {$email}\n\n";
        $body_admin .= "【お問合せ内容】\n{$message}\n\n";
        $body_admin .= "────────────────────\n";
        $body_admin .= "自動通知メール\n";

        wp_mail($to_admin, $subject_admin, $body_admin);

        // 送信後にサンクスページへリダイレクト
        wp_safe_redirect(home_url('/thanks'));
        exit;
    }
}
add_action('admin_post_nopriv_submit_form', 'kiin_handle_contact_form');
add_action('admin_post_submit_form', 'kiin_handle_contact_form');














///住所を取得する////////////////////////////////////////
// 郵便番号 → 住所自動入力のJSを出力する関数
////////////////////////////////////////////////////////
function enqueue_postalcode_autofill_script()
{
?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const postalInput = document.querySelector('input[name="postal_code"]');
            const addressInput = document.querySelector('input[name="prefecture"]');

            if (postalInput && addressInput) {
                postalInput.addEventListener('input', function() {
                    const zip = postalInput.value.trim();
                    if (zip.length === 7 && /^\d{7}$/.test(zip)) {
                        fetch(`https://zipcloud.ibsnet.co.jp/api/search?zipcode=${zip}`)
                            .then(response => response.json())
                            .then(data => {
                                if (data.status === 200 && data.results && data.results.length > 0) {
                                    const result = data.results[0];
                                    addressInput.value = result.address1 + result.address2 + result.address3;
                                }
                            })
                            .catch(err => {
                                console.error('住所取得エラー:', err);
                            });
                    }
                });
            }
        });
    </script>
<?php
}


// ページ下部に自動挿入（必要に応じて変更可能）
add_action('wp_footer', 'enqueue_postalcode_autofill_script');

// 任意位置で使えるショートコードとして登録（例： [postal_autofill_js] で呼び出し）
add_shortcode('postal_autofill_js', function () {
    ob_start();
    enqueue_postalcode_autofill_script();
    return ob_get_clean();
});







// =============================
// メール送信
// 事務局が入金ボタンをタップしたら、受講者にメールが送信される処理
// =============================
function kiin_send_bulk_payment_confirmation_email($user_id, $paid_items)
{
    global $wpdb;

    // ユーザー情報取得
    $user = $wpdb->get_row(
        $wpdb->prepare("SELECT * FROM student_list WHERE id = %d", $user_id),
        ARRAY_A
    );
    if (!$user || empty($user['email'])) {
        return;
    }


    if ($_SESSION['DEBUG_MODE'] === true) {
        $to = DEBUG_MAIL;
    } else {
        $to = $user['email'];
    }



    $subject = "【徽音塾】入金確認のご連絡";

    $body  = "{$user['last_name']} {$user['first_name']} 様\n\n";
    $body .= "以下の項目について、入金処理が完了いたしました。\n\n";


    $body .= "受講者マイページより、\n";
    $body .= "・講座当日のzoomリンクをご確認いただけます。\n";
    $body .= "・講義資料のダウンロードが可能となります。\n";
    $body .= "講師が資料をアップロードしてからとなります。\n";
    $body .= "アップロードは、講座の3日前～当日までの間に行われます。\n";
    $body .= "お時間をいただいておりますが、何卒ご了承をお願いいたします。\n";
    $body .= "講座終了後の、課題、レポートの提出もマイページから行っていただきます。\n\n";



    $body .= "【入金項目】\n";

    $total_fee = 0;
    $today = current_time('Y-m-d');

    foreach ($paid_items as $item) {

        $body .= "──────────────\n";

        if ($item['type'] === 'entry') {
            // 入塾料
            $body .= "入塾料：￥" . number_format($item['fee']) . "\n";
            $body .= "処理日：{$today}\n";
            $total_fee += $item['fee'];
            continue;
        }

        // 講座
        $body .= "講座コード：{$item['course_code']}\n";
        $body .= "講座タイトル：{$item['course_title']}\n";
        $body .= "受講料：￥" . number_format($item['fee']) . "\n";
        $body .= "参加形式：" . ($item['attendance_type'] === 'online' ? 'オンライン' : '対面') . "\n";
        $body .= "処理日：{$today}\n";


        $body  .= "※このメールは自動送信です\n";






        $total_fee += $item['fee'];
    }

    $body .= "\n【合計金額】￥" . number_format($total_fee) . "\n\n";
    $body .= "────────────────────\n";












    $body .= "※このメールは自動送信です。\n";


    // ★★★ ここ復活（重要） ★★★
    $body .= "----------------------------------------------------------\n";
    $body .= "お茶大女性リーダー育成塾：徽音塾 事務局\n";
    $body .= "〒112-8610　東京都文京区大塚 2-1-1\n";
    $body .= "E-MAIL：kiin-le@cc.ocha.ac.jp\n";
    $body .= "URL: " . home_url('/kiin-mypage') . "\n";
    $body .= "----------------------------------------------------------\n";




    // ローカル確認用

    // 本番用

    wp_mail($to, $subject, $body);
}

// =============================
// オンラインか対面かの変更メール
// =============================


function kiin_notify_admin_location_change($user_id, $course_code, $new_type)
{
    global $wpdb;



    if ($_SESSION['DEBUG_MODE'] === true) {
        $to = DEBUG_MAIL;
    } else {
        $to = get_option('admin_email');
    }


    $fiscal_year = $_SESSION['fiscal_Year'] ?? null;

    // 受講者情報
    $user = $wpdb->get_row(
        $wpdb->prepare("SELECT * FROM student_list WHERE id = %d", $user_id),
        ARRAY_A
    );
    if (!$user) {
        error_log("参加形式変更申請：ユーザー情報が見つかりません（ID: {$user_id}）");
        return;
    }

    // 講座情報（年度付きで取得）
    $course = $wpdb->get_row(
        $wpdb->prepare("SELECT title, date FROM courses WHERE code = %s AND year = %d", $course_code, $fiscal_year),
        ARRAY_A
    );




    $full_name = trim(($user['last_name'] ?? '') . ' ' . ($user['first_name'] ?? ''));
    $new_type_label = ($new_type === 'online') ? 'オンライン' : '対面';

    $subject = "【参加形式変更】{$course_code}" . ":" . $course['title'];

    $body  = "{$full_name} 様より参加形式変更の申請がありました。\n\n";
    $body .= "【講座情報】\n";
    $body .= "講座コード：{$course_code}\n";
    if ($course) {
        $body .= "講座タイトル：{$course['title']}\n";
        $body .= "実施日：{$course['date']}\n";
    } else {
        $body .= "※講座情報が見つかりませんでした（年度：{$fiscal_year}）\n";
    }
    $body .= "希望する参加形式：{$new_type_label}\n";
    $body .= "ユーザーID：{$user_id}\n";
    $body .= "申請日時：" . current_time('Y-m-d H:i:s') . "\n";
    $body .= "\n────────────────────\n";
    $body .= "※このメールは自動送信です。";




    // ローカル確認用

    // 本番用
    wp_mail($to, $subject, $body);
}





// =========================================================
// 　　AJAX：請求書・領収書申請（完成版）
// =========================================================
add_action('wp_ajax_kiin_request_documents', 'kiin_ajax_request_documents');
add_action('wp_ajax_nopriv_kiin_request_documents', 'kiin_ajax_request_documents');

function kiin_ajax_request_documents()
{

    // ===============================
    // セッション開始
    // ===============================
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // ===============================
    // セッション取得
    // ===============================
    $user_id        = (int) ($_SESSION['user_id'] ?? 0);
    $user_type      = $_SESSION['user_type'] ?? '';
    $full_name      = $_SESSION['user_full_name'] ?? '（氏名不明）';

    if (!$user_id || !$user_type) {
        wp_send_json_error(['message' => 'ログイン情報が確認できません']);
    }

    global $wpdb;




    // ===============================
    // POSTデータ取得
    // ===============================



    $invoice_request = (isset($_POST['invoice_request']) && $_POST['invoice_request'] === '要求') ? '要求' : 'なし';
    $receipt_request = (isset($_POST['receipt_request']) && $_POST['receipt_request'] === '要求') ? '要求' : 'なし';



    
    $courses = json_decode(stripslashes($_POST['courses'] ?? '[]'), true);


    if (!is_array($courses)) {
        $courses = [];
    }


    // 法人は書類処理しない
    if ($user_type !== 'corporate') {

        // ===============================
        // DB更新（フラグ）
        // ===============================
        $table = 'student_list';

        $wpdb->update(
            $table,
            [
                'invoice_request' => $invoice_request,
                'receipt_request' => $receipt_request,
            ],
            ['id' => $user_id],
            ['%s', '%s'],
            ['%d']
        );
    }
    // ===============================
    // 本文作成（共通ベース）
    // ===============================
    $body  = "■ 受講者名：{$full_name}\n";
    $body .= "■ 区分：" . ($user_type === 'corporate' ? '法人' : '塾生') . "\n\n";



    $body .= "■ 支払い対象講座内訳\n";

    $total = 0;

    if (!empty($courses)) {

            foreach ($courses as $c) {

                $code = sanitize_text_field($c['code'] ?? '');
                $fee  = (int)($c['fee'] ?? 0);

                $total += $fee;

                $body .= "・{$code}：" . number_format($fee) . "円\n";
            }

            $body .= "\n合計金額：" . number_format($total) . "円\n";

        } else {

            $body .= "（講座変更なし）\n";

        }

        



    // ===============================
    // ★ DB保存用（履歴）
    // ===============================
    $body_db = $body;
    $body_db .= "\n【書類依頼】\n";
    $body_db .= "請求書：{$receipt_request}\n";
    $body_db .= "領収書：{$invoice_request}\n";

    $wpdb->insert(
        'user_payment_info',
        [
            'user_id'       => $user_id,
            'updated_date'  => current_time('mysql'),
            'payment_info'  => $body_db,
        ],
        ['%d', '%s', '%s']
    );

    // ===============================
    // ★ メール用（フル版）
    // ===============================



    if ($_SESSION['DEBUG_MODE'] === true) {
        $admin_email = DEBUG_MAIL;
    } else {
        $admin_email = get_option('admin_email');
    }






    $subject = "【書類申請】{$full_name}様より";

    $body_user  = "以下の内容で書類申請がありました。\n\n";
    $body_user .= $body;

    $body_user .= "\n────────────────────\n";
    $body_user .= "※事務局にて請求書／領収書の作成・アップロードをお願いします。\n";

    // ===============================
    // メール送信
    // ===============================
    wp_mail(
        $admin_email,
        $subject,
        $body_user,
        ['Content-Type: text/plain; charset=UTF-8']
    );

    // ===============================
    // Ajax返却（必須）
    // ===============================
    wp_send_json_success([
        'message' => '事務局へ送信しました。'
    ]);
}




// ===============================
// デバッグ出力（ブラウザへ表示）
// ===============================
//    wp_send_json_success(['message' => '★メール送信内容（デバッグ表示）', 'to'      => $admin_email, 'subject' => $subject,    'body'    => $body]);
//    wp_send_json_success(['message' => '書類申請を事務局へ送信しました'   ]);







// ===============================
// 受講者への入金案内メール（内訳付き）
// ===============================
// ===============================
// セッションからログイン情報取得
// ===============================

if (empty($_SESSION['DEBUG_MODE'])) {
    $_SESSION['DEBUG_MODE'] = false;
}


if ($_SESSION['DEBUG_MODE'] === true) {
    $student_email  = DEBUG_MAIL;
} else {
    $student_email = $_SESSION['user_email'] ?? ''; // セッションから取得
}







$user_id        = (int) ($_SESSION['user_id'] ?? 0);
$user_type      = $_SESSION['user_type'] ?? '';
$full_name      = $_SESSION['user_full_name'] ?? '（氏名不明）';
$corporate_code = $_SESSION['corporate_code'] ?? '';



if ($student_email) {
    $student_subject = "【徽音塾】受講料のお支払い案内";

    $student_body  = "{$full_name} 様\n\n";
    $student_body .= "支払い方法のご指定ありがとうございます。\n";
    $student_body .= "下記金額をお支払いください。\n\n";

    $student_body .= "■ お支払い内訳\n";
    foreach ($courses as $c) {
        $code = $c['code'] ?? '';
        $fee  = (int)($c['fee'] ?? 0);
        $student_body .= "・{$code}：" . number_format($fee) . "円\n";
    }

    $student_body .= "\n■ 合計金額：" . number_format($total) . "円\n\n";

    $student_body .= "なお、請求書を要求された場合は、事務局で準備できしだい、ダウンロードできるようになります。\n\n";

    $student_body .= "【振込先情報】\n";
    $student_body .= "銀行名・支店名：三菱UFJ銀行・本店\n";
    $student_body .= "口座種類：普通\n";
    $student_body .= "口座番号：0311702\n";
    $student_body .= "口座名義：お茶の水女子大学\n\n";

    $student_body .= "※ 振込の際は、可能な限り「氏名＋講座コード」でご記載ください。\n";
    $student_body .= "※ このメールは送信専用です。ご不明点は事務局までご連絡ください。\n";






    wp_mail($student_email, $student_subject, $student_body, ['Content-Type: text/plain; charset=UTF-8']);



    // 2. student_list テーブルの更新（要求された場合）
    if ($user_type === 'student') {
        $wpdb->update(
            'student_list',
            [
                'invoice_request' => ($invoice_request === '要求') ? '要求' : 'なし',
                'receipt_request' => ($receipt_request === '要求') ? '要求' : 'なし',
            ],
            ['id' => $user_id],
            ['%s', '%s'],
            ['%d']
        );
    }


    // 4. ブラウザへ成功メッセージ
    wp_send_json_success([
        'message' => '入金のご案内メールをお送りいたしました。'
    ]);





    //wp_send_json_success(['message' => '★メール送信内容（デバッグ表示）', 'to'      => $student_email, 'subject' => $student_subject,    'body'    =>  $student_body]);

}





function kiin_notify_admin_of_course_application($courses, $total_fee, $is_corporate)
{
    global $wpdb;


    // ===============================
    // セッション開始
    // ===============================
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // ===============================
    // セッション取得
    // ===============================
    $session_user_id = (int) ($_SESSION['user_id'] ?? 0);
    $student_email   = $_SESSION['user_email'] ?? '';
    $user_type       = $_SESSION['user_type'] ?? '';
    $full_name       = $_SESSION['user_full_name'] ?? '（氏名不明）';

    // ===============================
    // ★ POSTから受け取る（重要）
    // ===============================
    $invoice_request = isset($_POST['invoice_request'])
        ? sanitize_text_field($_POST['invoice_request'])
        : 'なし';

    $receipt_request = isset($_POST['receipt_request'])
        ? sanitize_text_field($_POST['receipt_request'])
        : 'なし';

    // ===============================
    // ユーザー情報取得
    // ===============================
    $user = $wpdb->get_row(
        $wpdb->prepare("SELECT * FROM student_list WHERE id = %d", $session_user_id),
        ARRAY_A
    );

    if (!$user) {
        return;
    }




    // =========================================================
    // ② 個人申込者メール（あなたの原文 그대로）
    // =========================================================
    if (!$is_corporate && !empty($user['email'])) {



        if ($_SESSION['DEBUG_MODE'] === true) {
            $to_user  = DEBUG_MAIL;
        } else {
            $to_user = $user['email'];
        }





        $subject_user = "お茶大女性リーダー育成塾：【徽音塾】講座申込を承りました";

        $body_user = '';
        $body_user .= $full_name . " 様\n\n";

        $body_user .= "この度は徽音塾にお申し込みいただきありがとうございます。\n";
        $body_user .= "お送りいただいた申込フォームを確認しました。\n";
        $body_user .= "以下の通り受講いただけることとなりましたのでお知らせいたします。\n";
        $body_user .= "受講理由をウェブサイトマイぺージよりご入力いただけますと幸いです。\n\n";

        $body_user .= "【受講科目】\n";



        foreach ($courses as $course) {
            $body_user .= "──────────────\n";
            $body_user .= "講座コード：{$course['code']}\n";
            $body_user .= "講座タイトル：{$course['title']}\n";
            $body_user .= "実施日：{$course['date']}\n";
            $body_user .= "受講料：￥" . number_format((int)$course['course_fee']) . "\n";
            $body_user .= "参加形式：" . ($course['attendance_type'] === 'online' ? 'オンライン' : '対面') . "\n";
        }

        $body_user .= "\n【合計金額】￥" . number_format($total_fee) . "\n";
        $body_user .= "\n────────────────────\n";

        // ★ DB保存用（ここで確定）
        $body = $body_user;

        // ★ メール専用追記
        $body_user .= "振込金額：　" . number_format($total_fee) . "（税込）\n";
        $body_user .= "振込期日：　各講座の2週間前までがお振込み期限となります。\n";
        $body_user .= "★個人申込で初回の方は入塾料1100円が振込金額に含まれます。\n";
        $body_user .= "★受講料のお振込みと事務局による入金確認を経て正式に「受講可能」となります。\n";
        $body_user .= "★「受講可能」となりましたら、受講生マイページより、講座の詳細情報（講義資料、レジメ等）のダウンロードが可能となります。\n";
        $body_user .= "講義資料のダウンロードは、講師が資料をアップロードしてからとなります。通常アップロードは、講座の3日前～当日までの間に行われます。\n\n";


        $body_user .= "【振込方法】\n";
        $body_user .= "・三菱ＵＦＪ銀行　本店\n";
        $body_user .= "・普通　7876443\n";
        $body_user .= "・オチャノミズジョシダイガク\n\n";

        $body_user .= "【お振込の際のお願い】\n";
        $body_user .= "＊振込人氏名の前に「K」を必ずご入力下さい\n";
        $body_user .= "＊振込手数料はご負担ください\n";
        $body_user .= "＊返金不可となります\n\n";



        if (!empty($_SESSION['corporate_code'])) {
            $body_user .= "【その他】\n";
            $body_user .= "＊領収書をご希望の方は事務局にご連絡ください\n\n";
        }

        $body_user .= "今後ともよろしくお願い申し上げます。\n\n";
        $body_user .= "※このメールは自動送信です\n";


        // ★★★ ここ復活（重要） ★★★
        $body_user .= "----------------------------------------------------------\n";
        $body_user .= "お茶大女性リーダー育成塾：徽音塾 事務局\n";
        $body_user .= "〒112-8610　東京都文京区大塚 2-1-1\n";
        $body_user .= "E-MAIL：kiin-le@cc.ocha.ac.jp\n";
        $body_user .= "URL: " . home_url('/kiin-mypage') . "\n";
        $body_user .= "----------------------------------------------------------\n";



        wp_mail($to_user, $subject_user, $body_user);
    }

    // =========================================================
    // ③ 法人申込者メール
    // =========================================================
    if ($is_corporate && !empty($user['email'])) {



        if ($_SESSION['DEBUG_MODE'] === true) {
            $to_user  = DEBUG_MAIL;
        } else {
            $to_user = $user['email'];
        }





        $subject_user = "お茶大女性リーダー育成塾：【徽音塾】講座申込を承りました（法人申込）";

        $body_user = '';
        $body_user .= $full_name . " 様\n\n";

        $body_user .= "この度は徽音塾にお申し込みいただきありがとうございます。\n";
        $body_user .= "お送りいただいた申込フォームを確認しました。\n";
        $body_user .= "以下の内容で申込を受け付けいたしました。\n\n";

        $body_user .= "【受講科目】\n";
        foreach ($courses as $course) {
            $body_user .= "──────────────\n";
            $body_user .= "講座コード：{$course['code']}\n";
            $body_user .= "講座タイトル：{$course['title']}\n";
            $body_user .= "実施日：{$course['date']}\n";
            $body_user .= "受講料：￥" . number_format((int)$course['course_fee']) . "\n";
            $body_user .= "参加形式：" . ($course['attendance_type'] === 'online' ? 'オンライン' : '対面') . "\n";
        }

        $body_user .= "\n【合計金額】￥" . number_format($total_fee) . "\n";
        $body_user .= "\n────────────────────\n";

        // ★ 法人向け案内（ここが重要）
        $body_user .= "【法人申込について】\n";
        $body_user .= "本申込は法人でのお申し込みとして受け付けております。\n";
        $body_user .= "受講料のお支払いは、法人担当者様にて取りまとめの上、\n";
        $body_user .= "一括でのお振込みをお願いしております。\n\n";

        $body_user .= "お振込み方法や期日につきましては、\n";
        $body_user .= "別途、事務局より法人担当者様へご案内いたします。\n\n";

        $body_user .= "ご不明点がございましたら、法人ご担当者様へご確認ください。\n\n";

        $body_user .= "今後ともよろしくお願い申し上げます。\n\n";
        $body_user .= "※このメールは自動送信です\n";

        $body_user .= "----------------------------------------------------------\n";
        $body_user .= "お茶大女性リーダー育成塾：徽音塾 事務局\n";
        $body_user .= "〒112-8610　東京都文京区大塚 2-1-1\n";
        $body_user .= "E-MAIL：kiin-le@cc.ocha.ac.jp\n";
        $body_user .= "URL: " . home_url('/kiin-mypage') . "\n";
        $body_user .= "----------------------------------------------------------\n";



        wp_mail($to_user, $subject_user, $body_user);

}




    $body_admin = '';
    $body_admin .= "以下の内容で講座申込がありました。\n\n";
    $body_admin .= "【氏名】{$full_name}\n";
    $body_admin .= "【メール】{$student_email}\n";
    $body_admin .= "【区分】" . ($is_corporate ? "法人" : "個人") . "\n";



    

    
    if ($is_corporate && !empty($user['email'])) {
        $body_admin .= "【法人名】" . $_SESSION['corporate_name'] ."\n";
        $subject_admin = "【徽音塾】講座申込確認メール（{$_SESSION['corporate_name'] }）";


    }else{
        $subject_admin = "【徽音塾】講座申込確認メール（{$full_name}）";
    }

    $body_admin .= "\n";


    $body_admin .= "【申込講座】\n";

    
    $total_fee = 0;

    foreach ($courses as $course) {

        $fee = isset($course['course_fee'])
                ? (int)$course['course_fee']
                : (int)($course['fee'] ?? 0);

        $total_fee += $fee; // ← 合計加算（重要）



        $body_admin .= "──────────────\n";
        $body_admin .= "講座コード：{$course['code']}\n";
        $body_admin .= "講座タイトル：{$course['title']}\n";
        $body_admin .= "実施日：{$course['date']}\n";
        $body_admin .= "受講料：￥" . number_format($fee). "\n";
    }

    $body_admin .= "\n【合計金額】￥" . number_format($total_fee) . "\n";


    if ($_SESSION['DEBUG_MODE'] === true) {
        $to_admin = DEBUG_MAIL;
    } else {
        $to_admin = KIIN_ADMIN_EMAIL;
    }


    wp_mail($to_admin, $subject_admin, $body_admin);


    return;

}






// =========================================================
// 講座キャンセルを事務局に伝える
// =========================================================

function kiin_notify_admin_of_course_cancellation($course, $participation)
{

    global $wpdb;

    // -----------------------------------------
    // ▼ participation をDBから再取得（最重要）
    // -----------------------------------------
    if (!empty($participation['id'])) {
        $participation = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT full_name, email FROM course_participation WHERE id = %d",
                $participation['id']
            ),
            ARRAY_A
        );
    }

    if ($_SESSION['DEBUG_MODE'] === true) {
        $to_admin = DEBUG_MAIL;
    } else {
        $to_admin = KIIN_ADMIN_EMAIL;
    }


    $subject = "【徽音塾】講座キャンセル通知";

    $body  = "講座のキャンセルがありました。\n\n";

    $body .= "【講座コード】" . ($course['code'] ?? '') . "\n";
    $body .= "【講座名】" . ($course['title'] ?? '') . "\n";
    $body .= "【開催日】" . ($course['date'] ?? '') . "\n\n";

    $body .= "【受講者名】" . ($participation['full_name'] ?? '（取得できていません）') . "\n";
    $body .= "【メール】" . ($participation['email'] ?? '（取得できていません）') . "\n\n";

    $body .= "【キャンセル日】" . current_time('Y-m-d') . "\n\n";

    $body .= "────────────────────\n";
    $body .= "自動通知メール\n";


    // =========================================
    // ▼ デバッグ表示
    // =========================================
    //echo '<pre style="background:#fff3cd; padding:15px; border:1px solid #ffeeba;">';
    //echo "宛先: " . esc_html($to_admin) . "\n";
    //echo "件名: " . esc_html($subject) . "\n\n";
    //echo esc_html($body);
    //echo '</pre>';

    //exit; // ← デバッグ停止


    // ▼ 本番用
    wp_mail($to_admin, $subject, $body);
}








// =============================
// AJAX：メール送信（仮）
// =============================
add_action('phpmailer_init', function ($phpmailer) {
    $phpmailer->isSMTP();
    $phpmailer->Host       = 'sv6818.wpx.ne.jp';
    $phpmailer->SMTPAuth   = true;
    $phpmailer->Port       = 465;
    $phpmailer->Username   = 'contact@leader-protoview.com';
    $phpmailer->Password   = '5n3O{yqkgF7p';
    $phpmailer->SMTPSecure = 'ssl'; // または 'tls'
    $phpmailer->From       = 'contact@leader-protoview.com';
    $phpmailer->FromName   = '徽音塾ホームページからのお知らせ';
    $phpmailer->CharSet    = 'UTF-8';
});

define('KIIN_ADMIN_EMAIL', 'ocha.kiinjuku@gmail.com');


/*define('KIIN_ADMIN_EMAIL', 'develop@hakuhousha.co.jp');*/









function kiin_enqueue_styles_scripts()
{
    wp_enqueue_script(
        'common-drawer',
        get_template_directory_uri() . '/assets/js/common-drawer.js',
        array(),
        null,
        true
    );

    if (is_front_page()) {
        wp_enqueue_script(
            'front-drawer',
            get_template_directory_uri() . '/assets/js/front-drawer.js',
            array(),
            null,
            true
        );
    }
}

add_action('wp_enqueue_scripts', 'kiin_enqueue_styles_scripts');



function kiin_payment_ui_assets()
{
    wp_enqueue_script(
        'payment-ui-script',
        get_template_directory_uri() . '/assets/js/payment-ui.js',
        [],
        null,
        true
    );
}

add_action('wp_enqueue_scripts', 'kiin_payment_ui_assets');






function kiin_send_mail_assets()
{
    wp_enqueue_script(
        'send-mail-script',
        get_template_directory_uri() . '/assets/js/send-mail.js',
        [],
        null,
        true
    );

    // AJAX用URLをJSに渡す（※この1行だけが違い）
    wp_localize_script(
        'send-mail-script',
        'kiinAjax',
        [
            'ajaxUrl' => admin_url('admin-ajax.php'),
        ]
    );
}
add_action('wp_enqueue_scripts', 'kiin_send_mail_assets');




function kiin_user_document_assets()
{

    // JS読み込み
    wp_enqueue_script(
        'user-document-upload',
        get_template_directory_uri() . '/assets/js/user-document-upload.js',
        [],
        null,
        true
    );

    // Ajax URL をJSへ渡す
    wp_localize_script(
        'user-document-upload',
        'kiinUserAjax',
        [
            'ajaxUrl' => admin_url('admin-ajax.php'),
        ]
    );
}




add_action('wp_enqueue_scripts', 'kiin_user_document_assets');







function kiin_course_notice_assets()
{


   echo '<!-- kiin_course_notice_assets loaded -->';

    wp_enqueue_script(
        'course-notice-script',
        get_template_directory_uri() . '/assets/js/kiin-course-notice.js',
        [],
        null,
        true
    );

    wp_localize_script(
        'course-notice-script',
        'kiinCourseNotice',
        [
            'ajaxUrl' => admin_url('admin-ajax.php'),
        ]
    );
}




add_action(
    'wp_enqueue_scripts',
    'kiin_course_notice_assets'
);












function kiin_back_to_top_assets()
{
    wp_enqueue_script(
        'back-to-top-script',
        get_template_directory_uri() . '/assets/js/back-to-top.js',
        [],
        null,
        true
    );
}
add_action('wp_enqueue_scripts', 'kiin_back_to_top_assets');




function kiin_enqueue_custom_scripts()
{
    // スムーススクロールJS
    wp_enqueue_script(
        'smooth-scroll-script',
        get_template_directory_uri() . '/assets/js/smooth-scroll.js',
        [],
        null,
        true // フッターで読み込む
    );

    // トップへ戻るボタンJS
    wp_enqueue_script(
        'back-to-top-script',
        get_template_directory_uri() . '/assets/js/back-to-top.js',
        [],
        null,
        true // フッターで読み込む
    );
}
add_action('wp_enqueue_scripts', 'kiin_enqueue_custom_scripts');






















//
// 領収書、請求書の初期化
//


add_action('wp_ajax_kiin_reset_user_document', 'kiin_reset_user_document');
add_action('wp_ajax_nopriv_kiin_reset_user_document', 'kiin_reset_user_document');

function kiin_reset_user_document()
{
    global $wpdb;

    $user_id = intval($_POST['user_id'] ?? 0);
    $mode    = sanitize_text_field($_POST['mode'] ?? 'all');

    if (!$user_id) {
        wp_send_json_error(['message' => 'ID不正']);
    }

    if ($mode === 'all') {

        // 一括初期化
        $wpdb->update(
            'student_list',
            [
                'receipt_link'       => null,
                'invoice_link'       => null,
                'receipt_sent_date'  => null,
                'invoice_sent_date'  => null,
                'receipt_request'    => 'なし',
                'invoice_request'    => 'なし',
            ],
            ['id' => $user_id]
        );
    } elseif ($mode === 'receipt') {

        // 領収書だけ削除
        $wpdb->update(
            'student_list',
            [
                'receipt_link'      => null,
                'receipt_sent_date' => null,
                'receipt_request'   => '要求',
            ],
            ['id' => $user_id]
        );
    } elseif ($mode === 'invoice') {

        // 請求書だけ削除
        $wpdb->update(
            'student_list',
            [
                'invoice_link'      => null,
                'invoice_sent_date' => null,
                'invoice_request'   => '要求',
            ],
            ['id' => $user_id]
        );
    } else {

        wp_send_json_error([
            'message' => 'mode不正'
        ]);
    }

    wp_send_json_success();
}


// ================================
// 受講者へメール送信
// ================================

function kiin_send_upload_notification($user_id, $type, $file_url)
{
    global $wpdb;



    $user_info = $wpdb->get_row(
        $wpdb->prepare("SELECT email, last_name, first_name FROM student_list WHERE id = %d", $user_id)
    );

    // ユーザー情報が見つからない場合は終了
    if (empty($user_info)) {
        return false;
    }

    // 取得した値をそれぞれの変数に代入
    $user_email = $user_info->email; // メールアドレスが必要な場合はここで取得
    $full_name  = $user_info->last_name . " " . $user_info->first_name;

    // 2. 宛名とタイプ（請求書/領収書）の判定
    // $type はあらかじめセットされている前提です
    if ($type === 'invoice') {
        $title = "領収書";
    } elseif ($type === 'receipt') {
        $title = "請求書";
    } else {
        $title = "書類";
    }



    $subject = "【徽音塾】" . $title . "発行のお知らせ";


    // 3. メールの組み立て
    $message = $full_name . " 様\n\n";
    $message .= "いつも大変お世話になっております。\n";
    $message .= "お茶大女性リーダー育成塾：徽音塾 事務局でございます。\n\n";
    $message .= "ご依頼いただきました" . $title . "を発行いたしました。\n";
    $message .= "マイページからご確認いただけます。\n\n";

    $message .= "▼ ダウンロードはこちら\n";
    $message .= home_url($file_url) . "\n\n";
    $message .= "何卒よろしくお願い申し上げます。\n\n";

    $message .= "※このメールは自動送信です\n";
    $message .= "----------------------------------------------------------\n";
    $message .= "お茶大女性リーダー育成塾：徽音塾 事務局\n";
    $message .= "〒112-8610 東京都文京区大塚 2-1-1\n";
    $message .= "E-MAIL：kiin-le@cc.ocha.ac.jp\n";
    $message .= "URL: " . home_url('/kiin-mypage') . "\n";
    $message .= "----------------------------------------------------------\n";




    $headers = ['Content-Type: text/plain; charset=UTF-8'];




    if ($_SESSION['DEBUG_MODE'] === true) {
        $user_email  = DEBUG_MAIL;
    }




    wp_mail($user_email, $subject, $message, $headers);





    

    $subject = "【徽音塾】" . $title . "発行のお知らせ（事務局確認用）";


    $message = "以下の通りメールを送信しました\n\n";

    // 3. メールの組み立て
    $message .= $full_name . " 様\n\n";
    $message .= "いつも大変お世話になっております。\n";
    $message .= "お茶大女性リーダー育成塾：徽音塾 事務局でございます。\n\n";
    $message .= "ご依頼いただきました" . $title . "を発行いたしました。\n";
    $message .= "マイページからご確認いただけます。\n\n";

    $message .= "▼ ダウンロードはこちら\n";
    $message .= home_url($file_url) . "\n\n";
    $message .= "何卒よろしくお願い申し上げます。\n\n";

    $message .= "※このメールは自動送信です\n";
    $message .= "----------------------------------------------------------\n";
    $message .= "お茶大女性リーダー育成塾：徽音塾 事務局\n";
    $message .= "〒112-8610 東京都文京区大塚 2-1-1\n";
    $message .= "E-MAIL：kiin-le@cc.ocha.ac.jp\n";
    $message .= "URL: " . home_url('/kiin-mypage') . "\n";
    $message .= "----------------------------------------------------------\n";




    $headers = ['Content-Type: text/plain; charset=UTF-8'];





    if ($_SESSION['DEBUG_MODE'] === true) {
        $user_email  = DEBUG_MAIL;
    } else {
        $user_email  = get_option('admin_email');
    }



    wp_mail($user_email, $subject, $message, $headers);















    return true;
}








//////////////////////////////////////////////////////////////////////
// ポップアップで受講生の分割支払いの申請内容を読みこんで表示する。
//////////////////////////////////////////////////////////////////////
//
function handle_get_user_payment_info()
{
    global $wpdb;

    $user_id = intval($_POST['user_id'] ?? 0);
    if (!$user_id) {
        wp_send_json_error(['message' => '不正なユーザーID']);
    }

    // updated_date が NULL でないことも明示するとより安全
    $info = $wpdb->get_row(
        $wpdb->prepare("
            SELECT updated_date, payment_info
            FROM user_payment_info
            WHERE user_id = %d AND updated_date IS NOT NULL
            ORDER BY updated_date DESC,ID DESC LIMIT
            LIMIT 1
        ", $user_id),
        ARRAY_A
    );

    if ($info) {
        wp_send_json_success($info);
    } else {
        wp_send_json_success(null);
    }
}
























// ✅ ログインユーザー用
add_action('wp_ajax_get_user_payment_info', 'handle_get_user_payment_info');

// ✅ 未ログインユーザー用
add_action('wp_ajax_nopriv_get_user_payment_info', 'handle_get_user_payment_info');



add_action('wp_ajax_get_user_payment_info', function () {



    global $wpdb;

    $user_id = intval($_POST['user_id'] ?? 0);

    if (!$user_id) {
        wp_send_json_error(['message' => '不正なユーザーID']);
    }

    $info = $wpdb->get_row(
        $wpdb->prepare("
            SELECT updated_date, payment_info
            FROM user_payment_info
            WHERE user_id = %d
            ORDER BY updated_date DESC,ID DESC LIMIT
            LIMIT 1
        ", $user_id),
        ARRAY_A
    );

    if ($info) {
        wp_send_json_success($info);
    } else {
        wp_send_json_success(null);
    }
});



// =========================
// =========================
// アップロードを実行するコード
// =========================
// =========================
// =========================


function kiin_enqueue_admin_role_js()
{

    wp_enqueue_script(
        'kiin-admin-role-update-js',
        get_template_directory_uri() . '/assets/js/kiin-admin-role-update.js',
        [],
        filemtime(get_template_directory() . '/assets/js/kiin-admin-role-update.js'),
        true
    );

    wp_localize_script(
        'kiin-admin-role-update-js',
        'kiin_ajax',
        [
            'ajaxurl' => admin_url('admin-ajax.php')
        ]
    );
}



add_action('wp_enqueue_scripts', function () {
    $uri = $_SERVER['REQUEST_URI'];

    echo '<script>console.log("🧭 現在URI:", "' . $_SERVER['REQUEST_URI'] . '");</script>';
    // =========================
    // ① 課題アップロード（個人 → 講師）
    // =========================
    if (strpos($uri, 'course-detail') !== false) {




        echo '<script>console.log("✅ 課題アップロードJSが読み込まれた");</script>';



        wp_enqueue_script(
            'assignment-upload',
            get_template_directory_uri() . '/assets/js/assignment-upload.js',
            [],
            filemtime(get_template_directory() . '/assets/js/assignment-upload.js'),
            true
        );

        wp_localize_script(
            'assignment-upload',
            'kiinAssignmentAjax',
            [
                'ajaxUrl' => admin_url('admin-ajax.php'),
            ]
        );

        return;
    }

    // =========================
    // ② 法人書類アップロード
    // =========================
    if (strpos($uri, 'admin-received-corporate') !== false) {


        echo '<script>console.log("✅ 法人書類アップロードJSが読み込まれた");</script>';


        wp_enqueue_script(
            'corporate-document-upload',
            get_template_directory_uri() . '/assets/js/corporate-document-upload.js',
            [],
            null,
            true
        );

        wp_localize_script(
            'corporate-document-upload',
            'kiinCorporateAjax',
            [
                'ajaxUrl' => admin_url('admin-ajax.php'),
            ]
        );

        return;
    }

    // =========================
    // ③ 個人書類アップロード
    // =========================
    if (strpos($uri, 'admin-received-individual') !== false) {




        echo '<script>console.log("✅ 個人書類アップロードJSが読み込まれた");</script>';

        wp_enqueue_script(
            'user-document-upload',
            get_template_directory_uri() . '/assets/js/user-document-upload.js',
            [],
            null,
            true
        );

        wp_localize_script(
            'user-document-upload',
            'kiinUserAjax',
            [
                'ajaxUrl' => admin_url('admin-ajax.php'),
            ]
        );

        return;
    }
});

































/**
 * Ajax：課題レポートアップロード処理
 * ※ 請求書・領収書とは完全に無関係
 */
add_action('wp_ajax_kiin_upload_assignment', 'kiin_upload_assignment');
add_action('wp_ajax_nopriv_kiin_upload_assignment', 'kiin_upload_assignment');

function kiin_upload_assignment()
{

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    global $wpdb;

    $user_id = (int)($_SESSION['user_id'] ?? 0);
    $code    = sanitize_text_field($_POST['code'] ?? '');

    $year = sanitize_text_field($_SESSION['edit_year'] ?? date('Y'));



    // ─────────────────────────
    // 基本バリデーション
    // ─────────────────────────
    if (!$user_id || !$code || empty($_FILES['report_file']['name'])) {
        wp_send_json_error(['message' => '必要な情報が不足しています。']);
    }

    // ─────────────────────────
    // 講座存在チェック
    // ─────────────────────────
    $course = $wpdb->get_row(
        $wpdb->prepare("SELECT id FROM courses WHERE code = %s", $code),
        ARRAY_A
    );

    if (!$course) {
        wp_send_json_error(['message' => '講座が見つかりません。']);
    }



    // ─────────────────────────
    // ファイル情報取得
    // ─────────────────────────
    $file = $_FILES['report_file'];
    $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    // 拡張子チェック
    if (!in_array($ext, ['pdf', 'doc', 'docx'], true)) {
        wp_send_json_error(['message' => 'PDF または Word ファイルのみ提出可能です。']);
    }

    // ─────────────────────────
    // MIMEタイプチェック（拡張子偽装対策）
    // ─────────────────────────
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $allowed_mime = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];

    if (!in_array($mime, $allowed_mime, true)) {
        wp_send_json_error(['message' => '不正なファイル形式です。']);
    }

    // ─────────────────────────
    // 安全なファイル名生成
    // ─────────────────────────
    $basename = sprintf(
        '%s-%d-%s.%s',
        strtoupper($code),
        $user_id,
        date('YmdHis'),
        $ext
    );

    $dest_dir  = WP_CONTENT_DIR . "/kiin-uploads/{$year}";
    $dest_path = trailingslashit($dest_dir) . $basename;

    if (!is_dir($dest_dir)) {
        wp_mkdir_p($dest_dir);
    }

    // ─────────────────────────
    // ファイル保存
    // ─────────────────────────
    if (!move_uploaded_file($file['tmp_name'], $dest_path)) {
        wp_send_json_error(['message' => 'アップロードに失敗しました。']);
    }

    @chmod($dest_path, 0644);

    // ─────────────────────────
    // DB更新（課題提出情報）
    // ─────────────────────────


    $wpdb->update(
        'course_participation',
        [
            'student_assignment' => "/wp-content/kiin-uploads/{$year}/{$basename}",
            'report_status'      => '提出済',
        ],
        [
            'user_id'     => $user_id,
            'course_code' => $code,
            'fiscal_year' => $year
        ]
    );







    // ─────────────────────────
    // メール通知
    // ─────────────────────────

    $participant = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT
            full_name,
            participation_type,
            corporate_name,
            course_title
        FROM course_participation
        WHERE user_id = %d
        AND course_code = %s
        AND fiscal_year = %s",
            $user_id,
            $code,
            $year
        ),
        ARRAY_A
    );

    $student_name  = $participant['full_name'] ?? '';
    $course_title  = $participant['course_title'] ?? '';
    $corporate_name = '';

    if (($participant['participation_type'] ?? '') === 'Corporate') {
        $corporate_name = $participant['corporate_name'] ?? '';
    }

    $file_url = home_url("/wp-content/kiin-uploads/{$year}/{$basename}");


    if ($_SESSION['DEBUG_MODE'] === true) {
        $to  = DEBUG_MAIL;
    } else {
        $to = get_option('admin_email');
    }





    $subject = '【徽音塾】課題提出通知';

    $message =
        "受講者が課題を提出しました。\n\n" .
        "受講者名：{$student_name}様\n";

    if (!empty($corporate_name)) {
        $message .= "法人名：{$corporate_name}\n";
    }

    $message .=
        "講座コード：{$code}\n" .
        "講座名：{$course_title}\n" .
        "課題ファイル：\n{$file_url}\n";

    wp_mail(
        $to,
        $subject,
        $message
    );






    wp_send_json_success([
        'message' => '課題レポートを提出しました。',
    ]);
}













////////////////////////////////////////////////////////////////////////////////
// 管理者が、領収書・請求書をアップロードする処理
// ・未ログイン Ajax 対応
// ・DB：student_list を更新
// ・DB構造変更なし
////////////////////////////////////////////////////////////////////////////////

add_action('wp_ajax_kiin_upload_user_document', 'kiin_upload_user_document');
add_action('wp_ajax_nopriv_kiin_upload_user_document', 'kiin_upload_user_document');

function kiin_upload_user_document()
{

    global $wpdb;

    // =========================
    // 必須チェック
    // =========================
    if (
        empty($_FILES['file']) ||
        empty($_POST['user_id']) ||
        empty($_POST['document_type'])
    ) {
        wp_send_json_error(['message' => '必要なパラメータが不足しています。']);
    }

    $user_id = (int) $_POST['user_id'];
    $type    = sanitize_key($_POST['document_type']); // receipt / invoice
    $file    = $_FILES['file'];



    if (!in_array($type, ['receipt', 'invoice'], true)) {
        wp_send_json_error(['message' => '不正な種別です。']);
    }

    // =========================
    // PDF チェック
    // =========================
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if ($ext !== 'pdf') {
        wp_send_json_error(['message' => 'PDFファイルのみアップロード可能です。']);
    }

    // =========================
    // 保存処理
    // =========================
    $year = date('Y');
    $dir  = WP_CONTENT_DIR . "/kiin-documents/{$year}";

    if (!is_dir($dir)) {
        wp_mkdir_p($dir);
    }

    $filename = sprintf(
        '%s-user%d-%s.pdf',
        $type,
        $user_id,
        date('YmdHis')
    );

    $path = "{$dir}/{$filename}";

    if (!move_uploaded_file($file['tmp_name'], $path)) {
        wp_send_json_error(['message' => 'ファイルの保存に失敗しました。']);
    }

    @chmod($path, 0644);




    // =========================
    // 保存先パス生成（★URLにしない）
    // =========================
    $year = date('Y');
    $file_url = "/wp-content/kiin-documents/{$year}/{$filename}";

    // =========================
    // DB 更新（student_list）
    // =========================
    $table = 'student_list';

    if ($type === 'invoice') {
        // 領収書 → invoice 系を更新
        $update_data = [
            'invoice_request'   => '承認',
            'invoice_link'      => $file_url,
            'invoice_sent_date' => current_time('mysql'),
        ];
    } else {
        // 請求書 → receipt 系を更新
        $update_data = [
            'receipt_request'   => '承認',
            'receipt_link'      => $file_url,
            'receipt_sent_date' => current_time('mysql'),
        ];
    }

    // DB 更新
    $result = $wpdb->update(
        $table,
        $update_data,
        ['id' => $user_id]
    );



    //    wp_send_json_success([
    //    'debug_user_id' => $user_id,
    //    'debug_result'  => $result,
    //    'debug_error'   => $wpdb->last_error,
    //    ]);




    if ($result === false) {
        wp_send_json_error([
            'message' => 'DB更新に失敗しました',
            'error'   => $wpdb->last_error,
        ]);
    }



    // =========================
    // ★ 呼び出し直前デバッグ
    // =========================



    // ★ ここが今まで「無かった」唯一の行
    kiin_send_upload_notification($user_id, $type, $file_url);

    // Ajax 成功レスポンス
    wp_send_json_success([
        'message'   => 'アップロード・DB更新・メール送信が完了しました',
        'link'      => home_url($file_url),   // ←←← ★ここが決定的に重要
        'sent_date' => current_time('Y-m-d'),     // ← 表示用日付
    ]);
};




/**
 * DBに保存されたパスを安全なURLに変換
 * ・/あり /なし 両対応
 * ・絶対URLが来た場合もそのまま返す
 */
function kiin_safe_file_url(string $path): string
{
    if ($path === '') {
        return '';
    }

    // すでに絶対URLならそのまま
    if (preg_match('#^https?://#', $path)) {
        return esc_url($path);
    }

    return esc_url(home_url('/' . ltrim($path, '/')));
}



/**
 * 管理画面の法人・団体の請求書
 */




function render_doc_block($corp_code, $corp_name, $type,  $slot, $link, $date)
{





    if (!empty($link)) {

        $full_url = home_url('/' . ltrim($link, '/'));

        echo '<div style="text-align:center;margin-top:6px;">';

        echo '<a href="' . esc_url($full_url) . '" target="_blank" class="btn_deposit2">表示</a>';

        echo '<button
            type="button"
            class="btn-delete-doc kiin-btn kiin-btn--danger2 kiin-btn--sm"
            data-corp-code="' . esc_attr($corp_code) . '"
            data-corp-name="' . esc_attr($corp_name) . '"

            data-type="' . esc_attr($type) . '"
            data-slot="' . esc_attr($slot) . '">
            削除
            </button>';


        echo '<div style="margin-top:14px;">';
        echo esc_html($date);



        echo '</div>';

        echo '</div>';
    } else {


        echo '<div style="display:flex; flex-direction:column; gap:4px; align-items:center;">';
        echo '<input type="file"
                  class="upload-doc"
                  data-corp-code="' . esc_attr($corp_code) . '"
                  data-corp-name="' . esc_attr($corp_name) . '"
                  data-type="' . esc_attr($type) . '"
                  data-slot="' . esc_attr($slot) . '"
                  style="position:absolute; left:-9999px;"
                  id="' . $type . '-' . $slot . '-' . esc_attr($corp_code) . '">';

        echo '<label for="' . $type . '-' . $slot . '-' . esc_attr($corp_code) . '"
                  class="btn-select-file btn_deposit">選択</label>';

        echo '<div class="selected-file-name"
                style="font-size:12px;color:#666;max-width:180px;word-break:break-all;">
                未選択
            </div>';



        echo '<button type="button"
                  class="btn-upload-doc btn_deposit"
                  data-corp-code="' . esc_attr($corp_code) . '"
                  data-corp-name="' . esc_attr($corp_name) . '"
                  data-type="' . esc_attr($type) . '"
                  data-slot="' . esc_attr($slot) . '">
                  アップロード
                </button>';


        echo '</div>';
    }
}






/**
 * 領収書、請求書表示
 */

function render_invoice($link, $date)
{

    if (empty($link)) {
        return;
    }

    $full_url = home_url('/' . ltrim($link, '/'));

    echo '<a href="' . esc_url($full_url) . '" target="_blank" class="kiin-btn kiin-btn--secondary kiin-btn--sm">表示</a>';

    echo '<div style="margin-top:8px;">';
    echo esc_html($date);


    echo '</div>';
}









////////////////////////////////////////////////////////////////////////////////
// 法人用 書類アップロード（メール通知対応版）
////////////////////////////////////////////////////////////////////////////////

add_action('wp_ajax_kiin_upload_corporate_document', 'kiin_upload_corporate_document');
add_action('wp_ajax_nopriv_kiin_upload_corporate_document', 'kiin_upload_corporate_document');

function kiin_upload_corporate_document()
{

    global $wpdb;

    if (
        empty($_FILES['file']) ||
        empty($_POST['corp_code']) ||
        empty($_POST['document_type'])
    ) {
        wp_send_json_error(['message' => '必要なパラメータが不足しています。']);
    }

    $corp_code = sanitize_text_field($_POST['corp_code']);
    $type      = sanitize_key($_POST['document_type']);
    $file      = $_FILES['file'];

    // PDFチェック
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if ($ext !== 'pdf') {
        wp_send_json_error(['message' => 'PDFのみアップロード可能です。']);
    }

    // 保存先
    $year = date('Y');
    $dir  = WP_CONTENT_DIR . "/kiin-corporate-documents/{$year}";

    if (!is_dir($dir)) {
        wp_mkdir_p($dir);
    }

    $filename = sprintf(
        '%s-%s-%s.pdf',
        $type,
        $corp_code,
        date('YmdHis')
    );

    $path = "{$dir}/{$filename}";

    if (!move_uploaded_file($file['tmp_name'], $path)) {
        wp_send_json_error(['message' => 'ファイル保存に失敗しました。']);
    }

    @chmod($path, 0644);

    $file_url = "/wp-content/kiin-corporate-documents/{$year}/{$filename}";



    // =========================
    // ★ここにDB更新を書く
    // =========================

    $table = 'corporate_list';
    $slot  = intval($_POST['slot']);
    $today = current_time('Y-m-d');

    $update_data = [];

    if ($type === 'invoice') {

        if ($slot === 1) {
            $update_data = [
                'invoice_request'   => '承認',
                'invoice_link'      => $file_url,
                'invoice_sent_date' => $today,
            ];
        } else {
            $update_data = [
                'invoice_request2'   => '承認',
                'invoice_link2'      => $file_url,
                'invoice_sent_date2' => $today,
            ];
        }
    } else {

        if ($slot === 1) {
            $update_data = [
                'receipt_request'   => '承認',
                'receipt_link'      => $file_url,
                'receipt_sent_date' => $today,
            ];
        } else {
            $update_data = [
                'receipt_request2'   => '承認',
                'receipt_link2'      => $file_url,
                'receipt_sent_date2' => $today,
            ];
        }
    }




    $result = $wpdb->update(
        $table,
        $update_data,
        ['corporate_code' => $corp_code]
    );

    if ($result === false) {
        wp_send_json_error([
            'message'      => 'DB更新に失敗しました',
            'last_error'   => $wpdb->last_error,
            'last_query'   => $wpdb->last_query,
            'update_data'  => $update_data,
            'corp_code'    => $corp_code,
            'table'        => $table,
        ]);
    }


    // =========================
    // メール送信
    // =========================



    kiin_send_corporate_upload_notification($corp_code, $type, $file_url);




    // =========================
    // JSON返却（最後）
    // =========================
    wp_send_json_success([
        'message' => 'アップロード完了',
        'link'    => home_url($file_url),
    ]);
}



////////////////////////////////////////////////////////////////////////////////
// 法人書類アップロード通知メール
////////////////////////////////////////////////////////////////////////////////

function kiin_send_corporate_upload_notification($corp_code, $type, $file_url)
{



    global $wpdb;


    $table = 'corporate_list';

    // SQL作成
    $sql = $wpdb->prepare(
        "SELECT email, corporate_name
            FROM {$table}
            WHERE corporate_code = %s",
        $corp_code
    );






    // 実行
    $corporate = $wpdb->get_row($sql);





    if (!$corporate || empty($corporate->email)) {
        return;
    }

    if ($_SESSION['DEBUG_MODE'] === true) {
        $to = DEBUG_MAIL;
    } else {
        $to = $corporate->email;
    }




    $document_label = ($type === 'invoice') ? '領収書' : '請求書';

    $subject = "【徽音塾】{$document_label}の送付お知らせ";

    $message  = "{$corporate->corporate_name}\n";
    $message .= "ご担当者様\n\n";
    $message .= "平素より大変お世話になっております。\n";
    $message .= "徽音塾事務局でございます。\n\n";
    $message .= "{$document_label}をお送りさせていただきますので、以下のリンクよりダウンロードをお願いいたします。\n\n";
    $message .= "▼ ダウンロードはこちら\n";
    $message .= home_url($file_url) . "\n\n";
    $message .= "何卒よろしくお願い申し上げます。\n\n";

    $message .= "※このメールは自動送信です\n";
    $message .= "----------------------------------------------------------\n";
    $message .= "お茶大女性リーダー育成塾：徽音塾 事務局\n";
    $message .= "〒112-8610　東京都文京区大塚 2-1-1\n";
    $message .= "E-MAIL：kiin-le@cc.ocha.ac.jp\n";
    $message .= "URL: " . home_url('/kiin-mypage') . "\n";
    $message .= "----------------------------------------------------------\n";


    wp_mail($to, $subject, $message);



    $mail_message = $message;


    // =========================================================
    // 法人担当者様へのメール連絡送信確認
    // =========================================================




    $subject = "【徽音塾】{$corporate->corporate_name}様への{$document_label}お知らせの件";
    $body = "文面は以下のとおりです。\n\n" . $mail_message;

    if ($_SESSION['DEBUG_MODE'] === true) {
        $to_admin = DEBUG_MAIL;
    } else {
        $to_admin = KIIN_ADMIN_EMAIL;
    }
    wp_mail($to_admin, $subject, $body);
}



/**
 * 法人用：請求書・領収書アップロード用 JavaScript
 * 対象URL：admin-received-corporate を含む場合のみ読み込み
 */


add_action('wp_enqueue_scripts', function () {

    if (strpos($_SERVER['REQUEST_URI'], 'admin-received-corporate') === false) {
        return;
    }

    wp_enqueue_script(
        'corporate-document-upload',
        get_template_directory_uri() . '/assets/js/corporate-document-upload.js',
        [],
        null,
        true
    );

    wp_localize_script(
        'corporate-document-upload',
        'kiinCorporateAjax',
        [
            'ajaxUrl' => admin_url('admin-ajax.php'),
        ]
    );


    /************************************************
     * 法人書類 削除JS
     ************************************************/

    wp_enqueue_script(
        'corporate-document-delete',
        get_template_directory_uri() . '/assets/js/kiin-delete-corporate-doc.js',
        [],
        null,
        true
    );

    wp_localize_script(
        'corporate-document-delete',
        'kiinCorporateDeleteAjax',
        [
            'ajaxUrl' => admin_url('admin-ajax.php'),
        ]
    );
});





/**
 * 講師の新規登録画面で、コース情報から必要なものを呼びだす処理です
 * 対象スラッグ：instructor-registration
 */


add_action('wp_ajax_get_courses_by_year', 'get_courses_by_year');
add_action('wp_ajax_nopriv_get_courses_by_year', 'get_courses_by_year');

function get_courses_by_year()
{

    global $wpdb;

    $year = sanitize_text_field($_GET['year'] ?? '');

    // 実際に発行されるSQLを作成
    $sql = $wpdb->prepare(
        "SELECT code, title, position, speaker 
         FROM courses 
         WHERE year = %s",
        $year
    );

    // クエリ実行
    $results = $wpdb->get_results($sql, ARRAY_A);

    // 🔥 実行SQLをそのまま返す
    wp_send_json_success([
        'executed_sql'   => $sql,
        'received_year'  => $year,
        'result_count'   => count($results),
        'results'        => $results
    ]);
}


wp_localize_script(
    'instructor-registration-js',
    'ajax_object',
    ['ajax_url' => admin_url('admin-ajax.php')]
);

/*パスワードを目玉ボタンで表示*/
function kiin_enqueue_password_toggle()
{

    wp_enqueue_script(
        'kiin-password-toggle-js',
        get_template_directory_uri() . '/assets/js/kiin-password-toggle.js',
        [],
        null,
        true
    );
}
add_action('wp_enqueue_scripts', 'kiin_enqueue_password_toggle');



/*リストのCSVダウンロード*/

function kiin_export_csv_advanced($args = [])
{
    global $wpdb;

    $table        = $args['table'] ?? '';
    $columns      = $args['columns'] ?? [];
    $headers      = $args['headers'] ?? [];
    $where_sql    = $args['where_sql'] ?? '';
    $where_params = $args['where_params'] ?? [];
    $filename     = $args['filename'] ?? 'export';

    if (empty($table) || empty($columns)) {
        return;
    }

    $columns_sql = implode(',', array_map('esc_sql', $columns));
    $query = "SELECT {$columns_sql} FROM {$table}";

    if (!empty($where_sql)) {
        $query .= " WHERE {$where_sql}";
    }

    if (!empty($where_params)) {
        $query = $wpdb->prepare($query, ...$where_params);
    }

    $rows = $wpdb->get_results($query, ARRAY_A);

    // ===== Excel互換BOM =====
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '_' . date('Ymd_His') . '.csv"');

    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

    // ===== 日本語ヘッダー =====
    fputcsv($output, $headers);

    foreach ($rows as $row) {

        // 値変換
        $row['attendance_type'] = match ($row['attendance_type'] ?? '') {
            'online'  => 'オンライン',
            'offline' => '対面',
            default   => $row['attendance_type'] ?? ''
        };

        $row['participation_type'] = match ($row['participation_type'] ?? '') {
            'Individual'            => '個人',
            'New_Individual'        => '新規（個人）',
            'Enrolled_Individual'   => '塾生（個人）',
            'Corporate'             => '法人',
            default                 => $row['participation_type'] ?? ''
        };

        $row['is_alumni'] = match ($row['is_alumni'] ?? '') {
            'Yes' => '本学生である',
            'No'  => '本学生でない',
            default => $row['is_alumni'] ?? ''
        };

        // 日付フォーマット変換
        if (!empty($row['birth_date'])) {
            $row['birth_date'] = date('Y年n月j日', strtotime($row['birth_date']));
        }

        fputcsv($output, array_values($row));
    }

    fclose($output);
    exit;
}




function kiin_enqueue_invoice_reset_js()
{

    if (strpos($_SERVER['REQUEST_URI'], 'admin-received-corporate') === false) {
        return;
    }

    wp_enqueue_script(
        'kiin-invoice-reset-js',
        get_template_directory_uri() . '/assets/js/kiin-invoice-reset.js',
        [],
        null,
        true
    );

    wp_localize_script(
        'kiin-invoice-reset-js',
        'kiin_ajax',
        [
            'ajaxurl' => admin_url('admin-ajax.php')
        ]
    );
}

add_action('wp_enqueue_scripts', 'kiin_enqueue_invoice_reset_js');





add_action('wp_ajax_kiin_reset_invoice_links', 'kiin_reset_invoice_links');
add_action('wp_ajax_nopriv_kiin_reset_invoice_links', 'kiin_reset_invoice_links');



function kiin_reset_invoice_links()
{

    global $wpdb;

    $debug = [];

    $corp_code_raw = $_POST['corp_code'] ?? '';
    $corp_code = sanitize_text_field($corp_code_raw);

    $debug['corp_code_raw'] = $corp_code_raw;
    $debug['corp_code_sanitized'] = $corp_code;

    if (!$corp_code) {
        wp_send_json_error([
            'message' => 'corporate_code missing',
            'debug' => $debug
        ]);
    }

    $update_data = [
        'invoice_link' => null,
        'invoice_sent_date' => null,
        'receipt_link' => null,
        'receipt_sent_date' => null,
        'invoice_link2' => null,
        'invoice_sent_date2' => null,
        'receipt_link2' => null,
        'receipt_sent_date2' => null
    ];

    $where = [
        'corporate_code' => $corp_code
    ];

    $debug['table'] = 'corporate_list';
    $debug['update_data'] = $update_data;
    $debug['where'] = $where;

    /* ★ここだけ修正 */
    $result = $wpdb->update(
        'corporate_list',
        $update_data,
        $where
    );

    $debug['wpdb_result'] = $result;
    $debug['wpdb_last_error'] = $wpdb->last_error;
    $debug['rows_affected'] = $wpdb->rows_affected;

    if ($result === false) {
        wp_send_json_error([
            'message' => 'wpdb update error',
            'debug' => $debug
        ]);
    }

    wp_send_json_success([
        'message' => 'update executed',
        'debug' => $debug
    ]);
}





add_action('wp_enqueue_scripts', function () {
    // 詳細画面 (admin-learner-detail) でもJSを読み込むように条件を追加
    if (
        strpos($_SERVER['REQUEST_URI'], 'kiin-admin-role-update') !== false ||
        strpos($_SERVER['REQUEST_URI'], 'learner-detail') !== false
    ) {
        kiin_enqueue_admin_role_js();
    }
});




// 管理者更新のアクション（既存）
add_action('wp_ajax_kiin_update_admin_role', 'kiin_update_admin_role');
add_action('wp_ajax_nopriv_kiin_update_admin_role', 'kiin_update_admin_role');

function kiin_update_admin_role()
{

    global $wpdb;

    $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
    $role    = isset($_POST['role']) ? sanitize_text_field($_POST['role']) : '';

    if (!$user_id) {
        wp_send_json_error('ID不足');
    }




    $result = $wpdb->update(
        'student_list',
        [
            'is_admin' => $role
        ],
        [
            'id' => $user_id
        ],
        [
            '%s'
        ],
        [
            '%d'
        ]
    );


    if ($result !== false) {
        wp_send_json_success();
    } else {
        wp_send_json_error('DB更新失敗');
    }
}


// 【追加】受講区分更新のアクション（これを忘れるとJSが飛んでもDBが変わりません）
add_action('wp_ajax_kiin_update_participation_type', 'handle_kiin_update_participation_type');
add_action('wp_ajax_nopriv_kiin_update_participation_type', 'handle_kiin_update_participation_type');


// 更新処理の中身（前述のDB更新用関数）
function handle_kiin_update_participation_type()
{

    global $wpdb;

    $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;

    $type = isset($_POST['participation_type'])
        ? sanitize_text_field($_POST['participation_type'])
        : '';

    $code = isset($_POST['corporate_code'])
        ? sanitize_text_field($_POST['corporate_code'])
        : '';

    if (!$user_id) {
        wp_send_json_error('ID不足');
    }

    // 現在の is_alumni を取得
    $current_user = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT is_alumni FROM student_list WHERE id = %d",
            $user_id
        ),
        ARRAY_A
    );

    $is_alumni = $current_user['is_alumni'] ?? '';

    // 更新データ
    $update_data = [
        'participation_type' => $type,
        'corporate_code'     => ($type === 'Corporate') ? $code : null
    ];

    // entry_fee 判定
    if (
        $is_alumni === 'Yes' ||
        $type === 'Corporate' ||
        $type === 'Organization' ||
        $type === 'Enrolled_Individual'
    ) {
        $update_data['entry_fee'] = 'Noneed';
    }

    $result = $wpdb->update(
        'student_list',
        $update_data,
        ['id' => $user_id],
        null,
        ['%d']
    );

    if ($result !== false) {

        wp_send_json_success();
    } else {

        wp_send_json_error('DB更新失敗');
    }
}



add_action('wp_ajax_kiin_update_alumni', 'kiin_update_alumni');
add_action('wp_ajax_nopriv_kiin_update_alumni', 'kiin_update_alumni');

function kiin_update_alumni()
{

    global $wpdb;

    $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;

    $is_alumni = isset($_POST['is_alumni'])
        ? sanitize_text_field($_POST['is_alumni'])
        : '';

    if (!$user_id) {
        wp_send_json_error('ID不足');
    }

    // 現在の participation_type を取得
    $current_user = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT participation_type FROM student_list WHERE id = %d",
            $user_id
        ),
        ARRAY_A
    );

    $participation_type = $current_user['participation_type'] ?? '';

    // 更新データ
    $update_data = [
        'is_alumni' => $is_alumni
    ];

    // entry_fee 判定
    if (
        $is_alumni === 'Yes' ||
        $participation_type === 'Corporate' ||
        $participation_type === 'Organization' ||
        $participation_type === 'Enrolled_Individual'
    ) {
        $update_data['entry_fee'] = 'Noneed';
    }

    $result = $wpdb->update(
        'student_list',
        $update_data,
        [
            'id' => $user_id
        ],
        null,
        [
            '%d'
        ]
    );

    if ($result !== false) {

        wp_send_json_success();
    } else {

        wp_send_json_error('DB更新失敗');
    }
}









function kiin_send_instructor_approval_email($instructor_id)
{
    global $wpdb;

    // 講師情報取得
    $instructor = $wpdb->get_row(
        $wpdb->prepare("SELECT * FROM instructor_list WHERE id = %d", $instructor_id),
        ARRAY_A
    );

    // データチェック
    if (!$instructor || empty($instructor['email'])) {
        return;
    }


    if ($_SESSION['DEBUG_MODE'] === true) {
        $to = DEBUG_MAIL;
    } else {
        $to = $instructor['email'];
    }








    $subject = "【徽音塾】講師登録完了のお知らせ";

    // メール本文
    $body  = "{$instructor['last_name']} {$instructor['first_name']} 様\n\n";
    $body .= "この度は徽音塾の講師としてご登録いただきありがとうございます。\n\n";
    $body .= "講師登録が完了いたしました。\n";
    $body .= "以下のURLよりログインいただき、マイページをご利用ください。\n\n";
    $body .= "▼ログインページ\n";
    $body .= home_url('/kiin-login-member') . "\n\n";
    $body .= "────────────────────\n";
    $body .= "※このメールは自動送信です。\n";
    $body .= "※本メールに返信いただいても対応できません。\n";


    //デバック
    //echo "<pre>";
    //echo $body;
    //echo "</pre>";
    //exit;


    // 送信
    wp_mail($to, $subject, $body);
}



/**
 * ============================================
 * 講座お知らせメール送信
 * ============================================
 */

add_action(
    'wp_ajax_kiin_send_course_notice_mail',
    'kiin_send_course_notice_mail'
);

add_action(
    'wp_ajax_nopriv_kiin_send_course_notice_mail',
    'kiin_send_course_notice_mail'
);

function kiin_send_course_notice_mail()
{

    global $wpdb;

    // =========================
    // POST取得
    // =========================

    $course_code = sanitize_text_field(
        $_POST['course_code'] ?? ''
    );

    $fiscal_year = intval(
        $_POST['fiscal_year'] ?? 0
    );

    $course_title = sanitize_text_field(
        $_POST['course_title'] ?? ''
    );

    $course_date = sanitize_text_field(
        $_POST['course_date'] ?? ''
    );

    $lecture_time = sanitize_text_field(
        $_POST['lecture_time'] ?? ''
    );

    $zoom_url = esc_url_raw(
        $_POST['zoom_url'] ?? ''
    );

    // =========================
    // バリデーション
    // =========================

    if ($course_code === '') {

        wp_send_json_error([
            'message' => '講座コードが不正です。'
        ]);
    }

    if ($fiscal_year <= 0) {

        wp_send_json_error([
            'message' => '年度が不正です。'
        ]);
    }

    // =========================
    // 受講者取得
    // =========================

    $participants = $wpdb->get_results(
        $wpdb->prepare(
            "
        SELECT *
        FROM course_participation
        WHERE course_code = %s
        AND fiscal_year = %d
        AND (
            cancellation_date IS NULL
            OR cancellation_date = ''
        )
        ",
            $course_code,
            $fiscal_year
        ),
        ARRAY_A
    );



    if (empty($participants)) {

        wp_send_json_error([
            'message' => '受講者が存在しません。'
        ]);
    }

    // =========================
    // 件名
    // =========================

    $subject = '【開催案内】' . $course_title;

    $send_count = 0;

    // =========================
    // 受講者メール
    // =========================

    foreach ($participants as $participant) {

        $email = trim(
            $participant['email'] ?? ''
        );

        if ($email === '') {
            continue;
        }

        $name = trim(
            $participant['full_name'] ?? ''
        );

        $attendance_type = trim(
            $participant['attendance_type'] ?? ''
        );

        $message = '';

        $message .= $name . "様\n\n";

        $message .= "いつもお世話になっております。\n";
        $message .= "徽音塾事務局です。\n\n";

        $message .= "お申込みの講座『";
        $message .= $course_title;
        $message .= "』の開催日が近づきました。\n\n";

        $message .= $course_date;
        $message .= " ";
        $message .= $lecture_time;
        $message .= " から開催いたします。\n\n";

        $message .= "スケジュールをご確認の上、";
        $message .= "ご参加くださいますよう";
        $message .= "お願い申し上げます。\n\n";

        // =========================
        // オンライン参加のみ
        // =========================

        if (
            $attendance_type === 'online'
            || $attendance_type === 'オンライン'
        ) {

            if ($zoom_url !== '') {

                $message .= "【Zoom参加URL】\n";
                $message .= $zoom_url . "\n\n";
            }
        }

        $message .= "どうぞよろしくお願いいたします。\n\n";



        $message .= "※このメールは自動送信です\n";

        $message .= "----------------------------------------------------------\n";
        $message .= "お茶大女性リーダー育成塾：徽音塾 事務局\n";
        $message .= "〒112-8610　東京都文京区大塚 2-1-1\n";
        $message .= "E-MAIL：kiin-le@cc.ocha.ac.jp\n";
        $message .= "URL: " . home_url('/kiin-mypage') . "\n";
        $message .= "----------------------------------------------------------\n";








        // =========================
        // 本番送信
        // =========================



        if ($_SESSION['DEBUG_MODE'] === true) {
            $to = DEBUG_MAIL;
        } else {
            $to = $email;
        }





        wp_mail(
            $to,
            $subject,
            $message
        );

        $send_count++;
    } // foreach終了

    // =========================
    // 事務局通知
    // =========================

    $admin_subject = '【送信完了】講座お知らせメール';

    $admin_message = '';

    $admin_message .= "講座お知らせメールを送信しました。\n\n";

    $admin_message .= "講座コード：";
    $admin_message .= $course_code . "\n";

    $admin_message .= "年度：";
    $admin_message .= $fiscal_year . "\n";

    $admin_message .= "講座名：";
    $admin_message .= $course_title . "\n";

    $admin_message .= "送信人数：";
    $admin_message .= $send_count . "名\n";

    // =========================
    // 事務局送信
    // =========================



    if ($_SESSION['DEBUG_MODE'] === true) {
        $to = DEBUG_MAIL;
    } else {
        $to = get_option('admin_email');
    }




    wp_mail(
        $to,
        $admin_subject,
        $admin_message
    );

    // =========================
    // Ajax返却
    // =========================

    wp_send_json_success([
        'message' => 'メール送信が完了しました。',
        'send_count' => $send_count
    ]);
}

// function終了





















// ==========================================
// 修了証発行JS 読み込み
// ==========================================
add_action('wp_enqueue_scripts', 'kiin_enqueue_certificate_issue_js');

function kiin_enqueue_certificate_issue_js()
{

    error_log('kiin_enqueue_certificate_issue_js START');
    error_log($_SERVER['REQUEST_URI']);

    // 一時確認：修了証JSを強制読み込み
    // if (strpos($_SERVER['REQUEST_URI'], 'admin-course-learner-list') === false) {
    //     return;
    // }

    wp_enqueue_script(
        'kiin-certificate-issue-js',
        get_template_directory_uri() . '/assets/js/kiin-certificate-issue.js',
        [],
        time(),
        true
    );

    wp_localize_script(
        'kiin-certificate-issue-js',
        'kiinCertificateIssue',
        [
            'ajaxurl' => admin_url('admin-ajax.php')
        ]
    );
}




// ==========================================
// 修了証発行 Ajax
// ==========================================
add_action('wp_ajax_kiin_issue_certificate', 'kiin_issue_certificate');
add_action('wp_ajax_nopriv_kiin_issue_certificate', 'kiin_issue_certificate');





function kiin_issue_certificate()
{

    global $wpdb;

    $participant_id = intval($_POST['participant_id'] ?? 0);

    if (!$participant_id) {

        wp_send_json_error([
            'message' => 'participant_id missing'
        ]);
    }

    $updated = $wpdb->update(
        'course_participation',
        [
            'certificate_sent_date' => current_time('mysql')
        ],
        [
            'id' => $participant_id
        ]
    );

    if ($updated === false) {

        wp_send_json_error([
            'message' => 'db update failed'
        ]);
    }



    // =========================
    // 受講者情報取得
    // =========================

    $participant = $wpdb->get_row(
        $wpdb->prepare(
            "
            SELECT
                full_name,
                email,
                course_title
            FROM course_participation
            WHERE id = %d
            ",
            $participant_id
        ),
        ARRAY_A
    );

    if ($participant) {



        if ($_SESSION['DEBUG_MODE'] === true) {
            $email = DEBUG_MAIL;
        } else {
            $email = trim($participant['email'] ?? '');
        }


        $name = trim($participant['full_name'] ?? '');

        $course_title = trim($participant['course_title'] ?? '');

        if ($email !== '') {

            $subject = '【徽音塾】科目修了判定結果のお知らせ';

            $message = '';

            $message .= $name . "様\n\n";

            $message .= "いつもお世話になっております。\n";
            $message .= "徽音塾事務局です。\n\n";

            $message .= "講座『";
            $message .= $course_title;
            $message .= "』の科目修了判定結果が発行されました。\n\n";

            $message .= "マイページよりご確認ください。\n\n";

            $message .= home_url('/kiin-mypage') . "\n\n";

            $message .= "どうぞよろしくお願いいたします。\n\n";

            $message .= "※このメールは自動送信です\n";

            $message .= "----------------------------------------------------------\n";
            $message .= "お茶大女性リーダー育成塾：徽音塾 事務局\n";
            $message .= "E-MAIL：kiin-le@cc.ocha.ac.jp\n";
            $message .= "URL: " . home_url('/kiin-mypage') . "\n";
            $message .= "----------------------------------------------------------\n";



            wp_mail(
                $email,
                $subject,
                $message
            );
        }
    }



    wp_send_json_success([
        'message' => 'certificate issued'
    ]);
}



/************************************************
 * 領収書・請求書 削除Ajax
 ************************************************/

add_action('wp_ajax_kiin_delete_corporate_doc', 'kiin_delete_corporate_doc');
add_action('wp_ajax_nopriv_kiin_delete_corporate_doc', 'kiin_delete_corporate_doc');

function kiin_delete_corporate_doc()
{
    global $wpdb;

    $corp_code = sanitize_text_field($_POST['corp_code'] ?? '');
    $type      = sanitize_text_field($_POST['type'] ?? '');
    $slot      = intval($_POST['slot'] ?? 0);

    if (empty($corp_code) || empty($type) || empty($slot)) {
        wp_send_json_error('パラメータ不足');
    }

    if ($type === 'invoice') {

        if ($slot === 1) {

            $update_data = [
                'invoice_request'   => '',
                'invoice_link'      => '',
                'invoice_sent_date' => '',
            ];
        } else {

            $update_data = [
                'invoice_request2'   => '',
                'invoice_link2'      => '',
                'invoice_sent_date2' => '',
            ];
        }
    } else {

        if ($slot === 1) {

            $update_data = [
                'receipt_request'   => '',
                'receipt_link'      => '',
                'receipt_sent_date' => '',
            ];
        } else {

            $update_data = [
                'receipt_request2'   => '',
                'receipt_link2'      => '',
                'receipt_sent_date2' => '',
            ];
        }
    }

    $wpdb->update(
        'corporate_list',
        $update_data,
        ['corporate_code' => $corp_code]
    );

    wp_send_json_success();
}










add_action(
'wp_ajax_kiin_send_course_notice_ajax',
'kiin_send_course_notice_ajax'
);

add_action(
'wp_ajax_nopriv_kiin_send_course_notice_ajax',
'kiin_send_course_notice_ajax'
);




function kiin_send_course_notice_ajax()
{

          


global $wpdb;



if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$course_code = sanitize_text_field(
    $_POST['course_code'] ?? ''
);

$notice_type = sanitize_text_field(
    $_POST['notice_type'] ?? ''
);

$edit_year = (int)($_SESSION['edit_year'] ?? 0);

if (
    empty($course_code) ||
    empty($notice_type) ||
    empty($edit_year)
) {
    wp_send_json_error('パラメータ不足');
}

$course = $wpdb->get_row(
    $wpdb->prepare(
        "
        SELECT
            title
        FROM
            courses
        WHERE
            code = %s
        AND
            year = %d
        ",
        $course_code,
        $edit_year
    ),
    ARRAY_A
);

if (!$course) {
    wp_send_json_error('講座情報が見つかりません');
}

$course_title = $course['title'];

if ($notice_type === 'handout') {

    $subject =
        '【徽音塾】お申込み講座の資料アップロードのお知らせ';



            $message = "いつもお世話になっております。\n";
            $message .= "徽音塾事務局です。\n\n";
            $message .= "講座『";
            $message .= $course_title;
            $message .= "』の資料が提示されました。\n\n";

            $message .= "マイページよりご確認ください。\n\n";

            $message .= home_url('/kiin-mypage') . "\n\n";

            $message .= "どうぞよろしくお願いいたします。\n\n";

            $message .= "※このメールは自動送信です\n";

            $message .= "----------------------------------------------------------\n";
            $message .= "お茶大女性リーダー育成塾：徽音塾 事務局\n";
            $message .= "E-MAIL：kiin-le@cc.ocha.ac.jp\n";
            $message .= "URL: " . home_url('/kiin-mypage') . "\n";
            $message .= "----------------------------------------------------------\n";




} elseif ($notice_type === 'assignment') {

            $subject ='【徽音塾】お申込み講座の課題提示のお知らせ';

            $message = "いつもお世話になっております。\n";
            $message .= "徽音塾事務局です。\n\n";
            $message .= "講座『";
            $message .= $course_title;
            $message .= "』の課題が提示されました。\n\n";

            $message .= "マイページよりご確認ください。\n\n";

            $message .= home_url('/kiin-mypage') . "\n\n";

            $message .= "どうぞよろしくお願いいたします。\n\n";

            $message .= "※このメールは自動送信です\n";

            $message .= "----------------------------------------------------------\n";
            $message .= "お茶大女性リーダー育成塾：徽音塾 事務局\n";
            $message .= "E-MAIL：kiin-le@cc.ocha.ac.jp\n";
            $message .= "URL: " . home_url('/kiin-mypage') . "\n";
            $message .= "----------------------------------------------------------\n";


} else {

    wp_send_json_error('通知種別不正');

}




$sql = "
    SELECT
        email,
        full_name
    FROM
        course_participation
    WHERE
        fiscal_year = %d
    AND
        course_code = %s
    AND
        (cancellation_date IS NULL OR cancellation_date = '')
";

$participants = $wpdb->get_results(
    $wpdb->prepare(
        $sql,
        $edit_year,
        $course_code
    ),
    ARRAY_A
);





foreach ($participants as $participant) {

    if ($_SESSION['DEBUG_MODE'] === true) {

        $send_to = DEBUG_MAIL;

    } else {

        $send_to = $participant['email'];

    }


  
    wp_mail(
        $send_to,
        $subject,
        $message
    );
}




if ($_SESSION['DEBUG_MODE'] === true) {

    $admin_email = DEBUG_MAIL;

} else {

    $admin_email = get_option('admin_email');

}
    


wp_mail(
    $admin_email,
    $subject,
    $message
);

wp_send_json_success();


}
