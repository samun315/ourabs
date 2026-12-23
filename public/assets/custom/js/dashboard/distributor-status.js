(function () {
    const buttons = document.querySelectorAll(".team-seller__status");
    if (!buttons.length) {
        return;
    }

    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || "";

    buttons.forEach(function (button) {
        button.addEventListener("click", function () {
            if (button.disabled) {
                return;
            }

            button.disabled = true;

            fetch(button.dataset.statusUrl, {
                method: "PUT",
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                    "X-CSRF-TOKEN": token,
                    "X-Requested-With": "XMLHttpRequest",
                },
                body: JSON.stringify({}),
            })
                .then(function (response) {
                    return response.json().catch(function () {
                        return {};
                    }).then(function (data) {
                        return { ok: response.ok, data: data };
                    });
                })
                .then(function (result) {
                    if (!result.ok || !result.data?.success) {
                        throw new Error(result.data?.message || "Could not update status.");
                    }

                    const active = result.data.active === "YES";
                    button.dataset.active = active ? "YES" : "NO";
                    button.textContent = active ? "Active" : "Deactive";
                    button.classList.toggle("is-active", active);
                    button.classList.toggle("is-inactive", !active);

                    if (window.toastr) {
                        toastr.success(result.data.message);
                    }
                })
                .catch(function (error) {
                    if (window.toastr) {
                        toastr.error(error.message || "Could not update status.");
                    }
                })
                .finally(function () {
                    button.disabled = false;
                });
        });
    });
})();
