<header class="flex items-center justify-between bg-bg-secondary border-b border-[color:var(--border-subtle)] px-4 py-3 lg:px-6">
    <div class="flex items-center gap-3">
        <button
            type="button"
            class="lg:hidden p-2 rounded-card hover:bg-bg-tertiary"
            @click="sidebarOpen = !sidebarOpen"
            aria-label="Abrir menu"
        >
            <x-icon name="menu" />
        </button>
        <h1 class="font-display text-lg font-semibold">{{ $title }}</h1>
    </div>

    <div x-data="{ open: false }" @click.outside="open = false" class="relative">
        <button
            type="button"
            class="flex items-center gap-2 px-3 py-1 rounded-card hover:bg-bg-tertiary"
            @click="open = !open"
            aria-haspopup="menu"
            :aria-expanded="open"
        >
            <span class="w-8 h-8 rounded-full bg-accent text-bg-primary flex items-center justify-center font-display font-bold">
                {{ mb_strtoupper(mb_substr(auth()->user()->name ?? '?', 0, 1)) }}
            </span>
            <span class="hidden sm:inline">{{ auth()->user()->name }}</span>
            <x-icon name="chevron-down" :size="16" />
        </button>
        <div
            x-show="open"
            x-transition
            x-cloak
            class="absolute right-0 mt-2 w-48 bg-bg-card border border-[color:var(--border-subtle)] rounded-card shadow-card overflow-hidden z-10"
            role="menu"
        >
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    class="w-full text-left px-4 py-2 hover:bg-bg-tertiary"
                    role="menuitem"
                >
                    Sair
                </button>
            </form>
        </div>
    </div>
</header>
