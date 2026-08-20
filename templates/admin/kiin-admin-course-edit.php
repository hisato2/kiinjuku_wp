<?php
/*
Template Name: Course-Edit
*/

get_header();



global $wpdb;
$table_name = 'courses';

// ID 取得
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$course = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $id));
if (!$course) {
  echo "<p>講座が見つかりません。(ID=" . esc_html($id) . ")</p>";
  get_footer();
  exit;
}

// アップロード基点（存在しない場合でも使える簡易ヘルパ）
if (!function_exists('kiin_uploads_dir_url')) {
  function kiin_uploads_dir_url($year) {
    $year = preg_replace('/\D/', '', (string)$year);
    if ($year === '') { $year = date('Y'); }
    $dir = WP_CONTENT_DIR . "/kiin-uploads/{$year}";
    $url = content_url("kiin-uploads/{$year}");
    if (!is_dir($dir)) { wp_mkdir_p($dir); }
    return [$dir, $url];
  }
}

// 表示用（保存名の例に使う）
$year = $course->year ?? '';
$code = strtoupper(preg_replace('/[^A-Za-z0-9_-]/','', (string)($course->code ?? '')));






?>
<style>
.textarea-lg {
    min-height: 16em;
    width: 100%;
}

.course-edit .field {
    margin: 10px 0 14px;
}

.course-edit label {
    display: inline-block;
    font-weight: 600;
    color: #334155;
    margin-bottom: 4px;
}

.course-edit input[type="text"] {
    max-width: 100%;
    padding: 8px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
}

.course-edit input[type="file"] {
    display: inline-block;
}

.course-edit .pic-preview {
    max-width: 180px;
    border-radius: 6px;
    margin: 8px 0;
    display: block;
}

.course-edit .docs-box {
    padding: 12px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    background: #fff;
}

.course-edit .docs-row {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 10px;
    flex-wrap: wrap;
}

.course-edit .docs-row label {
    min-width: 72px;
    margin: 0;
}

.course-edit .docs-row .title-input {
    width: 360px;
    max-width: 100%;
}

.course-edit .hint {
    color: #64748b;
    font-size: 12px;
}



.course-edit .btn.primary {
    background: #2563eb;
    color: #fff;
    border-color: #2563eb;
}

.lec_divider {
    border: 0;
    border-top: 1px solid #e2e8f0;
    margin: 18px 0;
}
</style>

<div class="site-wrapper">
    <div class="kiin-container">

        <?php
