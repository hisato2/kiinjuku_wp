<?php
require_once __DIR__ . '/initialize_public.php';

function is_logged_in()
{
    return !empty($_SESSION['user_id']);
}


function require_login()
{
    if (!is_logged_in()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];

        header("Location: /members/kiin-login-member.php");
        exit;
    }
}
