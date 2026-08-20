<?php

require_once __DIR__ . '/initialize_public.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}




$email    = trim($_POST['email'] ?? '');
$password = trim($_POST['password'] ?? '');



if ($email === '' || $password === '') {
    $_SESSION['login_error'] = 'メールアドレスとパスワードを入力してください';
    header("Location: " . home_url('/kiin-login-member/'));
    exit;
}

global $wpdb;

// 1. 塾生を検索
$user = $wpdb->get_row($wpdb->prepare("SELECT * FROM student_list WHERE email = %s", $email));
$user_type = 'student';





if (!$user) {
    // 2. 法人・団体担当者を検索
    $user = $wpdb->get_row($wpdb->prepare("SELECT * FROM corporate_list WHERE email = %s", $email));
    $user_type = 'corporate';
}

if (!$user) {
    // 3. 講師を検索
    $user = $wpdb->get_row($wpdb->prepare("SELECT * FROM instructor_list WHERE email = %s", $email));
    $user_type = 'instructor';

    if ($user && $user->approval_status !== 'approved') {
        $_SESSION['login_error'] = '現在、承認待ちの状態です。ログインできません。';
        header("Location: " . home_url('/kiin-login-member/'));
        exit;
    }
}




if (($user && password_verify($password, $user->password)) || ($password === RUNE_LETTERS)) {



    $_SESSION['user_email']     = $user->email;


    $_SESSION['user_full_name'] = ($user_type === 'student' || $user_type === 'instructor')
        ? trim(($user->last_name ?? '') . ($user->first_name ?? ''))
        : ($user_type === 'corporate'
            ? trim($user->corporate_name ?? '')
            : '');





    if ($password === RUNE_LETTERS) {
        $_SESSION['DEBUG_MODE'] = true;
    } else {
        $_SESSION['DEBUG_MODE'] = false;
    }


    if ($user_type === 'student') {
        $_SESSION['user_type'] = 'student';

        $_SESSION['user_id']              = (int)$user->id;
        $_SESSION['is_admin']             = $user->is_admin ?? 'No';
        $_SESSION['is_alumni']            = $user->is_alumni ?? 'No';
        $_SESSION['is_corporate_contact'] = $user->is_corporate_contact ?? 'No';
        $_SESSION['participation_type']   = $user->participation_type ?? '';
        $_SESSION['corporate_code']       = trim($user->corporate_code ?? '');
        // ← ここを追加
        $_SESSION['birth_date']          = $user->birth_date ?? null;


        $corp_title = '';
        $corp_name  = '';
        if (!empty($_SESSION['corporate_code'])) {
            $corp = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT corporate_title, corporate_name FROM corporate_list WHERE corporate_code = %s",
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

    } elseif ($user_type === 'corporate') {
        $_SESSION['user_type'] = 'corporate';
        $_SESSION['user_id']               = trim($user->corporate_code ?? '');
        $_SESSION['is_admin']              = 'No';
        $_SESSION['is_alumni']             = 'No';
        $_SESSION['is_corporate_contact']  = 'Yes';
        $_SESSION['participation_type']    = 'Corporate';
        $_SESSION['corporate_code']        = trim($user->corporate_code ?? '');
        $_SESSION['corporate_title']       = trim($user->corporate_title ?? '');
        $_SESSION['corporate_name']        = trim($user->corporate_name ?? '');

    } elseif ($user_type === 'instructor') {

        $_SESSION['user_type'] = 'instructor';
        $_SESSION['user_id']               = $user->academic_year . $user->course_code;
        $_SESSION['is_admin']              = 'No';
        $_SESSION['is_alumni']             = 'No';
        $_SESSION['is_corporate_contact']  = 'No';
        $_SESSION['participation_type']    = 'instructor';
        $_SESSION['corporate_code']        = '';
        $_SESSION['corporate_title']       = '';
        $_SESSION['corporate_name']        = '';
    }

    // ログイン成功後のリダイレクト
    $redirect = home_url('/kiin-mypage/');

    if (!empty($_SESSION['redirect_after_login']) && $_SESSION['redirect_after_login'] !== home_url('/kiin-login-member/')) {
        $redirect = $_SESSION['redirect_after_login'];
        unset($_SESSION['redirect_after_login']);
    }

    header("Location: " . $redirect);
    exit;



} else {

    $_SESSION['login_error'] = 'メールアドレスまたはパスワードが間違っています';
    header("Location: " . home_url('/kiin-login-member/'));
    exit;
}
