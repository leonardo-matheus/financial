<x-layout title="Relatórios">
    <h2 class="text-2xl font-display font-bold mb-6">Relatórios</h2>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-6">
        <x-card>
            <h3 class="font-display font-bold mb-4">Receitas vs Despesas (últimos 6 meses)</h3>
            @if ($monthlyFlow->isEmpty())
                <p class="text-text-secondary text-sm">Sem dados suficientes.</p>
            @else
                @php
                    $maxValue = max(
                        (float) ($monthlyFlow->max('income') ?? 0),
                        (float) ($monthlyFlow->max('expense') ?? 0),
                        1,
                    );
                @endphp
                <div class="space-y-3">
                    @foreach ($monthlyFlow as $row)
                        @php
                            [$year, $month] = explode('-', $row->month);
                            $label = \Carbon\Carbon::create($year, $month)->locale('pt_BR')->isoFormat('MMM/YY');
                            $incomePct  = ((float) $row->income / $maxValue) * 100;
                            $expensePct = ((float) $row->expense / $maxValue) * 100;
                        @endphp
                        <div>
                            <p class="text-xs text-text-secondary uppercase">{{ $label }}</p>
                            <div class="flex items-center gap-2 mt-1">
                                <div class="h-4 bg-accent-success rounded" style="width: {{ $incomePct }}%"></div>
                                <span class="text-xs font-mono text-accent-success">
                                    {{ Number::currency((float) $row->income, in: 'BRL', locale: 'pt_BR') }}
                                </span>
                            </div>
                            <div class="flex items-center gap-2 mt-1">
                                <div class="h-4 bg-accent-danger rounded" style="width: {{ $expensePct }}%"></div>
                                <span class="text-xs font-mono text-accent-danger">
                                    {{ Number::currency((float) $row->expense, in: 'BRL', locale: 'pt_BR') }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>

        <x-card>
            <h3 class="font-display font-bold mb-4">Despesas por categoria (mês atual)</h3>
            @if ($expensesByCategory->isEmpty())
                <p class="text-text-secondary text-sm">Sem despesas este mês.</p>
            @else
                @php
                    $totalAll = (float) $expensesByCategory->sum('total');
                @endphp
                <div class="space-y-2">
                    @foreach ($expensesByCategory as $cat)
                        @php
                            $pct = $totalAll > 0 ? ($cat->total / $totalAll) * 100 : 0;
                        @endphp
                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span>{{ $cat->category ?: 'Sem categoria' }}</span>
                                <span class="font-mono">
                                    {{ Number::currency((float) $cat->total, in: 'BRL', locale: 'pt_BR') }}
                                    <span class="text-text-muted">({{ number_format($pct, 1) }}%)</span>
                                </span>
                            </div>
                            <div class="w-full h-1.5 bg-bg-tertiary rounded">
                                <div class="h-1.5 bg-accent rounded" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>
    </div>

    <x-card class="overflow-x-auto">
        <h3 class="font-display font-bold mb-4">Top 10 maiores despesas (mês atual)</h3>
        @if ($topExpenses->isEmpty())
            <p class="text-text-secondary text-sm">Sem despesas este mês.</p>
        @else
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-text-secondary border-b border-[color:var(--border-subtle)]">
                        <th class="py-2 pr-4">Data</th>
                        <th class="py-2 pr-4">Descrição</th>
                        <th class="py-2 pr-4 hidden sm:table-cell">Conta</th>
                        <th class="py-2 pr-4 hidden md:table-cell">Categoria</th>
                        <th class="py-2 text-right">Valor</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($topExpenses as $tx)
                        <tr class="border-b border-[color:var(--border-subtle)] last:border-0">
                            <td class="py-3 pr-4 font-mono text-xs whitespace-nowrap">{{ $tx->date->format('d/m/Y') }}</td>
                            <td class="py-3 pr-4">{{ $tx->description }}</td>
                            <td class="py-3 pr-4 text-text-secondary hidden sm:table-cell">{{ $tx->account?->name ?? '—' }}</td>
                            <td class="py-3 pr-4 text-text-muted text-xs hidden md:table-cell">{{ $tx->category ?? '—' }}</td>
                            <td class="py-3 text-right font-mono font-semibold text-accent-danger">
                                {{ Number::currency((float) $tx->amount, in: 'BRL', locale: 'pt_BR') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-card>
</x-layout>
