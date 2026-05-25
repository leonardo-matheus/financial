<aside class="hidden lg:flex flex-col w-[260px] bg-bg-secondary border-r border-[color:var(--border-subtle)] p-4">
    <div class="flex items-center gap-2 mb-8 px-2">
        <span class="text-2xl" aria-hidden="true">🏦</span>
        <span class="font-display font-bold text-lg">FinanceApp</span>
    </div>

    <nav class="flex-1 flex flex-col gap-1" aria-label="Navegação principal">
        @foreach ($items() as $item)
            @if ($item['enabled'] && $item['route'])
                <a
                    href="{{ route($item['route']) }}"
                    @class([
                        'flex items-center gap-3 px-3 py-2 rounded-card text-text-secondary hover:bg-bg-tertiary hover:text-text-primary transition',
                        'bg-accent/10 text-accent' => request()->routeIs($item['route']),
                    ])
                >
                    <x-icon :name="$item['icon']" />
                    <span>{{ $item['label'] }}</span>
                </a>
            @else
                <span
                    class="flex items-center gap-3 px-3 py-2 rounded-card text-text-muted cursor-not-allowed"
                    title="Em breve"
                    aria-disabled="true"
                >
                    <x-icon :name="$item['icon']" />
                    <span>{{ $item['label'] }}</span>
                </span>
            @endif
        @endforeach
    </nav>

    <div class="pt-4 border-t border-[color:var(--border-subtle)]">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button
                type="submit"
                class="flex items-center gap-3 px-3 py-2 rounded-card text-text-secondary hover:bg-bg-tertiary hover:text-text-primary transition w-full"
            >
                <x-icon name="logout" />
                <span>Sair</span>
            </button>
        </form>
    </div>
</aside>
