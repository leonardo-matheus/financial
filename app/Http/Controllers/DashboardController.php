<?php

namespace App\Http\Controllers;

use App\Models\CachedAccount;
use App\Models\CachedTransaction;
use App\Models\Receivable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $userId = Auth::id();

        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth   = Carbon::now()->endOfMonth();

        $totalBalance = (float) CachedAccount::query()
            ->where('user_id', $userId)
            ->where('is_visible', true)
            ->sum('balance');

        $monthIncome = (float) CachedTransaction::query()
            ->where('user_id', $userId)
            ->where('is_ignored', false)
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->where('amount', '>', 0)
            ->sum('amount');

        $monthExpense = (float) CachedTransaction::query()
            ->where('user_id', $userId)
            ->where('is_ignored', false)
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->where('amount', '<', 0)
            ->sum('amount');

        $monthResult = $monthIncome + $monthExpense;

        $latestTransactions = CachedTransaction::query()
            ->where('user_id', $userId)
            ->where('is_ignored', false)
            ->with('account:id,name')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $expensesByCategory = CachedTransaction::query()
            ->where('user_id', $userId)
            ->where('is_ignored', false)
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->where('amount', '<', 0)
            ->select('category', DB::raw('SUM(ABS(amount)) as total'))
            ->groupBy('category')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        $pendingReceivables = Receivable::query()
            ->where('user_id', $userId)
            ->where('status', 'PENDING')
            ->sum('amount');

        return view('dashboard', [
            'totalBalance'        => $totalBalance,
            'monthIncome'         => $monthIncome,
            'monthExpense'        => abs($monthExpense),
            'monthResult'         => $monthResult,
            'latestTransactions'  => $latestTransactions,
            'expensesByCategory'  => $expensesByCategory,
            'pendingReceivables'  => (float) $pendingReceivables,
        ]);
    }
}
