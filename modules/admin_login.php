<?php


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$email = sanitize_email($_GET['email'] ?? '');

if (empty($email)) {
    wp_safe_redirect(home_url('/'));
    exit;
}

global $wpdb;

/*
|--------------------------------------------------------------------------
| 管理者情報バックアップ
|--------------------------------------------------------------------------
*/
if (empty($_SESSION['impersonate_mode'])) {

    $_SESSION['admin_backup'] = [

        'user_id'              => $_SESSION['user_id'] ?? '',
        'user_email'           => $_SESSION['user_email'] ?? '',
        'user_type'            => $_SESSION['user_type'] ?? '',
        'user_full_name'       => $_SESSION['user_full_name'] ?? '',

        'is_admin'             => $_SESSION['is_admin'] ?? '',
        'is_alumni'            => $_SESSION['is_alumni'] ?? '',
        'is_corporate_contact' => $_SESSION['is_corporate_contact'] ?? '',
        'participation_type'   => $_SESSION['participation_type'] ?? '',
        'corporate_code'       => $_SESSION['corporate_code'] ?? '',
        'corporate_title'      => $_SESSION['corporate_title'] ?? '',
        'corporate_name'       => $_SESSION['corporate_name'] ?? '',
        'birth_date'           => $_SESSION['birth_date'] ?? '',
    ];
}

/*
|--------------------------------------------------------------------------
| student
|--------------------------------------------------------------------------
*/
$user = $wpdb->get_row(
    $wpdb->prepare(
        "SELECT * FROM student_list WHERE email = %s",
        $email
    )
);

$user_type = 'student';

/*
|--------------------------------------------------------------------------
| corporate
|--------------------------------------------------------------------------
*/
if (!$user) {

    $user = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT * FROM corporate_list WHERE email = %s",
            $email
        )
    );

    $user_type = 'corporate';
}

/*
|--------------------------------------------------------------------------
| instructor
|--------------------------------------------------------------------------
*/
if (!$user) {

    $user = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT * FROM instructor_list WHERE email = %s",
            $email
        )
    );



    $user_type = 'instructor';

    if ($user && ($user->approval_status ?? '') !== 'approved') {
        wp_die('講師が未承認です');
    }
}

if (!$user) {
    wp_die('ユーザーが見つかりません');
}

/*
|--------------------------------------------------------------------------
| 共通
|--------------------------------------------------------------------------
*/
$_SESSION['impersonate_mode'] = true;

$_SESSION['user_email'] = $user->email;

$_SESSION['user_full_name'] = (
    $user_type === 'student' ||
    $user_type === 'instructor'
)
    ? trim(($user->last_name ?? '') . ($user->first_name ?? ''))
    : trim($user->corporate_name ?? '');

/*
|--------------------------------------------------------------------------
| student
|--------------------------------------------------------------------------
*/
if ($user_type === 'student') {

    $_SESSION['user_type'] = 'student';

    $_SESSION['user_id']              = (int)$user->id;
    $_SESSION['is_admin']             = $user->is_admin ?? 'No';
    $_SESSION['is_alumni']            = $user->is_alumni ?? 'No';
    $_SESSION['is_corporate_contact'] = $user->is_corporate_contact ?? 'No';
    $_SESSION['participation_type']   = $user->participation_type ?? '';
    $_SESSION['corporate_code']       = trim($user->corporate_code ?? '');
    $_SESSION['birth_date']           = $user->birth_date ?? '';

    $corp_title = '';
    $corp_name  = '';

    if (!empty($_SESSION['corporate_code'])) {

        $corp = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT corporate_title, corporate_name
                 FROM corporate_list
                 WHERE corporate_code = %s",
                $_SESSION['corporate_code']
            )
        );

        if ($corp) {
            $corp_title = trim($corp->corporate_title ?? '');
            $corp_name  = trim($corp->corporate_name ?? '');
        }
    }

    $_SESSION['corporate_title'] = $corp_title;
    $_SESSION['corporate_name']  = $corp_name;
}

/*
|--------------------------------------------------------------------------
| corporate
|--------------------------------------------------------------------------
*/
elseif ($user_type === 'corporate') {

    $_SESSION['user_type'] = 'corporate';

    $_SESSION['user_id']              = trim($user->corporate_code ?? '');
    $_SESSION['is_admin']             = 'No';
    $_SESSION['is_alumni']            = 'No';
    $_SESSION['is_corporate_contact'] = 'Yes';
    $_SESSION['participation_type']   = 'Corporate';
    $_SESSION['corporate_code']       = trim($user->corporate_code ?? '');
    $_SESSION['corporate_title']      = trim($user->corporate_title ?? '');
    $_SESSION['corporate_name']       = trim($user->corporate_name ?? '');
}

/*
|--------------------------------------------------------------------------
| instructor
|--------------------------------------------------------------------------
*/
elseif ($user_type === 'instructor') {

    $_SESSION['user_type'] = 'instructor';

    $_SESSION['user_id'] =
        ($user->academic_year ?? '') .
        ($user->course_code ?? '');

    $_SESSION['is_admin']             = 'No';
    $_SESSION['is_alumni']            = 'No';
    $_SESSION['is_corporate_contact'] = 'No';
    $_SESSION['participation_type']   = 'instructor';

    $_SESSION['corporate_code']  = '';
    $_SESSION['corporate_title'] = '';
    $_SESSION['corporate_name']  = '';
}

/*
|--------------------------------------------------------------------------
| マイページへ
|--------------------------------------------------------------------------
*/
wp_safe_redirect(
    home_url('/kiin-mypage/')
);

exit;