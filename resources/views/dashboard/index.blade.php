@extends('master')

@section('title', 'Dashboard')

@section('page_css')
    <link
        href="{{ asset('assets/custom/css/dashboard/style.css') }}?v={{ filemtime(public_path('assets/custom/css/dashboard/style.css')) }}"
        rel="stylesheet" type="text/css" />
@endsection

@section('content')
    @php
        $formatDiamond = function ($value): string {
            $number = (float) ($value ?? 0);
            $decimals = abs($number - round($number)) < 0.00001 ? 0 : 2;

            return number_format($number, $decimals);
        };

        $profileImage = getLoggedInUserInfo('logged_session_data.profile_img');
        $profile = [
            'name' => getLoggedInUserInfo('logged_session_data.full_name'),
            'email' => getLoggedInUserInfo('logged_session_data.email'),
            'avatar' => !empty($profileImage)
                ? asset('uploads/user/profile/' . $profileImage)
                : asset('assets/media/avatars/300-1.jpg'),
        ];

        $updatedAt = \Carbon\Carbon::now('Asia/Dhaka')->format('d/m/Y H:i:s') . ' (GMT+06:00)';
        $diamondBalance = $formatDiamond($user_diamond->current_balance ?? 0);
    @endphp

    <x-toolbar-component title="Dashboard" :breadcrumbs="[['label' => 'Home', 'url' => route('dashboard')], ['label' => 'Dashboard', 'active' => true]]" />

    <div class="post d-flex flex-column-fluid" id="kt_post">
        <div id="kt_content_container" class="container-fluid">
            <div class="abs-dash">
                @can('dashboard.admin')
                    @php
                        $adminActions = [];

                        if (auth()->user()->can('report.total.diamond.index')) {
                            $adminActions[] = [
                                'url' => route('report.total.diamond.index'),
                                'icon' => 'fas fa-gem',
                                'tone' => 'gold',
                                'label' => 'Total Balance',
                                'count' => $formatDiamond($total_balance),
                            ];
                        }

                        if (auth()->user()->can('marchant.order.balance.approve.index')) {
                            $adminActions[] = [
                                'url' => route('marchant.order.balance.approve.index'),
                                'icon' => 'fas fa-shopping-cart',
                                'tone' => 'orange',
                                'label' => 'Pending Order',
                                'count' => $pending_order,
                            ];
                        }

                        if (auth()->user()->can('marchant.balance.request.approve.index')) {
                            $adminActions[] = [
                                'url' => route('marchant.balance.request.approve.index'),
                                'icon' => 'fas fa-file-alt',
                                'tone' => 'blue',
                                'label' => 'Pending Request',
                                'count' => $pending_request,
                            ];
                        }

                        if (auth()->user()->can('marchant.request.approve.whitelist.index')) {
                            $adminActions[] = [
                                'url' => route('marchant.request.approve.whitelist.index'),
                                'icon' => 'fas fa-mobile-alt',
                                'tone' => 'green',
                                'label' => 'Pending Whitelist',
                                'count' => $pending_whitelist,
                            ];
                        }

                        if (auth()->user()->can('marchant.sub-distributor.balance.request.approve.index')) {
                            $adminActions[] = [
                                'url' => route('marchant.sub-distributor.balance.request.approve.index'),
                                'icon' => 'fas fa-exchange-alt',
                                'tone' => 'violet',
                                'label' => "Today's Transfer",
                                'count' => $formatDiamond($todays_transfer_balance),
                            ];
                        }
                    @endphp

                    @include('dashboard.partials.panel', [
                        'heroValue' => auth()->user()->can('report.total.diamond.index')
                            ? $formatDiamond($total_balance)
                            : null,
                        'heroUrl' => auth()->user()->can('report.total.diamond.index')
                            ? route('report.total.diamond.index')
                            : null,
                        'profile' => null,
                        'actions' => $adminActions,
                        'columns' => ['Time', 'Pending Orders', 'Pending Requests', 'Whitelist'],
                        'rows' => [
                            ['Today', $pending_order, $pending_request, $pending_whitelist],
                            ["Today's Transfer", $formatDiamond($todays_transfer_balance), '—', '—'],
                        ],
                        'updatedAt' => $updatedAt,
                    ])
                @endcan

                @can('dashboard.distributor')
                    @include('dashboard.partials.panel', [
                        'heroValue' => $diamondBalance,
                        'heroUrl' => null,
                        'profile' => $profile,
                        'actions' => [
                            [
                                'url' => route('marchant.sub-distributor.balance.request.create'),
                                'icon' => 'fas fa-gem',
                                'tone' => 'gold',
                                'label' => 'Transfer Diamonds',
                                //'count' => $user_request ?? 0,
                            ],
                            [
                                'url' => route('marchant.order.balance.index'),
                                'icon' => 'fas fa-dollar-sign',
                                'tone' => 'green',
                                'label' => 'Diamonds Purchase',
                                //'count' => $user_order ?? 0,
                            ],
                            [
                                'url' => route('marchant.sub-distributor.balance.request.index'),
                                'icon' => 'fas fa-exchange-alt',
                                'tone' => 'blue',
                                'label' => 'Buyers',
                                //'count' => $formatDiamond($transferred_today ?? 0),
                            ],
                            [
                                'url' => route('marchant.sub-distributor.balance.request.index'),
                                'icon' => 'fas fa-gift',
                                'tone' => 'violet',
                                'label' => 'History',
                            ],
                            [
                                'url' => route('dashboard.team-sellers'),
                                'icon' => 'fas fa-user-friends',
                                'tone' => 'teal',
                                'label' => 'Team Sellers',
                                'count' => $team_seller_count ?? 0,
                            ],
                        ],
                        'columns' => ['Time', 'Orders', 'Requests', 'Transferred'],
                        'rows' => [
                            [
                                'Today',
                                $user_order ?? 0,
                                $user_request ?? 0,
                                $formatDiamond($transferred_today ?? 0),
                            ],
                        ],
                        'updatedAt' => $updatedAt,
                    ])
                @endcan

                @can('dashboard.sub.distributor')
                    @include('dashboard.partials.panel', [
                        'heroValue' => $diamondBalance,
                        'heroUrl' => null,
                        'profile' => $profile,
                        'actions' => [
                            [
                                'url' => route('marchant.sub-distributor.balance.request.index'),
                                'icon' => 'fas fa-gem',
                                'tone' => 'gold',
                                'label' => 'Transferred Today',
                                'count' => $formatDiamond($transferred_today ?? 0),
                            ],
                            [
                                'url' => route('marchant.sub-distributor.balance.request.index'),
                                'icon' => 'fas fa-gift',
                                'tone' => 'teal',
                                'label' => 'Send Diamond to End User',
                            ],
                        ],
                        'columns' => ['Time', 'Requests', 'Transferred'],
                        'rows' => [['Today', $user_request ?? 0, $formatDiamond($transferred_today ?? 0)]],
                        'updatedAt' => $updatedAt,
                    ])
                @endcan
            </div>
        </div>
    </div>
@endsection
