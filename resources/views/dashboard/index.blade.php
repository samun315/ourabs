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

    <x-toolbar-component title="Dashboard" :breadcrumbs="[
        ['label' => 'Home', 'url' => route('dashboard')],
        //['label' => 'Dashboard', 'active' => true]
        ]" />

    <div class="post d-flex flex-column-fluid" id="kt_post">
        <div id="kt_content_container" class="container-fluid">
            <div class="abs-dash">
                @can('dashboard.admin')
                    @php
                        $adminActions = [];

                        $adminActions[] = [
                            'url' => route('dashboard.admin.distributors'),
                            'icon' => 'fas fa-user',
                            'tone' => 'violet',
                            'label' => 'Distributor',
                        ];

                        $adminActions[] = [
                            'url' => route('dashboard.admin.sub-distributors'),
                            'icon' => 'fas fa-users',
                            'tone' => 'violet',
                            'label' => 'Subdistributor',
                        ];

                        if (auth()->user()->can('report.transaction.history.index')) {
                            $adminActions[] = [
                                'url' => route('report.transaction.history.index'),
                                'icon' => 'fas fa-clock',
                                'tone' => 'violet',
                                'label' => 'History',
                            ];
                        }

                        if (auth()->user()->can('marchant.sub-distributor.balance.request.approve.index')) {
                            $adminActions[] = [
                                'url' => route('marchant.sub-distributor.balance.request.approve.index'),
                                'icon' => 'fas fa-history',
                                'tone' => 'violet',
                                'label' => 'All History',
                            ];
                        }

                        if (auth()->user()->can('marchant.order.balance.approve.index')) {
                            $adminActions[] = [
                                'url' => route('marchant.order.balance.approve.index'),
                                'icon' => 'fas fa-shopping-cart',
                                'tone' => 'violet',
                                'label' => 'Pending Order',
                                'count' => $pending_order,
                            ];
                        }

                        if (auth()->user()->can('payment.manual.gateway.index')) {
                            $adminActions[] = [
                                'url' => route('payment.manual.gateway.index'),
                                'icon' => 'fas fa-credit-card',
                                'tone' => 'violet',
                                'label' => 'Gateway',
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
                        'columns' => ['Time', 'Total', 'Distributor', 'Sub-distributor'],
                        'rows' => [
                            [
                                'Today',
                                $formatDiamond(($admin_distributor_transfer ?? 0) + ($admin_sub_distributor_transfer ?? 0)),
                                $formatDiamond($admin_distributor_transfer ?? 0),
                                $formatDiamond($admin_sub_distributor_transfer ?? 0),
                            ],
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
                                'tone' => 'violet',
                                'label' => 'Transfer Diamonds',
                                'hint' => 'Send diamonds',
                            ],
                            [
                                'url' => route('marchant.order.balance.create'),
                                'icon' => 'fas fa-plus',
                                'tone' => 'violet',
                                'label' => 'Diamonds Purchase',
                                'hint' => 'Add diamonds',
                            ],
                            [
                                'url' => route('marchant.order.balance.index'),
                                'icon' => 'fas fa-exchange-alt',
                                'tone' => 'violet',
                                'label' => 'Purchase History',
                                'hint' => 'Order list',
                            ],
                            [
                                'url' => route('marchant.sub-distributor.balance.request.index'),
                                'icon' => 'fas fa-clock',
                                'tone' => 'violet',
                                'label' => 'History',
                                'hint' => 'Transactions',
                            ],
                            [
                                'url' => route('dashboard.team-sellers'),
                                'icon' => 'fas fa-user',
                                'tone' => 'violet',
                                'label' => 'Team Sellers',
                                'hint' => 'Your network',
                                'count' => $team_seller_count ?? 0,
                            ],
                            [
                                'url' => route('marchant.transfer.balance.sub-distributor.index'),
                                'icon' => 'fas fa-history',
                                'tone' => 'violet',
                                'label' => 'Subdistributor History',
                                'hint' => 'Transfer list',
                            ],
                        ],
                        'columns' => ['Time', 'Own sell', 'Team sell'],
                        'rows' => [
                            [
                                'Today',
                                $formatDiamond($own_sell ?? 0),
                                $formatDiamond($team_sell ?? 0),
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
                                'url' => route('marchant.sub-distributor.balance.request.create'),
                                'icon' => 'fas fa-gem',
                                'tone' => 'violet',
                                'label' => 'Send Diamond',
                            ],
                            [
                                'url' => route('marchant.sub-distributor.balance.request.index'),
                                'icon' => 'fas fa-clock',
                                'tone' => 'violet',
                                'label' => 'History',
                            ],
                            [
                                'url' => route('marchant.transfer.balance.sub-distributor.index'),
                                'icon' => 'fas fa-exchange-alt',
                                'tone' => 'violet',
                                'label' => 'Purchase History',
                            ],
                        ],
                        'columns' => ['Time', 'Transferred'],
                        'rows' => [['Today', $formatDiamond($transferred_today ?? 0)]],
                        'updatedAt' => $updatedAt,
                    ])
                @endcan

                <section class="abs-dash__panel abs-dash__orders">
                    <div class="abs-dash__orders-head">
                        <h2>Last 10 Orders</h2>
                        @can('dashboard.sub.distributor')
                            @can('marchant.sub-distributor.balance.request.index')
                                <a href="{{ route('marchant.sub-distributor.balance.request.index') }}">View all</a>
                            @endcan
                        @else
                            @can('marchant.order.balance.index')
                                <a href="{{ route('marchant.order.balance.index') }}">View all</a>
                            @endcan
                        @endcan
                    </div>
                    <div class="card">
                        <div class="card-body pt-3 pb-4">
                            <div class="abs-dash__orders-scroll">
                                <table class="abs-dash__orders-table">
                                    <thead>
                                        <tr>
                                            <th scope="col">ID</th>
                                            @can('dashboard.sub.distributor')
                                                <th scope="col">User</th>
                                                <th scope="col">Diamond</th>
                                            @else
                                                <th scope="col">Amount</th>
                                                <th scope="col">Diamond</th>
                                            @endcan
                                            <th scope="col">Status</th>
                                            <th scope="col">
                                                <span class="d-none d-md-inline">Created Time</span>
                                                <span class="d-md-none">Date</span>
                                            </th>
                                            <th scope="col">
                                                <span class="d-none d-md-inline">Actions</span>
                                                <span class="d-md-none">Act</span>
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @can('dashboard.sub.distributor')
                                            @forelse ($recent_transfers as $transfer)
                                                @php
                                                    $statusKey = strtolower((string) $transfer->status);
                                                    $badgeClass = in_array($statusKey, ['transferred', 'failed', 'pending', 'processing', 'cancelled'], true)
                                                        ? $statusKey
                                                        : 'cancelled';
                                                    $recipient = $transfer->imo_id ?: $transfer->phone_number;
                                                    $amount = (float) $transfer->amount;
                                                    $amountLabel = abs($amount - round($amount)) < 0.00001
                                                        ? number_format($amount, 0)
                                                        : number_format($amount, 2);
                                                    $sentAt = \Carbon\Carbon::parse($transfer->created_at)->timezone('Asia/Dhaka');
                                                @endphp
                                                <tr>
                                                    <td>{{ $transfer->balance_transfer_id }}</td>
                                                    <td>{{ $recipient }}</td>
                                                    <td>{{ $amountLabel }}</td>
                                                    <td>
                                                        <span class="status-badge {{ $badgeClass }}">{{ strtoupper((string) $transfer->status) }}</span>
                                                    </td>
                                                    <td>{{ $sentAt->format('Y-m-d h:i A') }}</td>
                                                    <td>
                                                        <button type="button" class="btn-show showTransferBtn"
                                                            data-recipient="{{ $recipient }}"
                                                            data-amount="{{ $amountLabel }}"
                                                            data-sent="{{ $sentAt->format('Y-m-d') }}"
                                                            data-status="{{ $transfer->status }}">
                                                            <i class="fas fa-eye"></i><span class="btn-show-text"> Show</span>
                                                        </button>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="6">No orders yet.</td>
                                                </tr>
                                            @endforelse
                                        @else
                                        @forelse ($recent_orders as $order)
                                            @php
                                                $statusKey = strtolower((string) $order->status);
                                                $badgeClass = in_array($statusKey, ['pending', 'paid'], true) ? $statusKey : 'cancelled';
                                            @endphp
                                            <tr>
                                                <td>{{ $order->id }}</td>
                                                <td>{{ $order->amount }}</td>
                                                <td>{{ $order->diamond_quantity }}</td>
                                                <td>
                                                    <span class="status-badge {{ $badgeClass }}">{{ strtoupper((string) $order->status) }}</span>
                                                </td>
                                                <td>{{ \Carbon\Carbon::parse($order->created_at)->timezone('Asia/Dhaka')->format('Y-m-d h:i A') }}</td>
                                                <td>
                                                    <button type="button" data-id="{{ $order->id }}" class="btn-show showOrderBtn">
                                                        <i class="fas fa-eye"></i><span class="btn-show-text"> Show</span>
                                                    </button>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6">No orders yet.</td>
                                            </tr>
                                        @endforelse
                                        @endcan
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </section>

                @can('dashboard.sub.distributor')
                    @include('marchant.endUserBalanceRequest.modal.showBalanceModal')
                @else
                    @include('marchant.order.modal.showOrderModal')
                @endcan
            </div>
        </div>
    </div>
@endsection

@section('page_script')
    <script src="{{ asset('assets/custom/js/dashboard/orders.js') }}?v={{ filemtime(public_path('assets/custom/js/dashboard/orders.js')) }}"></script>
@endsection
