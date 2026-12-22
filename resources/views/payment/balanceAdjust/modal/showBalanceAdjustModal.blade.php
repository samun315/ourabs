<div class="transfer-success" id="adjustReceipt" hidden>
    <div class="transfer-success__backdrop" id="adjustReceiptBackdrop"></div>
    <div class="transfer-success__dialog" role="dialog" aria-modal="true" aria-labelledby="adjustReceiptTitle">
        <div class="transfer-success__mark" aria-hidden="true">
            <svg viewBox="0 0 48 48">
                <circle cx="24" cy="24" r="20" fill="none" stroke="#3b82f6" stroke-width="2.5"/>
                <path d="M15 24.5l6 6 12-13" fill="none" stroke="#3b82f6" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
        <h2 class="transfer-success__title" id="adjustReceiptTitle">Successful</h2>
        <dl class="transfer-success__rows">
            <div>
                <dt>Gift recipient</dt>
                <dd id="modal_adjust_user"></dd>
            </div>
            <div>
                <dt>Gift value</dt>
                <dd>
                    <img class="transfer-success__gem" src="{{ asset('assets/custom/img/diamond.png') }}" alt="">
                    <span id="modal_adjust_amount"></span>
                </dd>
            </div>
            <div>
                <dt>Quantity</dt>
                <dd>×1</dd>
            </div>
            <div>
                <dt>Gift agent</dt>
                <dd id="modal_adjust_agent"></dd>
            </div>
            <div>
                <dt>Sent</dt>
                <dd id="modal_adjust_created_on"></dd>
            </div>
            <div>
                <dt>Total</dt>
                <dd>
                    <img class="transfer-success__gem" src="{{ asset('assets/custom/img/diamond.png') }}" alt="">
                    <span id="modal_adjust_total"></span>
                </dd>
            </div>
            <div>
                <dt>Status</dt>
                <dd id="modal_adjust_type"></dd>
            </div>
        </dl>
        <button type="button" class="transfer-success__close" id="adjustReceiptClose">Done</button>
    </div>
</div>
