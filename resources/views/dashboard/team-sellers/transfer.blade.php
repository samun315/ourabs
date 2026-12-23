@extends('master')
@section('title', 'Team Transfer')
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
        $defaultAmount = old('amount', $packages->first()->amount ?? 10);
    @endphp

    <x-toolbar-component title="Team Transfer" :breadcrumbs="[
        ['label' => 'Home', 'url' => route('dashboard')],
        ['label' => 'Team Sellers', 'url' => route('dashboard.team-sellers')],
    ]"
        actionUrl="{{ route('dashboard.team-sellers') }}" actionIcon="fas fa-arrow-left"
        actionLabel="Team Sellers" />

    <div class="post d-flex flex-column-fluid" id="kt_post">
        <div id="kt_content_container" class="container-fluid">
            @include('message')
            <form method="POST" id="giftForm" class="gift-sheet"
                action="{{ route('dashboard.team-sellers.transfer.store', $seller->id) }}"
                data-balance="{{ $balance }}"
                data-recipient="{{ $seller->full_name }}"
                data-old-amount="{{ old('amount') }}">
                @csrf
                <input type="hidden" name="amount" id="diamond_amount" value="{{ $defaultAmount }}">

                <div class="gift-lookup">
                    <span class="gift-lookup__method">User</span>
                    <span class="gift-lookup__divider" aria-hidden="true"></span>
                    <input type="text" class="gift-lookup__input" value="{{ $seller->full_name }}"
                        readonly aria-label="Subdistributor">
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
                            value="{{ (int) $defaultAmount }}"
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
                    <p class="gift-modal__id">User: <span id="giftModalId">{{ $seller->full_name }}</span></p>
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
        src="{{ asset('assets/custom/js/dashboard/team-seller-transfer.js') }}?v={{ filemtime(public_path('assets/custom/js/dashboard/team-seller-transfer.js')) }}">
    </script>
@endsection
