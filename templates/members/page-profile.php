```php
<?php
require_once __DIR__ . '/initialize.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

get_header();

$current_user_id = (int) $_SESSION['user_id'];

global $wpdb;
$table = 'student_list';


// =========================
// ユーザー取得
// =========================
$student = $wpdb->get_row(
    $wpdb->prepare(
        "SELECT * FROM student_list WHERE id = %d",
        $current_user_id
    )
);

if (!$student) {
    echo '<div class="error-message">プロフィール情報が見つかりません。</div>';
    get_footer();
    exit;
}


// =========================
// 更新フラグ・エラー
// =========================
$updated_flag = false;
$error_message = '';


// =========================
// POST処理
// =========================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $input = [
        'participation_type'  => sanitize_text_field($_POST['participation_type'] ?? ''),
        'corporate_code'      => sanitize_text_field($_POST['corporate_code'] ?? ''),
        'last_name'           => sanitize_text_field($_POST['last_name'] ?? ''),
        'first_name'          => sanitize_text_field($_POST['first_name'] ?? ''),
        'last_name_kana'      => sanitize_text_field($_POST['last_name_kana'] ?? ''),
        'first_name_kana'     => sanitize_text_field($_POST['first_name_kana'] ?? ''),
        'email'               => sanitize_email($_POST['email'] ?? ''),
        'prefecture'          => sanitize_text_field($_POST['prefecture'] ?? ''),
        'birth_date'          => sanitize_text_field($_POST['birth_date'] ?? ''),
        'current_occupation'  => sanitize_text_field($_POST['current_occupation'] ?? ''),
        'is_alumni'           => sanitize_text_field($_POST['is_alumni'] ?? ''),
        'alumni_details'      => sanitize_text_field($_POST['alumni_details'] ?? ''),
        'postal_code'         => sanitize_text_field($_POST['postal_code'] ?? ''),
    ];


    // =========================
    // 法人コード制御
    // =========================

    // 法人以外の場合は法人コードを空にする
    if ($input['participation_type'] !== 'Corporate') {
        $input['corporate_code'] = '';
    }

    // 法人の場合は法人コードを必須チェック
    if (
        $error_message === '' &&
        $input['participation_type'] === 'Corporate'
    ) {

        if ($input['corporate_code'] === '') {

            $error_message = '法人コードを入力してください。';

        } else {

            // corporate_list に入力された法人コードが存在するか確認
            $corporate_exists = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT COUNT(*) FROM corporate_list WHERE corporate_code = %s",
                    $input['corporate_code']
                )
            );

            if ((int) $corporate_exists === 0) {
                $error_message = '入力された法人コードは登録されていません。法人コードをご確認ください。';
            }
        }
    }


    // =========================
    // entry_fee 制御
    // =========================
    if ($input['participation_type'] === 'New_Individual') {

        $input['entry_fee'] = 'Unpaid';

    } elseif (
        $input['participation_type'] === 'Enrolled_Individual' ||
        $input['participation_type'] === 'Corporate' ||
        $input['is_alumni'] === 'Yes'
    ) {

        $input['entry_fee'] = 'Noneed';
    }


    // =========================
    // パスワード処理
    // =========================
    $update_data = $input;

    $password_plain   = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    if (!empty($password_plain) || !empty($confirm_password)) {

        if (mb_strlen($password_plain) < 6) {

            $error_message = 'パスワードは6文字以上で入力してください。';

        } elseif (!preg_match('/^(?=.*[A-Za-z])(?=.*\d)/', $password_plain)) {

            $error_message = 'パスワードは英字と数字を含めてください。';

        } elseif ($password_plain !== $confirm_password) {

            $error_message = 'パスワードが一致しません。';

        } else {

            $update_data['password'] = password_hash(
                $password_plain,
                PASSWORD_DEFAULT
            );
        }
    }


    // =========================
    // エラーがない場合だけ更新
    // =========================
    if ($error_message === '') {

        $updated = $wpdb->update(
            'student_list',
            $update_data,
            ['id' => $current_user_id],
            null,
            ['%d']
        );

        if ($updated !== false) {

            $updated_flag = true;

            // DB更新成功後にセッションを更新
            $_SESSION['participation_type'] = $input['participation_type'];
            $_SESSION['birth_date'] = $input['birth_date'];


            // =========================
            // course_participation 更新
            // =========================
            $wpdb->update(
                'course_participation',
                [
                    'birth_date' => $input['birth_date']
                ],
                [
                    'email' => $input['email']
                ],
                ['%s'],
                ['%s']
            );

        } else {

            $error_message = 'プロフィールの更新に失敗しました。';
        }
    }
}


// =========================
// 再取得
// =========================
$student = $wpdb->get_row(
    $wpdb->prepare(
        "SELECT * FROM student_list WHERE id = %d",
        $current_user_id
    )
);

$input = (array) $student;


// =========================
// 参加区分表示名
// =========================
$participation_type_label = $input['participation_type'] ?? '';

if ($participation_type_label === 'New_Individual') {

    $participation_type_label = '新規（個人）';

} elseif ($participation_type_label === 'Enrolled_Individual') {

    $participation_type_label = '塾生（個人）';

} elseif ($participation_type_label === 'Corporate') {

    $participation_type_label = '法人（法人・団体で参加の方）';
}
?>
```


