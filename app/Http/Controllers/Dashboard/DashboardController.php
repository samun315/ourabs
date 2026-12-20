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
        $data['recent_orders'] = OrderBalance::query()
            ->where('created_by', loggedInUserId())
            ->latest()
            ->limit(10)
            ->get(['id', 'amount', 'diamond_quantity', 'status', 'created_at']);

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

        return (float) EndUserBalance::query()
            ->where('created_by', loggedInUserId())
            ->where('status', 'Transferred')
            ->whereBetween('created_at', [$start, $end])
            ->sum('amount');
    }
}
