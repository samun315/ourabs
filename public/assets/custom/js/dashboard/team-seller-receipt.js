(function () {
    const modal = document.getElementById("transferSuccessModal");
    if (!modal) {
        return;
    }

    function closeModal() {
        modal.hidden = true;
    }

    document.getElementById("transferSuccessClose")?.addEventListener("click", closeModal);
    document.getElementById("transferSuccessBackdrop")?.addEventListener("click", closeModal);
    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape" && !modal.hidden) {
            closeModal();
        }
    });
})();
