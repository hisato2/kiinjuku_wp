<?php
/**
 * Template Name: パンフレット一覧
 */
get_header();
?>

<style>
.brochure-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
}

.brochure-item {
    text-align: center;
}

.brochure-item img {
    width: 100%;
    height: auto;
    border-radius: 6px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    transition: transform 0.2s ease;
}

.brochure-item img:hover {
    transform: translateY(-4px);
}

.brochure-title {
    margin-top: 8px;
    font-size: 0.9rem;
}

/* スマホ対応 */
@media (max-width: 768px) {
    .brochure-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}
</style>

<link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/css/back-to-top.css">

<div class="site-wrapper">
    <div class="kiin-container">
        <main>

        <?php
        include get_template_directory() . '/templates/parts/aboutus-nav.php';
?>

            <h2>パンフレット一覧</h2>
            <span class="spacer-sm"></span>

            <div class="brochure-grid">

       <?php
for ($year = 2025; $year >= 2014; $year--) {

    $pdf = get_template_directory_uri() . "/assets/pdf/{$year}_kiin_pamphlet.pdf";
    $img = get_template_directory_uri() . "/assets/pdf/{$year}_kiin_pamphlet.png";
    ?>
    <div class="brochure-item">
        <a href="<?php echo esc_url($pdf); ?>" target="_blank">
            <img src="<?php echo esc_url($img); ?>" alt="<?php echo esc_attr($year); ?>パンフレット">
        </a>
        <div class="brochure-title">
            <?php echo esc_html($year); ?>年
        </div>
    </div>
<?php } ?>
            </div>

            <span class="spacer-lg"></span>

        </main>
    </div>
</div>

<!-- トップへ戻るボタン -->
<div id="backToTop">
    <span>▲ 上に戻る</span>
</div>

<script>
document.addEventListener("DOMContentLoaded", () => {
    const btn = document.getElementById("backToTop");

    if (!btn) return;

    window.addEventListener("scroll", () => {
        if (window.scrollY > 300) {
            btn.style.display = "block";
        } else {
            btn.style.display = "none";
        }
    });

    window.dispatchEvent(new Event("scroll"));
});
</script>

<?php get_footer(); ?>
