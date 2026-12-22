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
use App\Models\Marchant\RequestWhitelist;
use App\Models\Payment\Account;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    public function index(): View
    {
        Gate::authorize('dashboard');

        $data = [];
        $data['pending_order'] = OrderBalance::where('status', 'Pending')->count();
        $data['pending_request'] = BalanceRequest::where('status', 'Pending')->count();
        $data['pending_whitelist'] = RequestWhitelist::where('status', 'Pending')->count();
        $data['pending_transfer'] = OrderBalance::where('status', 'Pending')->count();

        $data['user_order'] = OrderBalance::query()->where('ordered_by', loggedInUserId())->count();
        $data['user_diamond'] = Account::query()->where('user_id', loggedInUserId())->first(['current_balance']);
        $data['user_request'] = BalanceRequest::query()->where('created_by', loggedInUserId())->count();
        $data['team_seller_count'] = User::query()
            ->where('role_id', (int) config('dashboard.sub_distributor_role_id', 3))
            ->where('created_by', loggedInUserId())
            ->count();

        $data['total_balance'] = Account::query()->sum('current_balance');

        $data['todays_transfer_balance'] = EndUserBalance::query()
            ->where('status', 'Transferred')
            ->whereDate('created_at', now()->toDateString()) // Ensures 'Y-m-d' format
            ->sum('amount');

        $data['transferred_today'] = $this->getTransferredTodaySum();
        [$data['own_sell'], $data['team_sell']] = $this->getDistributorSellSums();
        [$data['admin_distributor_transfer'], $data['admin_sub_distributor_transfer']] = $this->getAdminTodayTransferSums();
        $data['recent_orders'] = OrderBalance::query()
            ->where('created_by', loggedInUserId())
            ->latest()
            ->limit(10)
            ->get(['id', 'amount', 'diamond_quantity', 'status', 'created_at']);

        $data['recent_transfers'] = collect();
        if ((int) (Auth::user()->role_id ?? 0) === (int) config('dashboard.sub_distributor_role_id', 3)) {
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

        $timezone = config('dashboard.transferred_today_timezone', 'Asia/Dhaka');
        $startTime = config('dashboard.transferred_today_start', '22:00:01');
        $endTime = config('dashboard.transferred_today_end', '09:59:59');

        // Build window in business TZ, then format in app TZ to match stored created_at
        $appTimezone = config('app.timezone', 'UTC');
        $start = Carbon::yesterday($timezone)
            ->setTimeFromTimeString($startTime)
            ->timezone($appTimezone)
            ->format('Y-m-d H:i:s');
        $end = Carbon::today($timezone)
            ->setTimeFromTimeString($endTime)
            ->timezone($appTimezone)
            ->format('Y-m-d H:i:s');

        if ($roleId === $distributorRoleId) {
            return (float) BalanceRequest::query()
                ->where('created_by', loggedInUserId())
                ->where('status', 'Transferred')
                ->whereBetween('created_at', [$start, $end])
                ->sum('amount');
        }

        [$startAt, $endAt] = $this->businessDayBounds();

        return (float) EndUserBalance::query()
            ->where('created_by', loggedInUserId())
            ->where('status', 'Transferred')
            ->whereBetween('created_at', [$startAt, $endAt])
            ->sum('amount');
    }

    /**
     * Own sell is this distributor's end-user transfers.
     * Team sell is transfers by sub-distributors this distributor created.
     * The window is 10:00:01 through 09:59:59 the next morning.
     *
     * @return array{0: float, 1: float}
     */
    private function getDistributorSellSums(): array
    {
        $roleId = (int) (Auth::user()->role_id ?? 0);
        if ($roleId !== (int) config('dashboard.distributor_role_id')) {
            return [0.0, 0.0];
        }

        [$startAt, $endAt] = $this->businessDayBounds();

        $sellerIds = User::query()
            ->where('role_id', (int) config('dashboard.sub_distributor_role_id', 3))
            ->where('created_by', loggedInUserId())
            ->pluck('id');

        $ownSell = (float) EndUserBalance::query()
            ->where('created_by', loggedInUserId())
            ->where('status', 'Transferred')
            ->whereBetween('created_at', [$startAt, $endAt])
            ->sum('amount');

        $teamSell = $sellerIds->isEmpty()
            ? 0.0
            : (float) EndUserBalance::query()
                ->whereIn('created_by', $sellerIds)
                ->where('status', 'Transferred')
                ->whereBetween('created_at', [$startAt, $endAt])
                ->sum('amount');

        return [$ownSell, $teamSell];
    }

    /**
     * Admin today transfer is end-user diamonds with status Transferred.
     * Distributor and sub-distributor are split by the sender's role.
     * The window is 10:00:01 through 09:59:59 the next morning.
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
        [$startAt, $endAt] = $this->businessDayBounds();

        $sums = EndUserBalance::query()
            ->join('users', 'users.id', '=', 'end_user_balance_transfers.created_by')
            ->where('end_user_balance_transfers.status', 'Transferred')
            ->whereBetween('end_user_balance_transfers.created_at', [$startAt, $endAt])
            ->whereIn('users.role_id', [$distributorRoleId, $subDistributorRoleId])
            ->groupBy('users.role_id')
            ->selectRaw('users.role_id, SUM(end_user_balance_transfers.amount) as transfer_amount')
            ->pluck('transfer_amount', 'role_id');

        return [
            (float) ($sums[$distributorRoleId] ?? 0),
            (float) ($sums[$subDistributorRoleId] ?? 0),
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function businessDayBounds(): array
    {
        $timezone = config('dashboard.transferred_today_timezone', 'Asia/Dhaka');
        $now = Carbon::now($timezone);
        $start = $now->copy()->setTime(10, 0, 1);
        if ($now->lt($start)) {
            $start->subDay();
        }
        $end = $start->copy()->addDay()->setTime(9, 59, 59);

        $appTimezone = config('app.timezone', 'UTC');

        return [
            $start->timezone($appTimezone)->format('Y-m-d H:i:s'),
            $end->timezone($appTimezone)->format('Y-m-d H:i:s'),
        ];
    }
}
