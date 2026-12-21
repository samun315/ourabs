let selectedForm = $("#submitForm");

// Get the current URL of the window
const BASE_URL = window.location.origin + "/marchant";

let search = $("#search");


$(".formReset").on("click", function () {
    formReset();
});

function formReset() {
    $("#submitForm").trigger("reset");
    $("#kt_mobile_number").val("").trigger("change");
}

const formatDate = (data) => {
    if (!data) return "";

    const date = new Date(data);
    if (Number.isNaN(date.getTime())) return data;

    const year = date.getFullYear();
    const month = (date.getMonth() + 1).toString().padStart(2, "0");
    const day = date.getDate().toString().padStart(2, "0");
    let hour = date.getHours();
    const amPm = hour >= 12 ? "PM" : "AM";
    hour = hour % 12 || 12;
    const minute = date.getMinutes().toString().padStart(2, "0");

    return `${year}-${month}-${day} ${hour.toString().padStart(2, "0")}:${minute} ${amPm}`;
};

const formatModalDate = (data) => {
    if (!data) return "";

    const date = new Date(data);
    if (Number.isNaN(date.getTime())) return data;

    const year = date.getFullYear().toString().slice(-2);
    const month = (date.getMonth() + 1).toString().padStart(2, "0");
    const day = date.getDate().toString().padStart(2, "0");
    let hour = date.getHours();
    const amPm = hour >= 12 ? "PM" : "AM";
    hour = hour % 12 || 12;
    const minute = date.getMinutes().toString().padStart(2, "0");

    return `${day}-${month}-${year} ${hour.toString().padStart(2, "0")}:${minute} ${amPm}`;
};

const getStatusBadgeHtml = (data) => {
    if (!data) return "";

    const statusKey = String(data).toLowerCase();
    let badgeClass = "cancelled";

    if (statusKey === "pending") {
        badgeClass = "pending";
    } else if (statusKey === "processing") {
        badgeClass = "processing";
    } else if (statusKey === "transferred") {
        badgeClass = "transferred";
    } else if (statusKey === "failed") {
        badgeClass = "failed";
    }

    return `<span class="status-badge ${badgeClass}">${String(data).toUpperCase()}</span>`;
};

const isMobileOrTablet = () => window.matchMedia("(max-width: 991.98px)").matches;

// Ensure export libs are registered; always show Excel/PDF buttons
(function registerExportLibs() {
    if (window.JSZip && $.fn.dataTable && $.fn.dataTable.Buttons) {
        $.fn.dataTable.Buttons.jszip(window.JSZip);
    }
    if (window.pdfMake && $.fn.dataTable && $.fn.dataTable.Buttons) {
        $.fn.dataTable.Buttons.pdfMake(window.pdfMake);
    }
    if ($.fn.dataTable && $.fn.dataTable.ext && $.fn.dataTable.ext.buttons) {
        if ($.fn.dataTable.ext.buttons.excelHtml5) {
            $.fn.dataTable.ext.buttons.excelHtml5.available = function () {
                return typeof window.JSZip !== "undefined";
            };
        }
        if ($.fn.dataTable.ext.buttons.pdfHtml5) {
            $.fn.dataTable.ext.buttons.pdfHtml5.available = function () {
                return typeof window.pdfMake !== "undefined";
            };
        }
    }
})();

const exportBodyFormat = {
    body: function (data) {
        if (data == null) return "";
        return String(data).replace(/<[^>]*>/g, "").trim();
    },
};

const exportButtons = [
    {
        text: "Excel",
        className: "btn btn-success btn-sm end-user-export-btn",
        title: "End User Balance Request",
        filename: "end_user_balance_request",
        extension: ".xlsx",
        exportOptions: {
            columns: ":visible:not(:last-child)",
            format: exportBodyFormat,
        },
        action: function (e, dt, node, config) {
            if (!window.JSZip) {
                toastr.error("Excel library failed to load. Please refresh.");
                return;
            }
            $.fn.dataTable.Buttons.jszip(window.JSZip);
            const excel = $.fn.dataTable.ext.buttons.excelHtml5;
            excel.action.call(this, e, dt, node, $.extend({}, excel, config));
        },
    },
    {
        text: "PDF",
        className: "btn btn-danger btn-sm end-user-export-btn",
        title: "End User Balance Request",
        filename: "end_user_balance_request",
        extension: ".pdf",
        exportOptions: {
            columns: ":visible:not(:last-child)",
            format: exportBodyFormat,
        },
        action: function (e, dt, node, config) {
            if (!window.pdfMake) {
                toastr.error("PDF library failed to load. Please refresh.");
                return;
            }
            $.fn.dataTable.Buttons.pdfMake(window.pdfMake);
            const pdf = $.fn.dataTable.ext.buttons.pdfHtml5;
            pdf.action.call(this, e, dt, node, $.extend({}, pdf, config));
        },
    },
];

let table = null;

