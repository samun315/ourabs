<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Common\Master\Diamond;
use App\Models\Marchant\Transfer;
use App\Models\Payment\Account;
use App\Models\User;
use App\Services\Payment\BalanceAdjustService;
use App\Services\Report\WeeklyAmountCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AdminDistributorController extends Controller
{
    public function __construct(
        protected WeeklyAmountCalculator $weeklyAmountCalculator,
        protected BalanceAdjustService $balanceAdjustService,
    ) {}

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

        $seller = $this->seller($seller);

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

        $seller = $this->seller($seller);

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

    public function send(int $seller): View
    {
        Gate::authorize('dashboard.admin');
        Gate::authorize('payment.adjust.balance.index');

        $seller = $this->seller($seller);

        if (! $seller) {
            abort(404);
        }

        return view('dashboard.sub-distributors.send', [
            'seller' => $seller,
            'diamonds' => Diamond::query()->where('active', 'YES')->get(['amount', 'active']),
            'backRoute' => route('dashboard.admin.distributors'),
            'backLabel' => 'Distributor',
            'storeRoute' => route('dashboard.admin.distributors.send.store', $seller->id),
        ]);
    }

    public function storeSend(Request $request, int $seller): RedirectResponse
    {
        Gate::authorize('dashboard.admin');
        Gate::authorize('payment.adjust.balance.index');

        $seller = $this->seller($seller);

        if (! $seller) {
            abort(404);
        }

        $validated = $request->validate([
            'amount' => 'required|numeric|gt:0',
            'type' => 'required|in:add,minus',
        ]);

        $account = Account::query()->where('user_id', $seller->id)->first();

        if (! $account) {
            return back()
                ->withInput()
                ->with('error', 'This distributor has no account.');
        }

        if ($validated['type'] === 'minus' && (float) $validated['amount'] > (float) $account->current_balance) {
            return back()
                ->withInput()
                ->with('error', 'Insufficient balance to this account.');
        }

        $this->balanceAdjustService->storeAdjustBalance([
            'user_id' => $seller->id,
            'balance' => $validated['amount'],
            'type' => $validated['type'],
            'created_by' => loggedInUserId(),
            'created_at' => createdAtDateConvertToDB(),
        ]);

        return to_route('dashboard.admin.distributors')
            ->with('success', 'Balance sent successfully.');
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
            ->where('users.role_id', (int) config('dashboard.distributor_role_id', 2));
    }

    /**
     * @return list<string>
     */
    private function sellerColumns(): array
    {
        return [
            'users.id',
            'users.full_name',
            'users.email',
            'users.phone',
            'users.imo_id',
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
            Transfer::query()
                ->whereIn('transfer_from_user', $sellerIds)
                ->where('status', 'Transferred'),
            'transfer_from_user'
        );
    }
}
