<x-layout title="Valores a Receber">
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-2xl font-display font-bold">Valores a Receber</h2>
        <div class="text-right">
            <p class="text-xs text-text-secondary uppercase">Total pendente</p>
            <p class="text-xl font-display font-bold font-mono text-accent">
                {{ Number::currency($totalPending, in: 'BRL', locale: 'pt_BR') }}
            </p>
        </div>
    </div>

    <x-card class="mb-6">
        <h3 class="font-display font-bold mb-3">Novo valor a receber</h3>
        <form method="POST" action="{{ route('receivables.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            @csrf
            <div class="sm:col-span-2">
                <label class="text-xs text-text-secondary block mb-1">Descrição</label>
                <input name="description" type="text" maxlength="500" class="w-full bg-bg-tertiary border border-[color:var(--border-subtle)] rounded-card px-3 py-2 text-sm" required>
                @error('description')
                    <p class="text-xs text-accent-danger mt-1">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label class="text-xs text-text-secondary block mb-1">Valor (R$)</label>
                <input name="amount" type="number" step="0.01" min="0.01" class="w-full bg-bg-tertiary border border-[color:var(--border-subtle)] rounded-card px-3 py-2 text-sm font-mono" required>
                @error('amount')
                    <p class="text-xs text-accent-danger mt-1">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label class="text-xs text-text-secondary block mb-1">Vencimento</label>
                <input name="due_date" type="date" class="w-full bg-bg-tertiary border border-[color:var(--border-subtle)] rounded-card px-3 py-2 text-sm" required>
                @error('due_date')
                    <p class="text-xs text-accent-danger mt-1">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label class="text-xs text-text-secondary block mb-1">Pagador (opcional)</label>
                <input name="payer_name" type="text" maxlength="255" class="w-full bg-bg-tertiary border border-[color:var(--border-subtle)] rounded-card px-3 py-2 text-sm">
            </div>
            <div>
                <label class="text-xs text-text-secondary block mb-1">Notas (opcional)</label>
                <input name="notes" type="text" maxlength="2000" class="w-full bg-bg-tertiary border border-[color:var(--border-subtle)] rounded-card px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <x-button type="submit" variant="primary">Cadastrar</x-button>
            </div>
        </form>
    </x-card>

    @if ($items->isEmpty())
        <x-card>
            <p class="text-text-secondary">Nenhum valor cadastrado ainda.</p>
        </x-card>
    @else
        <x-card class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-text-secondary border-b border-[color:var(--border-subtle)]">
                        <th class="py-2 pr-4">Status</th>
                        <th class="py-2 pr-4">Descrição</th>
                        <th class="py-2 pr-4 hidden md:table-cell">Pagador</th>
                        <th class="py-2 pr-4">Vencimento</th>
                        <th class="py-2 pr-4 text-right">Valor</th>
                        <th class="py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $r)
                        @php
                            $isOverdue = $r->isOverdue();
                            $statusColor = match (true) {
                                $isOverdue                                      => 'bg-accent-danger/20 text-accent-danger',
                                $r->status === \App\Models\Receivable::STATUS_RECEIVED  => 'bg-accent-success/20 text-accent-success',
                                $r->status === \App\Models\Receivable::STATUS_CANCELLED => 'bg-bg-tertiary text-text-muted',
                                default                                         => 'bg-accent/20 text-accent',
                            };
                        @endphp
                        <tr class="border-b border-[color:var(--border-subtle)] last:border-0">
                            <td class="py-3 pr-4">
                                <span class="text-xs font-semibold px-2 py-1 rounded {{ $statusColor }}">
                                    {{ $r->statusLabel() }}
                                </span>
                            </td>
                            <td class="py-3 pr-4">{{ $r->description }}</td>
                            <td class="py-3 pr-4 text-text-secondary hidden md:table-cell">{{ $r->payer_name ?? '—' }}</td>
                            <td class="py-3 pr-4 font-mono text-xs whitespace-nowrap">
                                {{ $r->due_date->format('d/m/Y') }}
                            </td>
                            <td class="py-3 pr-4 text-right font-mono font-semibold">
                                {{ Number::currency((float) $r->amount, in: 'BRL', locale: 'pt_BR') }}
                            </td>
                            <td class="py-3 text-right">
                                @if ($r->status === \App\Models\Receivable::STATUS_PENDING)
                                    <form method="POST" action="{{ route('receivables.receive', $r) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-xs text-accent-success underline">Recebido</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('receivables.destroy', $r) }}" class="inline ml-2" onsubmit="return confirm('Remover este valor?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs text-text-muted hover:text-accent-danger">Remover</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-card>
    @endif
</x-layout>
