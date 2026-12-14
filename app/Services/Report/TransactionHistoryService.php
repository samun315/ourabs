<?php

namespace App\Services\Report;

use App\Models\Marchant\EndUserBalance;
use App\Models\Payment\Account;
use App\Models\Report\TransactionHistory;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;

class TransactionHistoryService
{
    public function getTransactionHistoryList(Request $request): JsonResponse
    {
        $date = $request->input('date');
        $type = $request->input('type');

        $query = TransactionHistory::query()->leftJoin('users', function ($join) {
            $join->on('transaction_histories.user_id', '=', 'users.id');
        })->where(function ($query) use ($date, $type) {
            if ($type) {
                $query->where('type', '=', $type);
            }

            if ($date) {
                $date = explode(' - ', $date);

                if (count($date) == 2) {
                    $startDate = Carbon::createFromFormat('d M, Y', trim($date[0]))->startOfDay()->format('Y-m-d H:i:s');
                    $endDate = Carbon::createFromFormat('d M, Y', trim($date[1]))->endOfDay()->format('Y-m-d H:i:s');
                    $query->whereBetween('transaction_histories.created_at', [$startDate, $endDate]);
                }
            }
        })
            ->select('transaction_histories.*', 'users.full_name');

        return Datatables::of($query)
            ->addIndexColumn()
            ->make(true);
    }

    public function getTotalDiamondList(Request $request): JsonResponse
    {
        $searchKeyword = $request->input('search');
        $roleId = $request->input('role_id');

        $query = Account::query()->leftJoin('users', 'accounts.user_id', '=', 'users.id')
            ->leftJoin('user_roles', 'users.role_id', '=', 'user_roles.role_id')
            ->where(function ($query) use ($searchKeyword, $roleId) {
                $query->where(function ($q) use ($searchKeyword) {
                    $q->where('users.full_name', 'like', "%$searchKeyword%")
                        ->orWhere('user_roles.role_name', 'like', "%$searchKeyword%");
                });

                if ($roleId) {
                    $query->where('users.role_id', '=', $roleId);
                }
            })
            ->select('accounts.*', 'users.full_name', 'user_roles.role_name');

        return Datatables::of($query)
            ->addIndexColumn()
            ->make(true);
    }

    public function getTransferReport(Request $request): JsonResponse
    {
        $date = $request->input('date');

        $query = EndUserBalance::selectRaw('DATE(created_at) as created_date, SUM(amount) as total_amount')
            ->where('status', 'Transferred')
            ->groupBy('created_date')
            ->orderBy('created_date', 'desc');

        if (!empty($date)) {
            $dateRange = explode(' - ', $date);

            if (count($dateRange) == 2) {
                $startDate = Carbon::createFromFormat('d M, Y', trim($dateRange[0]))->startOfDay();
                $endDate = Carbon::createFromFormat('d M, Y', trim($dateRange[1]))->endOfDay();
                $query->whereBetween('created_at', [$startDate, $endDate]);
            }
        }

        return Datatables::of($query)
            ->addIndexColumn()
            ->orderColumn('created_date', 'created_date $1')
            ->make(true);
    }

    public function getSubDistributorBalanceList(Request $request): JsonResponse
    {
        $searchKeyword = $request->input('search');
        if (is_array($searchKeyword)) {
            $searchKeyword = $searchKeyword['value'] ?? '';
        }

        $subDistributorRoleId = (int) config('dashboard.sub_distributor_role_id', 3);
        $distributorId = Auth::id() ?: loggedInUserId();

        $query = User::query()
            ->leftJoin('accounts', 'accounts.user_id', '=', 'users.id')
            ->where('users.role_id', $subDistributorRoleId)
            ->where('users.created_by', $distributorId)
            ->when($searchKeyword !== null && $searchKeyword !== '', function ($query) use ($searchKeyword) {
                $query->where('users.full_name', 'like', "%{$searchKeyword}%");
            })
            ->select(
                'users.id',
                'users.full_name',
                'accounts.current_balance'
            )
            ->orderBy('users.full_name');

        return Datatables::of($query)
            ->addIndexColumn()
            ->editColumn('current_balance', function ($row) {
                return $row->current_balance ?? 0;
            })
            ->make(true);
    }
}
