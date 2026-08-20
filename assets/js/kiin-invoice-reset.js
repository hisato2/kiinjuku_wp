document.addEventListener("DOMContentLoaded", function () {

    const btns = document.querySelectorAll(".kiin-invoice-reset");

    if (!btns.length) return;

    btns.forEach(function (btn) {

        btn.addEventListener("click", function () {

            if (!confirm("請求書・領収書リンクをすべて削除します。よろしいですか？")) {
                return;
            }

            const corporation_code = this.dataset.course;

            /* =========================================================
             * ★ ① 法人・団体コードを保存（最重要）
             * ========================================================= */
            localStorage.setItem("selected_corporation_code", corporation_code);

            const fd = new FormData();

            fd.append("action", "kiin_reset_invoice_links");
            fd.append("corp_code", corporation_code);

            fetch(kiin_ajax.ajaxurl, {
                method: "POST",
                body: fd
            })
            .then(res => res.json())
            .then(data => {

                console.log("reset response:", data);

                if (data.success) {

                 
                    /* =========================================================
                     * ★ ② DOM操作せずリロード
                     * ========================================================= */
                    location.reload();

                } else {

                    console.log("reset error response:", data);
                    alert(data.data?.message || "削除失敗");

                }

            })
            .catch(err => {
                console.error("❌ reset error:", err);
                alert("通信エラー");
            });

        });

    });


    /* =========================================================
     * ★ ③ リロード後の復元処理
     * ========================================================= */
    const savedCorp = localStorage.getItem("selected_corporation_code");

    if (savedCorp) {

        console.log("復元する法人・団体コード:", savedCorp);

        /* =========================================================
         * ★ ④ 対象ボタンを特定
         * ========================================================= */
        const targetBtn = document.querySelector(
            '.kiin-invoice-reset[data-course="' + savedCorp + '"]'
        );

        if (targetBtn) {

            const corpBlock = targetBtn.closest(".corp-block");

            if (corpBlock) {

                /* =========================================================
                 * ★ ⑤ 表示状態にする（UIに応じて調整）
                 * ========================================================= */
                corpBlock.style.display = "block";

                /* スクロール 
                corpBlock.scrollIntoView({
                    behavior: "smooth",
                    block: "start"
                });*/

            }

        } else {
            console.warn("対象法人が見つからない:", savedCorp);
        }

        /* =========================================================
         * ★ ⑥ 復元後は削除（超重要）
         * ========================================================= */
 /*       localStorage.removeItem("selected_corporation_code");*/
    }

});