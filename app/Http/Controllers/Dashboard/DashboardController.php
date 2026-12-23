<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Hrm\Employee\Employee;
use App\Models\Sales\Lead\Lead;
use App\Models\Sales\Opportunity\Opportunity;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Models\Marchant\OrderBalance;
use App\Models\Marchant\BalanceRequest;
use App\Models\Marchant\EndUserBalance;
use App\Models\Payment\Account;
use App\Models\User;
use App\Services\Report\DailyAmountCalculator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    public function __construct(protected DailyAmountCalculator $dailyAmountCalculator) {}

    public function index(): View
    {
        Gate::authorize('dashboard');

        $roleId = (int) (Auth::user()->role_id ?? 0);
        $isAdmin = $roleId === 1;
        $isDistributor = $roleId === (int) config('dashboard.distributor_role_id', 2);
        $isSubDistributor = $roleId === (int) config('dashboard.sub_distributor_role_id', 3);

        $data = [
            'pending_order' => 0,
            'pending_request' => 0,
            'pending_whitelist' => 0,
            'pending_transfer' => 0,
            'user_order' => 0,
            'user_diamond' => null,
            'user_request' => 0,
            'team_seller_count' => 0,
            'total_balance' => 0,
            'todays_transfer_balance' => 0,
            'transferred_today' => 0,
            'own_sell' => 0,
            'team_sell' => 0,
            'admin_distributor_transfer' => 0,
            'admin_sub_distributor_transfer' => 0,
            'recent_orders' => collect(),
            'recent_transfers' => collect(),
        ];

        if ($isAdmin || $isDistributor) {
            $data['recent_orders'] = OrderBalance::query()
                ->where('created_by', loggedInUserId())
                ->latest()
                ->limit(10)
                ->get(['id', 'amount', 'diamond_quantity', 'status', 'created_at']);
        }

        if ($isAdmin) {
            $data['pending_order'] = OrderBalance::where('status', 'Pending')->count();
            $data['total_balance'] = Account::query()->sum('current_balance');
            [$data['admin_distributor_transfer'], $data['admin_sub_distributor_transfer']] = $this->getAdminTodayTransferSums();
        }

        if ($isDistributor || $isSubDistributor) {
            $data['user_diamond'] = Account::query()->where('user_id', loggedInUserId())->first(['current_balance']);
        }

        if ($isDistributor) {
            $data['team_seller_count'] = User::query()
                ->where('role_id', (int) config('dashboard.sub_distributor_role_id', 3))
                ->where('created_by', loggedInUserId())
                ->count();
            [$data['own_sell'], $data['team_sell']] = $this->getDistributorSellSums();
        }

        if ($isSubDistributor) {
            $data['transferred_today'] = $this->getTransferredTodaySum();
            $data['recent_transfers'] = EndUserBalance::query()
                ->where('created_by', loggedInUserId())
                ->orderByDesc('balance_transfer_id')
                ->limit(10)
                ->get(['balance_transfer_id', 'amount', 'imo_id', 'phone_number', 'status', 'created_at']);
        }

        return view('dashboard.index', $data);
    }

    private function getTransferredTodaySum(): float|int
    {
        $roleId = (int) (Auth::user()->role_id ?? 0);
        $distributorRoleId = (int) config('dashboard.distributor_role_id');
        $subDistributorRoleId = (int) config('dashboard.sub_distributor_role_id');

        if (! in_array($roleId, [$distributorRoleId, $subDistributorRoleId], true)) {
            return 0;
        }

        [$startAt, $endAt] = $this->dailyAmountCalculator->queryBounds();

        if ($roleId === $distributorRoleId) {
            return (float) BalanceRequest::query()
                ->where('created_by', loggedInUserId())
                ->where('status', 'Transferred')
                ->where('created_at', '>=', $startAt)
                ->where('created_at', '<=', $endAt)
                ->sum('amount');
        }

        return (float) EndUserBalance::query()
            ->where('created_by', loggedInUserId())
            ->where('status', 'Transferred')
            ->where('created_at', '>=', $startAt)
            ->where('created_at', '<=', $endAt)
            ->sum('amount');
    }

    /**
     * Own sell is this distributor's end-user transfers.
     * Team sell is transfers by sub-distributors this distributor created.
     * The window is 22:00:01 through 21:59:59 the next day.
     *
     * @return array{0: float, 1: float}
     */
    private function getDistributorSellSums(): array
    {
        $roleId = (int) (Auth::user()->role_id ?? 0);
        if ($roleId !== (int) config('dashboard.distributor_role_id')) {
            return [0.0, 0.0];
        }

        [$startAt, $endAt] = $this->dailyAmountCalculator->queryBounds();

        $sellerIds = User::query()
            ->where('role_id', (int) config('dashboard.sub_distributor_role_id', 3))
            ->where('created_by', loggedInUserId())
            ->pluck('id');

        $ownSell = (float) EndUserBalance::query()
            ->where('created_by', loggedInUserId())
            ->where('status', 'Transferred')
            ->where('created_at', '>=', $startAt)
            ->where('created_at', '<=', $endAt)
            ->sum('amount');

        $teamSell = $sellerIds->isEmpty()
            ? 0.0
            : (float) EndUserBalance::query()
                ->whereIn('created_by', $sellerIds)
                ->where('status', 'Transferred')
                ->where('created_at', '>=', $startAt)
                ->where('created_at', '<=', $endAt)
                ->sum('amount');

        return [$ownSell, $teamSell];
    }

    /**
     * Admin today transfer is end-user diamonds with status Transferred.
     * Distributor and sub-distributor are split by the sender's role.
     * The window is 22:00:01 through 21:59:59 the next day.
     *
     * @return array{0: float, 1: float}
     */
    private function getAdminTodayTransferSums(): array
    {
        $roleId = (int) (Auth::user()->role_id ?? 0);
        if ($roleId !== 1) {
            return [0.0, 0.0];
        }

        $distributorRoleId = (int) config('dashboard.distributor_role_id', 2);
        $subDistributorRoleId = (int) config('dashboard.sub_distributor_role_id', 3);
        [$startAt, $endAt] = $this->dailyAmountCalculator->queryBounds();

        $sums = EndUserBalance::query()
            ->join('users', 'users.id', '=', 'end_user_balance_transfers.created_by')
            ->where('end_user_balance_transfers.status', 'Transferred')
            ->where('end_user_balance_transfers.created_at', '>=', $startAt)
            ->where('end_user_balance_transfers.created_at', '<=', $endAt)
            ->whereIn('users.role_id', [$distributorRoleId, $subDistributorRoleId])
            ->groupBy('users.role_id')
            ->selectRaw('users.role_id, SUM(end_user_balance_transfers.amount) as transfer_amount')
            ->pluck('transfer_amount', 'role_id');

        return [
            (float) ($sums[$distributorRoleId] ?? 0),
            (float) ($sums[$subDistributorRoleId] ?? 0),
        ];
    }
}
