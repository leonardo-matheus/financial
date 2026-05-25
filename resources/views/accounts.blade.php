<x-layout title="Contas">
    <div
        x-data="{
            syncing: false,
            async sync() {
                this.syncing = true;
                try {
                    const csrf = document.querySelector('meta[name=csrf-token]').content;
                    const resp = await fetch('{{ route('api.pluggy.sync') }}', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        credentials: 'same-origin',
                    });
                    if (resp.ok) {
                        window.location.reload();
                    } else {
                        const body = await resp.json().catch(() => ({}));
                        alert(body.error || 'Falha ao sincronizar.');
                    }
                } finally {
                    this.syncing = false;
                }
            },
            async toggleVisibility(accountId, currentValue) {
                const csrf = document.querySelector('meta[name=csrf-token]').content;
                const resp = await fetch(`/accounts/${accountId}/visibility`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify({ is_visible: !currentValue }),
                });
                if (resp.ok) window.location.reload();
            }
        }"
    >
        <div class="flex items-center justify-between mb-6">
            <div>
                <h2 class="text-2xl font-display font-bold">Contas</h2>
                @if ($lastSyncedAt)
                    <p class="text-sm text-text-secondary">
                        Última sincronização: {{ \Carbon\Carbon::parse($lastSyncedAt)->diffForHumans() }}
                    </p>
                @else
                    <p class="text-sm text-text-secondary">Nenhuma sincronização ainda.</p>
                @endif
            </div>
            <x-button variant="primary" @click="sync" ::disabled="syncing">
                <span x-show="!syncing">↻ Sincronizar agora</span>
                <span x-show="syncing" x-cloak>Sincronizando...</span>
            </x-button>
        </div>

        <x-card class="mb-6">
            <p class="text-text-secondary text-sm">Saldo total (contas visíveis)</p>
            <p class="text-3xl font-display font-bold font-mono text-accent">
                {{ Number::currency($totalBalance, in: 'BRL', locale: 'pt_BR') }}
            </p>
        </x-card>

        @forelse ($items as $item)
            <x-card class="mb-4">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-3">
                        @if ($item->connector_logo_url)
                            <img src="{{ $item->connector_logo_url }}" alt="" class="w-10 h-10 rounded">
                        @endif
                        <div>
                            <h3 class="font-display font-bold">{{ $item->connector_name }}</h3>
                            <p class="text-xs text-text-muted">
                                {{ $item->status }}
                                @if ($item->pluggy_updated_at)
                                    · Atualizado {{ $item->pluggy_updated_at->diffForHumans() }}
                                @endif
                            </p>
                        </div>
                    </div>
                </div>

                <div class="divide-y divide-[color:var(--border-subtle)]">
                    @foreach ($item->accounts as $account)
                        <div class="flex items-center justify-between py-3">
                            <div>
                                <p class="font-medium {{ $account->is_visible ? '' : 'text-text-muted' }}">
                                    {{ $account->name }}
                                    @if ($account->number)
                                        <span class="text-text-muted text-sm">{{ $account->number }}</span>
                                    @endif
                                </p>
                                <p class="text-xs text-text-muted">
                                    {{ $account->type }}
                                    @if ($account->subtype) · {{ $account->subtype }} @endif
                                </p>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="font-mono font-semibold {{ $account->balance < 0 ? 'text-accent-danger' : 'text-text-primary' }}">
                                    {{ Number::currency((float) $account->balance, in: $account->currency, locale: 'pt_BR') }}
                                </span>
                                <button
                                    type="button"
                                    class="text-xs text-text-muted hover:text-text-primary underline"
                                    @click="toggleVisibility({{ $account->id }}, {{ $account->is_visible ? 'true' : 'false' }})"
                                >
                                    {{ $account->is_visible ? 'Ocultar' : 'Mostrar' }}
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-card>
        @empty
            <x-card>
                <p class="text-text-secondary">
                    Nenhuma conta sincronizada ainda. Configure a integração em
                    <a href="{{ route('settings.pluggy-bridge.show') }}" class="text-accent underline">Configurações</a>
                    e clique em "Sincronizar agora".
                </p>
            </x-card>
        @endforelse
    </div>
</x-layout>
