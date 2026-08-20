<?php

/**
 * Template Name: Admin Corporate Detail
 */

// セッション開始の安全な処理
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 管理者チェック
if (empty($_SESSION['user_id']) || ($_SESSION['is_admin'] ?? '') !== 'Yes') {
    wp_safe_redirect(home_url('/kiin-login-member'));
    exit;
}

// 一覧画面から渡された法人コード取得
$current_corporate_code = sanitize_text_field($_GET['corporate_code'] ?? '');

if ($current_corporate_code === '') {
    wp_safe_redirect(home_url('/corporate-list'));
    exit;
}

global $wpdb;
$table = 'corporate_list';

// -----------------------------
// 変数初期化
// -----------------------------
$updated_flag = false;
$error_message = '';

// -----------------------------
// POST 処理 (更新)
// -----------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = [
        'corporate_name'    => sanitize_text_field($_POST['corporate_name'] ?? ''),
        'corporate_address' => sanitize_text_field($_POST['corporate_address'] ?? ''),
        'postal_code'       => sanitize_text_field($_POST['postal_code'] ?? ''),
        'last_name'         => sanitize_text_field($_POST['last_name'] ?? ''),
        'first_name'        => sanitize_text_field($_POST['first_name'] ?? ''),
        'last_name_kana'    => sanitize_text_field($_POST['last_name_kana'] ?? ''),
        'first_name_kana'   => sanitize_text_field($_POST['first_name_kana'] ?? ''),
        'department'        => sanitize_text_field($_POST['department'] ?? ''),
        'position'          => sanitize_text_field($_POST['position'] ?? ''),
        'phone_number'      => sanitize_text_field($_POST['phone_number'] ?? ''),
        'email'             => sanitize_email($_POST['email'] ?? ''),
    ];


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
// 法人データ取得
// -----------------------------
$corporate = $wpdb->get_row(
    $wpdb->prepare("SELECT * FROM $table WHERE corporate_code = %s", $current_corporate_code)
);

if (!$corporate) {
    wp_safe_redirect(home_url('/corporate-list'));
    exit;
}

$input = (array) $corporate;

// 必要な関数があれば呼び出し（テーマ環境に合わせて適宜調整）
if (function_exists('kiin_enqueue_password_toggle')) {
    kiin_enqueue_password_toggle();
}

get_header(); ?>


<div class="site-wrapper">
    <div class="kiin-admin-container">
        <main>




            <?php if ($updated_flag) : ?>
                <div class="notice-message">法人情報を更新しました。</div>
                <div class="form-group text-center">
                    <a href="<?= esc_url(home_url('/corporate-list')) ?>" class="kiin-btn kiin-btn--primary">一覧へ戻る</a>
                </div>
            <?php else : ?>

                <?php if ($error_message !== '') : ?>
                    <div class="error-message"><?= esc_html($error_message) ?></div>
                <?php endif; ?>

                <dev class="spacer-sm"></dev>

                <h2>法人プロフィール編集 (管理者用)</h2>

                <form method="post" class="form-wrapper">
                    <div class="form-group">
                        <strong>法人コード: <?= esc_html($input['corporate_code']) ?></strong>
                    </div>

                    <div class="form-group">
                        <label class="form-label">法人名</label>
                        <input type="text" name="corporate_name" class="form-control" value="<?= esc_attr($input['corporate_name']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">郵便番号</label>
                        <input type="text" name="postal_code" id="postal_code" class="form-control" value="<?= esc_attr($input['postal_code']) ?>" maxlength="7">
                    </div>

                    <div class="form-group">
                        <label class="form-label">住所</label>
                        <input type="text" name="corporate_address" id="address_full" class="form-control" value="<?= esc_attr($input['corporate_address']) ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">担当者様 氏名</label>
                        <div style="display:flex; gap:10px;">
                            <input type="text" name="last_name" class="form-control" value="<?= esc_attr($input['last_name']) ?>" placeholder="姓" required>
                            <input type="text" name="first_name" class="form-control" value="<?= esc_attr($input['first_name']) ?>" placeholder="名" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">担当者様 カナ</label>
                        <div style="display:flex; gap:10px;">
                            <input type="text" name="last_name_kana" class="form-control" value="<?= esc_attr($input['last_name_kana']) ?>" placeholder="セイ" required>
                            <input type="text" name="first_name_kana" class="form-control" value="<?= esc_attr($input['first_name_kana']) ?>" placeholder="メイ" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">所属 / 役職</label>
                        <div style="display:flex; gap:10px;">
                            <input type="text" name="department" class="form-control" value="<?= esc_attr($input['department']) ?>" placeholder="所属">
                            <input type="text" name="position" class="form-control" value="<?= esc_attr($input['position']) ?>" placeholder="役職">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">電話番号</label>
                        <input type="text" name="phone_number" class="form-control" value="<?= esc_attr($input['phone_number']) ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">メールアドレス</label>
                        <input type="email" name="email" class="form-control" value="<?= esc_attr($input['email']) ?>" required>
                    </div>

                    <div class="form-group text-center">
                        <button type="submit" class="kiin-btn kiin-btn--primary">更新する</button>
                        <a href="<?= esc_url(home_url('/corporate-list')) ?>" class="kiin-btn" style="background:#666; color:#fff;">キャンセル</a>
                    </div>
                </form>
            <?php endif; ?>
        </main>
    </div>
</div>
    <?php get_footer(); ?>