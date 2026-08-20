<?php
/**
 * Template Name: 講師登録
 */

$error = '';
$success = '';
$input = [
    'academic_year'    => '',
    'course_code'      => '',
    'last_name'        => '',
    'first_name'       => '',
    'last_name_kana'   => '',
    'first_name_kana'  => '',
    'department'       => '',
    'phone'            => '',
    'email'            => '',
];

$password_plain = '';
$confirm_password = '';

/* =========================
   POST処理
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {





    foreach ($input as $key => $value) {
        $input[$key] = trim($_POST[$key] ?? '');
    }

    $password_plain   = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    if (
        empty($input['academic_year']) ||
        empty($input['course_code']) ||
        empty($input['last_name']) ||
        empty($input['first_name']) ||
        empty($input['email']) ||
        empty($password_plain)
    ) {
        $error = '必須項目を入力してください。';
    } elseif (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'メール形式が正しくありません。';
    } elseif ($password_plain !== $confirm_password) {
        $error = 'パスワードが一致しません。';
    } else {

        global $wpdb;
        $table = 'instructor_list';

        $exists = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE email = %s",
                $input['email']
            )
        );

        if ($exists > 0) {
            $error = 'このメールは既に登録されています。';
        } else {
            $hashed = password_hash($password_plain, PASSWORD_DEFAULT);

            $pdo = Database::connect();

            // 文字コード対策（重要）
            $pdo->exec("SET NAMES utf8mb4");

            $sql = "INSERT INTO instructor_list (
    academic_year,
    course_code,
    last_name,
    first_name,
    last_name_kana,
    first_name_kana,
    name,
    name_kana,
    department,
    phone,
    email,
    password,
    approval_status,
    postal_code
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $pdo->prepare($sql);

            $result = $stmt->execute([
                $input['academic_year'],
                $input['course_code'],
                $input['last_name'],
                $input['first_name'],
                $input['last_name_kana'],
                $input['first_name_kana'],
                $input['last_name'] . ' ' . $input['first_name'],
                $input['last_name_kana'] . ' ' . $input['first_name_kana'],
                $input['department'],
                $input['phone'],
                $input['email'],
                $hashed,
                'pending',
                ''
            ]);

            // ▼ エラー強制表示（超重要）
            if (!$result) {
                STOP2($stmt->errorInfo());
            }

            $success = '講師登録が完了しました。';

            foreach ($input as $k => $v) {
                $input[$k] = '';
            }


        }



    }
}

get_header();
?>

<div class="site-wrapper">
    <div class="kiin-container">
        <span class="spacer-8rem"></span>
        <div class="form-wrapper">

            <?php if ($error): ?>
            <div class="alert alert-danger"><?= esc_html($error) ?></div>
            <?php elseif ($success): ?>
            <div class="alert alert-success"><?= esc_html($success) ?></div>
            <?php endif; ?>

            <form method="post" class="form">
                <h2 class="form-title">講師登録フォーム</h2>

                <!-- 年度 -->
                <div class="form-group">
                    <label>開講年度</label>
                    <select name="academic_year" id="academic_year" class="form-control" required>

                        <!-- 初期は未選択 -->
                        <option value="">選択してください</option>

                        <?php
                        $current_year  = (int) date('Y');
$current_month = (int) date('n');

// 4月始まり年度
if ($current_month < 4) {
    $academic_base = $current_year - 1;
} else {
    $academic_base = $current_year;
}

// 基準年度〜＋3年
for ($i = 0; $i <= 3; $i++) {
    $year = $academic_base + $i;
    ?>
                        <option value="<?= esc_attr($year) ?>"
                            <?= ($input['academic_year'] !== '' && (string)$input['academic_year'] === (string)$year) ? 'selected' : '' ?>>
                            <?= esc_html($year) ?>
                        </option>
                        <?php } ?>

                    </select>
                </div>

                <!-- コース選択 -->
                <div class="form-group">
                    <label>コース選択</label>
                    <select id="course_select" class="form-control" disabled>
                        <option value="">年度を選択すると表示されます</option>
                    </select>
                </div>

                <!-- コースコード -->
                <div class="form-group">
                    <label>コースコード</label>
                    <input type="text" name="course_code" id="course_code" class="form-control"
                        value="<?= esc_attr($input['course_code']) ?>" required>
                </div>

                <!-- 姓 -->
                <div class="form-group">
                    <label>姓</label>
                    <input type="text" name="last_name" id="last_name" class="form-control"
                        value="<?= esc_attr($input['last_name']) ?>" required>
                </div>

                <!-- 名 -->
                <div class="form-group">
                    <label>名</label>
                    <input type="text" name="first_name" id="first_name" class="form-control"
                        value="<?= esc_attr($input['first_name']) ?>" required>
                </div>

                <!-- 所属 -->
                <div class="form-group">
                    <label>所属</label>
                    <input type="text" name="department" id="department" class="form-control"
                        value="<?= esc_attr($input['department']) ?>">
                </div>

                <!-- メール -->
                <div class="form-group">
                    <label>メールアドレス</label>
                    <input type="email" name="email" class="form-control" value="<?= esc_attr($input['email']) ?>"
                        required>
                </div>

                <div class="form-group">
                    <label class="form-label">パスワード(英数文字6文字以上)<br><small>※変更したい場合のみ入力してください</small></label>

                    <div class="kiin-password-wrapper">
                        <input type="password" name="password" class="form-control kiin-password-input"
                            autocomplete="password">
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
                    <input type="submit" value="講師登録" class="kiin-btn kiin-btn--primary">
                </div>

            </form>
        </div>
    </div>
</div>
<span class="spacer-md"></span>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let courseData = [];
    const yearInput = document.getElementById('academic_year');
    const select = document.getElementById('course_select');

    if (!yearInput || !select) return;

    yearInput.addEventListener('change', function() {
        const year = yearInput.value;

        select.disabled = true;
        select.innerHTML = '<option value="">読込中...</option>';

        if (!year) {
            select.innerHTML = '<option value="">年度を選択すると表示されます</option>';
            return;
        }

        fetch('<?php echo esc_url(admin_url('admin-ajax.php')); ?>?action=get_courses_by_year&year=' + encodeURIComponent(year))
            .then(res => res.json())
            .then(data => {
                console.log("=== FULL RESPONSE ===");
                console.log(data);

                if (data.success && data.data.results.length > 0) {
                    courseData = data.data.results;
                    select.innerHTML = '<option value="">選択してください</option>';

                    courseData.forEach((c, i) => {
                        select.innerHTML += `<option value="${i}">${c.code} - ${c.title}</option>`;
                    });

                    select.disabled = false;
                } else {
                    courseData = [];
                    select.innerHTML = '<option value="">該当コースなし</option>';
                }
            })
            .catch(error => {
                console.error('Fetch Error:', error);
                courseData = [];
                select.innerHTML = '<option value="">通信エラー</option>';
            });
    });

    select.addEventListener('change', function() {
        const index = this.value;
        if (index === '') return;

        const course = courseData[index];
        if (!course) return;

        document.getElementById('course_code').value = course.code || '';
        document.getElementById('department').value = course.position ?? '';

        if (course.speaker) {
            let speaker = course.speaker.trim();
            let parts = speaker.split(/[\s　]+/);

            if (parts.length >= 2) {
                document.getElementById('last_name').value = parts[0];
                document.getElementById('first_name').value = parts.slice(1).join('');
            } else {
                let len = speaker.length;
                let half = Math.floor(len / 2);
                document.getElementById('last_name').value = speaker.substring(0, half);
                document.getElementById('first_name').value = speaker.substring(half);
            }
        }
    });
});
</script>

<?php get_footer(); ?>