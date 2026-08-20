<!DOCTYPE html>
<html <?php language_attributes(); ?>>

<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>女性リーダー育成塾「徽音塾」｜お茶の水女子大学</title>
    <meta name="description" itemprop="description" content="徽音塾は、お茶の水女子大学が運営する女性リーダー育成塾です。キャリア形成やマネジメント力向上を目指す女性を対象に、多彩な講座を提供しています。" />
    <meta name="keywords" itemprop="keywords" content="徽音塾,女性リーダー,育成塾" />

    <?php
        if (session_status() === PHP_SESSION_NONE) {
            session_start(); // 忘れずに！
        }
    ?>
    <?php wp_head(); ?>
    <style>
        :root {
            <?php
                //stop($_SESSION['user_type'] );

                if ($_SESSION['user_type'] === 'corporate') {
                    echo '--congress-blue: var(--congress-color3);';
                } elseif ($_SESSION['user_type'] === 'instructor') {
                    echo '--congress-blue: var(--congress-color4);';
                } elseif ($_SESSION['user_type'] === 'student' && $_SESSION['is_admin'] === 'Yes') {
                    echo '--congress-blue: var(--congress-color2);';
                } elseif ($_SESSION['user_type'] === 'student') {
                    echo '--congress-blue: var(--congress-color1);';
                } else {
                    //echo '--congress-blue: var(--congress-color0);'; // fallback
                    echo '--congress-blue: var(--congress-color1);'; // fallback
                }
            ?>
        }
    </style>
</head>



<body <?php body_class(); ?>>
    <script>document.body.dataset.ajaxUrl = "<?php echo admin_url('admin-ajax.php'); ?>";</script>
    <div class="site-wrapper">
        <!--=================
            WEB HEADER (desktop)
        ===================== -->
        <header class="top-header header-desktop">
            <div class="top-header-inner">
                <a href="<?php echo home_url('/'); ?>" class="header-logo-link">
                    <div class="header-logo">
                        <p class="header-subtitle">お茶大女性リーダー育成塾</p>
                        <div class="header-rub">き　　　いん　　じゅく</div>
                        <div class="header-title">徽音塾</div>
                    </div>
                </a>
                <nav class="universal-nav" aria-label="メインメニュー">
                    <ul class="nav-list" role="menu">
                        <li class="nav-item">
                            <a class="nav-link vertical-link" href="javascript:void(0);" onclick="history.back();">
                                <img src="<?php echo get_template_directory_uri(); ?>/assets/svg/back.svg" alt="戻る"
                                    class="icon-img">
                                <span class="icon-text">戻る</span>
                            </a>
                        </li>
                        <!--学生以外は表示不要2026/1/29 -->
                        <?php if (empty($_SESSION['is_admin']) || $_SESSION['is_admin'] === 'No') { ?>
                        <li class="nav-item">
                                <a class="nav-link vertical-link" href="<?php echo esc_url(home_url('/aboutus')); ?>">
                                    <img src="<?php echo get_template_directory_uri(); ?>/assets/svg/ume.svg" alt="徽音塾とは"
                                        class="icon-img">
                                    <span class="icon-text">徽音塾とは</span>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a class="nav-link vertical-link" href="<?php echo esc_url(home_url('/course-catalog'))?>;">
                                    <img src="<?php echo get_template_directory_uri(); ?>/assets/svg/book.svg" alt="講座一覧"
                                        class="icon-img">
                                    <span class="icon-text">講座一覧</span>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a class="nav-link vertical-link" href="<?php echo esc_url(home_url('/aboutus#sec5')); ?>">
                                    <img src="<?php echo get_template_directory_uri(); ?>/assets/svg/faq.svg" alt="お問合せ"
                                        class="icon-img">
                                    <span class="icon-text">お問合せ</span>
                                </a>
                            </li>
                        <?php } ?>
                        <li class="nav-item">
                            <a class="nav-link vertical-link" href="<?php echo esc_url(home_url('/kiin-mypage')); ?>">
                                <img src="<?php echo get_template_directory_uri(); ?>/assets/svg/mypage.svg" alt="マイページ"
                                    class="icon-img">
                                <span class="icon-text">マイページ</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <?php if (!empty($_SESSION['user_id'])): ?>

                            <a class="nav-link vertical-link" href="<?php echo esc_url(home_url('/logout')); ?>">
                                <img src="<?php echo get_template_directory_uri(); ?>/assets/svg/logout.svg" alt="ログアウト"
                                    class="icon-img">
                                <span class="icon-text">ログアウト</span>
                            </a>

                            <?php else: ?>
                            <!-- 未ログインならログインアイコンと文字 -->
                            <a class="nav-link vertical-link"
                                href="<?php echo esc_url(home_url('/kiin-login-member')); ?>">
                                <img src="<?php echo get_template_directory_uri(); ?>/assets/svg/login.svg" alt="ログイン"
                                    class="icon-img">
                                <span class="icon-text">ログイン</span>
                            </a>
                            <?php endif; ?>
                        </li>
                        <!--
                        <li class="nav-item vertical-nav">
                            <a href="javascript:void(0);" class="nav-hamburger vertical-link" aria-label="メニューを開閉"
                                aria-expanded="false" aria-controls="site-drawer" id="menu-toggle">
                                <img src="<?php echo get_template_directory_uri(); ?>/assets/svg/menu.svg" alt="MENU"
                                    class="icon-img menu-icon" />
                                <img src="<?php echo get_template_directory_uri(); ?>/assets/svg/close.svg" alt="CLOSE"
                                    class="icon-img close-icon" style="display: none;" />
                                <div class="text-shift-up-1"><span class="icon-text">MENU</span></div>
                            </a>
                        </li>
                        -->
                    </ul>
                </nav>
            </div>
        </header>


