<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Marchant\EndUserBalance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TeamSellerController extends Controller
{
    public function index(): View
    {
        Gate::authorize('dashboard.distributor');

        $sellers = $this->sellers();
        $stats = $this->weeklyStats($sellers->pluck('id'));

        $sellers->each(function (User $seller) use ($stats) {
            $row = $stats->get($seller->id);
            $seller->transfer_amount = (float) ($row->transfer_amount ?? 0);
        });

        return view('dashboard.team-sellers.index', [
            'sellers' => $sellers,
        ]);
    }

    public function history(int $seller): View
    {
        Gate::authorize('dashboard.distributor');

        $seller = $this->sellers()->firstWhere('id', $seller);

        if (!$seller) {
            abort(404);
        }

        $transfers = EndUserBalance::query()
            ->where('created_by', $seller->id)
            ->orderByDesc('balance_transfer_id')
            ->limit(100)
            ->get(['balance_transfer_id', 'created_at', 'imo_id', 'phone_number', 'amount', 'status']);

        return view('dashboard.team-sellers.history', [
            'seller' => $seller,
            'transfers' => $transfers,
        ]);
    }

    private function sellers(): Collection
    {
        return User::query()
            ->leftJoin('accounts', 'accounts.user_id', '=', 'users.id')
            ->where('users.role_id', (int) config('dashboard.sub_distributor_role_id', 3))
            ->where('users.created_by', loggedInUserId())
            ->orderBy('users.full_name')
            ->get([
                'users.id',
                'users.full_name',
                'users.imo_id',
                'users.phone',
                'users.profile_img',
                'users.active',
                'accounts.current_balance',
            ]);
    }

    private function weeklyStats(Collection $sellerIds): Collection
    {
        if ($sellerIds->isEmpty()) {
            return collect();
        }

        $timezone = config('dashboard.transferred_today_timezone', 'Asia/Dhaka');
        $weekStart = Carbon::now($timezone)
            ->startOfWeek(Carbon::MONDAY)
            ->timezone(config('app.timezone', 'UTC'))
            ->format('Y-m-d H:i:s');

        return EndUserBalance::query()
            ->whereIn('created_by', $sellerIds)
            ->where('status', 'Transferred')
            ->where('created_at', '>=', $weekStart)
            ->groupBy('created_by')
            ->selectRaw('created_by, SUM(amount) as transfer_amount')
            ->get()
            ->keyBy('created_by');
    }
}
