document.addEventListener('DOMContentLoaded', function () {
  console.log('✅ スムーススクロールJS起動');

  document
    .querySelectorAll(
      '.internal-menu a[href*="#"], .internal-menu2 a[href*="#"]'
    )
    .forEach(link => {

      const href = link.getAttribute('href');
      if (!href) return;

      const url = new URL(href, window.location.origin); 
      const targetId = url.hash.substring(1);
      const linkPath = url.pathname.replace(/\/+$/, '');
      const currentPath = window.location.pathname.replace(/\/+$/, '');

      if (!targetId) return;

      // ✅ 同一ページ または # 始まりのみ許可
      if (linkPath === currentPath || href.startsWith('#')) {
        console.log('🎯 スムーススクロール対象リンク検出:', href);

        link.addEventListener('click', function (e) {
          e.preventDefault();

          const target = document.getElementById(targetId);
          if (target) {
            console.log('📍 スクロール先要素:', target);

            // ✅ CSS側の scroll-margin-top を効かせるために scrollIntoView を使用
            target.scrollIntoView({
              behavior: 'smooth',
              block: 'start'
            });

          } else {
            console.warn('⚠️ 対象のIDが見つかりません:', targetId);
          }
        });

      } else {
        console.log('⛔ 別ページリンクのためスキップ:', href);
      }
    });
});
