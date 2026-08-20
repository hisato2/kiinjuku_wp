document.addEventListener("DOMContentLoaded", () => {
  const btn = document.getElementById("backToTop");

  // ★ ボタンが存在しない場合は処理を終了（エラー回避）
  if (!btn) {
    console.warn("⚠ backToTop ボタンが存在しません");
    return;
  }

  // スクロールイベント（windowに設定）
  window.addEventListener("scroll", () => {
    const position = window.scrollY || document.documentElement.scrollTop;

    if (position > 300) {
      btn.style.display = "block";
    } else {
      btn.style.display = "none";
    }
  });

  // 上に戻るクリックイベント
  btn.addEventListener("click", () => {
    window.scrollTo({ top: 0, behavior: "smooth" });
  });

  // 初期表示チェック（読み込み時）
  const initialScroll = window.scrollY || document.documentElement.scrollTop;
  btn.style.display = initialScroll > 300 ? "block" : "none";
});
