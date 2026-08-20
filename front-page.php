<?php
/*
* Template Name: Front Page
/**
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

global $wpdb;
// 並び順
$orderBy = "date ASC, code ASC";
// 今年度（4/1〜翌年3/31）の範囲を自動算出
$year       = (int) date('Y');
$month      = (int) date('n');
$fiscalYear = ($month >= 4) ? $year : $year - 1;

$_SESSION['fiscal_Year'] = $fiscalYear;

$startDate = "{$fiscalYear}-04-01";
$endDate   = ($fiscalYear + 1) . "-03-31";

// SQL 実行
$query = "
    SELECT `year`,`code`,`title`,`date`,`course_format`,`lecture_time`,`speaker`,`status`
    FROM `courses`
    WHERE `date` BETWEEN %s AND %s
    ORDER BY {$orderBy}
";

// プレースホルダーに値を埋め込み
$prepared = $wpdb->prepare($query, $startDate, $endDate);

// DBから取得（連想配列）

/// =======================
// 講座データ配列
// =======================
$courses = $wpdb->get_results($prepared, ARRAY_A);
define('IS_FRONT_PAGE', true);
?>
<?php
get_header('front');
?>
<link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/css/back-to-top.css">
<!-- ヒーロー画像やコンテンツ -->
<div class="site-wrapper">
    <div>
        <!--  class="kiin-container" -->
        <!-- Hero Section -->
        <div class="hero-slider">
            <div class="slide active">
<!--                <img src="<?php echo get_template_directory_uri(); ?>/assets/img/frontpage/mainvisual/mainvisual.png" alt="メインビジュアル">-->
                <img src="<?php echo get_template_directory_uri(); ?>/assets/img/frontpage/mainvisual/top.webp" alt="メインビジュアル">
            </div>

            <!-- Hero Text -->
            <div class="hero-text">
                <p class="subtitle noto-font">お茶大女性リーダー育成塾</p>

                <div class="hero-ruby-title">
                    <div class="hero-ruby-wrap">
                        <span class="hero-ruby">き</span>
                        <span class="hero-kanji">徽</span>
                    </div>
                    <div class="hero-ruby-wrap">
                        <span class="hero-ruby">いん</span>
                        <span class="hero-kanji">音</span>
                    </div>
                    <div class="hero-ruby-wrap">
                        <span class="hero-ruby">じゅく</span>
                        <span class="hero-kanji">塾</span>
                    </div>
                </div>
            </div>

            <!-- Catchphrase -->




            <div class="hero-catchphrase kaku-font">
                <h1>まなぶ&emsp;<br>みがく&emsp;<br>つながる</h1>
            </div>
            <!-- </div>                                                                                                                                                                                                               -->

            <!-- Course Buttons -->
            <div class="course-buttons course-buttons-desktop">
                <div class="btn-with-img">
                    <a class="course-btn" href="<?php echo home_url('/aboutus'); ?>">
                        <span class="noto-font">徽音塾に<br>ついて</span>
                    </a>
                    <img class="btn-img" src="<?php echo get_template_directory_uri(); ?>/assets/img/btn2.png"
                        alt="徽音塾について">
                </div>

                <div class="btn-with-img">
                    <a class="course-btn noto-font" href="<?php echo home_url('/course-catalog'); ?>">
                        <span class="noto-font">開講講座<br>一覧</span>
                    </a>
                    <img class="btn-img" src="<?php echo get_template_directory_uri(); ?>/assets/img/btn1.png"
                        alt="講座のご案内">
                </div>
            </div>

            <div class="course-buttons course-buttons-desktop course-button-lastchild">
                <div class="btn-with-img">
                    <a class="course-btn noto-font course-btn-wide" href="<?php echo home_url('/signup-information') ?>">
                        <span class="noto-font">お申込みはこちら</span>
                    </a>
                    <img class="btn-img" src="<?php echo get_template_directory_uri(); ?>/assets/img/frontpage/arrow2.svg" alt="申込み案内">
                </div>






            </div>
        </div><!-- /.Hero.slide-->




        <div class="restart-btn-with-img">
            <a class="front-news-block__btn" href="<?php echo esc_url(home_url('/kiin-restart')) ?>">
                塾生の方で初めてご利用の際はパスワード設定をお願いします
            </a>
        </div>

        <div class="restart-btn-with-img">
            <a class="front-news-block__btn2" href="<?php echo esc_url(home_url('/signup-corporation-information')) ?>">
                法人・団体として申し込まれる方へのご案内
            </a>
        </div>





        <div class="course-buttons course-buttons-mobile">
            <div class="btn-with-img">
                <a class="course-btn" href="<?php echo home_url('/aboutus'); ?>">
                    <span class="noto-font">徽音塾に<br>ついて</span>
                </a>
                <img class="btn-img" src="<?php echo get_template_directory_uri(); ?>/assets/img/btn2.png"
                    alt="徽音塾について">
            </div>
            <div class="btn-with-img">
                <a class="course-btn noto-font" href="<?php echo home_url('/course-catalog') ?>">
                    <span class="noto-font">開講講座<br>一覧</span>
                </a>
                <img class="btn-img" src="<?php echo get_template_directory_uri(); ?>/assets/img/btn1.png" alt="講座のご案内">
            </div>

            <div class="btn-with-img">
                <a class="course-btn noto-font course-btn-wide" href="<?php echo home_url('/signup-information') ?>">
                    <span>お申込みはこちら</span>
                </a>
                <img class="btn-img" src="<?php echo get_template_directory_uri(); ?>/assets/img/frontpage/arrow2.svg" alt="申込み案内">
            </div>




        </div>


        <!-- メインコンテンツ -->
        <main class="front-pages">
            <span class="spacer-ss"></span>


            <!-- News Section -->

            <section class="front-news-block">
                <div class="front-news-block__wrapper">
                    <!-- 左メニュー -->


                    <div class="front-news-block__side">
                        <!-- 追加したバナー -->


                        <a href="<?php echo get_template_directory_uri(); ?>/assets/pdf/徽音塾2026パンフレット.pdf" class="front-news-block__btn banner-btn" target="_blank" rel="noopener noreferrer"> <img src="<?php echo get_template_directory_uri(); ?>/assets/img/banner2026.jpg" alt="徽音塾2026パンフレットはこちら" class="banner-img"></a>

                        <a href="<?php echo home_url('/brochures') ?>" class="text-center nav-link-custom">過去のパンフレット一覧</a>



                        <a href="<?php echo home_url('/course-catalog'); ?>" class="front-news-block__btn">
                            講座を選ぶ
                        </a>
                        <a href="<?php echo home_url('/kiin-mypage'); ?>" class="front-news-block__btn">
                            マイページ
                        </a>
                        <a href="<?php echo esc_url(home_url('/kiin-login-member')); ?>" class="front-news-block__btn">
                            ログイン
                        </a>

                        <a href="<?php echo esc_url(home_url('/forgot_password')); ?>" class="front-news-block__btn">
                            パスワードを忘れた方
                        </a>


                        <a href="http://www-w.cf.ocha.ac.jp/leader/kiin/" class="front-news-block__btn2" target="_blank">
                            過去の記事はこちらから
                        </a>

                    </div>







                    <!-- 右：ニュース -->
<!--

                    <div class="front-news-block__content">


                        <div class="front-news-block__header">
                            <h2>お知らせ</h2>
                        </div>

                        <ul class="news-list">
                            <?php
                            $recent_posts = wp_get_recent_posts([
                                'numberposts' => 10,
                                'post_status' => 'publish',
                            ]);
                            foreach ($recent_posts as $post):
                                $post_id   = $post['ID'];
                                $category  = get_the_category($post_id);
                                $cat_name  = ! empty($category) ? $category[0]->name : '未分類';
                                $post_date = get_the_date('Y年n月j日', $post_id);
                            ?>
                                <li class="news-item">
                                    <a href="<?php echo get_permalink($post_id); ?>" class="news-link">
                                        <span class="news-text">
                                            <span class="news-meta">
                                                <?php echo $post_date; ?>
                                            </span></br>
                                            <span class="news-title">
                                                <?php echo esc_html($post['post_title']); ?>
                                            </span>
                                        </span>
                                        <svg class="news-arrow-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="16" height="16">

                                            <polyline class="arrow-line" points="11.68 25.5 37.68 25.5 25.68 13.5" />
                                        </svg>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                </div>

                            -->





<div class="front-news-wrapper">
    <?php
    // カテゴリ名とブロックタイトルの定義（「お知らせ」に修正済み）
    $blocks = [
        'お知らせ' => ['お知らせ', '未分類'],
        '産学連携の取り組み or 新聞記事を掲載' => ['産学連携の取り組み or 新聞記事を掲載'],
        '塾生の声' => ['塾生の声'],
    ];

    foreach ($blocks as $block_title => $cat_names) :
        // カテゴリIDを取得
        $cat_ids = [];
        foreach ($cat_names as $name) {
            $cat = get_term_by('name', $name, 'category');
            if ($cat) {
                $cat_ids[] = $cat->term_id;
            }
        }
    ?>
        <div class="front-news-block__content" style="margin-bottom: 40px;">
            <div class="front-news-block__header">
                <h2><?php echo esc_html($block_title); ?></h2>
            </div>

            <ul class="news-list">
                <?php
                $args = [
                    'posts_per_page' => 10,
                    'post_status'    => 'publish',
                    'orderby'        => 'date',
                    'order'          => 'DESC'
                ];
                if (!empty($cat_ids)) {
                    $args['category__in'] = $cat_ids;
                } else {
                    $args['category__in'] = [0];
                }

                $query = new WP_Query($args);
                if ($query->have_posts()) :
                    while ($query->have_posts()) : $query->the_post();
                ?>
                        <li class="news-item">
                            <a href="<?php the_permalink(); ?>" class="news-link">
                                <span class="news-text">
                                    <span class="news-meta">
                                        <?php echo get_the_date('Y年n月j日'); ?>
                                    </span><br>
                                    <span class="news-title">
                                        <?php the_title(); ?>
                                    </span>
                                </span>
                                <svg class="news-arrow-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="16" height="16">
                                    <polyline class="arrow-line" points="11.68 25.5 37.68 25.5 25.68 13.5" />
                                </svg>
                            </a>
                        </li>
                <?php
                    endwhile;
                    wp_reset_postdata();
                else :
                    echo '<li class="news-item">投稿はありません。</li>';
                endif;
                ?>
            </ul>


            <!-- ★ここに「もっと見る」ボタンを追加★ -->
            <div class="news-more" style="margin-top: 10px; text-align: right;">
                <a href="<?php echo get_category_link($cat_ids[0]); ?>" style="text-decoration: none; color: #555; font-size: 0.9em;">
                    過去の<?php echo esc_html($block_title); ?>一覧へ ＞
                </a>
            </div>
            
        </div>



<!-- ★ここに追加してください★ -->
        <hr style="border: 0; border-top: 1px solid #ccc; margin: 40px 0;">

    <?php endforeach; ?>
</div>









                </div>
            </section>
        </main>

        <div class="drawer-overlay" hidden></div>
    </div><!-- /.site-wrapper -->



    <!-- トップへ戻るボタン -->
    <div id="backToTop">
        <span>▲ 上に戻る</span>
    </div>




    <!-- JavaScript -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const slides = document.querySelectorAll(".hero-slider .slide");
            let current = 0;

            if (slides.length > 0) {
                slides[current].classList.add("active");
                setInterval(() => {
                    slides[current].classList.remove("active");
                    current = (current + 1) % slides.length;
                    slides[current].classList.add("active");
                }, 6000);
            }
        });
    </script>


    <?php get_footer('front'); ?>