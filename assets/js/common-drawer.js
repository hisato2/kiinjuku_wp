window.addEventListener("DOMContentLoaded", function () {
  const hb = document.querySelector('.nav-hamburger-mobile') || this.document.querySelector('.nav-hamburger');
  const drawer = document.getElementById('site-drawer');
  const overlay = document.querySelector('.drawer-overlay');

  if (!hb || !drawer || !overlay) {
    console.warn("ハンバーガー要素が見つかりません");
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
    if (
      !e.target.closest('.nav-hamburger') &&
      !e.target.closest('.nav-hamburger-mobile') &&
      drawer.getAttribute('aria-hidden') === 'false'
    ) close();
  });
});