<?php include get_template_directory() . '/templates/parts/mypage-nav.php'; ?>
<div class="site-wrapper">
    <div class="kiin-container">
        <main class="page-aboutus">

          
            <br /><br /><br />

            <section class="my-profile">
                <h2>プロフィール</h2>

                <?php if ($updated_flag) { ?>

                <div class="notice-message">プロフィールを更新しました。</div>

                <div class="form-wrapper" autocomplete="off">
                    <input type="hidden" name="id" value="<?= esc_attr($input['id']) ?>">

                    <table class="page-aboutus">
                        <tbody>

                            <?php if ($_SESSION['is_admin'] !== 'Yes') { ?>

                            <tr>
                                <th>参加区分</th>
                                <td><?= esc_html($participation_type_label) ?></td>
                            </tr>

                            <?php if ($input['participation_type'] === 'Corporate') { ?>
                            <tr>
                                <th>法人・団体コード</th>
                                <td><?= esc_html($input['corporate_code']) ?></td>
                            </tr>
                            <?php } ?>

                            <?php } ?>

                            <tr>
                                <th>姓</th>
                                <td><?= esc_html($input['last_name']) ?></td>
                            </tr>

                            <tr>
                                <th>名</th>
                                <td><?= esc_html($input['first_name']) ?></td>
                            </tr>

                            <tr>
                                <th>姓（カナ）</th>
                                <td><?= esc_html($input['last_name_kana']) ?></td>
                            </tr>

                            <tr>
                                <th>名（カナ）</th>
                                <td><?= esc_html($input['first_name_kana']) ?></td>
                            </tr>

                            <tr>
                                <th>メールアドレス</th>
                                <td><?= esc_html($input['email']) ?></td>
                            </tr>

                            <tr>
                                <th>生年月日</th>
                                <td><?= esc_html($input['birth_date']) ?></td>
                            </tr>

                            <?php if ($_SESSION['is_admin'] !== 'Yes') { ?>

                            <tr>
                                <th>郵便番号</th>
                                <td><?= esc_html($input['postal_code']) ?></td>
                            </tr>

                            <?php } ?>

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

                <form action="" method="POST" class="form-wrapper" autocomplete="off">
                    <input type="hidden" name="id" value="<?= esc_attr($input['id']) ?>">

                    <div class="form-group">

                        <?php if ($_SESSION['is_admin'] !== 'Yes') { ?>

                        <label class="form-label">参加区分</label>
                        <div class="form-radio-group">
                            <label><input type="radio" name="participation_type" value="New_Individual"
                                    <?= $input['participation_type'] === 'New_Individual' ? 'checked' : '' ?> required>
                                新規（個人）</label>
                            <label><input type="radio" name="participation_type" value="Enrolled_Individual"
                                    <?= $input['participation_type'] === 'Enrolled_Individual' ? 'checked' : '' ?>>
                                塾生（個人）</label>
                            <label><input type="radio" name="participation_type" value="Corporate"
                                    <?= $input['participation_type'] === 'Corporate' ? 'checked' : '' ?>>
                                法人（法人・団体で参加の方）</label>
                        </div>
                    </div>

                    <div class="form-group" id="corporate-code-field" style="display: none;">
                        <label class="form-label">法人・団体コード（法人・団体のみ）</label>
                        <input type="text" name="corporate_code" class="form-control"
                            value="<?= esc_attr($input['corporate_code']) ?>">
                    </div>

                    <?php }?>

                    <div class="form-group">
                        <label class="form-label">姓</label>
                        <input type="text" name="last_name" class="form-control"
                            value="<?= esc_attr($input['last_name']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">名</label>
                        <input type="text" name="first_name" class="form-control"
                            value="<?= esc_attr($input['first_name']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">姓（カナ）</label>
                        <input type="text" name="last_name_kana" class="form-control" id="last_name_kana"
                            value="<?= htmlspecialchars($input['last_name_kana']) ?>" required>
                        <div class="kiin-error-message" id="kiin-error-last_name_kana"></div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">名（カナ）</label>
                        <input type="text" name="first_name_kana" class="form-control" id="first_name_kana"
                            value="<?= htmlspecialchars($input['first_name_kana']) ?>" required>
                        <div class="kiin-error-message" id="kiin-error-first_name_kana"></div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">メールアドレス</label>
                        <input type="email" name="email" class="form-control" value="<?= esc_attr($input['email']) ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">生年月日</label>
                        <input type="date" name="birth_date" class="form-control"
                            value="<?= esc_attr($input['birth_date']) ?>" required>
                    </div>


                    
                    <?php if ($_SESSION['is_admin'] !== 'Yes') { ?>

                    <div class="form-group">
                        <label class="form-label">郵便番号</label>
                        <input type="text" name="postal_code" class="form-control"
                            value="<?= esc_attr($input['postal_code']) ?>">
                    </div>

                    <input type="hidden" name="prefecture" value="<?= esc_attr($input['prefecture']) ?>">

                    <?php }?>

                    
                    <!-- パスワード -->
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

                    <div class="form-group text-center">
                        <button type="submit" class="kiin-btn kiin-btn--primary" <?= !empty($_SESSION['impersonate_mode']) ? 'disabled' : ''; ?>>更新する</button>
                    </div>

                </form>

                <?php } ?>

            </section>
        </main>
    </div>
