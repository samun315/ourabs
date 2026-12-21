<div class="transfer-success" id="orderReceipt" hidden>
    <div class="transfer-success__backdrop" id="orderReceiptBackdrop"></div>
    <div class="transfer-success__dialog" role="dialog" aria-modal="true" aria-labelledby="orderReceiptTitle">
        <div class="transfer-success__mark" aria-hidden="true">
            <svg viewBox="0 0 48 48">
                <circle cx="24" cy="24" r="20" fill="none" stroke="#3b82f6" stroke-width="2.5"/>
                <path d="M15 24.5l6 6 12-13" fill="none" stroke="#3b82f6" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
        <h2 class="transfer-success__title" id="orderReceiptTitle">Successful</h2>
        <dl class="transfer-success__rows">
            <div>
                <dt>Amount</dt>
                <dd><span id="order_amount"></span> <span id="order_currency"></span></dd>
            </div>
            <div>
                <dt>Gateway</dt>
                <dd id="order_gateway"></dd>
            </div>
            <div>
                <dt>Diamond</dt>
                <dd>
                    <img class="transfer-success__gem" src="{{ asset('assets/custom/img/diamond.png') }}" alt="">
                    <span id="order_diamond"></span>
                </dd>
            </div>
            <div>
                <dt>Rate</dt>
                <dd>1 = <span id="order_rate"></span> <span id="order_rate_currency"></span></dd>
            </div>
            <div>
                <dt>Transaction Id</dt>
                <dd id="order_transaction"></dd>
            </div>
            <div>
                <dt>Sent</dt>
                <dd id="order_sent"></dd>
            </div>
            <div>
                <dt>Status</dt>
                <dd id="order_status"></dd>
            </div>
        </dl>
        <a id="link_image" class="order-receipt__photo" target="_blank">
            <img id="uploaded_photo" src="" alt="Uploaded attachment">
        </a>
        <button type="button" class="transfer-success__close" id="orderReceiptClose">Done</button>
    </div>
</div>
