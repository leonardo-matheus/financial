<x-layout title="Transações">
    <h2 class="text-2xl font-display font-bold mb-6">Transações</h2>

    @if ($transactions->isEmpty())
        <x-card>
            <p class="text-text-secondary">
                Nenhuma transação sincronizada ainda. Vá até <a href="{{ route('accounts.index') }}" class="text-accent underline">Contas</a>
                e clique em "Sincronizar agora".
            </p>
        </x-card>
    @else
        <x-card class="overflow-x-auto">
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
                    @foreach ($transactions as $tx)
                        <tr class="border-b border-[color:var(--border-subtle)] last:border-0">
                            <td class="py-3 pr-4 font-mono text-xs whitespace-nowrap">
                                {{ $tx->date->format('d/m/Y') }}
                            </td>
                            <td class="py-3 pr-4">{{ $tx->description }}</td>
                            <td class="py-3 pr-4 text-text-secondary hidden sm:table-cell">
                                {{ $tx->account?->name ?? '—' }}
                            </td>
                            <td class="py-3 pr-4 text-text-muted text-xs hidden md:table-cell">
                                {{ $tx->category ?? '—' }}
                            </td>
                            <td class="py-3 text-right font-mono font-semibold {{ $tx->amount < 0 ? 'text-accent-danger' : 'text-accent-success' }}">
                                {{ Number::currency((float) $tx->amount, in: 'BRL', locale: 'pt_BR') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-card>

        <div class="mt-4">
            {{ $transactions->links() }}
        </div>
    @endif
</x-layout>
