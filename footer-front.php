<script>

(function () {
  const hb = document.querySelector('.front-nav-hamburger');
  const drawer = document.getElementById('site-drawer');
  const overlay = document.querySelector('.drawer-overlay');
  const menuIcon = hb.querySelector('.menu-icon');
  const closeIcon = hb.querySelector('.close-icon');

  if (!hb || !drawer || !overlay || !menuIcon || !closeIcon) return;

  const open = () => {
    hb.classList.add('is-active');
    hb.setAttribute('aria-expanded', 'true');
    drawer.setAttribute('aria-hidden', 'false');
    overlay.hidden = false;
    overlay.classList.add('active');
    document.documentElement.style.overflow = 'hidden';

    // ▼ アイコン切り替え
    menuIcon.style.display = 'none';
    closeIcon.style.display = 'block';
  };

  const close = () => {
    hb.classList.remove('is-active');
    hb.setAttribute('aria-expanded', 'false');
    drawer.setAttribute('aria-hidden', 'true');
    overlay.classList.remove('active');
    overlay.hidden = true;
    document.documentElement.style.overflow = '';

    // ▼ アイコン切り替え
    menuIcon.style.display = 'block';
    closeIcon.style.display = 'none';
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

  drawer.addEventListener('click', (e) => {
    if (e.target.closest('a')) close();
  });

  document.addEventListener('click', (e) => {
    if (!e.target.closest('.nav-hamburger') && drawer.getAttribute('aria-hidden') === 'false') close();
  });
})();


</script>

<footer class="front-site-footer">
  <div class="front-footer-buttons">
    <div class="front-footer-buttons-top">


      <a href="https://x.com/kiinjuku" class="kiin-btn kiin-btn--secondary kiin-btn--slide" target="_blank">

        <span class="kiin-btn__label">徽音塾公式</span>

        <span class="kiin-btn__icon">
          <svg viewBox="0 0 24 24" aria-hidden="true">
          <path d="M12.6.75h2.454l-5.36 6.142L16 15.25h-4.937l-3.867-5.07-4.425 5.07H.316l5.733-6.57L0 .75h5.063l3.495 4.633L12.601.75Zm-.86 13.028h1.36L4.323 2.145H2.865z"/>
          </svg>
        </span>
      </a>
    
    
      <a href="https://www.cf.ocha.ac.jp/igl/" class="kiin-btn kiin-btn--secondary kiin-btn--slide" target="_blank">グローバルリーダーシップ研究所</a>
      <a href="https://sites.google.com/view/kiin-og/" class="kiin-btn kiin-btn--secondary kiin-btn--slide"" target="_blank">徽音塾OG会</a>
    </div>

    <div class="front-footer-bottom-row">
      <div class="front-footer-links-bottom">
        <a href="<?php echo esc_url(home_url('/aboutus/#sec5')); ?>" class="front-footer-link">お問合せ</a>
        <a href="<?php echo esc_url(home_url('/aboutus/sec6')); ?>" class="front-footer-link">個人情報の取り扱いについて</a>
      </div>


      <div class="front-footer-copy-wrapper">
        <p class="front-footer-copy">&copy; <?php echo date('Y'); ?> Ochanomizu University All Rights Reserved.</p>
      </div>
    </div>
  </div>
</footer>

<?php wp_footer(); ?>

</div> <!-- .site-wrapper の閉じタグ -->
</body>

</html>