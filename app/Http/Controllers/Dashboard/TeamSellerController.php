<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Common\Master\Diamond;
use App\Models\Marchant\EndUserBalance;
use App\Models\Marchant\Transfer;
use App\Models\Payment\Account;
use App\Models\User;
use App\Services\Marchant\TransferSubDistributorService;
use App\Services\Report\WeeklyAmountCalculator;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TeamSellerController extends Controller
{
    public function __construct(
        protected TransferSubDistributorService $transferSubDistributorService,
        protected WeeklyAmountCalculator $weeklyAmountCalculator,
    ) {}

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

        $seller = $this->seller($seller);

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

    public function updateStatus(int $seller): JsonResponse
    {
        Gate::authorize('dashboard.distributor');

        $seller = $this->seller($seller);

        if (! $seller) {
            abort(404);
        }

        $active = $seller->active === 'YES' ? 'NO' : 'YES';
        User::query()->where('id', $seller->id)->update(['active' => $active]);

        return response()->json([
            'success' => true,
            'active' => $active,
            'message' => $active === 'YES' ? 'Team seller activated.' : 'Team seller deactivated.',
        ]);
    }

    public function transfer(int $seller): View|RedirectResponse
    {
        Gate::authorize('dashboard.distributor');
        Gate::authorize('marchant.transfer.balance.sub-distributor.index');

        $seller = $this->seller($seller);

        if (! $seller) {
            abort(404);
        }

        if ($seller->active !== 'YES') {
            return to_route('dashboard.team-sellers')
                ->with('error', 'This subdistributor is inactive.');
        }

        return view('dashboard.team-sellers.transfer', [
            'seller' => $seller,
            'account' => Account::query()->where('user_id', Auth::user()->id)->first(['current_balance']),
            'diamonds' => Diamond::query()->where('active', 'YES')->get(['amount', 'active']),
        ]);
    }

    public function storeTransfer(Request $request, int $seller): RedirectResponse
    {
        Gate::authorize('dashboard.distributor');
        Gate::authorize('marchant.transfer.balance.sub-distributor.index');

        $seller = $this->seller($seller);

        if (! $seller) {
            abort(404);
        }

        if ($seller->active !== 'YES') {
            return to_route('dashboard.team-sellers')
                ->with('error', 'This subdistributor is inactive.');
        }

        $validated = $request->validate([
            'amount' => 'required|numeric|gt:0',
        ]);

        $account = Account::query()->where('user_id', Auth::user()->id)->first();
        $amount = (float) $validated['amount'];

        if (! $account || $amount > (float) $account->current_balance) {
            return back()
                ->withInput()
                ->with('error', 'Insufficient balance to your account');
        }

        $transfer = $this->transferSubDistributorService->storeTransferBalance([
            'transfer_to_user' => $seller->id,
            'amount' => $amount,
            'created_by' => loggedInUserId(),
            'created_at' => createdAtDateConvertToDB(),
        ]);

        if (! $transfer instanceof Transfer) {
            return back()
                ->withInput()
                ->with('error', 'Insufficient balance to your account');
        }

        $amountLabel = abs($amount - round($amount)) < 0.00001
            ? number_format($amount, 0)
            : number_format($amount, 2);
        $sentAt = $transfer->created_at
            ? Carbon::parse($transfer->created_at)
                ->timezone(config('dashboard.transferred_today_timezone', 'Asia/Dhaka'))
                ->format('Y-m-d')
            : now(config('dashboard.transferred_today_timezone', 'Asia/Dhaka'))->format('Y-m-d');

        return to_route('dashboard.team-sellers')
            ->with('success', 'Transfer Balance Created successfully.')
            ->with('team_transfer', [
                'recipient' => $seller->full_name,
                'amount' => $amountLabel,
                'agent' => Auth::user()->full_name,
                'sent' => $sentAt,
                'status' => $transfer->status ?: 'Transferred',
            ]);
    }

    private function sellers(): Collection
    {
        return $this->sellerQuery()
            ->orderBy('users.full_name')
            ->get($this->sellerColumns());
    }

    private function seller(int $seller): ?User
    {
        return $this->sellerQuery()
            ->where('users.id', $seller)
            ->first($this->sellerColumns());
    }

    private function sellerQuery()
    {
        return User::query()
            ->leftJoin('accounts', 'accounts.user_id', '=', 'users.id')
            ->where('users.role_id', (int) config('dashboard.sub_distributor_role_id', 3))
            ->where('users.created_by', loggedInUserId());
    }

    /**
     * @return list<string>
     */
    private function sellerColumns(): array
    {
        return [
            'users.id',
            'users.full_name',
            'users.imo_id',
            'users.phone',
            'users.profile_img',
            'users.active',
            'accounts.current_balance',
        ];
    }

    private function weeklyStats(Collection $sellerIds): Collection
    {
        if ($sellerIds->isEmpty()) {
            return collect();
        }

        return $this->weeklyAmountCalculator->groupedTotals(
            EndUserBalance::query()
                ->whereIn('created_by', $sellerIds)
                ->where('status', 'Transferred'),
            'created_by'
        );
    }
}