if ($("#kt_table_end_user_balance").length) {
    table = $("#kt_table_end_user_balance").DataTable({
        processing: true,
        serverSide: true,
        autoWidth: false,
        scrollX: false,
        ajax: {
            url: BASE_URL + "/end-user/balance/request",
            data: function (d) {
                d.search = search.val();
            },
        },
        columns: [
            {
                data: "balance_transfer_id",
                name: "balance_transfer_id",
                width: "8%",
            },
            {
                data: "imo_id",
                name: "imo_id",
                width: "16%",
            },
            {
                data: "amount",
                name: "amount",
                width: "10%",
            },
            {
                data: "status",
                width: "12%",
                render: function (data) {
                    return getStatusBadgeHtml(data);
                },
            },
            {
                data: "bonus",
                name: "bonus",
                orderable: false,
                searchable: false,
                width: "8%",
                render: function (data) {
                    const value = data ?? 0;
                    return Number(value).toFixed(2);
                },
            },
            {
                data: "created_at",
                width: "18%",
                render: function (data) {
                    return isMobileOrTablet() ? formatModalDate(data) : formatDate(data);
                },
            },
            {
                data: "action",
                name: "action",
                orderable: false,
                searchable: false,
                width: "10%",
            },
        ],
        columnDefs: [
            {
                targets: "_all",
                defaultContent: "",
            },
            {
                // Hide Bonus on mobile so the row stays one clean line
                targets: [4],
                visible: !window.matchMedia("(max-width: 767.98px)").matches,
            },
        ],
        paging: true,
        pageLength: isMobileOrTablet() ? 10 : 20,
        lengthMenu: [10, 20, 25, 50, 75, 100, 200],
        dom:
            '<"row align-items-center mb-2"<"col-6"l><"col-6 text-end"B>>' +
            '<"row"<"col-sm-12"tr>>' +
            '<"row mt-2"<"col-sm-6"i><"col-sm-6 d-flex justify-content-end"p>>',
        buttons: exportButtons,
    });

    $(window).on("resize", function () {
        const showBonus = !window.matchMedia("(max-width: 767.98px)").matches;
        if (table.column(4).visible() !== showBonus) {
            table.column(4).visible(showBonus, false);
            table.columns.adjust().draw(false);
        }
    });

    search.keyup(function () {
        table.draw();
    });
}

// APPROVE BALANCE REQUEST START

let serchId = $("#search");
let approveTable = null;

$(document).on("click", ".showEndUserBalanceBtn", function () {
    const $tr = $(this).closest("tr");
    let rowData = null;

    if (table && $tr.closest("#kt_table_end_user_balance").length) {
        rowData = table.row($tr).data();
    } else if (approveTable && $tr.closest("#kt_table_end_user_balance_approve").length) {
        rowData = approveTable.row($tr).data();
    }

    if (!rowData) {
        return;
    }

    const amount = String(rowData.amount ?? "").replace(/<[^>]*>/g, "").trim();
    const sent = formatReceiptDate(rowData.created_at);
    const agent = rowData.full_name || $("#showReceipt").attr("data-agent") || "";

    $("#modal_imo_id").text(rowData.imo_id ?? "");
    $("#modal_amount").text(amount);
    $("#modal_total").text(amount);
    $("#modal_agent").text(agent);
    $("#modal_created_on").text(sent);
    $("#modal_status").text(rowData.status ?? "");

    $("#showReceipt").removeAttr("hidden");
});

function formatReceiptDate(data) {
    if (!data) return "";

    const date = new Date(data);
    if (Number.isNaN(date.getTime())) return String(data).slice(0, 10);

    const year = date.getFullYear();
    const month = (date.getMonth() + 1).toString().padStart(2, "0");
    const day = date.getDate().toString().padStart(2, "0");

    return `${year}-${month}-${day}`;
}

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

