console.log('payment-ui.js loaded');
document.addEventListener("DOMContentLoaded", () => {

    const fullLink = document.getElementById("full-payment-link");
    const partialLink = document.getElementById("partial-payment-link");
    const partialSection = document.getElementById("partial-payment-section");
    const checkboxes = document.querySelectorAll(".course-checkbox");
    const totalDisplay = document.getElementById("partial-total");
    const form = document.getElementById("partial-payment-form");

    if (!form) return;

    const updateTotal = () => {
        let total = 0;
        checkboxes.forEach(box => {
            if (box.checked) {
                total += parseInt(box.dataset.fee || 0, 10);
            }
        });
        totalDisplay.textContent = total.toLocaleString();
    };

    const setPartialFlag = (value) => {
        let partialFlag = document.getElementById("is-partial-flag");
        if (!partialFlag) {
            partialFlag = document.createElement("input");
            partialFlag.type = "hidden";
            partialFlag.name = "is_partial_payment";
            partialFlag.id = "is-partial-flag";
            form.appendChild(partialFlag);
        }
        partialFlag.value = value;
    };

    fullLink?.addEventListener("click", (e) => {
        e.preventDefault();
        checkboxes.forEach(box => box.checked = true);
        setPartialFlag("0");
        updateTotal();
        partialSection.style.display = "block";
    });

    partialLink?.addEventListener("click", (e) => {
        e.preventDefault();
        checkboxes.forEach(box => box.checked = false);
        setPartialFlag("1");
        updateTotal();
        partialSection.style.display = "block";
    });

    checkboxes.forEach(cb => {
        cb.addEventListener("change", updateTotal);
    });

    form.addEventListener("submit", (e) => {
        const selected = form.querySelectorAll("input[type=checkbox]:checked");

        if (selected.length === 0) {
            e.preventDefault();
            alert("少なくとも1つの講座を選択してください。");
            return;
        }

        const partialFlag = document.getElementById("is-partial-flag");
        if (partialFlag?.value === "1") {
            if (!confirm("この内訳が事務局に通知されます。\nよろしいですか？")) {
                e.preventDefault();
                return;
            }
        }

        alert("請求書を作成します");
    });
});
