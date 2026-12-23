(function () {
    const form = document.getElementById("giftForm");
    if (!form) {
        return;
    }

    const recipient = form.dataset.recipient || "";
    const typeSelect = document.getElementById("adjustType");
    const typeField = document.getElementById("adjustTypeField");
    const typeButton = document.getElementById("adjustTypeButton");
    const typeLabel = document.getElementById("adjustTypeLabel");
    const typeMenu = document.getElementById("adjustTypeMenu");
    const typeOptions = Array.from(document.querySelectorAll(".gift-type__option"));
    const modalType = document.getElementById("giftModalType");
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

    function notify(message) {
        if (window.toastr) {
            window.toastr.error(message, "Error!");
            return;
        }
        window.alert(message);
    }

    function cleanAmount(value) {
        const cleaned = String(value).replace(/[^0-9.]/g, "");
        const parts = cleaned.split(".");
        return parts.length > 1 ? parts[0] + "." + parts.slice(1).join("") : cleaned;
    }

    function currentAmount() {
        return Number(cleanAmount(qtyValue.value) || 0);
    }

    function formatAmount(amount) {
        return amount.toLocaleString("en-US", { maximumFractionDigits: 3 });
    }

    function render(amount) {
        const next = Math.max(0, amount);
        qtyValue.value = next > 0 ? String(next) : "";
        amountInput.value = qtyValue.value;
        priceValue.textContent = next > 0 ? formatAmount(next) : "0";
        minusButton.disabled = next <= 1;
        plusButton.disabled = false;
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
        const cleaned = cleanAmount(qtyValue.value);
        qtyValue.value = cleaned;
        const amount = Number(cleaned || 0);
        amountInput.value = cleaned;
        priceValue.textContent = amount > 0 ? formatAmount(amount) : "0";
        minusButton.disabled = amount <= 1;
        cards.forEach((card) => {
            card.classList.toggle("gift-card--selected", Number(card.dataset.amount) === amount);
        });
    });

    qtyValue.addEventListener("blur", function () {
        render(currentAmount() || 1);
    });

    function readyToConfirm() {
        const amount = Number(amountInput.value);

        if (!(amount > 0)) {
            notify("Enter an amount.");
            return false;
        }

        return true;
    }

    function closeTypeMenu() {
        typeMenu.hidden = true;
        typeField.classList.remove("is-open");
        typeButton.setAttribute("aria-expanded", "false");
    }

    function setType(value) {
        const next = value === "minus" ? "minus" : "add";
        typeSelect.value = next;
        typeLabel.textContent = next === "minus" ? "Minus" : "Plus";
        typeOptions.forEach((option) => {
            option.classList.toggle("is-selected", option.dataset.value === next);
        });
        closeTypeMenu();
    }

    typeButton.addEventListener("click", function () {
        const open = typeMenu.hidden;
        typeMenu.hidden = !open;
        typeField.classList.toggle("is-open", open);
        typeButton.setAttribute("aria-expanded", open ? "true" : "false");
    });

    typeOptions.forEach((option) => {
        option.addEventListener("click", function () {
            setType(option.dataset.value);
        });
    });

    document.addEventListener("click", function (event) {
        if (!typeField.contains(event.target)) {
            closeTypeMenu();
        }
    });

    function closeModal() {
        modal.hidden = true;
    }

    openButton.addEventListener("click", function () {
        if (!readyToConfirm()) {
            return;
        }

        modalAmount.textContent = formatAmount(Number(amountInput.value));
        modalType.textContent = typeSelect.value === "minus" ? "Minus" : "Plus";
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
        if (event.key === "Escape" && !typeMenu.hidden) {
            closeTypeMenu();
            return;
        }

        if (event.key === "Escape" && !modal.hidden) {
            closeModal();
        }
    });

    render(currentAmount() || Number(amountInput.value) || 1);
})();
