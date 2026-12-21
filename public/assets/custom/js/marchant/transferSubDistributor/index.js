let selectedForm = $("#submitForm");

// Get the current URL of the window
const BASE_URL = window.location.origin + "/marchant";

let search = $("#search");
let validate = null;

if (selectedForm.length) {
    validate = selectedForm.validate({
        rules: {
            name: "required",
        },
        onsubmit: true,
    });

    $(".formReset").on("click", function () {
        formReset();
    });

    $("#openTransferBalanceModal").on("click", function () {
        openModal();
    });

    selectedForm.submit(function (event) {
        event.preventDefault();

        if (!validate.valid()) return;

        const userId = $("#kt_transfer_to_user").val();
        const email = $.trim($("#kt_transfer_to_user option:selected").text());
        const amount = $.trim($("#kt_amount").val());

        if (!userId || !email) {
            toastr.error("Select a transferee email.");
            return;
        }

        if (amount === "" || Number(amount) <= 0) {
            toastr.error("Enter an amount.");
            return;
        }

        $("#transferConfirmEmail").text(email);
        $("#transferConfirmAmount").text(amount);
        $("#transferConfirmModal").removeAttr("hidden");
    });

    $("#transferConfirmSubmit").on("click", function () {
        $("#transferConfirmModal").attr("hidden", "hidden");
        submitTransferRequest();
    });

    $("#transferConfirmCancel, #transferConfirmBackdrop").on("click", function () {
        $("#transferConfirmModal").attr("hidden", "hidden");
    });
}

function submitTransferRequest() {
    loader(selectedForm, true);

    let formData = new FormData($("form#submitForm")[0]);

    setCSRFToken();

    $(".error").remove();

    let transferId = $("#kt_transfer_balance_id").val();
    let url = "";
    if (transferId) {
        url = BASE_URL + "/sub-distributor/transfer/balance/update/" + transferId;
        formData.append("_method", "PUT");
    } else {
        url = BASE_URL + "/sub-distributor/transfer/balance/store";
    }

    $.ajax({
        url: url,
        data: formData,
        type: "POST",
        cache: false,
        contentType: false,
        processData: false,
        success: handleSuccessWithModal,
        error: handleError,
    });
}

function presetTransferTo() {
    const params = new URLSearchParams(window.location.search);
    const transferTo = params.get("transfer_to");
    const $select = $("#kt_transfer_to_user");

    if (!transferTo || !$select.length) {
        return "";
    }

    if (!$select.find("option[value='" + transferTo.replace(/'/g, "") + "']").length) {
        return "";
    }

    return transferTo;
}

function formReset() {
    $("#submitForm").trigger("reset");
    const transferTo = presetTransferTo();

    if (transferTo) {
        $("#kt_transfer_to_user").val(transferTo).trigger("change");
        $("#transferToField").addClass("d-none");
        return;
    }

    $("#kt_transfer_to_user").val("").trigger("change");
    $("#transferToField").removeClass("d-none");
}

function openModal() {
    formReset();
    loader(selectedForm, false);
    $("#kt_transfer_balance_id").val(null);
    $("#showModal").modal("show");
}

const formatDate = (data) => {
    if (!data) return "";

    const date = new Date(data);
    let monthNames = [
        "Jan",
        "Feb",
        "Mar",
        "Apr",
        "May",
        "Jun",
        "Jul",
        "Aug",
        "Sep",
        "Oct",
        "Nov",
        "Dec",
    ];

    let month = monthNames[date.getMonth()];
    let day = date.getDate().toString().padStart(2, "0");
    let hour = date.getHours().toString().padStart(2, "0");

    let amPm = hour >= 12 ? "PM" : "AM";
    hour = hour % 12 || 12;

    let minute = date.getMinutes().toString().padStart(2, "0");

    return `${day} ${month}, ${date.getFullYear()} ,${hour}:${minute} ${amPm}`;
};

const formatTableDate = (data) => {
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

const getTransferStatusBadgeHtml = (data) => {
    if (!data) return "";

    const statusKey = String(data).toLowerCase();
    let badgeClass = "cancelled";

    if (statusKey === "pending") {
        badgeClass = "pending";
    } else if (statusKey === "transferred") {
        badgeClass = "transferred";
    }

    return `<span class="status-badge ${badgeClass}">${String(data).toUpperCase()}</span>`;
};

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
        return String(data).replace(/<[^>]*>/g, " ").replace(/\s+/g, " ").trim();
    },
};

let table = null;

