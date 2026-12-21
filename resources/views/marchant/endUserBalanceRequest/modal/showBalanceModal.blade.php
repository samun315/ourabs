<div class="transfer-success" id="showReceipt" hidden
    data-agent="{{ getLoggedInUserInfo('logged_session_data.full_name') }}">
    <div class="transfer-success__backdrop" id="showReceiptBackdrop"></div>
    <div class="transfer-success__dialog" role="dialog" aria-modal="true" aria-labelledby="showReceiptTitle">
        <div class="transfer-success__mark" aria-hidden="true">
            <svg viewBox="0 0 48 48">
                <circle cx="24" cy="24" r="20" fill="none" stroke="#3b82f6" stroke-width="2.5"/>
                <path d="M15 24.5l6 6 12-13" fill="none" stroke="#3b82f6" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
        <h2 class="transfer-success__title" id="showReceiptTitle">Successful</h2>
        <dl class="transfer-success__rows">
            <div>
                <dt>Gift recipient</dt>
                <dd id="modal_imo_id"></dd>
            </div>
            <div>
                <dt>Gift value</dt>
                <dd>
                    <img class="transfer-success__gem" src="{{ asset('assets/custom/img/diamond.png') }}" alt="">
                    <span id="modal_amount"></span>
                </dd>
            </div>
            <div>
                <dt>Quantity</dt>
                <dd>×1</dd>
            </div>
            <div>
                <dt>Gift agent</dt>
                <dd id="modal_agent"></dd>
            </div>
            <div>
                <dt>Sent</dt>
                <dd id="modal_created_on"></dd>
            </div>
            <div>
                <dt>Total</dt>
                <dd>
                    <img class="transfer-success__gem" src="{{ asset('assets/custom/img/diamond.png') }}" alt="">
                    <span id="modal_total"></span>
                </dd>
            </div>
            <div>
                <dt>Status</dt>
                <dd id="modal_status"></dd>
            </div>
        </dl>
        <button type="button" class="transfer-success__close" id="showReceiptClose">Done</button>
    </div>
</div>
