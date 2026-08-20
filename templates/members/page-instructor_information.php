<?php
/**
 * Template Name: 講師プロフィール編集
 */

session_start();
$user_id = $_SESSION['user_id'] ?? '';

if (!$user_id) {
  wp_redirect(home_url('/kiin-login-member'));
  exit;
}

$academic_year = substr($user_id, 0, 4);
$course_code = substr($user_id, 4);

global $wpdb;
$table = 'instructor_list';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $input = [
    'last_name'        => $_POST['last_name'] ?? '',
    'first_name'       => $_POST['first_name'] ?? '',
    'last_name_kana'   => $_POST['last_name_kana'] ?? '',
    'first_name_kana'  => $_POST['first_name_kana'] ?? '',
    'department'       => $_POST['department'] ?? '',
    'phone'            => $_POST['phone'] ?? '',
    'email'            => $_POST['email'] ?? '',
  ];

  $password_plain = trim($_POST['password'] ?? '');
  $confirm_password = trim($_POST['confirm_password'] ?? '');

  if (!empty($password_plain)) {
    if ($password_plain !== $confirm_password) {
      echo '<div class="error-message">パスワードが一致しません。</div>';
    } else {
      $input['password'] = password_hash($password_plain, PASSWORD_DEFAULT);
      $wpdb->update($table, $input, ['academic_year' => $academic_year, 'course_code' => $course_code]);
      wp_redirect(home_url('/kiin-mypage'));
      exit;
    }
  } else {
    $wpdb->update($table, $input, ['academic_year' => $academic_year, 'course_code' => $course_code]);
    wp_redirect(home_url('/kiin-mypage'));
    exit;
  }
}

require_once __DIR__ . '/initialize.php';


kiin_enqueue_password_toggle();


$instructor = $wpdb->get_row(
  $wpdb->prepare("SELECT * FROM $table WHERE academic_year = %s AND course_code = %s", $academic_year, $course_code)
);

if (!$instructor) {
  echo '<div class="error-message">講師情報が見つかりません。</div>';
  get_footer();
  exit;
}

$input = (array) $instructor;


get_header();
?>

<div class="site-wrapper">
    <div>
        <!--  class="kiin-container" -->
        <main class="abut-us">
            <?php include get_template_directory() . '/templates/parts/mypage-nav.php'; ?>



                  <h2>講師プロフィール</h2>

                  <form method="post">
                    <div class="form-group">
                      <strong>開講年度: <?= esc_html($input['academic_year']) ?> / 講座コード: <?= esc_html($input['course_code']) ?></strong>
                    </div>

                    <div class="form-group">
                      <label class="form-label">姓</label>
                      <input type="text" name="last_name" class="form-control" value="<?= esc_attr($input['last_name']) ?>" required>
                    </div>

                    <div class="form-group">
                      <label class="form-label">名</label>
                      <input type="text" name="first_name" class="form-control" value="<?= esc_attr($input['first_name']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">姓（カナ）</label>
                        <input type="text" name="last_name_kana" class="form-control" id="last_name_kana" value="<?= htmlspecialchars($input['last_name_kana']) ?>" required>
                        <div class="kiin-error-message" id="kiin-error-last_name_kana"></div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">名（カナ）</label>
                        <input type="text" name="first_name_kana" class="form-control" id="first_name_kana" value="<?= htmlspecialchars($input['first_name_kana']) ?>" required>
                        <div class="kiin-error-message" id="kiin-error-first_name_kana"></div>
                    </div>




                    <div class="form-group">
                      <label class="form-label">所属</label>
                      <input type="text" name="department" class="form-control" value="<?= esc_attr($input['department']) ?>">
                    </div>

                    <div class="form-group">
                      <label class="form-label">電話番号</label>
                      <input type="text" name="phone" class="form-control" value="<?= esc_attr($input['phone']) ?>">
                    </div>

                    <div class="form-group">
                      <label class="form-label">メールアドレス</label>
                      <input type="email" name="email" class="form-control" value="<?= esc_attr($input['email']) ?>" required>
                    </div>


                    <div class="form-group">
                      <label class="form-label">パスワード(英数文字6文字以上)<br><small>※変更したい場合のみ入力してください</small></label>

                      <div class="kiin-password-wrapper">
                        <input type="password"
                              name="password"
                              class="form-control kiin-password-input"
                              autocomplete="new-password">
                        <button type="button" class="kiin-password-toggle">👁</button>
                      </div>

                      
                    </div>

                    <div class="form-group">
                      <label class="form-label">パスワード（確認）</label>

                      <div class="kiin-password-wrapper">
                        <input type="password"
                              name="confirm_password"
                              class="form-control kiin-password-input"
                              autocomplete="new-password">
                        <button type="button" class="kiin-password-toggle">👁</button>
                      </div>

                    </div>





                    <div class="form-group text-center">
                      <button type="submit" class="kiin-btn kiin-btn--primary" <?= !empty($_SESSION['impersonate_mode']) ? 'disabled' : ''; ?>>更新する</button>
                    </div>
                  </form>
          </main>
      </div>
</div>
<span class="spacer-md"></span>
<script>

  document.addEventListener('DOMContentLoaded', function () {



// パスワードチェック
const form = document.querySelector('form');
const password = form.querySelector('input[name="password"]');
const confirmPassword = form.querySelector('input[name="confirm_password"]');




form.addEventListener('submit', function (e) {
    const value = password.value;
    const confirmValue = confirmPassword.value;

    // ① 両方の入力欄が完全に空なら、何もせず送信（更新なし）
    if (value.length === 0 && confirmValue.length === 0) {
        return; 
    }

    // --- ここから下は「どちらかに入力がある」場合のバリデーション ---

    // ② 6文字以上チェック（片方が空の場合もここで弾かれます）
    if (value.length < 6) {
        e.preventDefault();
        alert('パスワードは6文字以上で入力してください。');
        password.focus();
        return;
    }

    // ③ 英字＋数字の混合チェック
    const regex = /^(?=.*[A-Za-z])(?=.*\d).+$/;
    if (!regex.test(value)) {
        e.preventDefault();
        alert('パスワードは英字と数字を含めてください。');
        password.focus();
        return;
    }

    // ④ パスワード一致チェック
    // 片方だけ入力されている場合も、ここで「一致しません」として弾かれます
    if (value !== confirmValue) {
        e.preventDefault();
        alert('パスワードが一致しません。もう一度ご確認ください。');
        confirmPassword.focus();
        return;
    }
});



  
  
  
  
  
  });
</script>

<?php get_footer(); ?>