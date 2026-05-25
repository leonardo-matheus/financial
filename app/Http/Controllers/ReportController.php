<?php

namespace App\Http\Controllers;

use App\Models\CachedTransaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(): View
    {
        $userId = Auth::id();

        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth   = Carbon::now()->endOfMonth();

        $topExpenses = CachedTransaction::query()
            ->where('user_id', $userId)
            ->where('is_ignored', false)
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->where('amount', '<', 0)
            ->with('account:id,name')
            ->orderBy('amount')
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
            ->get();

        $sixMonthsAgo = Carbon::now()->subMonths(5)->startOfMonth();

        $monthExpression = match (DB::connection()->getDriverName()) {
            'mysql', 'mariadb'    => "DATE_FORMAT(date, '%Y-%m')",
            'pgsql'               => "to_char(date, 'YYYY-MM')",
            'sqlsrv'              => "FORMAT(date, 'yyyy-MM')",
            default               => "strftime('%Y-%m', date)",
        };

        $monthlyFlow = CachedTransaction::query()
            ->where('user_id', $userId)
            ->where('is_ignored', false)
            ->where('date', '>=', $sixMonthsAgo)
            ->select(
                DB::raw("{$monthExpression} as month"),
                DB::raw('SUM(CASE WHEN amount > 0 THEN amount ELSE 0 END) as income'),
                DB::raw('SUM(CASE WHEN amount < 0 THEN ABS(amount) ELSE 0 END) as expense'),
            )
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return view('reports.index', [
            'topExpenses'        => $topExpenses,
            'expensesByCategory' => $expensesByCategory,
            'monthlyFlow'        => $monthlyFlow,
        ]);
    }
}
