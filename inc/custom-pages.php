<?php


//■シンサーバーのログイン
//https://secure.wpx.ne.jp/wpxapanel/login/wpxserver/
//wpxc778592
//pass%%$#kk4215


//■徽音塾Wordpressのログイン
//https://kiin.cf.ocha.ac.jp/wp-login.php
//ocha.kiinjuku@gmail.com
//kiin#admin$2026


// =============================
// 独自ページ用のリライトルール
// 固定ページを使用しない
// =============================
// ページとテンプレートのマッピング定義


if (!function_exists('my_custom_pages_config')) {
    function my_custom_pages_config()
    {
        return [


            // =============================
            // 静的ページ
            // =============================
            'course-guide' => 'templates/page-course-guide.php',
            'course-catalog' => 'templates/page-course-catalog.php',

            'company-course-guide'  => 'templates/page-company-course-guide.php',
            'aboutus'               => 'templates/page-aboutus.php',
            'faq'                   => 'templates/page-aboutus.php#sec5',
            'privacy-policy'        => 'templates/page-privacy-policy.php',
            'thanks'                => 'templates/page-thanks.php',
            'signup-information'    => 'templates/signup-information.php',
            'signup-corporation-information'    => 'templates/signup-corporation-information.php',
            'brochures'    => 'templates/page-brochures.php',

            // =============================
            // 会員専用ページ
            // =============================

            'kiin-login-member'  => 'templates/members/kiin-login-member.php',
            'kiin-login-check'   => 'templates/members/kiin-login-check.php',
            'kiin-login-process' => 'templates/members/kiin-login-process.php',
            'forgot_password'    => 'templates/members/forgot_password.php',
            'logout'             => 'templates/members/kiin-logout.php',
            'kiin-mypage'        => 'templates/members/page-mypage.php',
            'register'           => 'templates/members/page-register.php',
            'profile'            => 'templates/members/page-profile.php',
            'orders'             => 'templates/members/page-orders.php',
            'corporate_registration'  => 'templates/members/page-corporate-registration.php',
            'instructor_registration'  => 'templates/members/page-instructor-registration.php',
            'corporate_information'  => 'templates/members/page-corporate_information.php',
            'selected-courses'  => 'templates/members/kiin-selected-courses.php',
            'course-detail'  => 'templates/members/kiin-course-detail.php',
            'corporate-courses'  => 'templates/members/kiin-corporate-courses.php',
            'corporate_participant'  => 'templates/members/kiin-corporate-participant.php',
            'submit-assignment'  => 'templates/members/kiin-submit-assignment.php',
            'page-basic'        =>      'templates/members/page-basic.php',

            'send-password-reset' => 'modules/send-password-reset.php',
            'reset-password'      => 'templates/members/page-reset-password.php',



            // =============================
            // 塾生で初めて利用する場合
            // =============================

            'kiin-restart'    => 'templates/members/kiin-restart.php',
            'kiin-restart-password' => 'modules/kiin-password-restart.php',
            'kiin-start' => 'templates/members/page-members-start.php',
            'kiin-certificate' => 'templates/members/kiin-certificate.php',

            // =============================
            // 講師用ページ
            // =============================

            'kiin-participant-list'  => 'templates/members/kiin-participant-list.php',
            'instructor_information'  => 'templates/members/page-instructor_information.php',
            'course-edit-instructor'  => 'templates/members/kiin-course-edit-instructor.php',


            // =============================
            // 管理者専用ページ
            // =============================

            'course-update' => 'templates/admin/kiin-admin-course-update.php',
            'course-edit' => 'templates/admin/kiin-admin-course-edit.php',
            'course-list' => 'templates/admin/kiin-admin-course-list.php',
            'admin-learner-list' => 'templates/admin/admin-learner-list.php',
            'learner-detail' => 'templates/admin/admin-learner-detail.php',
            'course-questions' => 'templates/admin/admin-course-questions.php',
            'manage-students' => 'templates/admin/admin-manage-students.php',
            'manage-instructor' => 'templates/admin/admin-manage-instructor.php',
            'course-add' => 'templates/admin/kiin-admin-course-add.php',
            'admin-received-individual' => 'templates/admin/admin-received-individual.php',
            'admin-received-corporate' => 'templates/admin/admin-received-corporate.php',
            'zoom-url' => 'templates/admin/admin-zoom-url.php',
            'corporate-list' => 'templates/admin/admin-corporate-list.php',
            'notice-mail' => 'templates/admin/kiin-notice-mail.php',
            'course-learner' => 'templates/admin/admin-course-learner-list.php',
            'admin-corporate-detail' => 'templates/admin/admin-corporate-detail.php',

                

            // =============================
            // 会員/配布など（追加）
            // =============================
            'kiin-handout' => 'templates/public/kiin-handout.php',
            'corporate_receipt' => 'templates/corporate_receipt.php', //請求書
            'corporate_invoice' => 'templates/corporate_invoice.php', //領収書

            'personal_receipt' => 'templates/personal_receipt.php',
            'personal_invoice' => 'templates/personal_invoice.php',




            'register_font' => 'templates/register_font.php', //フォント登録




            // =============================
            // ログインmoduleにリンク
            // =============================

            'admin_login' => 'modules/admin_login.php', 

                


        ];
    }
}


// =============================
// クエリ変数登録
// =============================
add_filter('query_vars', function ($vars) {
    if (!in_array('custom_page', $vars, true)) {
        $vars[] = 'custom_page';
    }
    return $vars;
});

// =============================
// ✅ リライトルール登録（ここを init にする！）
// =============================

add_action('init', function () {
    foreach (my_custom_pages_config() as $slug => $template) {
        add_rewrite_rule("^{$slug}/?$", "index.php?custom_page={$slug}", 'top');
    }
});

