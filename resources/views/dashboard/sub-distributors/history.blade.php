@extends('master')

@section('title', 'Subdistributor History')

@section('page_css')
    <link href="{{ asset('assets/custom/css/dashboard/team-sellers.css') }}?v={{ filemtime(public_path('assets/custom/css/dashboard/team-sellers.css')) }}"
        rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/custom/css/transferSubDistributor/style.css') }}?v={{ filemtime(public_path('assets/custom/css/transferSubDistributor/style.css')) }}"
        rel="stylesheet" type="text/css" />
@endsection

@section('content')
    <x-toolbar-component title="History" :breadcrumbs="[
        ['label' => 'Home', 'url' => route('dashboard')],
        ['label' => 'Subdistributor', 'url' => route('dashboard.admin.sub-distributors')],
    ]" />

    <div class="post d-flex flex-column-fluid" id="kt_post">
        <div id="kt_content_container" class="container-fluid">
            <div class="team-sellers">
                <article class="team-seller">
                    <div class="team-seller__top">
                        <div class="team-seller__identity">
                            <h2 class="team-seller__name">{{ $seller->full_name }}</h2>
                            <div class="team-seller__meta">
                                <span>ID: {{ $seller->imo_id ?: $seller->id }}</span>
                            </div>
                            <p class="team-seller__distributor">
                                Distributor: {{ $seller->distributor_name ?: '—' }}
                            </p>
                        </div>
                    </div>

                    <div class="team-seller__table-scroll">
                        <table class="team-seller__table">
                            <thead>
                                <tr>
                                    <th scope="col">Time</th>
                                    <th scope="col">User</th>
                                    <th scope="col">Diamonds</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($transfers as $transfer)
                                    @php
                                        $amount = (float) $transfer->amount;
                                        $amountLabel = abs($amount - round($amount)) < 0.00001
                                            ? number_format($amount, 0)
                                            : number_format($amount, 2);
                                        $sentAt = optional($transfer->created_at)->timezone(config('dashboard.transferred_today_timezone', 'Asia/Dhaka'));
                                    @endphp
                                    <tr>
                                        <td>{{ $sentAt?->format('d/m/Y H:i') }}</td>
                                        <td>{{ $transfer->imo_id ?: $transfer->phone_number }}</td>
                                        <td>{{ $amountLabel }}</td>
                                        <td>{{ $transfer->status }}</td>
                                        <td>
                                            <button type="button" class="team-seller__show"
                                                data-recipient="{{ $transfer->imo_id ?: $transfer->phone_number }}"
                                                data-amount="{{ $amountLabel }}"
                                                data-agent="{{ $seller->full_name }}"
                                                data-sent="{{ $sentAt?->format('Y-m-d') }}"
                                                data-status="{{ $transfer->status }}">
                                                <i class="fas fa-eye"></i><span> Show</span>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5">No transfers yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </article>
            </div>
        </div>
    </div>

    <div class="transfer-success" id="transferReceipt" hidden>
        <div class="transfer-success__backdrop" id="transferReceiptBackdrop"></div>
        <div class="transfer-success__dialog" role="dialog" aria-modal="true" aria-labelledby="transferReceiptTitle">
            <div class="transfer-success__mark" aria-hidden="true">
                <svg viewBox="0 0 48 48">
                    <circle cx="24" cy="24" r="20" fill="none" stroke="#3b82f6" stroke-width="2.5"/>
                    <path d="M15 24.5l6 6 12-13" fill="none" stroke="#3b82f6" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <h2 class="transfer-success__title" id="transferReceiptTitle">Successful</h2>
            <dl class="transfer-success__rows">
                <div>
                    <dt>Gift recipient</dt>
                    <dd id="modal_to_user"></dd>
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
                    <dd id="modal_from_user"></dd>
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
            <button type="button" class="transfer-success__close" id="transferReceiptClose">Done</button>
        </div>
    </div>
@endsection

@section('page_script')
    <script src="{{ asset('assets/custom/js/dashboard/sub-distributor-history.js') }}?v={{ filemtime(public_path('assets/custom/js/dashboard/sub-distributor-history.js')) }}"></script>
@endsection
