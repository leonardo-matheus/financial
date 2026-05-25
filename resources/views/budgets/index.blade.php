<x-layout title="Orçamentos">
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-2xl font-display font-bold">Orçamentos</h2>
    </div>

    <x-card class="mb-6">
        <h3 class="font-display font-bold mb-3">Novo orçamento</h3>
        <form method="POST" action="{{ route('budgets.store') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            @csrf
            <div>
                <label class="text-xs text-text-secondary block mb-1">Categoria</label>
                <select name="category" class="w-full bg-bg-tertiary border border-[color:var(--border-subtle)] rounded-card px-3 py-2 text-sm" required>
                    <option value="">Selecione</option>
                    @foreach ($availableCategories as $cat)
                        <option value="{{ $cat }}">{{ $cat }}</option>
                    @endforeach
                </select>
                @error('category')
                    <p class="text-xs text-accent-danger mt-1">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label class="text-xs text-text-secondary block mb-1">Valor mensal (R$)</label>
                <input name="amount" type="number" step="0.01" min="0.01" class="w-full bg-bg-tertiary border border-[color:var(--border-subtle)] rounded-card px-3 py-2 text-sm font-mono" required>
                @error('amount')
                    <p class="text-xs text-accent-danger mt-1">{{ $message }}</p>
                @enderror
            </div>
            <div class="flex items-end">
                <x-button type="submit" variant="primary" class="w-full">Salvar</x-button>
            </div>
        </form>
    </x-card>

    @if ($budgets->isEmpty())
        <x-card>
            <p class="text-text-secondary">
                Nenhum orçamento criado. Use o formulário acima para começar.
            </p>
        </x-card>
    @else
        <div class="space-y-3">
            @foreach ($budgets as $budget)
                @php
                    $spent = (float) ($spentByCategory[$budget->category] ?? 0);
                    $limit = (float) $budget->amount;
                    $percent = $limit > 0 ? min(100, ($spent / $limit) * 100) : 0;
                    $color = $percent >= 100 ? 'bg-accent-danger' : ($percent >= 80 ? 'bg-yellow-500' : 'bg-accent');
                @endphp
                <x-card>
                    <div class="flex items-center justify-between mb-2">
                        <h4 class="font-medium">{{ $budget->category }}</h4>
                        <form method="POST" action="{{ route('budgets.destroy', $budget) }}" onsubmit="return confirm('Remover este orçamento?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs text-text-muted hover:text-accent-danger">Remover</button>
                        </form>
                    </div>
                    <div class="flex justify-between text-sm font-mono mb-2">
                        <span class="{{ $percent >= 100 ? 'text-accent-danger' : '' }}">
                            {{ Number::currency($spent, in: 'BRL', locale: 'pt_BR') }}
                        </span>
                        <span class="text-text-secondary">/ {{ Number::currency($limit, in: 'BRL', locale: 'pt_BR') }}</span>
                    </div>
                    <div class="w-full h-2 bg-bg-tertiary rounded">
                        <div class="h-2 {{ $color }} rounded transition-all" style="width: {{ $percent }}%"></div>
                    </div>
                    <p class="text-xs text-text-muted mt-2">{{ number_format($percent, 0) }}% do orçamento usado este mês</p>
                </x-card>
            @endforeach
        </div>
    @endif
</x-layout>