$nav = get_template_directory() . '/templates/parts/mypage-nav.php';
if (file_exists($nav)) { include $nav; }
?>



        <main class="course-edit">
            <h2>講座編集</h2>


            <form method="post" action="<?php echo esc_url( home_url('/course-update') ); ?>"
                enctype="multipart/form-data">
                
                
                
                
                <input type="hidden" name="id" value="<?php echo esc_attr($course->id); ?>">

                <div class="field">
                    <label>年度</label><br>
                    <input type="text" name="course_year" value="<?php echo esc_attr($course->year); ?>">
                    <div class="hint">※ アップロード先は <code>wp-content/kiin-uploads/{年度}</code> です</div>
                </div>


                <div class="field">
                    <label>カテゴリー（講座種別）</label><br>
                    <select name="category">
                        <option value="エンパワーメント" <?php selected($course->category, 'エンパワーメント'); ?>>E：エンパワーメント</option>
                        <option value="プロフェッショナルレクチャー" <?php selected($course->category, 'プロフェッショナルレクチャー'); ?>>
                            P：プロフェッショナルレクチャー</option>
                        <option value="ビジネス講座" <?php selected($course->category, 'ビジネス講座'); ?>>B：ビジネス講座</option>
                    </select>
                    <div class="hint">※ カテゴリー選択によってコース種別（E/P/B）が変わりますが、コードは手入力です</div>
                </div>


                <div class="field">
                    <label>コード</label><br>
                    <input type="text" name="code" value="<?php echo esc_attr($course->code); ?>">
                    <div class="hint">※ 資料は
                        <code><?php echo esc_html($code ?: 'E01'); ?>-handout0N.*</code>、写真は任意（更新処理側で命名）
                    </div>
                </div>

                <div class="field">
                    <label>日付</label><br>
                    <input type="text" name="date" value="<?php echo esc_attr($course->date); ?>">
                </div>



                <div class="field">
                    <label>タイトル</label><br>
                    <input type="text" name="title" value="<?php echo esc_attr($course->title); ?>">
                </div>



                <div class="field">
                    <label>募集の有無</label><br>



                        <select name="status">
                            <option value="open" <?php selected($course->status, 'open'); ?>>募集中</option>
                            <option value="on hold" <?php selected($course->status, 'on hold'); ?>>一時停止</option>
                            <option value="closed" <?php selected($course->status, 'closed'); ?>>終了</option>
                        </select>


                </div>


                <!-- ② 時間帯 -->
                <div class="field">
                    <label>時間帯（例：10:00〜12:00）</label><br>
                    <input type="text" name="time_slot" value="<?php echo esc_attr($course->time_slot); ?>">
                </div>

                <!-- ③ 講座時間 -->
                <div class="field">
                    <label>講座時間（例：180分）</label><br>
                    <input type="text" name="lecture_time" value="<?php echo esc_attr($course->lecture_time); ?>">
                </div>

                <!-- ④ 講座形式 -->
                <div class="field">
                    <label>講座形式</label><br>
                    <select name="course_format">
                        <option value="対面" <?php selected($course->course_format, '対面'); ?>>対面</option>
                        <option value="オンライン" <?php selected($course->course_format, 'オンライン'); ?>>オンライン</option>
                        <option value="対面・オンライン" <?php selected($course->course_format, '対面・オンライン'); ?>>対面・オンライン
                        </option>
                    </select>
                </div>

                <!-- ⑤ 受講料 -->
                <div class="field">
                    <label>受講料（円）</label><br>
                    <input type="text" name="course_fee" value="<?php echo esc_attr($course->course_fee); ?>">
                </div>



                <div class="field">
                    <label>講師</label><br>
                    <input type="text" name="speaker" value="<?php echo esc_attr($course->speaker); ?>">
                </div>

                <div class="field">
                    <label>肩書（役職）</label><br>
                    <input type="text" name="position" value="<?php echo esc_attr($course->position); ?>">
                </div>

                <div class="field">
                    <label>プロフィール</label><br>
                    <textarea name="profile"
                        class="textarea-lg"><?php echo esc_textarea($course->profile); ?></textarea>
                </div>

                <div class="field">
                    <label>講座内容</label><br>
                    <textarea name="description"
                        class="textarea-lg"><?php echo esc_textarea($course->description); ?></textarea>
                </div>

                <div class="field">
                    <label>キーワード</label><br>
                    <input type="text" name="keywords" value="<?php echo esc_attr($course->keywords); ?>">
                </div>


                <span class="spacer-ss"></span>

                <!-- 講師1 写真 -->
                <div class="field">
                    <label>講師1写真</label><br>
                    <?php if (!empty($course->speaker1_image)) : ?>
                    <img class="pic-preview" src="<?php echo esc_url(home_url($course->speaker1_image)); ?>"
                        alt="講師1写真">
                    <label><input type="checkbox" name="delete_speaker1" value="1"> この写真を削除する</label><br>
                    <?php endif; ?>
                    <input type="file" name="speaker1_image" accept="image/*">
                    <div class="hint">※ 新規アップで差し替え／削除にチェックで削除</div>
                </div>

                <!-- 講師2 写真 -->
                <div class="field">
                    <label>講師2写真</label><br>
                    <?php if (!empty($course->speaker2_image)) : ?>
                    <img class="pic-preview" src="<?php echo esc_url(home_url($course->speaker2_image)); ?>"
                        alt="講師2写真">
                    <label><input type="checkbox" name="delete_speaker2" value="1"> この写真を削除する</label><br>
                    <?php endif; ?>
                    <input type="file" name="speaker2_image" accept="image/*">
                    <div class="hint">※ 新規アップで差し替え／削除にチェックで削除</div>
                </div>




                <p style="text-align:center; margin-top:18px;">
                    <button class="kiin-btn kiin-btn--primary" type="submit" name="course_edit_submit" value="1">
                        講座登録
                    </button>
                </p>

