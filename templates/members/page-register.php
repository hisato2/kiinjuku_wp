```php
<?php

// $input['participation_type'] === 'New_Individual'      entry_fee : 'Unpaid'
// $input['participation_type'] === 'Enrolled_Individual' entry_fee : 'Noneed'
// $input['participation_type'] === 'Corporate'           entry_fee : 'Noneed'
// $input['is_alumni'] === 'Yes'                          entry_fee : 'Noneed'

$error = '';
$success = '';
$corporate_name = '';
$corporate_alert_name = '';

$input = [
    'participation_type' => '',
    'corporate_code' => '',
    'last_name' => '',
    'first_name' => '',
    'last_name_kana' => '',
    'first_name_kana' => '',
    'email' => '',
    'prefecture' => '',
    'birth_date' => '',
    'current_occupation' => '',
    'is_alumni' => '',
    'alumni_details' => '',
    'postal_code' => '',
    'entry_fee' => '',
];

$password_plain = '';
$confirm_password = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    foreach ($input as $key => $value) {
        $input[$key] = trim($_POST[$key] ?? '');
    }

    $password_plain = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    // --------------------------------------------------
    // 法人以外の場合は法人コードを空にする
    // --------------------------------------------------
    if ($input['participation_type'] !== 'Corporate') {
        $input['corporate_code'] = '';
    }

    // --------------------------------------------------
    // 入塾料の設定
    // --------------------------------------------------
    if ($input['is_alumni'] === 'Yes') {

        $input['entry_fee'] = 'Noneed';

    } elseif ($input['participation_type'] === 'New_Individual') {

        $input['entry_fee'] = 'Unpaid';

    } elseif (
        $input['participation_type'] === 'Enrolled_Individual' ||
        $input['participation_type'] === 'Corporate'
    ) {

        $input['entry_fee'] = 'Noneed';

    } else {

        $input['entry_fee'] = '';
    }

    // --------------------------------------------------
    // 基本バリデーション
    // --------------------------------------------------
    if (
        empty($input['participation_type']) ||
        empty($input['last_name']) ||
        empty($input['first_name']) ||
        empty($input['last_name_kana']) ||
        empty($input['first_name_kana']) ||
        empty($input['email']) ||
        empty($input['is_alumni']) ||
        empty($password_plain)
    ) {

        $error = '必須項目をすべて入力してください。';

    } elseif (
        $input['participation_type'] === 'Corporate' &&
        empty($input['corporate_code'])
    ) {

        $error = '法人・団体コードを入力してください。';

    } elseif (
        $input['participation_type'] === 'Corporate' &&
        !preg_match('/^\d{6}$/', $input['corporate_code'])
    ) {

        $error = '法人番号は6桁の数字で入力してください。';

    } elseif (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {

        $error = 'メールアドレスの形式が正しくありません。';

    } elseif (strlen($password_plain) < 6) {

        $error = 'パスワードは6文字以上で入力してください。';

    } elseif (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).+$/', $password_plain)) {

        $error = 'パスワードは英字と数字を含めてください。';

    } elseif ($password_plain !== $confirm_password) {

        $error = 'パスワードが一致しません。';

    } else {

        $pdo = Database::connect();

        // --------------------------------------------------
        // 法人コード確認
        // Corporate の場合だけ corporate_list を検索
        // --------------------------------------------------
        if ($input['participation_type'] === 'Corporate') {

            $input['corporate_code'] = sanitize_text_field(
                $input['corporate_code']
            );

            $corporateStmt = $pdo->prepare("
                SELECT corporate_name
                FROM corporate_list
                WHERE corporate_code = ?
                LIMIT 1
            ");

            $corporateStmt->execute([
                $input['corporate_code']
            ]);

            $corporateRow = $corporateStmt->fetch(PDO::FETCH_ASSOC);

            // 法人コードが存在しない
            if (!$corporateRow) {

                $error = '法人番号が正しくありません。';

            } else {

                // 法人名を取得
                $corporate_name = trim(
                    $corporateRow['corporate_name'] ?? ''
                );

                $corporate_alert_name = $corporate_name;
            }
        }

        // --------------------------------------------------
        // 法人コードでエラーになっていない場合だけ続行
        // --------------------------------------------------
        if ($error === '') {

            // --------------------------------------------------
            // メールアドレス重複チェック
            // --------------------------------------------------
            $stmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM student_list
                WHERE email = ?
            ");

            $stmt->execute([
                $input['email']
            ]);

            if ($stmt->fetchColumn() > 0) {

                $error =
                    'このメールアドレスは既に登録されています。<br>' .
                    '<a href="' .
                    esc_url(home_url('/forgot_password')) .
                    '">パスワードをお忘れの方はこちら</a>';

            } else {

                // --------------------------------------------------
                // パスワード暗号化
                // --------------------------------------------------
                $hashed_password = password_hash(
                    $password_plain,
                    PASSWORD_DEFAULT
                );

                // --------------------------------------------------
                // student_list 登録
                // --------------------------------------------------
                $stmt = $pdo->prepare("
                    INSERT INTO student_list (
                        participation_type,
                        corporate_code,
                        last_name,
                        first_name,
                        last_name_kana,
                        first_name_kana,
                        email,
                        prefecture,
                        birth_date,
                        current_occupation,
                        is_alumni,
                        alumni_details,
                        postal_code,
                        password,
                        entry_fee
                    ) VALUES (
                        ?, ?, ?, ?, ?, ?,
                        ?, ?, ?, ?, ?, ?,
                        ?, ?, ?
                    )
                ");

                $stmt->execute([
                    $input['participation_type'],
                    $input['corporate_code'],
                    $input['last_name'],
                    $input['first_name'],
                    $input['last_name_kana'],
                    $input['first_name_kana'],
                    $input['email'],
                    $input['prefecture'],
                    $input['birth_date'],
                    $input['current_occupation'],
                    $input['is_alumni'],
                    $input['alumni_details'],
                    $input['postal_code'],
                    $hashed_password,
                    $input['entry_fee']
                ]);

                // --------------------------------------------------
                // course_participation の birth_date 更新
                // --------------------------------------------------
                $updateStmt = $pdo->prepare("
                    UPDATE course_participation
                    SET birth_date = ?
                    WHERE email = ?
                ");

                $updateStmt->execute([
                    $input['birth_date'],
                    $input['email']
                ]);

                // --------------------------------------------------
                // 登録完了メッセージ
                // --------------------------------------------------
                $success =
                    'ご登録ありがとうございました。<br><br>' .
                    '<a href="' .
                    esc_url(home_url('/kiin-login-member')) .
                    '">ログインはこちら</a>';

                // --------------------------------------------------
                // 管理者通知
                // --------------------------------------------------
                kiin_notify_admin_of_registration($input);

                // --------------------------------------------------
                // 入力値初期化
                // --------------------------------------------------
                $input = [
                    'participation_type' => '',
                    'corporate_code' => '',
                    'last_name' => '',
                    'first_name' => '',
                    'last_name_kana' => '',
                    'first_name_kana' => '',
                    'email' => '',
                    'prefecture' => '',
                    'birth_date' => '',
                    'current_occupation' => '',
                    'is_alumni' => '',
                    'alumni_details' => '',
                    'postal_code' => '',
                    'entry_fee' => '',
                ];

                $password_plain = '';
                $confirm_password = '';
            }
        }
    }
}

// --------------------------------------------------
// 法人コードが正しかった場合のアラート
//
// WordPressのフッターが出力されるタイミングで
// 「○○様ですね。」を表示する
// --------------------------------------------------
if ($corporate_alert_name !== '' && $success !== '') {

    $alert_message = $corporate_alert_name . '様ですね。';

    add_action('wp_footer', function () use ($alert_message) {
        ?>
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            alert(<?php echo wp_json_encode($alert_message); ?>);
        });
        </script>
        <?php
    });
}

kiin_enqueue_password_toggle();

?>


<?php get_header(); ?>

<main class="login-page">
<div class="site-wrapper">
    <div class="form-wrapper">

        <h2 class="form-title">新規登録フォーム</h2>

        <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>



        <div class="form-group text-center">
            <button
                type="button"
                class="btn btn-primary"
                onclick="window.history.back();"
            >
                戻る
            </button>
        </div>


        <?php elseif ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>



        <?php else: ?>
        <form method="post" action="" class="form">

            <div class="form-group">
                <label class="form-label">参加区分</label>
                <div class="form-radio-group">
                    <label><input type="radio" name="participation_type" value="New_Individual" <?= $input['participation_type'] === 'New_Individual' ? 'checked' : '' ?> required> 新規（個人）</label>
                    <label><input type="radio" name="participation_type" value="Enrolled_Individual" <?= $input['participation_type'] === 'Enrolled_Individual' ? 'checked' : '' ?>> 塾生（個人）</label>
                    <label><input type="radio" name="participation_type" value="Corporate" <?= $input['participation_type'] === 'Corporate' ? 'checked' : '' ?>> 法人（法人・団体で参加の方）</label>
                </div>
            </div>

            <div class="form-group" id="corporate-code-field" style="display: none;">
                <label class="form-label">法人・団体コード（法人・団体のみ）</label>
                <input type="text" name="corporate_code" class="form-control" value="<?= esc_attr($input['corporate_code']) ?>">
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
                <input type="text" name="last_name_kana" class="form-control" id="last_name_kana" value="<?= esc_attr($input['last_name_kana']) ?>" required>
                <div class="kiin-error-message" id="kiin-error-last_name_kana"></div>
            </div>

            <div class="form-group">
                <label class="form-label">名（カナ）</label>
                <input type="text" name="first_name_kana" class="form-control" id="first_name_kana" value="<?= esc_attr($input['first_name_kana']) ?>" required>
                <div class="kiin-error-message" id="kiin-error-first_name_kana"></div>
            </div>

            <div class="form-group">
                <label class="form-label">メールアドレス</label>
                <input type="email" name="email" class="form-control" value="<?= esc_attr($input['email']) ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label">パスワード(英数文字6文字以上)</label>
                <div class="kiin-password-wrapper">
                    <input
                        type="password"
                        name="password"
                        class="form-control kiin-password-input"
                        autocomplete="new-password"
                        required
                    >
                    <button type="button" class="kiin-password-toggle">👁</button>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">パスワード（確認）</label>
                <div class="kiin-password-wrapper">
                    <input
                        type="password"
                        name="confirm_password"
                        class="form-control kiin-password-input"
                        autocomplete="new-password"
                        required
                    >
                    <button type="button" class="kiin-password-toggle">👁</button>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">郵便番号（ハイフンなし）</label>
                <input type="text" name="postal_code" id="postal_code" class="form-control" value="<?= esc_attr($input['postal_code']) ?>" maxlength="7" pattern="\d{7}" required>
            </div>

            <div class="form-group" id="kiin-address-full-group">
                <label class="form-label">住所</label>
                <input type="text" name="prefecture" id="address_full" class="form-control" value="<?= esc_attr($input['prefecture']) ?>">
            </div>

            <div class="form-group">
                <label class="form-label">生年月日</label>
                <input type="date" name="birth_date" class="form-control" value="<?= esc_attr($input['birth_date']) ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label">現在の職業</label>
                <input type="text" name="current_occupation" class="form-control" value="<?= esc_attr($input['current_occupation']) ?>">
            </div>

            <div class="form-group">
                <label class="form-label">本学卒業生・修了生ですか？</label>
                <div class="form-radio-group">
                    <label><input type="radio" name="is_alumni" value="Yes" <?= $input['is_alumni'] === 'Yes' ? 'checked' : '' ?> required> はい</label>
                    <label><input type="radio" name="is_alumni" value="No" <?= $input['is_alumni'] === 'No' ? 'checked' : '' ?>> いいえ</label>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">卒業生・修了生の場合の詳細</label>
                <textarea name="alumni_details" class="form-control" maxlength="512" rows="4"><?= esc_textarea($input['alumni_details']) ?></textarea>
            </div>

            <div class="form-group text-center">
                <input type="submit" value="登録" class="kiin-btn kiin-btn--primary">
            </div>

        </form>
        <?php endif; ?>

    </div>
</div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const corporateField = document.getElementById('corporate-code-field');
    const radios = document.querySelectorAll('input[name="participation_type"]');
    const form = document.querySelector('form');

    function toggleCorporateField() {
        if (!corporateField) return;

        const corporateInput = corporateField.querySelector('input[name="corporate_code"]');
        const selected = document.querySelector('input[name="participation_type"]:checked');
        const isCorporate = selected && selected.value === 'Corporate';

        corporateField.style.display = isCorporate ? 'block' : 'none';

        if (corporateInput) {
            corporateInput.required = !!isCorporate;
            if (!isCorporate) {
                corporateInput.value = '';
            }
        }
    }

    radios.forEach(function (radio) {
        radio.addEventListener('change', toggleCorporateField);
    });

    toggleCorporateField();


        // ブラウザの「戻る」で画面が復元された場合にも
    // 現在選択されている参加区分の change を再実行する
    window.addEventListener('pageshow', function () {
        const selectedRadio = document.querySelector(
            'input[name="participation_type"]:checked'
        );

        if (selectedRadio) {
            selectedRadio.dispatchEvent(
                new Event('change', { bubbles: true })
            );
        }
    });




    if (!form) return;

    const password = form.querySelector('input[name="password"]');
    const confirmPassword = form.querySelector('input[name="confirm_password"]');

    if (!password || !confirmPassword) return;

    form.addEventListener('submit', function (e) {
        const value = password.value.trim();
        const confirmValue = confirmPassword.value.trim();

        if (value.length === 0 || confirmValue.length === 0) {
            e.preventDefault();
            alert('パスワードを入力してください。');
            if (value.length === 0) {
                password.focus();
            } else {
                confirmPassword.focus();
            }
            return;
        }

        if (value.length < 6) {
            e.preventDefault();
            alert('パスワードは6文字以上で入力してください。');
            password.focus();
            return;
        }

        const regex = /^(?=.*[A-Za-z])(?=.*\d).+$/;
        if (!regex.test(value)) {
            e.preventDefault();
            alert('パスワードは英字と数字を含めてください。');
            password.focus();
            return;
        }

        if (value !== confirmValue) {
            e.preventDefault();
            alert('パスワードが一致しません。もう一度ご確認ください。');
            confirmPassword.focus();
            return;
        }
    });
});
</script>

<?= do_shortcode('[postal_autofill_js]'); ?>

<?php get_footer(); ?>