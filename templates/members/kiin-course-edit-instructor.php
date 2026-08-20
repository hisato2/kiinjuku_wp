<?php
/*
Template Name: Course-Edit-Instructor
*/






session_start(); // ← 重要

global $wpdb;

require_once ABSPATH . 'wp-admin/includes/file.php';

// ===== ヘルパ =====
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

if (!function_exists('kiin_course_basename')) {
    function kiin_course_basename($course_code, $suffix, $ext)
    {
        $course_code = strtoupper(preg_replace('/[^A-Z0-9_-]/', '', (string)$course_code));
        $suffix = preg_replace('/[^A-Za-z0-9_-]/', '', (string)$suffix);
        $ext = strtolower(preg_replace('/[^A-Za-z0-9]/', '', (string)$ext));
        return "{$course_code}-{$suffix}.{$ext}";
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
        if (file_exists($dest_path)) @unlink($dest_path);
        if (!@move_uploaded_file($tmp, $dest_path)) return null;
        @chmod($dest_path, 0644);
        return content_url("kiin-uploads/" . basename($dest_dir) . "/" . $basename);
    }
}

// セッションから user_id を取得
$user_id = $_SESSION['user_id'] ?? '';
if (!$user_id || strlen($user_id) < 5) {
    echo '<p>ログイン情報が不正です。</p>';
    get_footer();
    exit;
}

$year = substr($user_id, 0, 4);
$code = substr($user_id, 4);

$first = strtoupper(substr($code, 0, 1));

$course = $wpdb->get_row(
    $wpdb->prepare("SELECT * FROM courses WHERE code = %s AND year = %s", $code, $year),
    ARRAY_A
);


if (!$course) {
    echo "<p>講座情報が見つかりません。</p>";
    echo "<pre>デバッグ：code=$code / year=$year</pre>";
    get_footer();
    exit;
}


$id = $course['id'];



// ======================================
// 資料アップロード処理
// ======================================
if (isset($_POST['save_handouts'])) {

    list($dest_dir, $dest_url) = kiin_uploads_dir_url($year);

    for ($i = 1; $i <= 5; $i++) {

        $title = sanitize_text_field($_POST["handout{$i}_title"] ?? '');
        $file_key = "handout_{$i}";
        $suffix = sprintf('handout%02d', $i);

        if (!empty($_POST["delete_handout_{$i}"])) {

            $wpdb->update(
                'courses',
                [
                    "handout{$i}_file"  => '',
                    "handout{$i}_title" => ''
                ],
                ['id' => $id]
            );

            continue;
        }

        if (!empty($_FILES[$file_key]['name'])) {

            $ext = pathinfo(
                $_FILES[$file_key]['name'],
                PATHINFO_EXTENSION
            );

            $basename = kiin_course_basename(
                $code,
                $suffix,
                $ext
            );

            if (
                $url = kiin_save_uploaded_file(
                    $_FILES[$file_key],
                    $dest_dir,
                    $dest_url,
                    $basename
                )
            ) {

                $wpdb->update(
                    'courses',
                    [
                        "handout{$i}_file" =>
                        str_replace(
                            home_url(),
                            '',
                            esc_url_raw($url)
                        ),
                        "handout{$i}_title" => $title
                    ],
                    ['id' => $id]
                );
            }
        } else {

            $wpdb->update(
                'courses',
                [
                    "handout{$i}_title" => $title
                ],
                ['id' => $id]
            );
        }
    }




    $course_notice_saved = 'handout';
    

   


    $course = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT * FROM courses WHERE id = %d",
            $id
        ),
        ARRAY_A
    );
}


// ======================================
// 課題保存処理
// ======================================
if (isset($_POST['save_assignment'])) {

    $assignment = sanitize_textarea_field(
        $_POST['assignment_text'] ?? ''
    );

    $wpdb->update(
        'courses',
        [
            'assignment_text' => $assignment
        ],
        [
            'id' => $id
        ]
    );

    $newinfo = date('Y年n月j日');

    $wpdb->update(
        'course_participation',
        [
            'newinfo' => $newinfo
        ],
        [
            'course_code' => $code,
            'fiscal_year' => $year
        ]
    );


 $course_notice_saved = 'assignment';


    $course = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT * FROM courses WHERE id = %d",
            $id
        ),
        ARRAY_A
    );
}

?>


<style>
    .docs-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 12px;
        margin-bottom: 16px;
    }

    .docs-row label {
        min-width: 60px;
    }

    .docs-row input[type="file"] {
        flex: 1 1 250px;
    }

    .docs-row .title-input {
        flex: 1 1 200px;
        min-width: 150px;
    }

    .docs-row .hint {
        flex-basis: 100%;
        font-size: 0.85em;
        color: #666;
        margin-left: 72px;
    }

    .title-input {
        width: 100%;
        margin-top: 0.5em;
    }

    textarea {
        width: 100%;
        min-height: 8em;
        padding: 8px;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
    }
