document.addEventListener("DOMContentLoaded", function () {



    console.log("kiin-admin-role-update.js 読み込みOK");


    const btn = document.querySelector(".kiin-update-admin");

    if (!btn) return;

    btn.addEventListener("click", function () {

        const user = this.dataset.user;

        const role = document.querySelector("input[name='admin_role']:checked").value;

        const fd = new FormData();




        fd.append("action", "kiin_update_admin_role");
        fd.append("user_id", user);
        fd.append("role", role);

        fetch(kiin_ajax.ajaxurl, {
            method: "POST",
            body: fd
        })
            .then(res => res.json())
            .then(data => {

                if (data.success) {

                    if (role === "Yes") {
                        alert("管理者にしました");
                    } else {
                        alert("一般にしました");
                    }

                } else {

                    alert("更新失敗");

                }

            });

    });

});

function toggleCorporateField(show) {

    const field = document.getElementById("corporate_info_field");

    if (!field) return;

    field.style.display = show ? "block" : "none";
}


document.addEventListener("DOMContentLoaded", function () {

    const participationBtn = document.querySelector(".kiin-update-participation");

    console.log("participationBtn:", participationBtn);

    if (!participationBtn) return;

    participationBtn.addEventListener("click", function () {

        console.log("受講区分更新クリック");

        const user = this.dataset.user;

        const participationType = document.querySelector("input[name='participation_type']:checked").value;

        const corporateCodeField = document.getElementById("corporate_code");

        const corporateCode = corporateCodeField ? corporateCodeField.value : "";

        console.log("user:", user);
        console.log("participationType:", participationType);
        console.log("corporateCode:", corporateCode);

        const fd = new FormData();

        fd.append("action", "kiin_update_participation_type");
        fd.append("user_id", user);
        fd.append("participation_type", participationType);
        fd.append("corporate_code", corporateCode);

        fetch(kiin_ajax.ajaxurl, {
            method: "POST",
            body: fd
        })
            .then(res => res.json())
            .then(data => {

                console.log("participation ajax:", data);

                if (data.success) {

                    alert("受講区分を更新しました");

                } else {

                    alert("更新失敗");

                }

            });


    });

});

document.addEventListener("DOMContentLoaded", function () {

    const alumniBtn = document.querySelector(".kiin-update-alumni");

    console.log("alumniBtn:", alumniBtn);

    if (!alumniBtn) return;

    alumniBtn.addEventListener("click", function () {

        const user = this.dataset.user;

        const alumni = document.querySelector("input[name='is_alumni']:checked").value;

        console.log("user:", user);
        console.log("is_alumni:", alumni);

        const fd = new FormData();

        fd.append("action", "kiin_update_alumni");
        fd.append("user_id", user);
        fd.append("is_alumni", alumni);

        fetch(kiin_ajax.ajaxurl, {
            method: "POST",
            body: fd
        })
        .then(res => res.json())
        .then(data => {

            console.log("alumni ajax:", data);

            if (data.success) {

                alert("本学生区分を更新しました");

            } else {

                alert("更新失敗");

            }

        });

    });

});