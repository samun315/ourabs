(function () {
    const form = document.getElementById("giftForm");
    if (!form) {
        return;
    }

    const minAmount = 10;
    const maxAmount = 40000;
    const balance = Number(form.dataset.balance || 0);
    const cards = Array.from(form.querySelectorAll(".gift-card"));
    const amountInput = document.getElementById("diamond_amount");
    const qtyValue = document.getElementById("qtyValue");
    const priceValue = document.getElementById("priceValue");
    const minusButton = document.getElementById("qtyMinus");
    const plusButton = document.getElementById("qtyPlus");
    const imoInput = document.getElementById("kt_imo_id");
    const methodButton = document.getElementById("giftLookupMethod");
    const methodLabel = document.getElementById("giftLookupMethodLabel");
    const methodSheet = document.getElementById("giftMethodSheet");
    const methodBackdrop = document.getElementById("giftMethodBackdrop");
    const methodOptions = Array.from(document.querySelectorAll(".gift-method__option"));
    const modalIdLabel = document.getElementById("giftModalIdLabel");
    let searchMethod = "phone";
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

    function applySearchMethod(method) {
        searchMethod = method === "id" ? "id" : "phone";
        methodLabel.textContent = searchMethod === "id" ? "ID" : "Phone";
        methodOptions.forEach((option) => {
            const selected = option.getAttribute("data-method") === searchMethod;
            option.classList.toggle("is-selected", selected);
            option.setAttribute("aria-checked", selected ? "true" : "false");
        });
        imoInput.value = imoInput.value.replace(searchMethod === "id" ? /\D/g : /[^0-9+]/g, "");
    }

    function closeMethodSheet() {
        methodSheet.hidden = true;
    }

    methodButton.addEventListener("click", function () {
        applySearchMethod(searchMethod);
        methodSheet.hidden = false;
    });

    methodBackdrop.addEventListener("click", closeMethodSheet);

    methodSheet.addEventListener("click", function (event) {
        const option = event.target.closest(".gift-method__option");
        if (!option) {
            return;
        }

        event.preventDefault();
        applySearchMethod(option.getAttribute("data-method"));
        closeMethodSheet();
        imoInput.focus();
    });

    imoInput.addEventListener("input", function () {
        imoInput.value = imoInput.value.replace(searchMethod === "id" ? /\D/g : /[^0-9+]/g, "");
    });

    function readyToConfirm() {
        const imo = imoInput.value.trim();
        const amount = Number(amountInput.value);

        if (!imo) {
            imoInput.focus();
            notify(searchMethod === "id" ? "Enter an ID." : "Enter a phone number.");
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
        modalIdLabel.textContent = searchMethod === "id" ? "ID" : "Phone";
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
        if (event.key === "Escape" && !methodSheet.hidden) {
            closeMethodSheet();
            return;
        }

        if (event.key === "Escape" && !modal.hidden) {
            closeModal();
        }
    });

    render(currentAmount() || minAmount);
})();
