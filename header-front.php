<!DOCTYPE html>
<html <?php language_attributes(); ?>>



    
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">



    <title>女性リーダー育成塾「徽音塾」｜お茶の水女子大学</title>
    <meta name="description" itemprop="description" content="徽音塾は、お茶の水女子大学が運営する女性リーダー育成塾です。キャリア形成やマネジメント力向上を目指す女性を対象に、多彩な講座を提供しています。" />
    <meta name="keywords" itemprop="keywords" content="徽音塾,女性リーダー,育成塾" />



    <?php wp_head(); ?>
</head>

<body <?php body_class();  ?>>
    <div class="site-wrapper">
        <!-- サイト全体のラッパー -->
        <header class="front-top-header">
            <!-- ナビゲーション（右上に白背景で重ねる） -->
           
            
<!-- 右上ナビゲーションとロゴ -->
<div class="front-floating-area">

    <nav class="front-universal-nav" aria-label="Main">
        <ul class="front-nav-list">

            <!-- Login / User -->
            <li class="front-nav-item vertical-nav">
                <?php if (!empty($_SESSION['user_id'])): ?>

                    <a class="front-nav-link vertical-link"
                       href="<?php echo esc_url(home_url('/kiin-mypage')); ?>">

                        <img src="<?php echo get_template_directory_uri(); ?>/assets/svg/front-mypage.svg"
                             alt="マイページ"
                             class="front-icon-img">

                        <span class="front-icon-text">マイページ</span>
                    </a>

                <?php else: ?>

                    <a class="front-nav-link vertical-link"
                       href="<?php echo esc_url(home_url('/kiin-login-member')); ?>">

                        <img src="<?php echo get_template_directory_uri(); ?>/assets/svg/front-login.svg"
                             alt="ログイン"
                             class="front-icon-img">

                        <span class="front-icon-text">ログイン</span>
                    </a>

                <?php endif; ?>
            </li>

            <!-- Hamburger -->
            <li class="front-nav-item vertical-nav">
                <a href="javascript:void(0);"
                   class="front-nav-hamburger vertical-link"
                   aria-label="メニューを開閉"
                   aria-expanded="false"
                   aria-controls="front-site-drawer"
                   id="front-menu-toggle">

                    <img src="<?php echo get_template_directory_uri(); ?>/assets/svg/front-menu.svg"
                         alt="MENU"
                         class="front-icon-img front-menu-icon">

                    <img src="<?php echo get_template_directory_uri(); ?>/assets/svg/front-close.svg"
                         alt="CLOSE"
                         class="front-icon-img front-close-icon"
                         style="display: none;">

                    <div class="text-shift-up-3">
                        <span class="front-icon-text">MENU</span>
                    </div>
                </a>
            </li>

        </ul>
    </nav>

    <div class="front-nav-logo">
        <img src="<?php echo get_template_directory_uri(); ?>/assets/img/frontpage/mainvisual/logo.webp"
             alt="徽音塾">
    </div>

</div>

        </header>

        <!-- ドロワーメニュー Drawer Menu -->
        <aside id="front-site-drawer" class="front-site-drawer" aria-hidden="true">
            <div class="front-drawer-inner">
                <nav class="front-drawer-nav" aria-label="Global">
                    <ul class="front-drawer-menu">
                        <li><a href="<?php echo home_url('/'); ?>">MENUトップ</a></li>
                        <li><a href="<?php echo home_url('/course-catalog'); ?>">講座のご案内</a></li>
                        <li><a href="<?php echo home_url('/aboutus'); ?>">徽音塾について</a></li>
                        <li><a href="<?php echo home_url('/kiin-mypage'); ?>">マイページ</a></li>
                        <li><a href="<?php echo home_url('/aboutus/#sec5'); ?>">お問合せ</a></li>
                        <li><a href="<?php echo home_url('/aboutus/#sec4'); ?>">アクセス</a></li>
                        <li><a href="<?php echo home_url('/aboutus/#sec6'); ?>">個人情報の取り扱い</a></li>
                        <?php if (! empty($_SESSION['member_id'])) : ?>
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
        <div class="drawer-overlay" hidden></div>