<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\CachedTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BudgetController extends Controller
{
    public function index(): View
    {
        $userId = Auth::id();
        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth   = Carbon::now()->endOfMonth();

        $budgets = Budget::query()
            ->where('user_id', $userId)
            ->orderBy('category')
            ->get();

        $spentByCategory = CachedTransaction::query()
            ->where('user_id', $userId)
            ->where('is_ignored', false)
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->where('amount', '<', 0)
            ->select('category', DB::raw('SUM(ABS(amount)) as spent'))
            ->groupBy('category')
            ->pluck('spent', 'category');

        $availableCategories = CachedTransaction::query()
            ->where('user_id', $userId)
            ->where('amount', '<', 0)
            ->whereNotNull('category')
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->reject(fn ($c) => $budgets->pluck('category')->contains($c))
            ->values();

        return view('budgets.index', [
            'budgets'             => $budgets,
            'spentByCategory'     => $spentByCategory,
            'availableCategories' => $availableCategories,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', 'string', 'max:120'],
            'amount'   => ['required', 'numeric', 'min:0.01'],
        ], [
            'category.required' => 'Selecione uma categoria.',
            'amount.required'   => 'Informe o valor.',
            'amount.min'        => 'O valor deve ser maior que zero.',
        ]);

        Budget::updateOrCreate(
            ['user_id' => Auth::id(), 'category' => $data['category']],
            ['amount' => $data['amount'], 'active' => true],
        );

        return redirect()->route('budgets.index')
            ->with('success', 'Orçamento salvo com sucesso.');
    }

    public function destroy(Budget $budget): RedirectResponse
    {
        abort_if($budget->user_id !== Auth::id(), 403);
        $budget->delete();

        return redirect()->route('budgets.index')
            ->with('success', 'Orçamento removido.');
    }
}
