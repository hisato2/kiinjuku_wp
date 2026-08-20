<?php
    add_filter('body_class', function($classes) {
        $classes[] = 'mypage-screen';
        return $classes;
    });

require_once __DIR__ . '/initialize.php';
$edit_year = $_SESSION['edit_year'];
?>

<?php




?>

<style>
</style>
<?php get_header(); ?>

<link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/css/back-to-top.css">

<style>
    .course-list-wrapper {
        margin-bottom: 0em;
    }
</style>
<div class="site-wrapper">
    <div class="kiin-container">
        <?php include get_template_directory() . '/templates/parts/mypage-nav.php'; ?>




            



    </div>
</div>

<div id="backToTop"><span>▲ 上に戻る</span></div>

<script>
    document.addEventListener("DOMContentLoaded", () => {
        const btn = document.getElementById("backToTop");
        if (!btn) return;
        window.addEventListener("scroll", () => {
            btn.style.display = (window.scrollY > 300) ? "block" : "none";
        });
        window.dispatchEvent(new Event("scroll"));
    });
</script>

<script>
    function confirmSubmit(form, label) {
        const ok = confirm('参加形式を「' + label + '」に変更します。よろしいですか？');
        if (!ok) {
            window.location.reload();
            return false;
        }
        form.submit();
        return true;
    }
</script>




<!--【STEP 2】JavaScriptで一部支払いの表示・合計計算を制御-->

<?php get_footer(); ?>