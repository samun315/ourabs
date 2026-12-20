@extends('master')

@section('title', 'Team Seller History')

@section('page_css')
    <link href="{{ asset('assets/custom/css/dashboard/team-sellers.css') }}?v={{ filemtime(public_path('assets/custom/css/dashboard/team-sellers.css')) }}"
        rel="stylesheet" type="text/css" />
@endsection

@section('content')
    <x-toolbar-component title="History" :breadcrumbs="[
        ['label' => 'Home', 'url' => route('dashboard')],
        // ['label' => 'Team Sellers', 'url' => route('dashboard.team-sellers')],
        // ['label' => $seller->full_name, 'active' => true],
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
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($transfers as $transfer)
                                    @php
                                        $amount = (float) $transfer->amount;
                                        $amountLabel = abs($amount - round($amount)) < 0.00001
                                            ? number_format($amount, 0)
                                            : number_format($amount, 2);
                                    @endphp
                                    <tr>
                                        <td>{{ optional($transfer->created_at)->timezone(config('dashboard.transferred_today_timezone', 'Asia/Dhaka'))->format('d/m/Y H:i') }}</td>
                                        <td>{{ $transfer->imo_id ?: $transfer->phone_number }}</td>
                                        <td>{{ $amountLabel }}</td>
                                        <td>{{ $transfer->status }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4">No transfers yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </article>
            </div>
        </div>
    </div>
@endsection
