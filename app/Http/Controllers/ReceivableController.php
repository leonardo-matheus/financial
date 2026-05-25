<?php

namespace App\Http\Controllers;

use App\Models\Receivable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReceivableController extends Controller
{
    public function index(): View
    {
        $items = Receivable::query()
            ->where('user_id', Auth::id())
            ->orderByRaw("CASE status WHEN 'PENDING' THEN 0 WHEN 'RECEIVED' THEN 1 ELSE 2 END")
            ->orderBy('due_date')
            ->get();

        $totalPending = (float) $items
            ->where('status', Receivable::STATUS_PENDING)
            ->sum('amount');

        return view('receivables.index', [
            'items'        => $items,
            'totalPending' => $totalPending,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'description' => ['required', 'string', 'max:500'],
            'amount'      => ['required', 'numeric', 'min:0.01'],
            'due_date'    => ['required', 'date'],
            'payer_name'  => ['nullable', 'string', 'max:255'],
            'notes'       => ['nullable', 'string', 'max:2000'],
        ], [
            'description.required' => 'Informe a descrição.',
            'amount.required'      => 'Informe o valor.',
            'amount.min'           => 'O valor deve ser maior que zero.',
            'due_date.required'    => 'Informe a data de vencimento.',
            'due_date.date'        => 'Data de vencimento inválida.',
        ]);

        Receivable::create([
            'user_id'     => Auth::id(),
            'description' => $data['description'],
            'amount'      => $data['amount'],
            'due_date'    => $data['due_date'],
            'payer_name'  => $data['payer_name'] ?? null,
            'notes'       => $data['notes'] ?? null,
            'status'      => Receivable::STATUS_PENDING,
        ]);

        return redirect()->route('receivables.index')
            ->with('success', 'Valor a receber cadastrado.');
    }

    public function markReceived(Receivable $receivable): RedirectResponse
    {
        abort_if($receivable->user_id !== Auth::id(), 403);

        $receivable->update([
            'status'      => Receivable::STATUS_RECEIVED,
            'received_at' => now()->toDateString(),
        ]);

        return redirect()->route('receivables.index')
            ->with('success', 'Marcado como recebido.');
    }

    public function destroy(Receivable $receivable): RedirectResponse
    {
        abort_if($receivable->user_id !== Auth::id(), 403);
        $receivable->delete();

        return redirect()->route('receivables.index')
            ->with('success', 'Valor a receber removido.');
    }
}