if ($("#kt_table_end_user_balance_approve").length) {
    approveTable = $("#kt_table_end_user_balance_approve").DataTable({
        processing: true,
        serverSide: true,
        autoWidth: false,
        scrollX: false,
        ajax: {
            url: BASE_URL + "/all/end-user/balance",
            data: function (d) {
                d.search = serchId.val();
            },
        },
        columns: [
            {
                data: "DT_RowIndex",
                name: "DT_RowIndex",
                orderable: false,
                searchable: false,
            },
            {
                data: "user",
                name: "user",
                className: "user-cell",
            },
            {
                data: "amount",
                name: "amount",
                className: "text-center amount-cell",
                render: function (data, type, row) {
                    if (type !== "display") {
                        return data;
                    }

                    const status = row.status ? getStatusBadgeHtml(row.status) : "";
                    const imoId = row.imo_id ? `<div>${row.imo_id}</div>` : "";

                    return `${data ?? ""}<br>${status}${imoId}`;
                },
            },
            {
                data: "created_at",
                render: formatDate,
            },
            {
                data: "action",
                name: "action",
                orderable: false,
                searchable: false,
            },
        ],
        columnDefs: [
            {
                targets: "_all",
                defaultContent: "",
            },
        ],
        paging: true,
        pageLength: 20,
        lengthMenu: [10, 20, 25, 50, 75, 100, 200],
        dom:
            '<"row align-items-center mb-2"<"col-6"l><"col-6 text-end"B>>' +
            '<"row"<"col-sm-12"tr>>' +
            '<"row mt-2"<"col-sm-6"i><"col-sm-6 d-flex justify-content-end"p>>',
        buttons: [
            {
                text: "Excel",
                className: "btn btn-success btn-sm end-user-export-btn",
                title: "End User Balance Approve",
                filename: "end_user_balance_approve",
                extension: ".xlsx",
                exportOptions: {
                    columns: ":visible:not(:first-child):not(:last-child)",
                    format: {
                        body: function (data) {
                            if (data == null) return "";
                            return String(data).replace(/<[^>]*>/g, " ").replace(/\s+/g, " ").trim();
                        },
                    },
                },
                action: function (e, dt, node, config) {
                    if (!window.JSZip) {
                        toastr.error("Excel library failed to load. Please refresh.");
                        return;
                    }
                    $.fn.dataTable.Buttons.jszip(window.JSZip);
                    const excel = $.fn.dataTable.ext.buttons.excelHtml5;
                    excel.action.call(this, e, dt, node, $.extend({}, excel, config));
                },
            },
            {
                text: "PDF",
                className: "btn btn-danger btn-sm end-user-export-btn",
                title: "End User Balance Approve",
                filename: "end_user_balance_approve",
                extension: ".pdf",
                exportOptions: {
                    columns: ":visible:not(:first-child):not(:last-child)",
                    format: {
                        body: function (data) {
                            if (data == null) return "";
                            return String(data).replace(/<[^>]*>/g, " ").replace(/\s+/g, " ").trim();
                        },
                    },
                },
                action: function (e, dt, node, config) {
                    if (!window.pdfMake) {
                        toastr.error("PDF library failed to load. Please refresh.");
                        return;
                    }
                    $.fn.dataTable.Buttons.pdfMake(window.pdfMake);
                    const pdf = $.fn.dataTable.ext.buttons.pdfHtml5;
                    pdf.action.call(this, e, dt, node, $.extend({}, pdf, config));
                },
            },
        ],
    });

    serchId.keyup(function () {
        approveTable.draw();
    });
}

$(document).on("click", ".transferredBtn,.cancelledBtn", function () {
    let id = $(this).attr("data-id");
    let status = $(this).attr("data-status");
    updateBalanceRequestStatus(status, id);
});

function updateBalanceRequestStatus(status, id) {
    Swal.fire({
        html: `Are you want to ${status} this?`,
        icon: "info",
        buttonsStyling: false,
        showCancelButton: true,
        confirmButtonText: "Yes, do it!",
        cancelButtonText: "Nope, cancel it",
        customClass: {
            confirmButton: "btn btn-primary",
            cancelButton: "btn btn-danger",
        },
    }).then(
        function (e) {
            if (e.value === true) {
                setCSRFToken();
                $.ajax({
                    type: "PUT",
                    url: BASE_URL + "/all/end-user/balance/update-status/" + id,
                    data: {status},
                    dataType: "JSON",
                    success: function (response) {
                        if (response?.statusCode === 200) {
                            toastr.success(response?.message, "Success!");
                            if (approveTable) {
                                approveTable.draw();
                            }
                        }
                    },
                    error: function (data) {
                        toastr.error(
                            data?.message || "An unexpected error occurred."
                        );
                    },
                });
            } else {
                e.dismiss;
            }
        },
        function (dismiss) {
            return false;
        }
    );
}

$(".amount").on("change",function(){
    let currentBalance = parseFloat($("#kt_current_balance").val()) || 0;

    let enteredAmount = parseFloat($(this).val()) || 0;

     if (enteredAmount > currentBalance) {
        toastr.error('You have insufficient balance to your account', "Error!");
     }
});


const transferSuccessModal = document.getElementById("transferSuccessModal");
if (transferSuccessModal) {
    const closeTransferSuccess = function () {
        transferSuccessModal.hidden = true;
    };

    document.getElementById("transferSuccessClose").addEventListener("click", closeTransferSuccess);
    document.getElementById("transferSuccessBackdrop").addEventListener("click", closeTransferSuccess);
    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape" && !transferSuccessModal.hidden) {
            closeTransferSuccess();
        }
    });
}

const imoIdInput = document.getElementById("kt_imo_id");
if (imoIdInput) {
    imoIdInput.addEventListener("keypress", function (event) {
        // if (!/[0-9]/.test(event.key)) {
        //     event.preventDefault();
        // }

        if (!/[0-9+]/.test(event.key)) {
            event.preventDefault();
        }
    });
}
