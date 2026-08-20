<script>
(function() {

    const hb = document.querySelector('.nav-hamburger');
    
    const drawer = document.getElementById('site-drawer');

    const overlay = document.querySelector('.drawer-overlay');
    if (!hb || !drawer || !overlay) return;

    const open = () => {
        hb.classList.add('is-active');
        hb.setAttribute('aria-expanded', 'true');
        drawer.setAttribute('aria-hidden', 'false');
        overlay.hidden = false;
        overlay.classList.add('active');
        document.documentElement.style.overflow = 'hidden';
    };
    const close = () => {
        hb.classList.remove('is-active');
        hb.setAttribute('aria-expanded', 'false');
        drawer.setAttribute('aria-hidden', 'true');
        overlay.classList.remove('active');
        overlay.hidden = true;
        document.documentElement.style.overflow = '';
    };
    const toggle = () => (drawer.getAttribute('aria-hidden') === 'false') ? close() : open();

    hb.addEventListener('click', (e) => {
        e.stopPropagation();
        toggle();
    });
    overlay.addEventListener('click', close);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') close();
    });
    // ドロワー内リンククリックで閉じる
    drawer.addEventListener('click', (e) => {
        if (e.target.closest('a')) close();
    });
    
    
    // 外側クリックで閉じる
/*    document.addEventListener('click', (e) => {
        if (!e.target.closest('.nav-hamburger') && drawer.getAttribute('aria-hidden') === 'false') close();
    });*/



})();
</script>



<script>
function isFullWidthKatakana(str) {
    return /^[\u30A0-\u30FF\u3000ー]+$/.test(str);
}

document.querySelectorAll('input[name$="_kana"]').forEach(input => {
    input.addEventListener('input', () => {
        const errorElement = document.getElementById('kiin-error-' + input.name);
        if (!isFullWidthKatakana(input.value)) {
            errorElement.textContent = '全角カタカナで入力してください。';
            errorElement.style.display = 'block';
        } else {
            errorElement.textContent = '';
            errorElement.style.display = 'none';
        }
    });
});
</script>



<footer class="site-footer">
    <div> <!--  class="kiin-container" -->

        <div class="footer-buttons">
            <!-- 上段リンク：縦並びの丸ボタン -->
            <div class="footer-buttons-top">
                <a href="https://x.com/kiinjuku" class="footer-btn" target="_blank">
                    徽音塾公式
                    <svg class="x-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M12.6.75h2.454l-5.36 6.142L16 15.25h-4.937l-3.867-5.07-4.425 5.07H.316l5.733-6.57L0 .75h5.063l3.495 4.633L12.601.75Zm-.86 13.028h1.36L4.323 2.145H2.865z" />
                    </svg>
                </a>
                <a href="https://www.cf.ocha.ac.jp/igl/" class="footer-btn" target="_blank">グローバルリーダーシップ研究所</a>
                <a href="https://sites.google.com/view/kiin-og/" class="footer-btn" target="_blank">徽音塾OG会</a>
            </div>

            <!-- 下段リンク -->
            <div class="footer-links">
                <a href="<?php echo esc_url(home_url('/aboutus/#sec5')); ?>">お問合せ</a>
                <a href="<?php echo esc_url(home_url('/aboutus/#sec6')); ?>">個人情報の取り扱いについて</a>
            </div>

            <p class="footer-copy">&copy; <?php echo date('Y'); ?> Ochanomizu University KIINJUKU All Rights Reserved.</p>
        </div>
    </div>
</footer>


<?php wp_footer(); ?>

</div> <!-- .site-wrapper の閉じタグ -->



<?php 

    if (!empty($GLOBALS['debug_output'])) {
        echo '<div style="background:#ffe; border:1px solid #fc0; padding:16px; margin:20px;">';
        echo '<h3 style="margin-top:0;">🛠 デバッグ情報</h3>';
        foreach ($GLOBALS['debug_output'] as $item) {
        echo '<strong>' . esc_html($item['label']) . ':</strong>';
        echo '<pre>>>' . print_r($item['value'], true) . '<<</pre>';
        }
        echo '</div><br><br>';
    }

 ?>

</body>



</html>