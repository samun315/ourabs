@extends('master')
@section('title', 'Add End User Balance')
@section('page_css')
    <link
        href="{{ asset('assets/custom/css/endUserBalanceRequest/create.css') }}?v={{ filemtime(public_path('assets/custom/css/endUserBalanceRequest/create.css')) }}"
        rel="stylesheet" type="text/css" />
@endsection
@section('content')
    @php
        $packages = collect($diamonds ?? [])
            ->reject(fn ($diamond) => (float) $diamond->amount == 20000)
            ->sortBy(fn ($diamond) => (float) $diamond->amount)
            ->values();
        $balance = (float) ($account?->current_balance ?? 0);
        $balanceLabel = abs($balance - round($balance)) < 0.00001
            ? number_format($balance, 0)
            : number_format($balance, 2);
        $diamondIcon = asset('assets/custom/img/diamond.png');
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

                <div class="gift-lookup" id="giftLookup">
                    <button type="button" class="gift-lookup__method" id="giftLookupMethod"
                        aria-haspopup="dialog" aria-controls="giftMethodSheet">
                        <span id="giftLookupMethodLabel">Phone</span>
                        <svg viewBox="0 0 10 6" aria-hidden="true">
                            <path d="M1 1h8L5 5.5 1 1z" fill="currentColor"/>
                        </svg>
                    </button>
                    <span class="gift-lookup__divider" aria-hidden="true"></span>
                    <input type="text" name="imo_id" id="kt_imo_id" class="gift-lookup__input"
                        value="{{ old('imo_id') }}" placeholder="Enter ID or phone number"
                        autocomplete="off" inputmode="tel">
                    @error('imo_id')
                        <span class="gift-recipient__error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="gift-method" id="giftMethodSheet" hidden>
                    <div class="gift-method__backdrop" id="giftMethodBackdrop"></div>
                    <div class="gift-method__dialog" role="dialog" aria-modal="true" aria-labelledby="giftMethodTitle">
                        <h2 class="gift-method__title" id="giftMethodTitle">Select Search Method</h2>
                        <button type="button" class="gift-method__option" data-method="id" role="radio" aria-checked="false">
                            <span>ID</span>
                            <svg class="gift-method__check" viewBox="0 0 16 16" aria-hidden="true">
                                <path d="M3 8.2 6.2 11.4 13 4.6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </button>
                        <button type="button" class="gift-method__option is-selected" data-method="phone" role="radio" aria-checked="true">
                            <span>Phone</span>
                            <svg class="gift-method__check" viewBox="0 0 16 16" aria-hidden="true">
                                <path d="M3 8.2 6.2 11.4 13 4.6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </button>
                    </div>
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
                                class="gift-card {{ $loop->first ? 'gift-card--selected' : '' }}"
                                data-amount="{{ $packageAmount }}">
                                <span class="gift-card__art">
                                    <img src="{{ $diamondIcon }}" alt="" decoding="async">
                                </span>
                                <span class="gift-card__amount">
                                    <img class="gift-gem" src="{{ $diamondIcon }}" alt="" decoding="async">
                                    {{ $packageLabel }}
                                </span>
                                <span class="gift-card__price">
                                    Price
                                    <img class="gift-gem" src="{{ $diamondIcon }}" alt="" decoding="async">
                                    {{ $packageLabel }}
                                </span>
                            </button>
                        @empty
                            <p class="gift-recipient__error">No diamond packages are available.</p>
                        @endforelse
                    </div>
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
                            <img class="gift-gem" src="{{ $diamondIcon }}" alt="" decoding="async">
                            <strong id="priceValue">0</strong>
                        </div>
                        <div class="gift-dock__balance">
                            Balance
                            <img class="gift-gem" src="{{ $diamondIcon }}" alt="" decoding="async">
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
                        <img src="{{ $diamondIcon }}" alt="" decoding="async">
                        <strong id="giftModalAmount">0</strong>
                    </p>
                    <p class="gift-modal__id"><span id="giftModalIdLabel">Phone</span>: <span id="giftModalId"></span></p>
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
