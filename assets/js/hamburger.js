document.addEventListener("DOMContentLoaded", function () {
  const hamburger = document.querySelector(".hamburger");
  const spNav = document.querySelector(".sp-nav");
  const overlay = document.querySelector(".menu-overlay");

  if (hamburger && spNav && overlay) {
    hamburger.addEventListener("click", function () {
      hamburger.classList.toggle("active");
      spNav.classList.toggle("open");
      overlay.classList.toggle("active");
    });

    overlay.addEventListener("click", function () {
      hamburger.classList.remove("active");
      spNav.classList.remove("open");
      overlay.classList.remove("active");
    });
  }
});
