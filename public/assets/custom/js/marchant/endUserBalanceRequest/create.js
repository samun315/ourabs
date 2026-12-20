(function () {
    const form = document.getElementById("giftForm");
    if (!form) {
        return;
    }

    const minAmount = 10;
    const maxAmount = 40000;
    const balance = Number(form.dataset.balance || 0);
    const cards = Array.from(form.querySelectorAll(".gift-card"));
    const extraCards = cards.filter((card) => card.classList.contains("gift-card--extra"));
    const moreButton = document.getElementById("giftMore");
    const amountInput = document.getElementById("diamond_amount");
    const qtyValue = document.getElementById("qtyValue");
    const priceValue = document.getElementById("priceValue");
    const minusButton = document.getElementById("qtyMinus");
    const plusButton = document.getElementById("qtyPlus");
    const imoInput = document.getElementById("kt_imo_id");
    const openButton = document.getElementById("giftOpenConfirm");
    const modal = document.getElementById("giftModal");
    const modalAmount = document.getElementById("giftModalAmount");
    const modalId = document.getElementById("giftModalId");
    const modalCancel = document.getElementById("giftModalCancel");
    const modalConfirm = document.getElementById("giftModalConfirm");
    const modalBackdrop = document.getElementById("giftModalBackdrop");

    const ceiling = Math.max(1, Math.min(maxAmount, balance > 0 ? Math.floor(balance) : maxAmount));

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
        const selected = cards.find((card) => card.classList.contains("gift-card--selected"));
        if (selected && selected.classList.contains("gift-card--extra")) {
            extraCards.forEach((card) => {
                card.hidden = false;
            });
            if (moreButton) {
                moreButton.dataset.open = "true";
                moreButton.textContent = "Less";
            }
        }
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

    if (moreButton) {
        moreButton.addEventListener("click", function () {
            const open = moreButton.dataset.open === "true";
            extraCards.forEach((card) => {
                card.hidden = open;
            });
            moreButton.dataset.open = open ? "false" : "true";
            moreButton.textContent = open ? "More" : "Less";
        });
    }

    imoInput.addEventListener("input", function () {
        imoInput.value = imoInput.value.replace(/[^0-9+]/g, "");
    });

    function readyToConfirm() {
        const imo = imoInput.value.trim();
        const amount = Number(amountInput.value);

        if (!imo) {
            imoInput.focus();
            notify("Enter an ID or phone number.");
            return false;
        }

        if (amount < minAmount || amount > maxAmount) {
            notify("Amount must be between 10 and 40000.");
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
        modalId.textContent = imoInput.value.trim();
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

    render(currentAmount() || minAmount);
})();