</div>

<?php if (!$updated_flag) { ?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.querySelector('form');
        const password = form ? form.querySelector('input[name="password"]') : null;
        const confirmPassword = form ? form.querySelector('input[name="confirm_password"]') : null;
        const corporateField = document.getElementById('corporate-code-field');
        const corporateInput = form ? form.querySelector('input[name="corporate_code"]') : null;
        const radios = document.querySelectorAll('input[name="participation_type"]');

        function toggleCorporateField() {
            if (!corporateField || !corporateInput || radios.length === 0) {
                return;
            }
            const selected = document.querySelector('input[name="participation_type"]:checked');
            if (selected && selected.value === 'Corporate') {
                corporateField.style.display = 'block';
                corporateInput.required = true;
            } else {
                corporateField.style.display = 'none';
                corporateInput.required = false;
                corporateInput.value = '';
            }
        }
        radios.forEach(function(radio) {
            radio.addEventListener('change', toggleCorporateField);
        });
        toggleCorporateField();
        if (form && password && confirmPassword) {
            form.addEventListener('submit', function(e) {
                const value = password.value.trim();
                const confirm = confirmPassword.value.trim();
                if (!value && !confirm) {
                    return;
                }
                if (value.length < 6) {
                    e.preventDefault();
                    alert('パスワードは6文字以上で入力してください。');
                    return;
                }
                const regex = /^(?=.*[A-Za-z])(?=.*\d)/;
                if (!regex.test(value)) {
                    e.preventDefault();
                    alert('パスワードは英字と数字を含めてください。');
                    return;
                }
                if (value !== confirm) {
                    e.preventDefault();
                    alert('パスワードが一致しません。');
                }
            });
        }
    });
</script>
<?php } ?>

<?= do_shortcode('[postal_autofill_js]'); ?>
<?php get_footer(); ?>