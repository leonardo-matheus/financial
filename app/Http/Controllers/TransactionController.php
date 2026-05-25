<?php

namespace App\Http\Controllers;

use App\Models\CachedTransaction;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(): View
    {
        $transactions = CachedTransaction::query()
            ->where('user_id', Auth::id())
            ->where('is_ignored', false)
            ->with('account:id,name')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(25);

        return view('transactions', [
            'transactions' => $transactions,
        ]);
    }
}