// =============================
// テンプレート振り分け
// =============================
add_filter('template_include', function ($template) {
    $custom_page = get_query_var('custom_page');

    // 投稿記事（通常投稿）はそのまま single.php 等を使用
    if (is_single() && get_post_type() === 'post') {
        return $template;
    }

    if ($custom_page) {
        $pages = my_custom_pages_config();
        if (isset($pages[$custom_page])) {
            $target = get_template_directory() . '/' . $pages[$custom_page];
            if (file_exists($target)) {
                return $target;
            }
        }
    }

    // 不要なデバッグ表示は削除
    return $template;
});


// =============================
// 独自ページごとのCSS読込
// =============================
add_action('wp_enqueue_scripts', function () {
    $custom_page = get_query_var('custom_page');
    if ($custom_page === 'manage-students') {
        wp_enqueue_style(
            'course-style',
            get_template_directory_uri() . '/assets/css/admin-learner-list.css',
            [],
            filemtime(get_template_directory() . '/assets/css/admin-learner-list.css')
        );
    }





    if ($custom_page === 'course-detail') {
        wp_enqueue_style(
            'course-style',
            get_template_directory_uri() . '/assets/css/course-detail.css',
            [],
            filemtime(get_template_directory() . '/assets/css/course-detail.css')
        );
    }



    if ($custom_page === 'course-questions') {
        wp_enqueue_style(
            'course-style',
            get_template_directory_uri() . '/assets/css/admin-course-questions.css',
            [],
            filemtime(get_template_directory() . '/assets/css/admin-course-questions.css')
        );
    }



    if ($custom_page === 'course-questions') {
        wp_enqueue_style(
            'course-style',
            get_template_directory_uri() . '/assets/css/admin-course-questions.css',
            [],
            filemtime(get_template_directory() . '/assets/css/admin-course-questions.css')
        );
    }



    if ($custom_page === 'learner-detail') {
        wp_enqueue_style(
            'course-style',
            get_template_directory_uri() . '/assets/css/admin-learner-detail.css',
            [],
            filemtime(get_template_directory() . '/assets/css/admin-learner-detail.css')
        );
    }

    if ($custom_page === 'course_update') {
        wp_enqueue_style(
            'course-style',
            get_template_directory_uri() . '/assets/css/course_update.css',
            [],
            filemtime(get_template_directory() . '/assets/css/course_update.css')
        );
    }




    if ($custom_page === 'course-list' || $custom_page === 'course-catalog') {
        wp_enqueue_style(
            'course-style',
            get_template_directory_uri() . '/assets/css/course-guide.css',
            [],
            filemtime(get_template_directory() . '/assets/css/course-guide.css')
        );
    }






    if ($custom_page === 'admin-learner-list') {
        wp_enqueue_style(
            'admin-learner-list-style',
            get_template_directory_uri() . '/assets/css/admin-learner-list.css',
            [],
            filemtime(get_template_directory() . '/assets/css/admin-learner-list.css')
        );
    }


    if ($custom_page === 'kiin-mypage' || $custom_page === 'corporate-courses') {
        wp_enqueue_style(
            'kiin-mypage-style',
            get_template_directory_uri() . '/assets/css/kiin-mypage.css',
            [],
            filemtime(get_template_directory() . '/assets/css/kiin-mypage.css')
        );
    }


    if ($custom_page === 'faq') {
        wp_enqueue_style(
            'faq-style',
            get_template_directory_uri() . '/assets/css/faq.css',
            [],
            filemtime(get_template_directory() . '/assets/css/faq.css')
        );
    }



    if ($custom_page === 'company-course-guide' || ($custom_page === 'course-list')) {
        wp_enqueue_style(
            'company-course-style',
            get_template_directory_uri() . '/assets/css/company-course-guide.css',
            [],
            filemtime(get_template_directory() . '/assets/css/company-course-guide.css')
        );
    }



    if ($custom_page === 'privacy-policy') {
        wp_enqueue_style(
            'privacy-style',
            get_template_directory_uri() . '/assets/css/privacy.css',
            [],
            filemtime(get_template_directory() . '/assets/css/privacy.css')
        );
    }


    if ($custom_page === 'kiin-login-member' || ($custom_page === 'register')) {

        wp_enqueue_style(
            'login-style',
            get_template_directory_uri() . '/assets/css/login.css',
            [],
            filemtime(get_template_directory() . '/assets/css/login.css')
        );
    }

    if ($custom_page === 'kiin-mypage') {
        wp_enqueue_style(
            'mypage-style',
            get_template_directory_uri() . '/assets/css/kiin-mypage.css',
            [],
            filemtime(get_template_directory() . '/assets/css/kiin-mypage.css')
        );
    }

    if ($custom_page === 'selected-courses') {
        wp_enqueue_style(
            'mypage-style',
            get_template_directory_uri() . '/assets/css/selected-courses.css',
            [],
            filemtime(get_template_directory() . '/assets/css/selected-courses.css')
        );
    }



    if ($custom_page === 'profile') {
        wp_enqueue_style(
            'profile-style',
            get_template_directory_uri() . '/assets/css/profile.css',
            [],
            filemtime(get_template_directory() . '/assets/css/profile.css')
        );
    }

    if ($custom_page === 'orders') {
        wp_enqueue_style(
            'orders-style',
            get_template_directory_uri() . '/assets/css/orders.css',
            [],
            filemtime(get_template_directory() . '/assets/css/orders.css')
        );
    }

    if (is_single()) {
        wp_enqueue_style(
            'single-style',
            get_template_directory_uri() . '/assets/css/single.css',
            [],
            filemtime(get_template_directory() . '/assets/css/single.css')
        );
    }
});
