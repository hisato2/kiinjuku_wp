window.addEventListener("DOMContentLoaded", function() {
  const hb = document.querySelector('.front-nav-hamburger');
  const drawer = document.getElementById('front-site-drawer'); // fixed
  const overlay = document.querySelector('.drawer-overlay');   // fixed

  if (!hb || !drawer || !overlay) {
    console.warn("Front ハンバーガー要素が見つかりません");
    return;
  }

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

  const toggle = () =>
    (drawer.getAttribute('aria-hidden') === 'false') ? close() : open();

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
    if (!e.target.closest('.front-nav-hamburger') &&
        drawer.getAttribute('aria-hidden') === 'false') {
      close();
    }
  });
});