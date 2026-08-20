<?php
session_start(); // ★最初にセッション開始

require_once __DIR__ . '/initialize.php';

if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
  wp_redirect(home_url('/kiin-login-member'));
  exit;
}

$current_corporate_code = $_SESSION['user_id'];

global $wpdb;
$table = 'corporate_list';

// -----------------------------
// 出力用変数
// -----------------------------
$updated_flag = false;
$error_message = '';

// -----------------------------
// POST 処理
// -----------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $input = [
    'corporate_name'    => trim($_POST['corporate_name'] ?? ''),
    'corporate_address' => trim($_POST['corporate_address'] ?? ''),
    'postal_code'       => trim($_POST['postal_code'] ?? ''),
    'last_name'         => trim($_POST['last_name'] ?? ''),
    'first_name'        => trim($_POST['first_name'] ?? ''),
    'last_name_kana'    => trim($_POST['last_name_kana'] ?? ''),
    'first_name_kana'   => trim($_POST['first_name_kana'] ?? ''),
    'department'        => trim($_POST['department'] ?? ''),
    'position'          => trim($_POST['position'] ?? ''),
    'phone_number'      => trim($_POST['phone_number'] ?? ''),
    'email'             => trim($_POST['email'] ?? ''),
  ];

  // ★チェックボックスを「必要」「不要」に変換
//  $input['is_invoice_required'] = isset($_POST['is_invoice_required']) ? '必要' : 'なし';
//  $input['is_receipt_required'] = isset($_POST['is_receipt_required']) ? '必要' : 'なし';

  $password = trim($_POST['password'] ?? '');
  $confirm_password = trim($_POST['confirm_password'] ?? '');

  if (!empty($password) || !empty($confirm_password)) {
    if ($password !== $confirm_password) {
      $error_message = 'パスワードが一致しません。';
    } elseif (strlen($password) < 6) {
      $error_message = 'パスワードは6文字以上で入力してください。';
    } elseif (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).+$/', $password)) {
      $error_message = 'パスワードは英字と数字を含めてください。';
    } else {
      $input['password'] = password_hash($password, PASSWORD_DEFAULT);
    }
  }

  if ($error_message === '') {
    $updated = $wpdb->update($table, $input, ['corporate_code' => $current_corporate_code]);

    if ($updated !== false) {
      $updated_flag = true;
    } else {
      $error_message = '法人情報の更新に失敗しました。';
    }
  }
}

// -----------------------------
// 出力処理
// -----------------------------
$corporate = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE corporate_code = %s", $current_corporate_code));

if (!$corporate) {
  get_header();
  echo '<div class="error-message">法人情報が見つかりません。</div>';
  get_footer();
  exit;
}

$input = (array) $corporate;

kiin_enqueue_password_toggle();

get_header();
?>

