<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Marchant\Transfer;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AdminDistributorController extends Controller
{
    public function index(): View
    {
        Gate::authorize('dashboard.admin');

        $sellers = $this->sellers();
        $stats = $this->weeklyStats($sellers->pluck('id'));

        $sellers->each(function (User $seller) use ($stats) {
            $row = $stats->get($seller->id);
            $seller->transfer_amount = (float) ($row->transfer_amount ?? 0);
        });

        return view('dashboard.distributors.index', [
            'sellers' => $sellers,
        ]);
    }

    public function history(int $seller): View
    {
        Gate::authorize('dashboard.admin');

        $seller = $this->sellers()->firstWhere('id', $seller);

        if (! $seller) {
            abort(404);
        }

        $transfers = Transfer::query()
            ->leftJoin('users as recipients', 'recipients.id', '=', 'balance_transfers.transfer_to_user')
            ->where('balance_transfers.transfer_from_user', $seller->id)
            ->orderByDesc('balance_transfers.id')
            ->limit(100)
            ->get([
                'balance_transfers.id',
                'balance_transfers.created_at',
                'balance_transfers.amount',
                'balance_transfers.status',
                'recipients.full_name as recipient_name',
                'recipients.email as recipient_email',
            ]);

        return view('dashboard.distributors.history', [
            'seller' => $seller,
            'transfers' => $transfers,
        ]);
    }

    public function updateStatus(int $seller): JsonResponse
    {
        Gate::authorize('dashboard.admin');

        $seller = $this->sellers()->firstWhere('id', $seller);

        if (! $seller) {
            abort(404);
        }

        $active = $seller->active === 'YES' ? 'NO' : 'YES';
        User::query()->where('id', $seller->id)->update(['active' => $active]);

        return response()->json([
            'success' => true,
            'active' => $active,
            'message' => $active === 'YES' ? 'Distributor activated.' : 'Distributor deactivated.',
        ]);
    }

    private function sellers(): Collection
    {
        return User::query()
            ->leftJoin('accounts', 'accounts.user_id', '=', 'users.id')
            ->where('users.role_id', (int) config('dashboard.distributor_role_id', 2))
            ->orderBy('users.full_name')
            ->get([
                'users.id',
                'users.full_name',
                'users.email',
                'users.phone',
                'users.imo_id',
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

        [$weekStart, $weekEnd] = $this->businessWeekBounds();

        return Transfer::query()
            ->whereIn('transfer_from_user', $sellerIds)
            ->where('status', 'Transferred')
            ->whereBetween('created_at', [$weekStart, $weekEnd])
            ->groupBy('transfer_from_user')
            ->selectRaw('transfer_from_user, SUM(amount) as transfer_amount')
            ->get()
            ->keyBy('transfer_from_user');
    }

    /**
     * Seven business days. Each day runs 10:00:01 through 09:59:59 the next morning.
     * The week starts Monday 10:00:01 and ends the following Monday 09:59:59.
     */
    private function businessWeekBounds(): array
    {
        $timezone = config('dashboard.transferred_today_timezone', 'Asia/Dhaka');
        $now = Carbon::now($timezone);
        $anchor = $now->copy();

        if ($now->lt($now->copy()->setTime(10, 0, 1))) {
            $anchor->subDay();
        }

        $weekStart = $anchor->copy()
            ->startOfWeek(Carbon::MONDAY)
            ->setTime(10, 0, 1);
        $weekEnd = $weekStart->copy()
            ->addDays(7)
            ->setTime(9, 59, 59);

        $appTimezone = config('app.timezone', 'UTC');

        return [
            $weekStart->timezone($appTimezone)->format('Y-m-d H:i:s'),
            $weekEnd->timezone($appTimezone)->format('Y-m-d H:i:s'),
        ];
    }
}
