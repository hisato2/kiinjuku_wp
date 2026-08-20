<?php
/**
 * Template Name: 法人登録
 */

$error = '';
$success = '';


$input = [
    'corporate_title'   => '',
    'corporate_name'    => '',
    'corporate_address' => '',
    'last_name'         => '',
    'first_name'        => '',
    'last_name_kana'    => '',
    'first_name_kana'   => '',
    'department'        => '',
    'position'          => '',
    'phone_number'      => '',
    'email'             => '',
    'postal_code'       => '',
    'is_receipt_required' => '',
    'is_invoice_required' => '',
];
$password_plain = '';
$confirm_password = '';



if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($input as $key => $value) {
        $input[$key] = trim($_POST[$key] ?? '');
    }
    $password_plain    = trim($_POST['password'] ?? '');
    $confirm_password  = trim($_POST['confirm_password'] ?? '');

    // チェックボックスのON/OFF処理（チェックされていれば「必要」、されていなければ「不要」）
    $input['is_receipt_required'] = isset($_POST['is_receipt_required']) ? '必要' : 'なし';
    $input['is_invoice_required'] = isset($_POST['is_invoice_required']) ? '必要' : 'なし';

    if (
        empty($input['corporate_name']) ||
        empty($input['last_name']) ||
        empty($input['first_name']) ||
        empty($input['last_name_kana']) ||
        empty($input['first_name_kana']) ||
        empty($input['email']) ||
        empty($password_plain)
    ) {
        $error = '必須項目をすべて入力してください。';
    } elseif (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'メールアドレスの形式が正しくありません。';
    } elseif (strlen($password_plain) < 6) {
        $error = 'パスワードは6文字以上で入力してください。';
    } elseif ($password_plain !== $confirm_password) {
        $error = 'パスワードが一致しません。';
    } else {
        $pdo = Database::connect();

        $stmt1 = $pdo->prepare("SELECT COUNT(*) FROM corporate_list WHERE email = ?");
        $stmt1->execute([$input['email']]);
        $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM student_list WHERE email = ?");
        $stmt2->execute([$input['email']]);


        if ($stmt1->fetchColumn() > 0 || $stmt2->fetchColumn() > 0) {
            $error = 'このメールアドレスはすでに登録されています。';
        } else {
            do {
                $corporate_code = str_pad(mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);
                $check = $pdo->prepare("SELECT COUNT(*) FROM corporate_list WHERE corporate_code = ?");
                $check->execute([$corporate_code]);
            } while ($check->fetchColumn() > 0);

            $hashed_password = password_hash($password_plain, PASSWORD_DEFAULT);


            $stmt = $pdo->prepare("INSERT INTO corporate_list (
                corporate_code, corporate_title, corporate_name, corporate_address,
                postal_code,  -- ←★追加
                last_name, first_name, last_name_kana, first_name_kana,
                department, position, phone_number, email, password
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");




            $stmt->execute([
                $corporate_code,
                $input['corporate_title'],
                $input['corporate_name'],
                $input['corporate_address'],
                $input['postal_code'], // ←★追加
                $input['last_name'],
                $input['first_name'],
                $input['last_name_kana'],
                $input['first_name_kana'],
                $input['department'],
                $input['position'],
                $input['phone_number'],
                $input['email'],
                $hashed_password
            ]);



            $success = "法人・団体登録が完了しました。<br>法人・団体コード：<strong>{$corporate_code}</strong><br>このコードを参加者に共有してください。";
            kiin_notify_admin_of_corporate_registration($input, $corporate_code);

            foreach ($input as $key => $value) {
                $input[$key] = '';
            }
            $password_plain = '';
            $confirm_password = '';
        }
    }
}



get_header();
?>
<div class="site-wrapper">
    <div class="kiin-container">
            <span class="spacer-8rem"></span>

        <div class="form-wrapper">

            <!--  class="kiin-container" -->

            <!-- kiin-container -->
            <h2 class="form-title">法人・団体担当者様登録フォーム</h2>
            <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
            <?php elseif ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
            <?php else: ?>
            <form method="post" action="" class="form">
                <div class="form-group">
                    <label class="form-label">法人・団体名<br>(法人称号を付けた名称で入力してください　例：株式会社◯◯商事)</label>
                    <input type="text" name="corporate_name" class="form-control"
                        value="<?= htmlspecialchars($input['corporate_name']) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">法人称号（例：株式会社）<br>法人称号は区分のため再入力をお願いします</label>
                    <input type="text" name="corporate_title" class="form-control"
                        value="<?= htmlspecialchars($input['corporate_title']) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">郵便番号（ハイフンなし）</label>
                    <input type="text" name="postal_code" id="postal_code" class="form-control"
                        value="<?= esc_attr($input['postal_code']) ?>" maxlength="7" pattern="\d{7}">
                </div>

                <div class="form-group">
                    <label class="form-label">法人住所</label>
                    <input type="text" name="corporate_address" id="address_full" class="form-control"
                        value="<?= esc_attr($input['corporate_address']) ?>">

                </div>

                <div class="form-group">
                    <label class="form-label">担当者様 姓</label>
                    <input type="text" name="last_name" class="form-control"
                        value="<?= htmlspecialchars($input['last_name']) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">担当者様 名</label>
                    <input type="text" name="first_name" class="form-control"
                        value="<?= htmlspecialchars($input['first_name']) ?>" required>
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
                    <label class="form-label">所属部署</label>
                    <input type="text" name="department" class="form-control"
                        value="<?= htmlspecialchars($input['department']) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">役職</label>
                    <input type="text" name="position" class="form-control"
                        value="<?= htmlspecialchars($input['position']) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">電話番号</label>
                    <input type="text" name="phone_number" class="form-control"
                        value="<?= htmlspecialchars($input['phone_number']) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">メールアドレス（ログインID）</label>
                    <input type="email" name="email" class="form-control"
                        value="<?= htmlspecialchars($input['email']) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">パスワード(英数文字6文字以上)<br><small>※変更したい場合のみ入力してください</small></label>

                    <div class="kiin-password-wrapper">
                        <input type="password" name="password" class="form-control kiin-password-input"
                            autocomplete="new-password">
                        <button type="button" class="kiin-password-toggle">👁</button>
                    </div>

                </div>

                <div class="form-group">
                    <label class="form-label">パスワード（確認）</label>

                    <div class="kiin-password-wrapper">
                        <input type="password" name="confirm_password" class="form-control kiin-password-input"
                            autocomplete="new-password">
                        <button type="button" class="kiin-password-toggle">👁</button>
                    </div>

                </div>

                <input type="hidden" name="is_invoice_required" value="必要">
                <input type="hidden" name="is_receipt_required" value="必要">

                <span class="spacer-ss"></span>

                <div class="form-group text-center">
                    <input type="submit" value="担当者様登録" class="kiin-btn kiin-btn--primary">
                </div>

            </form>
            <?php endif; ?>

        </div>
    </div>
</div>

<span class="spacer-md"></span>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // パスワードチェック
        const form = document.querySelector('form');
        const password = form.querySelector('input[name="password"]');
        const confirmPassword = form.querySelector('input[name="confirm_password"]');
        form.addEventListener('submit', function(e) {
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