<!--##############################################################################################################-->
<!--##############################################################################################################-->
<!--##############################################################################################################-->
<!--##############################################################################################################-->


                <hr class="lec_divider">
                <h2>資料アップロード</h2>
                <!-- 資料（5スロット：ファイル＋タイトル） -->
                <fieldset class="docs-box">
                    <legend style="font-weight:600;">講義資料（最大5件／アップで置換）</legend>

                    <!-- 資料1 -->
                    <div class="docs-row">
                        <label for="handout_1">資料1</label>
                        <?php if (!empty($course->handout1_file)): ?>
                        <a href="<?php echo esc_url(home_url($course->handout1_file)); ?>" target="_blank"
                            rel="noopener">現在のファイル</a>
                        <label><input type="checkbox" name="delete_handout_1" value="1"> 削除</label>
                        <?php endif; ?>
                        <input id="handout_1" type="file" name="handout_1"
                            accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx">
                        <input type="text" class="title-input" name="handout1_title" placeholder="資料1の名称"
                            value="<?php echo esc_attr($course->handout1_title ?? ''); ?>">
                        <span class="hint">保存名例: <?php echo esc_html($code ?: 'E01'); ?>-handout01.pdf</span>
                    </div>

                    <!-- 資料2 -->
                    <div class="docs-row">
                        <label for="handout_2">資料2</label>
                        <?php if (!empty($course->handout2_file)): ?>
                        <a href="<?php echo esc_url(home_url($course->handout2_file)); ?>" target="_blank"
                            rel="noopener">現在のファイル</a>
                        <label><input type="checkbox" name="delete_handout_2" value="1"> 削除</label>
                        <?php endif; ?>
                        <input id="handout_2" type="file" name="handout_2"
                            accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx">
                        <input type="text" class="title-input" name="handout2_title" placeholder="資料2の名称"
                            value="<?php echo esc_attr($course->handout2_title ?? ''); ?>">
                        <span class="hint">保存名例: <?php echo esc_html($code ?: 'E01'); ?>-handout02.pdf</span>
                    </div>

                    <!-- 資料3 -->
                    <div class="docs-row">
                        <label for="handout_3">資料3</label>
                        <?php if (!empty($course->handout3_file)): ?>
                        <a href="<?php echo esc_url(home_url($course->handout3_file)); ?>" target="_blank"
                            rel="noopener">現在のファイル</a>
                        <label><input type="checkbox" name="delete_handout_3" value="1"> 削除</label>
                        <?php endif; ?>
                        <input id="handout_3" type="file" name="handout_3"
                            accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx">
                        <input type="text" class="title-input" name="handout3_title" placeholder="資料3の名称"
                            value="<?php echo esc_attr($course->handout3_title ?? ''); ?>">
                        <span class="hint">保存名例: <?php echo esc_html($code ?: 'E01'); ?>-handout03.pdf</span>
                    </div>

                    <!-- 資料4 -->
                    <div class="docs-row">
                        <label for="handout_4">資料4</label>
                        <?php if (!empty($course->handout4_file)): ?>
                        <a href="<?php echo esc_url(home_url($course->handout4_file)); ?>" target="_blank"
                            rel="noopener">現在のファイル</a>
                        <label><input type="checkbox" name="delete_handout_4" value="1"> 削除</label>
                        <?php endif; ?>
                        <input id="handout_4" type="file" name="handout_4"
                            accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx">
                        <input type="text" class="title-input" name="handout4_title" placeholder="資料4の名称"
                            value="<?php echo esc_attr($course->handout4_title ?? ''); ?>">
                        <span class="hint">保存名例: <?php echo esc_html($code ?: 'E01'); ?>-handout04.pdf</span>
                    </div>

                    <!-- 資料5 -->
                    <div class="docs-row">
                        <label for="handout_5">資料5</label>
                        <?php if (!empty($course->handout5_file)): ?>
                        <a href="<?php echo esc_url(home_url($course->handout5_file)); ?>" target="_blank"
                            rel="noopener">現在のファイル</a>
                        <label><input type="checkbox" name="delete_handout_5" value="1"> 削除</label>
                        <?php endif; ?>
                        <input id="handout_5" type="file" name="handout_5"
                            accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx">
                        <input type="text" class="title-input" name="handout5_title" placeholder="資料5の名称"
                            value="<?php echo esc_attr($course->handout5_title ?? ''); ?>">
                        <span class="hint">保存名例: <?php echo esc_html($code ?: 'E01'); ?>-handout05.pdf</span>
                    </div>
                </fieldset>

    
                <p style="text-align:center; margin-top:18px;">

                    <button class="kiin-btn kiin-btn--primary" type="submit" name="handout_upload_submit" value="1">
                        資料アップロード
                    </button>
                </p>



<!--##############################################################################################################-->
<!--##############################################################################################################-->
<!--##############################################################################################################-->
<!--##############################################################################################################-->


                <h2>課題掲載</h2>


              <textarea name="assignment_text" rows="10"><?php
echo esc_textarea($course->assignment_text ?? '');
?></textarea>

                <p style="text-align:center; margin-top:18px;">
                    <button class="kiin-btn kiin-btn--primary" type="submit" name="assignment_submit" value="1">
                        課題提示
                    </button>
                </p>

                


                
<!--##############################################################################################################-->
<!--##############################################################################################################-->
<!--##############################################################################################################-->
<!--##############################################################################################################-->




                <span class="spacer-sm"></span>


                <h2>講座削除</h2>


                <p style="text-align:center;">
                    <button class="kiin-btn kiin-btn--danger2" type="submit" name="delete_course" value="1"
                        onclick="return confirm('この講座を本当に削除しますか？')">この講座を削除する</button>
                </p>


             </form>





             
                <span class="spacer-ss"></span>

                <p style="text-align:center;">
                    <a class="kiin-btn kiin-btn--secondary" href="<?php echo esc_url( home_url('/course-list') ); ?>">講座一覧に戻る</a>
               </p>


        </main>
    </div>
</div>

<?php get_footer(); ?>


