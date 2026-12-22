function formatReceiptDate(data) {
    if (!data) return "";

    const date = new Date(data);
    if (Number.isNaN(date.getTime())) return String(data).slice(0, 10);

    const year = date.getFullYear();
    const month = (date.getMonth() + 1).toString().padStart(2, "0");
    const day = date.getDate().toString().padStart(2, "0");

    return `${year}-${month}-${day}`;
}

$(document).on("click", ".abs-dash .showOrderBtn", function () {
    const id = $(this).attr("data-id");

    $.ajax({
        type: "GET",
        url: window.location.origin + "/marchant/order/balance/details/" + id,
        dataType: "JSON",
        success: function (response) {
            if (!(response?.success && response?.statusCode === 200)) {
                toastr.error(response?.message || "An unexpected error occurred.");
                return;
            }

            const orderDetails = response.data;
            $("#order_amount").text(orderDetails?.amount ?? "");
            $("#order_currency").text(orderDetails?.currency_code ?? "");
            $("#order_rate_currency").text(orderDetails?.currency_code ?? "");
            $("#order_gateway").text(orderDetails?.gateway_name ?? "");
            $("#order_diamond").text(orderDetails?.diamond_quantity ?? "");
            $("#order_rate").text(orderDetails?.rate ?? "");
            $("#order_transaction").text(orderDetails?.transaction_id ?? "");
            $("#order_status").text(orderDetails?.status ?? "");
            $("#order_sent").text(formatReceiptDate(orderDetails?.updated_at || orderDetails?.created_at));

            const photo = orderDetails?.attachment_url
                ? window.location.origin + "/uploads/order/" + orderDetails.attachment_url
                : "";
            const photoLink = document.getElementById("link_image");
            const photoImage = document.getElementById("uploaded_photo");

            if (photoLink && photoImage) {
                photoImage.src = photo;
                photoLink.href = photo || "javascript:void(0)";
                photoLink.hidden = !photo;
            }

            $("#orderReceipt").removeAttr("hidden");
        },
        error: function (data) {
            toastr.error(data?.responseJSON?.message || "An unexpected error occurred.");
        },
    });
});

$(document).on("click", ".abs-dash .showTransferBtn", function () {
    const button = this;
    const amount = button.getAttribute("data-amount") || "";

    $("#modal_imo_id").text(button.getAttribute("data-recipient") || "");
    $("#modal_amount").text(amount);
    $("#modal_total").text(amount);
    $("#modal_agent").text($("#showReceipt").attr("data-agent") || "");
    $("#modal_created_on").text(button.getAttribute("data-sent") || "");
    $("#modal_status").text(button.getAttribute("data-status") || "");
    $("#showReceipt").removeAttr("hidden");
});

const showReceipt = document.getElementById("showReceipt");
if (showReceipt) {
    const closeShowReceipt = function () {
        showReceipt.hidden = true;
    };

    document.getElementById("showReceiptClose").addEventListener("click", closeShowReceipt);
    document.getElementById("showReceiptBackdrop").addEventListener("click", closeShowReceipt);
    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape" && !showReceipt.hidden) {
            closeShowReceipt();
        }
    });
}

const orderReceipt = document.getElementById("orderReceipt");
if (orderReceipt) {
    const closeOrderReceipt = function () {
        orderReceipt.hidden = true;
    };

    document.getElementById("orderReceiptClose").addEventListener("click", closeOrderReceipt);
    document.getElementById("orderReceiptBackdrop").addEventListener("click", closeOrderReceipt);
    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape" && !orderReceipt.hidden) {
            closeOrderReceipt();
        }
    });
}
