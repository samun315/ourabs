@extends('master')

@section('title', 'Subdistributor')

@section('page_css')
    <link href="{{ asset('assets/custom/css/dashboard/team-sellers.css') }}?v={{ filemtime(public_path('assets/custom/css/dashboard/team-sellers.css')) }}"
        rel="stylesheet" type="text/css" />
@endsection

@section('content')
    <x-toolbar-component title="Subdistributor" :breadcrumbs="[
        ['label' => 'Home', 'url' => route('dashboard')],
    ]" />

    <div class="post d-flex flex-column-fluid" id="kt_post">
        <div id="kt_content_container" class="container-fluid">
            @include('message')
            <div class="team-sellers team-sellers--sub-distributors">
                @if ($sellers->isNotEmpty())
                    <label class="team-sellers__search">
                        <span class="visually-hidden">Search sub-distributors</span>
                        <input type="search" id="accountSearch" placeholder="Search by name, email, phone" autocomplete="off">
                    </label>
                @endif
                @forelse ($sellers as $seller)
                    @php
                        $avatar = !empty($seller->profile_img) && is_file(public_path('uploads/user/profile/' . $seller->profile_img))
                            ? asset('uploads/user/profile/' . $seller->profile_img)
                            : asset('assets/media/avatars/300-1.jpg');
                        $balance = (float) ($seller->current_balance ?? 0);
                        $balanceLabel = abs($balance - round($balance)) < 0.00001
                            ? number_format($balance, 0)
                            : number_format($balance, 2);
                        $transferAmount = (float) $seller->transfer_amount;
                        $transferLabel = abs($transferAmount - round($transferAmount)) < 0.00001
                            ? number_format($transferAmount, 0)
                            : number_format($transferAmount, 2);
                    @endphp
                    <article class="team-seller" data-name="{{ $seller->full_name }}" data-email="{{ $seller->email }}" data-phone="{{ $seller->phone }}">
                        <div class="team-seller__top">
                            <img class="team-seller__avatar" src="{{ $avatar }}" alt="{{ $seller->full_name }}">
                            <div class="team-seller__identity">
                                <h2 class="team-seller__name">{{ $seller->full_name }}</h2>
                                <p class="team-seller__balance">
                                    Balance
                                    <svg viewBox="0 0 32 32" aria-hidden="true">
                                        <path d="M7 5h18l5 8L16 28 2 13l5-8z" fill="#F5C542"/>
                                        <path d="M7 5h18L16 13 7 5z" fill="#FFE7A3"/>
                                        <path d="M2 13h28L16 28 2 13z" fill="#E6A817"/>
                                    </svg>
                                    <strong>{{ $balanceLabel }}</strong>
                                </p>
                                <p class="team-seller__distributor">
                                    Distributor: {{ $seller->distributor_name ?: '—' }}
                                </p>
                            </div>
                        </div>

                        <p class="team-seller__stat">Transfer diamonds this week: {{ $transferLabel }}</p>

                        <div class="team-seller__actions">
                            <button type="button" class="team-seller__status {{ $seller->active === 'YES' ? 'is-active' : 'is-inactive' }}"
                                data-id="{{ $seller->id }}"
                                data-active="{{ $seller->active === 'YES' ? 'YES' : 'NO' }}"
                                data-status-url="{{ route('dashboard.admin.sub-distributors.status', $seller->id) }}">
                                {{ $seller->active === 'YES' ? 'Active' : 'Deactive' }}
                            </button>
                            <a class="team-seller__history" href="{{ route('dashboard.admin.sub-distributors.history', $seller->id) }}">History</a>
                            @can('payment.adjust.balance.index')
                                <a class="team-seller__send" href="{{ route('dashboard.admin.sub-distributors.send', $seller->id) }}">Send balance</a>
                            @endcan
                        </div>
                    </article>
                @empty
                    <div class="team-seller team-seller--empty">
                        <p>No sub-distributors found.</p>
                    </div>
                @endforelse
                <div class="team-seller team-seller--empty" id="accountSearchEmpty" hidden>
                    <p>No sub-distributors match this search.</p>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('page_script')
    <script src="{{ asset('assets/custom/js/dashboard/sub-distributors.js') }}?v={{ filemtime(public_path('assets/custom/js/dashboard/sub-distributors.js')) }}"></script>
    <script src="{{ asset('assets/custom/js/dashboard/distributor-status.js') }}?v={{ filemtime(public_path('assets/custom/js/dashboard/distributor-status.js')) }}"></script>
@endsection