<?php if (!(isset($_SESSION['user_type'], $_SESSION['is_admin'])
    && $_SESSION['user_type'] === 'student'
    && $_SESSION['is_admin'] === 'Yes')): ?>

<!-- ==============
MOBILE HEADER(スマホ)
================= -->

        <!-- ==============
        MOBILE HEADER(スマホ)
        ================= -->
        <header class="top-header header-mobile">
            <div class="kiin-container">
                <!-- 左側：ロゴ -->
                <div class="header-logo">
                    <a class="header-logo-link" href="<?php echo home_url('/'); ?>">
                        <p class="header-subtitle">お茶大女性リーダー育成塾</p>
                        <div class="header-title-with-ruby">
                            <div class="ruby-wrap">
                                <span class="ruby">き</span>
                                <span class="kanji">徽</span>
                            </div>
                            <div class="ruby-wrap">
                                <span class="ruby">いん　</span>
                                <span class="kanji">音</span>
                            </div>
                            <div class="ruby-wrap">
                                <span class="ruby">じゅく</span>
                                <span class="kanji">塾</span>
                            </div>
                        </div>
                    </a>
                </div>


                <!-- 共通ナビ：ログイン + ハンバーガー（常時表示） -->
                <nav class="mobile-nav" aria-label="メインメニュー">
                    <ul class="mobile-nav-list" role=menu>
                        <li class="mobile-nav-item">
                            <a class="nav-link vertical-link" href="javascript:void(0);" onclick="history.back();">
                                <img src="<?php echo get_template_directory_uri(); ?>/assets/svg/back.svg" alt="戻る"
                                    class="mobile-icon">
                            </a>
                        </li>
                        <li class="mobile-nav-item">
                            <a href="<?php echo esc_url(home_url('/aboutus')); ?>">
                                <img src="<?php echo get_template_directory_uri(); ?>/assets/svg/ume.svg" alt="徽音塾とは"
                                    class="mobile-icon">
                            </a>
                        </li>
                        <li class="mobile-nav-item">
                            <a href="<?php echo esc_url(home_url('/course-catalog/#list')); ?>">
                                <img src="<?php echo get_template_directory_uri(); ?>/assets/svg/book.svg" alt="講座一覧"
                                    class="mobile-icon">
                            </a>
                        </li>
                        <li class="mobile-nav-item">
                            <a href="<?php echo esc_url(home_url('/aboutus#sec5')); ?>">
                                <img src="<?php echo get_template_directory_uri(); ?>/assets/svg/faq.svg" alt="お問合せ"
                                    class="mobile-icon">
                            </a>
                        </li>

                        <li class="mobile-nav-item">
                            <a href="<?php echo esc_url(home_url('/kiin-mypage')); ?>">
                                <img src="<?php echo get_template_directory_uri(); ?>/assets/svg/mypage.svg" alt="マイページ"
                                    class="mobile-icon">
                            </a>
                        </li>

                        <li class="mobile-nav-item">
                            <?php if (!empty($_SESSION['user_id'])): ?>
                            <a href="<?php echo esc_url(home_url('/logout')); ?>">
                                <img src="<?php echo get_template_directory_uri(); ?>/assets/svg/logout.svg" alt="ログアウト"
                                    class="mobile-icon">
                            </a>
                            <?php else: ?>
                            <a href="<?php echo esc_url(home_url('/kiin-login-member')); ?>">
                                <img src="<?php echo get_template_directory_uri(); ?>/assets/svg/login.svg" alt="ログイン"
                                    class="mobile-icon">
                            </a>
                            <?php endif; ?>
                        </li>

                     
                    </ul>
                </nav>
            </div>
        </header>




        <!-- 丸いメニュー枠のドロワー（右から“ふわっ”と登場） -->
        <aside id="site-drawer" class="site-drawer" aria-hidden="true">
            <div class="drawer-inner">
                <nav class="drawer-nav" aria-label="Global">
                    <ul class="drawer-menu">
                        <li><a href="<?php echo home_url('/'); ?>">MENUトップ</a></li>
                        <li><a href="<?php echo home_url('/course-catalog'); ?>">講座のご案内</a></li>
                        <li><a href="<?php echo home_url('/aboutus'); ?>">徽音塾について</a></li>
                        <li><a href="<?php echo home_url('/kiin-mypage'); ?>">マイページ</a></li>
                        <li><a href="<?php echo home_url('/aboutus/#sec5'); ?>">お問合せ</a></li>
                        <li><a href="<?php echo home_url('/aboutus/#sec4'); ?>">アクセス</a></li>
                        <li><a href="<?php echo home_url('/aboutus/#sec6'); ?>">個人情報の取り扱い</a></li>
                        <?php if ( ! empty($_SESSION['member_id']) ) : ?>
                            <li class="logout-link">
                                <a href="<?php echo home_url('/logout'); ?>">
                                    <img src="<?php echo get_template_directory_uri(); ?>/assets/img/logout-32.png"
                                        alt="ログアウト">
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>
        </aside>


<?php endif; ?>

        <!-- 背景の暗幕 -->
<div class="drawer-overlay" hidden></div>