<div class="site-wrapper">
  <div> <!-- class="kiin-container" -->
    <?php include get_template_directory() . '/templates/parts/mypage-nav.php'; ?>

    <main>
      <h2>法人プロフィール</h2>

      <?php if ($updated_flag) { ?>

        <div class="notice-message">法人・団体情報を更新しました。</div>

        <div class="form-wrapper" autocomplete="off">
          <div class="form-group">
            <strong>受講コード: <?= esc_html($input['corporate_code']) ?></strong>
          </div>

          <table class="page-aboutus">
            <tbody>
              <tr>
                <th>法人・団体名</th>
                <td><?= esc_html($input['corporate_name']) ?></td>
              </tr>
              <tr>
                <th>郵便番号</th>
                <td><?= esc_html($input['postal_code']) ?></td>
              </tr>
              <tr>
                <th>法人住所</th>
                <td><?= esc_html($input['corporate_address']) ?></td>
              </tr>
              <tr>
                <th>担当者様 姓</th>
                <td><?= esc_html($input['last_name']) ?></td>
              </tr>
              <tr>
                <th>担当者様 名</th>
                <td><?= esc_html($input['first_name']) ?></td>
              </tr>
              <tr>
                <th>担当者様 姓（カナ）</th>
                <td><?= esc_html($input['last_name_kana']) ?></td>
              </tr>
              <tr>
                <th>担当者様 名（カナ）</th>
                <td><?= esc_html($input['first_name_kana']) ?></td>
              </tr>
              <tr>
                <th>所属</th>
                <td><?= esc_html($input['department']) ?></td>
              </tr>
              <tr>
                <th>役職</th>
                <td><?= esc_html($input['position']) ?></td>
              </tr>
              <tr>
                <th>連絡先電話番号</th>
                <td><?= esc_html($input['phone_number']) ?></td>
              </tr>
              <tr>
                <th>メールアドレス</th>
                <td><?= esc_html($input['email']) ?></td>
              </tr>
            </tbody>
          </table>

          <div class="form-group text-center">
            <a href="<?= esc_url(home_url('/kiin-mypage')) ?>" class="kiin-btn kiin-btn--primary">戻り</a>
          </div>
        </div>

      <?php } else { ?>

        <?php if ($error_message !== '') { ?>
          <div class="error-message"><?= esc_html($error_message) ?></div>
        <?php } ?>

        <form method="post" class="form-wrapper">
          <div class="form-group">
            <strong>法人・団体コード: <?= esc_html($input['corporate_code']) ?></strong>
          </div>

          <div class="form-group">
            <label class="form-label">法人・団体名</label>
            <input type="text" name="corporate_name" class="form-control" value="<?= esc_attr($input['corporate_name']) ?>" required>
          </div>

          <div class="form-group">
            <label class="form-label">郵便番号（ハイフンなし）</label>
            <input type="text" name="postal_code" id="postal_code" class="form-control" value="<?= esc_attr($input['postal_code']) ?>" maxlength="7" pattern="\d{7}">
          </div>

          <div class="form-group">
            <label class="form-label">法人住所</label>
            <input type="text" name="corporate_address" id="address_full" class="form-control" value="<?= esc_attr($input['corporate_address']) ?>">
          </div>

          <div class="form-group">
            <label class="form-label">担当者様 姓</label>
            <input type="text" name="last_name" class="form-control" value="<?= esc_attr($input['last_name']) ?>" required>
          </div>

          <div class="form-group">
            <label class="form-label">担当者様 名</label>
            <input type="text" name="first_name" class="form-control" value="<?= esc_attr($input['first_name']) ?>" required>
          </div>

          <div class="form-group">
            <label class="form-label">担当者様 姓（カナ）</label>
            <input type="text" name="last_name_kana" class="form-control" id="last_name_kana" value="<?= esc_attr($input['last_name_kana']) ?>" required>
            <div class="kiin-error-message" id="kiin-error-last_name_kana"></div>
          </div>

          <div class="form-group">
            <label class="form-label">担当者様 名（カナ）</label>
            <input type="text" name="first_name_kana" class="form-control" id="first_name_kana" value="<?= esc_attr($input['first_name_kana']) ?>" required>
            <div class="kiin-error-message" id="kiin-error-first_name_kana"></div>
          </div>

          <div class="form-group">
            <label class="form-label">所属</label>
            <input type="text" name="department" class="form-control" value="<?= esc_attr($input['department']) ?>">
          </div>

          <div class="form-group">
            <label class="form-label">役職</label>
            <input type="text" name="position" class="form-control" value="<?= esc_attr($input['position']) ?>">
          </div>

          <div class="form-group">
            <label class="form-label">連絡先電話番号</label>
            <input type="text" name="phone_number" class="form-control" value="<?= esc_attr($input['phone_number']) ?>">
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

          <input type="hidden" name="is_invoice_required" value="必要">
          <input type="hidden" name="is_receipt_required" value="必要">

          <span class="spacer-ss"></span>

          <div class="form-group text-center">
            <button type="submit" class="kiin-btn kiin-btn--primary" <?= !empty($_SESSION['impersonate_mode']) ? 'disabled' : ''; ?>>更新する</button>
          </div>
        </form>

      <?php } ?>
    </main>
  </div>
</div>
<span class="spacer-md"></span>

<style>
  .required-checkbox-group {
    display: flex;
    gap: 20px;
    align-items: center;
  }
  .required-checkbox-group label {
    margin: 0;
    white-space: nowrap;
  }
</style>

<?php if (!$updated_flag) { ?>

<script>
document.addEventListener('DOMContentLoaded', function () {

  // パスワードチェック
  const form = document.querySelector('form');
  const password = form ? form.querySelector('input[name="password"]') : null;
  const confirmPassword = form ? form.querySelector('input[name="confirm_password"]') : null;

  if (!form || !password || !confirmPassword) {
    return;
  }

  form.addEventListener('submit', function (e) {
      const value = password.value;
      const confirmValue = confirmPassword.value;

      // ① 両方の入力欄が完全に空なら、何もせず送信（更新なし）
      if (value.length === 0 && confirmValue.length === 0) {
          return;
      }

      // ② 6文字以上チェック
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
      if (value !== confirmValue) {
          e.preventDefault();
          alert('パスワードが一致しません。もう一度ご確認ください。');
          confirmPassword.focus();
          return;
      }
  });

});
</script>
<?php } ?>



<script>
document.addEventListener('DOMContentLoaded', function () {

    const postal = document.getElementById('postal_code');
    const address = document.getElementById('address_full');

    if (!postal || !address) return;

    postal.addEventListener('input', function () {

        let zip = postal.value.replace('-', '').trim();

        if (zip.length !== 7 || !/^\d{7}$/.test(zip)) return;

        fetch(`https://zipcloud.ibsnet.co.jp/api/search?zipcode=${zip}`)
            .then(res => res.json())
            .then(data => {

                if (data.status !== 200 || !data.results) {
                    alert('住所が見つかりません');
                    return;
                }

                const result = data.results[0];

                address.value =
                    result.address1 +
                    result.address2 +
                    result.address3;

                console.log('法人住所取得:', address.value);

            })
            .catch(err => {
                console.error('郵便番号エラー:', err);
            });

    });

});
</script>


<?php get_footer(); ?>