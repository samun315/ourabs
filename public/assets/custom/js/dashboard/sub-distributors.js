(function () {
    const input = document.getElementById("accountSearch");
    const emptyState = document.getElementById("accountSearchEmpty");
    const cards = Array.from(document.querySelectorAll(".team-seller[data-name]"));

    if (!input || !cards.length) {
        return;
    }

    const normalize = (value) => String(value || "").toLowerCase().trim();
    const digits = (value) => String(value || "").replace(/\D+/g, "");

    const matches = (card, query) => {
        if (!query) {
            return true;
        }

        const name = normalize(card.dataset.name);
        const email = normalize(card.dataset.email);
        const phone = normalize(card.dataset.phone);
        const queryDigits = digits(query);

        return name.includes(query) || email.includes(query) || phone.includes(query) || (queryDigits !== "" && digits(phone).includes(queryDigits));
    };

    const applySearch = () => {
        const query = normalize(input.value);
        let visibleCount = 0;

        cards.forEach((card) => {
            const visible = matches(card, query);
            card.hidden = !visible;
            if (visible) {
                visibleCount += 1;
            }
        });

        if (emptyState) {
            emptyState.hidden = visibleCount !== 0;
        }
    };

    input.addEventListener("input", applySearch);
})();
