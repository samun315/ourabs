@extends('master')
@section('title', 'Add End User Balance')
@section('page_css')
    <link
        href="{{ asset('assets/custom/css/endUserBalanceRequest/create.css') }}?v={{ filemtime(public_path('assets/custom/css/endUserBalanceRequest/create.css')) }}"
        rel="stylesheet" type="text/css" />
@endsection
@section('content')
    @php
        $packages = collect($diamonds ?? [])->sortBy(fn ($diamond) => (float) $diamond->amount)->values();
        $balance = (float) ($account?->current_balance ?? 0);
        $balanceLabel = abs($balance - round($balance)) < 0.00001
            ? number_format($balance, 0)
            : number_format($balance, 2);
        $toneCount = 10;
    @endphp

    <x-toolbar-component title="Add End User Balance" :breadcrumbs="[
        ['label' => 'Home', 'url' => route('dashboard')],
    ]"
        actionUrl="{{ route('marchant.sub-distributor.balance.request.index') }}" actionIcon="fas fa-table"
        actionLabel="Balance list" />

    <div class="post d-flex flex-column-fluid" id="kt_post">
        <div id="kt_content_container" class="container-fluid">
            @include('message')
            <form method="POST" id="giftForm" class="gift-sheet"
                action="{{ route('marchant.sub-distributor.balance.request.store') }}"
                data-balance="{{ $balance }}"
                data-old-amount="{{ old('amount') }}">
                @csrf
                <input type="hidden" name="current_balance" id="kt_current_balance" value="{{ $balance }}">
                <input type="hidden" name="amount" id="diamond_amount" value="{{ old('amount', $packages->first()->amount ?? 10) }}">

                <label class="gift-label" for="kt_imo_id">ID or Phone <span class="gift-label__mark">*</span></label>
                <div class="gift-recipient" id="giftRecipient">
                    <input type="text" name="imo_id" id="kt_imo_id" class="gift-recipient__input"
                        value="{{ old('imo_id') }}" placeholder="e.g. 123456789 or +880XXXXXXXXXX"
                        autocomplete="off" inputmode="text"
                        pattern="(?:\+[1-9][0-9]{7,14}|(?!01)[0-9]{2,15})"
                        title="Enter a valid IMO ID (digits only) or phone number (+880XXXXXXXXXX)">
                    @error('imo_id')
                        <span class="gift-recipient__error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="gift-section">
                    <label class="gift-label">Select a Gift <span class="gift-label__mark">*</span></label>
                    <div class="gift-grid">
                        @forelse ($packages as $package)
                            @php
                                $packageAmount = (float) $package->amount;
                                $packageLabel = abs($packageAmount - round($packageAmount)) < 0.00001
                                    ? number_format($packageAmount, 0)
                                    : number_format($packageAmount, 2);
                            @endphp
                            <button type="button"
                                class="gift-card {{ $loop->first ? 'gift-card--selected' : '' }} {{ $loop->index > 8 ? 'gift-card--extra' : '' }}"
                                data-amount="{{ $packageAmount }}"
                                @if ($loop->index > 8) hidden @endif>
                                <span class="gift-card__art gift-card__art--{{ $loop->index % $toneCount }}">
                                    <svg viewBox="0 0 32 32" aria-hidden="true">
                                        <path d="M7 6h18l5 7-14 14L2 13l5-7z" fill="currentColor"/>
                                        <path d="M7 6h18L16 13 7 6z" fill="#fff" opacity=".55"/>
                                    </svg>
                                </span>
                                <span class="gift-card__amount">
                                    <svg class="gift-gem" viewBox="0 0 32 32" aria-hidden="true">
                                        <path d="M7 6h18l5 7-14 14L2 13l5-7z" fill="#f5c542"/>
                                    </svg>
                                    {{ $packageLabel }}
                                </span>
                                <span class="gift-card__price">
                                    Price
                                    <svg class="gift-gem" viewBox="0 0 32 32" aria-hidden="true">
                                        <path d="M7 6h18l5 7-14 14L2 13l5-7z" fill="#f5c542"/>
                                    </svg>
                                    {{ $packageLabel }}
                                </span>
                            </button>
                        @empty
                            <p class="gift-recipient__error">No diamond packages are available.</p>
                        @endforelse
                    </div>
                    <button type="button" class="gift-more" id="giftMore" data-open="false"
                        @if ($packages->count() <= 9) hidden @endif>More</button>
                    @error('amount')
                        <span class="gift-recipient__error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="gift-dock">
                    <div class="gift-qty">
                        <button type="button" id="qtyMinus" aria-label="Decrease quantity">−</button>
                        <input type="text" id="qtyValue" inputmode="numeric" autocomplete="off"
                            value="{{ (int) old('amount', $packages->first()->amount ?? 10) }}"
                            aria-label="Quantity">
                        <button type="button" id="qtyPlus" aria-label="Increase quantity">+</button>
                    </div>
                    <div class="gift-dock__summary">
                        <div class="gift-dock__price">
                            Price
                            <svg class="gift-gem" viewBox="0 0 32 32" aria-hidden="true">
                                <path d="M7 6h18l5 7-14 14L2 13l5-7z" fill="#f5c542"/>
                            </svg>
                            <strong id="priceValue">0</strong>
                        </div>
                        <div class="gift-dock__balance">
                            Balance
                            <svg class="gift-gem" viewBox="0 0 32 32" aria-hidden="true">
                                <path d="M7 6h18l5 7-14 14L2 13l5-7z" fill="#f5c542"/>
                            </svg>
                            <span>{{ $balanceLabel }}</span>
                        </div>
                    </div>
                    <button type="button" class="gift-confirm" id="giftOpenConfirm">Confirm</button>
                </div>
            </form>

            <div class="gift-modal" id="giftModal" hidden>
                <div class="gift-modal__backdrop" id="giftModalBackdrop"></div>
                <div class="gift-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="giftModalTitle">
                    <h2 class="gift-modal__title" id="giftModalTitle">Transfer Confirmation</h2>
                    <p class="gift-modal__label">Transfer Amount</p>
                    <p class="gift-modal__amount">
                        <svg viewBox="0 0 32 32" aria-hidden="true">
                            <path d="M7 6h18l5 7-14 14L2 13l5-7z" fill="#f5c542"/>
                            <path d="M7 6h18L16 13 7 6z" fill="#fff6d8"/>
                        </svg>
                        <strong id="giftModalAmount">0</strong>
                    </p>
                    <p class="gift-modal__id">ID: <span id="giftModalId"></span></p>
                    <div class="gift-modal__actions">
                        <button type="button" class="gift-modal__cancel" id="giftModalCancel">Cancel</button>
                        <button type="button" class="gift-modal__ok" id="giftModalConfirm">Confirm</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('page_script')
    <script
        src="{{ asset('assets/custom/js/marchant/endUserBalanceRequest/create.js') }}?v={{ filemtime(public_path('assets/custom/js/marchant/endUserBalanceRequest/create.js')) }}">
    </script>
@endsection
