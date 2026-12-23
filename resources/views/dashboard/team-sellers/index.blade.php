@extends('master')

@section('title', 'Team Sellers')

@section('page_css')
    <link href="{{ asset('assets/custom/css/dashboard/team-sellers.css') }}?v={{ filemtime(public_path('assets/custom/css/dashboard/team-sellers.css')) }}"
        rel="stylesheet" type="text/css" />
    @if (session('team_transfer'))
        <link href="{{ asset('assets/custom/css/transferSubDistributor/style.css') }}?v={{ filemtime(public_path('assets/custom/css/transferSubDistributor/style.css')) }}"
            rel="stylesheet" type="text/css" />
    @endif
@endsection

@section('content')
    <x-toolbar-component title="Team Sellers" :breadcrumbs="[
        ['label' => 'Home', 'url' => route('dashboard')],
        //['label' => 'Team Sellers', 'active' => true],
    ]" />

    <div class="post d-flex flex-column-fluid" id="kt_post">
        <div id="kt_content_container" class="container-fluid">
            @include('message')
            <div class="team-sellers team-sellers--team">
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
                    <article class="team-seller">
                        <div class="team-seller__top">
                            <img class="team-seller__avatar" src="{{ $avatar }}" alt="{{ $seller->full_name }}">
                            <div class="team-seller__identity">
                                <h2 class="team-seller__name">{{ $seller->full_name }}</h2>
                                <p class="team-seller__phone">{{ $seller->phone ?: '—' }}</p>
                                <p class="team-seller__balance">
                                    Balance
                                    <svg viewBox="0 0 32 32" aria-hidden="true">
                                        <path d="M7 5h18l5 8L16 28 2 13l5-8z" fill="#F5C542"/>
                                        <path d="M7 5h18L16 13 7 5z" fill="#FFE7A3"/>
                                        <path d="M2 13h28L16 28 2 13z" fill="#E6A817"/>
                                    </svg>
                                    <strong>{{ $balanceLabel }}</strong>
                                </p>
                            </div>
                        </div>

                        <p class="team-seller__stat">Transfer diamonds this week: {{ $transferLabel }}</p>

                        <div class="team-seller__actions">
                            <button type="button" class="team-seller__status {{ $seller->active === 'YES' ? 'is-active' : 'is-inactive' }}"
                                data-id="{{ $seller->id }}"
                                data-active="{{ $seller->active === 'YES' ? 'YES' : 'NO' }}"
                                data-status-url="{{ route('dashboard.team-sellers.status', $seller->id) }}">
                                {{ $seller->active === 'YES' ? 'Active' : 'Deactive' }}
                            </button>
                            <a class="team-seller__history" href="{{ route('dashboard.team-sellers.history', $seller->id) }}">History</a>
                            @can('marchant.transfer.balance.sub-distributor.index')
                                <a class="team-seller__transfer"
                                    href="{{ route('dashboard.team-sellers.transfer', $seller->id) }}">Team Transfer</a>
                            @endcan
                        </div>
                    </article>
                @empty
                    <div class="team-seller team-seller--empty">
                        <p>No sub-distributors have been created for this account yet.</p>
                    </div>
                @endforelse
            </div>
            @if ($receipt = session('team_transfer'))
                <div class="transfer-success" id="transferSuccessModal">
                    <div class="transfer-success__backdrop" id="transferSuccessBackdrop"></div>
                    <div class="transfer-success__dialog" role="dialog" aria-modal="true" aria-labelledby="transferSuccessTitle">
                        <div class="transfer-success__mark" aria-hidden="true">
                            <svg viewBox="0 0 48 48">
                                <circle cx="24" cy="24" r="20" fill="none" stroke="#3b82f6" stroke-width="2.5"/>
                                <path d="M15 24.5l6 6 12-13" fill="none" stroke="#3b82f6" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                        <h2 class="transfer-success__title" id="transferSuccessTitle">Successful</h2>
                        <dl class="transfer-success__rows">
                            <div>
                                <dt>Recipient</dt>
                                <dd>{{ $receipt['recipient'] }}</dd>
                            </div>
                            <div>
                                <dt>Amount</dt>
                                <dd>
                                    <img class="transfer-success__gem" src="{{ asset('assets/custom/img/diamond.png') }}" alt="">
                                    {{ $receipt['amount'] }}
                                </dd>
                            </div>
                            <div>
                                <dt>Sender</dt>
                                <dd>{{ $receipt['agent'] }}</dd>
                            </div>
                            <div>
                                <dt>Sent</dt>
                                <dd>{{ $receipt['sent'] }}</dd>
                            </div>
                            <div>
                                <dt>Status</dt>
                                <dd>{{ $receipt['status'] }}</dd>
                            </div>
                        </dl>
                        <button type="button" class="transfer-success__close" id="transferSuccessClose">Done</button>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@section('page_script')
    <script src="{{ asset('assets/custom/js/dashboard/distributor-status.js') }}?v={{ filemtime(public_path('assets/custom/js/dashboard/distributor-status.js')) }}"></script>
    <script src="{{ asset('assets/custom/js/dashboard/team-seller-receipt.js') }}?v={{ filemtime(public_path('assets/custom/js/dashboard/team-seller-receipt.js')) }}"></script>
@endsection