if ($("#kt_table_transfer_balance").length) {
    table = $("#kt_table_transfer_balance").DataTable({
        processing: true,
        serverSide: true,
        autoWidth: false,
        scrollX: false,
        ajax: {
            url: BASE_URL + "/sub-distributor/transfer/balance",
            data: function (d) {
                d.search = search.val();
            },
        },
        columns: [
            {
                data: "id",
                name: "balance_transfers.id",
            },
            {
                data: "from_user",
                name: "from_user",
                className: "user-cell",
            },
            {
                data: "to_user",
                name: "to_user",
                className: "user-cell",
            },
            {
                data: "amount",
                name: "amount",
            },
            {
                data: "status",
                render: function (data) {
                    return getTransferStatusBadgeHtml(data);
                },
            },
            {
                data: "created_at",
                render: formatTableDate,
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
                className: "btn btn-success btn-sm transfer-export-btn",
                title: "Sub Distributor Transfer Balance",
                filename: "sub_distributor_transfer_balance",
                extension: ".xlsx",
                exportOptions: {
                    columns: ":visible",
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
                className: "btn btn-danger btn-sm transfer-export-btn",
                title: "Sub Distributor Transfer Balance",
                filename: "sub_distributor_transfer_balance",
                extension: ".pdf",
                exportOptions: {
                    columns: ":visible",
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
        ],
    });

    search.keyup(function () {
        table.draw();
    });
}

$(document).on("click", ".showTransferBalanceBtn", function () {
    const $tr = $(this).closest("tr");
    if (!table || !$tr.closest("#kt_table_transfer_balance").length) {
        return;
    }

    const rowData = table.row($tr).data();
    if (!rowData) {
        return;
    }

    const amount = String(rowData.amount ?? "").replace(/<[^>]*>/g, "").trim();
    const recipient = rowData.tu_email || transferPlainText(rowData.to_user);
    const agent = rowData.fu_name || transferPlainText(rowData.from_user);

    $("#modal_to_user").text(recipient);
    $("#modal_from_user").text(agent);
    $("#modal_amount").text(amount);
    $("#modal_total").text(amount);
    $("#modal_status").text(rowData.status ?? "");
    $("#modal_created_on").text(formatTransferReceiptDate(rowData.created_at));

    $("#transferReceipt").removeAttr("hidden");
});

function transferPlainText(value) {
    return String(value ?? "").replace(/<br\s*\/?>/gi, " ").replace(/<[^>]*>/g, "").trim();
}

function formatTransferReceiptDate(data) {
    if (!data) return "";

    const date = new Date(data);
    if (Number.isNaN(date.getTime())) return String(data).slice(0, 10);

    const year = date.getFullYear();
    const month = (date.getMonth() + 1).toString().padStart(2, "0");
    const day = date.getDate().toString().padStart(2, "0");

    return `${year}-${month}-${day}`;
}

const transferReceipt = document.getElementById("transferReceipt");
if (transferReceipt) {
    const closeTransferReceipt = function () {
        transferReceipt.hidden = true;
    };

    document.getElementById("transferReceiptClose").addEventListener("click", closeTransferReceipt);
    document.getElementById("transferReceiptBackdrop").addEventListener("click", closeTransferReceipt);
    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape" && !transferReceipt.hidden) {
            closeTransferReceipt();
        }
    });
}

// APPROVE BALANCE REQUEST START

let serchId = $("#search");
let approveTable = null;

if ($("#kt_table_transfer_sub_approve").length) {
    approveTable = $("#kt_table_transfer_sub_approve").DataTable({
        processing: true,
        serverSide: true,
        autoWidth: false,
        scrollX: false,
        ajax: {
            url: BASE_URL + "/all/sub-distributor/transfer/balance",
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
                data: "from_user",
                name: "from_user",
                className: "user-cell",
            },
            {
                data: "to_user",
                name: "to_user",
                className: "user-cell",
            },
            {
                data: "amount",
                name: "amount",
            },
            {
                data: "status",
                render: function (data) {
                    return getTransferStatusBadgeHtml(data);
                },
            },
            {
                data: "created_at",
                render: formatTableDate,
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
                className: "btn btn-success btn-sm transfer-export-btn",
                title: "All Sub Distributor Transfer Balance",
                filename: "all_sub_distributor_transfer_balance",
                extension: ".xlsx",
                exportOptions: {
                    columns: ":visible:not(:first-child)",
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
                className: "btn btn-danger btn-sm transfer-export-btn",
                title: "All Sub Distributor Transfer Balance",
                filename: "all_sub_distributor_transfer_balance",
                extension: ".pdf",
                exportOptions: {
                    columns: ":visible:not(:first-child)",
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
        ],
    });

    serchId.keyup(function () {
        approveTable.draw();
    });
}

$(document).on("click", ".transferredBtn,.cancelledBtn", function () {
    let id = $(this).attr("data-id");
    let status = $(this).attr("data-status");
    updateTransferBalanceStatus(status, id);
});

function updateTransferBalanceStatus(status, id) {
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
                    url: BASE_URL + "/all/sub-distributor/transfer/balance/update-status/" + id,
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

$(function () {
    if (!presetTransferTo()) {
        return;
    }

    openModal();
});

$("#kt_amount").on("keyup",function(){
    let currentBalance = parseFloat($("#kt_current_balance").val()) || 0;

    let enteredAmount = parseFloat($(this).val()) || 0;

     if (enteredAmount > currentBalance) {
        toastr.error('You have insufficient balance to your account', "Error!");
     }
});
