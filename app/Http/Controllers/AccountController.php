<?php

namespace App\Http\Controllers;

use App\Models\CachedAccount;
use App\Models\PluggyItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(): View
    {
        $userId = Auth::id();

        $items = PluggyItem::query()
            ->with(['accounts' => fn ($q) => $q->orderBy('name')])
            ->where('user_id', $userId)
            ->orderBy('connector_name')
            ->get();

        $totalBalance = CachedAccount::query()
            ->where('user_id', $userId)
            ->where('is_visible', true)
            ->sum('balance');

        $lastSyncedAt = CachedAccount::query()
            ->where('user_id', $userId)
            ->max('last_synced_at');

        return view('accounts', [
            'items'         => $items,
            'totalBalance'  => (float) $totalBalance,
            'lastSyncedAt'  => $lastSyncedAt,
        ]);
    }

    public function toggleVisibility(Request $request, CachedAccount $account): JsonResponse
    {
        abort_if($account->user_id !== Auth::id(), 403);

        $request->validate(['is_visible' => ['required', 'boolean']]);

        $account->update(['is_visible' => $request->boolean('is_visible')]);

        return response()->json(['ok' => true, 'is_visible' => $account->is_visible]);
    }
}