</style>



<?php get_header(); ?>



<div class="site-wrapper">
    <div> <!--  class="kiin-container" -->
        <main class="page-aboutus">
            <?php include get_template_directory() . '/templates/parts/mypage-nav.php'; ?>


            <h2>講義資料アップロード・課題登録</h2>

            <!-- 講座概要 -->





            <?php
            function fix_handout_url($url)
            {
                // 相対パスをルートURLと結合し、セキュアに整形
                return esc_url(home_url('/') . ltrim($url, '/'));
            }
            ?>



            <!-- 資料アップロードフォーム -->
            <form
                id="kiinHandoutUploadForm"
                method="post"
                enctype="multipart/form-data">

                <fieldset class="docs-box">
                    <legend style="font-weight:600;">講義資料（最大5件）</legend>

                    <?php for ($i = 1; $i <= 5; $i++):
                        $file_field  = "handout{$i}_file";
                        $title_field = "handout{$i}_title";
                    ?>

                        <div class="docs-row">

                            <div>資料<?= $i ?></div>

                            <?php if (!empty($course[$file_field])): ?>

                                <?php $current_file_name = basename($course[$file_field]); ?>

                                <a
                                    href="<?= esc_url(fix_handout_url($course[$file_field])) ?>"
                                    target="_blank"
                                    rel="noopener">
                                    <?= esc_html($current_file_name) ?>
                                </a>

                                <label>
                                    <input
                                        type="checkbox"
                                        name="delete_handout_<?= $i ?>"
                                        value="1">
                                    削除
                                </label>

                                <br>

                            <?php endif; ?>

                            <input
                                id="handout_<?= $i ?>"
                                type="file"
                                name="handout_<?= $i ?>"
                                accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx"
                                style="display:none;">

                            <label
                                for="handout_<?= $i ?>"
                                class="kiin-btn kiin-btn--primary kiin-btn--sm">
                                ファイルを選択
                            </label>

                            <span
                                class="selected-file-name"
                                id="file-name-<?= $i ?>">
                                未選択
                            </span>

                            <br>

                            <input
                                type="text"
                                class="title-input"
                                name="handout<?= $i ?>_title"
                                placeholder="資料<?= $i ?>の名称"
                                value="<?= esc_attr($course[$title_field] ?? '') ?>">

                        </div>

                    <?php endfor; ?>

                    <div
                        class="field"
                        style="text-align:center;margin-top:20px;">
                        <button
                            type="submit"
                            name="save_handouts"
                            value="1"
                            class="kiin-btn kiin-btn--primary"
                            <?= !empty($_SESSION['impersonate_mode']) ? 'disabled' : ''; ?>>
                            資料をアップロードする
                        </button>
                    </div>

                </fieldset>

            </form>


            <form
                id="kiinAssignmentForm"
                method="post">

                <div class="field">
                    <span class="spacer-sm"></span>
                    <label>課題入力欄（受講者に表示されます）</label><br>
                    <textarea name="assignment_text" rows="20"><?= esc_textarea($course['assignment_text'] ?? '') ?></textarea>
                </div>

                <div class="field" style="text-align:center;">
                    <button
                        type="submit"
                        name="save_assignment"
                        value="1"
                        class="kiin-btn kiin-btn--primary"
                        <?= !empty($_SESSION['impersonate_mode']) ? 'disabled' : ''; ?>>
                        課題を登録する
                    </button>
                </div>


            </form>


            <span class="spacer-sm"></span>


        </main>
    </div>
</div>



<?php if (!empty($course_notice_saved)) : ?>

<script>

window.addEventListener(
    'load',
    function () {

<?php if ($course_notice_saved === 'handout') : ?>

        alert('資料をアップロードしました');

        if (
            confirm(
                '受講生および事務局へ資料アップロード通知メールを送信しますか？'
            )
        ) {

            kiinSendCourseNotice(
                '<?php echo esc_js($code); ?>',
                'handout'
            );

        }

<?php elseif ($course_notice_saved === 'assignment') : ?>

        alert('課題を提示しました');

        if (
            confirm(
                '受講生および事務局へ課題通知メールを送信しますか？'
            )
        ) {

            kiinSendCourseNotice(
                '<?php echo esc_js($code); ?>',
                'assignment'
            );

        }

<?php endif; ?>

    }
);

</script>

<?php endif; ?>


<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.docs-row input[type="file"]').forEach(function(input) {
            input.addEventListener('change', function() {
                const row = this.closest('.docs-row');
                const fileNameArea = row.querySelector('.selected-file-name');

                if (this.files && this.files.length > 0) {
                    fileNameArea.textContent = this.files[0].name;
                } else {
                    fileNameArea.textContent = '未選択';
                }
            });
        });
    });
</script>

<?php get_footer(); ?>