(function () {
    const form = document.getElementById("giftForm");
    if (!form) {
        return;
    }

    const minAmount = 1;
    const balance = Number(form.dataset.balance || 0);
    const recipient = form.dataset.recipient || "";
    const cards = Array.from(form.querySelectorAll(".gift-card"));
    const amountInput = document.getElementById("diamond_amount");
    const qtyValue = document.getElementById("qtyValue");
    const priceValue = document.getElementById("priceValue");
    const minusButton = document.getElementById("qtyMinus");
    const plusButton = document.getElementById("qtyPlus");
    const openButton = document.getElementById("giftOpenConfirm");
    const modal = document.getElementById("giftModal");
    const modalAmount = document.getElementById("giftModalAmount");
    const modalId = document.getElementById("giftModalId");
    const modalCancel = document.getElementById("giftModalCancel");
    const modalConfirm = document.getElementById("giftModalConfirm");
    const modalBackdrop = document.getElementById("giftModalBackdrop");
    const ceiling = Math.max(1, balance > 0 ? Math.floor(balance) : 1);

    function notify(message) {
        if (window.toastr) {
            window.toastr.error(message, "Error!");
            return;
        }
        window.alert(message);
    }

    function currentAmount() {
        return Number(String(qtyValue.value).replace(/\D/g, "") || 0);
    }

    function render(amount) {
        const next = Math.min(Math.max(0, amount), ceiling);
        qtyValue.value = next > 0 ? String(next) : "";
        amountInput.value = qtyValue.value;
        priceValue.textContent = next > 0 ? next.toLocaleString("en-US") : "0";
        minusButton.disabled = next <= 1;
        plusButton.disabled = next >= ceiling;
        cards.forEach((card) => {
            card.classList.toggle("gift-card--selected", Number(card.dataset.amount) === next);
        });
    }

    cards.forEach((card) => {
        card.addEventListener("click", function () {
            render(Number(card.dataset.amount));
        });
    });

    minusButton.addEventListener("click", function () {
        render(Math.max(1, currentAmount() - 1));
    });

    plusButton.addEventListener("click", function () {
        render(currentAmount() + 1);
    });

    qtyValue.addEventListener("input", function () {
        const digits = qtyValue.value.replace(/\D/g, "");
        const amount = Math.min(Number(digits || 0), ceiling);
        qtyValue.value = digits === "" ? "" : String(amount);
        amountInput.value = qtyValue.value;
        priceValue.textContent = amount > 0 ? amount.toLocaleString("en-US") : "0";
        minusButton.disabled = amount <= 1;
        plusButton.disabled = amount >= ceiling;
        cards.forEach((card) => {
            card.classList.toggle("gift-card--selected", Number(card.dataset.amount) === amount);
        });
    });

    qtyValue.addEventListener("blur", function () {
        render(currentAmount() || 1);
    });

    function readyToConfirm() {
        const amount = Number(amountInput.value);

        if (amount < minAmount) {
            notify("Enter an amount.");
            return false;
        }

        if (amount > balance) {
            notify("You have insufficient balance to your account");
            return false;
        }

        return true;
    }

    function closeModal() {
        modal.hidden = true;
    }

    openButton.addEventListener("click", function () {
        if (!readyToConfirm()) {
            return;
        }

        modalAmount.textContent = Number(amountInput.value).toLocaleString("en-US");
        modalId.textContent = recipient;
        modal.hidden = false;
    });

    modalCancel.addEventListener("click", closeModal);
    modalBackdrop.addEventListener("click", closeModal);

    modalConfirm.addEventListener("click", function () {
        if (!readyToConfirm()) {
            closeModal();
            return;
        }

        form.submit();
    });

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape" && !modal.hidden) {
            closeModal();
        }
    });

    render(currentAmount() || Number(amountInput.value) || minAmount);
})();
