(function () {
    const receipt = document.getElementById("transferReceipt");
    if (!receipt) {
        return;
    }

    const closeReceipt = function () {
        receipt.hidden = true;
    };

    document.querySelectorAll(".team-seller__show").forEach(function (button) {
        button.addEventListener("click", function () {
            const amount = button.dataset.amount || "";

            document.getElementById("modal_to_user").textContent = button.dataset.recipient || "";
            document.getElementById("modal_from_user").textContent = button.dataset.agent || "";
            document.getElementById("modal_amount").textContent = amount;
            document.getElementById("modal_total").textContent = amount;
            document.getElementById("modal_status").textContent = button.dataset.status || "";
            document.getElementById("modal_created_on").textContent = button.dataset.sent || "";

            receipt.hidden = false;
        });
    });

    document.getElementById("transferReceiptClose").addEventListener("click", closeReceipt);
    document.getElementById("transferReceiptBackdrop").addEventListener("click", closeReceipt);
    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape" && !receipt.hidden) {
            closeReceipt();
        }
    });
})();
