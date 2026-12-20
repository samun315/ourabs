const formatOrderDate = (data) => {
    if (!data) return "";

    const date = new Date(data);
    if (Number.isNaN(date.getTime())) return data;

    const monthNames = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
    const month = monthNames[date.getMonth()];
    const day = date.getDate().toString().padStart(2, "0");
    let hour = date.getHours();
    const amPm = hour >= 12 ? "PM" : "AM";
    hour = hour % 12 || 12;
    const minute = date.getMinutes().toString().padStart(2, "0");
    const second = date.getSeconds().toString().padStart(2, "0");

    return `${day} ${month}, ${date.getFullYear()} ,${hour.toString().padStart(2, "0")}:${minute}:${second} ${amPm}`;
};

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
            let orderStatus = "badge badge-danger";

            if (orderDetails?.status == "Pending") {
                orderStatus = "badge badge-warning";
            } else if (orderDetails?.status == "Paid") {
                orderStatus = "badge badge-success";
            }

            $(".gateway_name_column").html(orderDetails?.gateway_name);
            $(".kt_currency").html(orderDetails?.currency_code);
            $(".rate-box").html(orderDetails?.rate);
            $(".kt_transaction_id").html(orderDetails?.transaction_id);
            $(".kt_status").html(`<span class="${orderStatus}">${orderDetails?.status}</span>`);
            $(".kt_date_time").html(formatOrderDate(orderDetails?.updated_at));
            $(".bd_amount").html(orderDetails?.amount);
            $(".diamond_amount").html(orderDetails?.diamond_quantity);

            const photo = window.location.origin + "/uploads/order/" + orderDetails?.attachment_url;
            document.getElementById("uploaded_photo").src = photo;
            document.getElementById("link_image").href = photo;

            $("#showModal").modal("show");
        },
        error: function (data) {
            toastr.error(data?.responseJSON?.message || "An unexpected error occurred.");
        },
    });
});
