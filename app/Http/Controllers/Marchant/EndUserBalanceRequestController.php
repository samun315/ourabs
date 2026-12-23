<?php

namespace App\Http\Controllers\Marchant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Marchant\EndUserBalanceRequest;
use App\Models\Common\Master\Diamond;
use App\Models\Payment\Account;
use App\Services\Marchant\EndUserBalanceRequestService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class EndUserBalanceRequestController extends Controller
{
    public function __construct(protected EndUserBalanceRequestService $endUserBalanceRequestService) {}

    public function index(Request $request): View|JsonResponse
    {
        Gate::authorize('marchant.sub-distributor.balance.request.index');

        if ($request->ajax()) {
            return $this->endUserBalanceRequestService->getRequestInfo($request);
        }

        return view('marchant.endUserBalanceRequest.index');
    }

    public function create(): View
    {
        Gate::authorize('marchant.sub-distributor.balance.request.create');

        $userId = Auth::user()->id;
        $data['account'] = Account::query()->where('user_id', $userId)->first(['current_balance']);
        $data['diamonds'] = Diamond::query()->where('active', 'YES')->get(['amount', 'active']);

        return view('marchant.endUserBalanceRequest.create', $data);
    }

    public function store(EndUserBalanceRequest $request): RedirectResponse
    {
        Gate::authorize('marchant.sub-distributor.balance.request.create');
        try {
            $imoId = trim($request->imo_id);

            $cacheKey = 'order_contact_' . md5($imoId);

            if (!Cache::add($cacheKey, true, now()->addSeconds(30))) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'imo_id' => 'An order using this IMO ID / phone number was already placed. Please try again after 30 seconds.'
                    ]);
            }

            // Create order here
            $storeUserInfo = $this->endUserBalanceRequestService->storeBalance($request->fields());

            $amount = (float) $storeUserInfo->amount;
            $amountLabel = abs($amount - round($amount)) < 0.00001
                ? number_format($amount, 0)
                : number_format($amount, 2);
            $sentAt = $storeUserInfo->created_at
                ? \Carbon\Carbon::parse($storeUserInfo->created_at)
                    ->timezone(config('dashboard.transferred_today_timezone', 'Asia/Dhaka'))
                    ->format('Y-m-d')
                : now(config('dashboard.transferred_today_timezone', 'Asia/Dhaka'))->format('Y-m-d');

            return to_route('marchant.sub-distributor.balance.request.index')
                ->with('success', 'Balance Stored successfully.')
                ->with('end_user_transfer', [
                    'recipient' => $storeUserInfo->imo_id,
                    'amount' => $amountLabel,
                    'agent' => Auth::user()->full_name,
                    'sent' => $sentAt,
                    'status' => $storeUserInfo->status,
                ]);
        } catch (Exception $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }
}
