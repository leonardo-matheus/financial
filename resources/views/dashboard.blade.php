<x-layout title="Dashboard">
    <h2 class="text-2xl font-display font-bold mb-6">Bem-vindo, {{ auth()->user()->name }}.</h2>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-card>
            <p class="text-xs text-text-secondary uppercase tracking-wide">Saldo Total</p>
            <p class="text-2xl font-display font-bold font-mono mt-1">
                {{ Number::currency($totalBalance, in: 'BRL', locale: 'pt_BR') }}
            </p>
            <p class="text-xs text-text-muted mt-1">contas visíveis</p>
        </x-card>

        <x-card>
            <p class="text-xs text-text-secondary uppercase tracking-wide">Receitas do mês</p>
            <p class="text-2xl font-display font-bold font-mono text-accent-success mt-1">
                {{ Number::currency($monthIncome, in: 'BRL', locale: 'pt_BR') }}
            </p>
            <p class="text-xs text-text-muted mt-1">{{ \Carbon\Carbon::now()->locale('pt_BR')->isoFormat('MMMM/YYYY') }}</p>
        </x-card>

        <x-card>
            <p class="text-xs text-text-secondary uppercase tracking-wide">Despesas do mês</p>
            <p class="text-2xl font-display font-bold font-mono text-accent-danger mt-1">
                {{ Number::currency($monthExpense, in: 'BRL', locale: 'pt_BR') }}
            </p>
            <p class="text-xs text-text-muted mt-1">{{ \Carbon\Carbon::now()->locale('pt_BR')->isoFormat('MMMM/YYYY') }}</p>
        </x-card>

        <x-card>
            <p class="text-xs text-text-secondary uppercase tracking-wide">Resultado do mês</p>
            <p class="text-2xl font-display font-bold font-mono mt-1 {{ $monthResult >= 0 ? 'text-accent-success' : 'text-accent-danger' }}">
                {{ Number::currency($monthResult, in: 'BRL', locale: 'pt_BR') }}
            </p>
            <p class="text-xs text-text-muted mt-1">receitas − despesas</p>
        </x-card>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">
        <x-card class="lg:col-span-2">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-display font-bold">Últimas transações</h3>
                <a href="{{ route('transactions.index') }}" class="text-sm text-accent underline">Ver todas</a>
            </div>

            @forelse ($latestTransactions as $tx)
                <div class="flex items-center justify-between py-2 border-b border-[color:var(--border-subtle)] last:border-0">
                    <div class="flex-1 min-w-0">
                        <p class="text-sm truncate">{{ $tx->description }}</p>
                        <p class="text-xs text-text-muted">
                            {{ $tx->date->format('d/m/Y') }}
                            @if ($tx->category) · {{ $tx->category }} @endif
                        </p>
                    </div>
                    <span class="font-mono text-sm font-semibold ml-2 {{ $tx->amount < 0 ? 'text-accent-danger' : 'text-accent-success' }}">
                        {{ Number::currency((float) $tx->amount, in: 'BRL', locale: 'pt_BR') }}
                    </span>
                </div>
            @empty
                <p class="text-text-secondary text-sm">Nenhuma transação ainda.</p>
            @endforelse
        </x-card>

        <x-card>
            <h3 class="font-display font-bold mb-4">Despesas por categoria</h3>

            @forelse ($expensesByCategory as $cat)
                @php
                    $maxTotal = $expensesByCategory->max('total') ?: 1;
                    $percent  = min(100, ($cat->total / $maxTotal) * 100);
                @endphp
                <div class="mb-3">
                    <div class="flex justify-between text-xs mb-1">
                        <span class="text-text-secondary truncate pr-2">{{ $cat->category ?: 'Sem categoria' }}</span>
                        <span class="font-mono">{{ Number::currency((float) $cat->total, in: 'BRL', locale: 'pt_BR') }}</span>
                    </div>
                    <div class="w-full h-1.5 bg-bg-tertiary rounded">
                        <div class="h-1.5 bg-accent rounded" style="width: {{ $percent }}%"></div>
                    </div>
                </div>
            @empty
                <p class="text-text-secondary text-sm">Sem despesas no mês.</p>
            @endforelse
        </x-card>
    </div>

    @if ($pendingReceivables > 0)
        <x-card>
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-text-secondary">Valores a receber pendentes</p>
                    <p class="text-xl font-display font-bold font-mono text-accent">
                        {{ Number::currency($pendingReceivables, in: 'BRL', locale: 'pt_BR') }}
                    </p>
                </div>
                <a href="{{ route('receivables.index') }}" class="text-sm text-accent underline">Gerenciar</a>
            </div>
        </x-card>
    @endif
</x-layout>
