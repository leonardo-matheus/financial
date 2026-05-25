<x-layout title="Pluggy Bridge">
    <x-card class="max-w-2xl">
        <h2 class="text-xl font-display font-bold mb-2">Pluggy Bridge</h2>
        <p class="text-text-secondary mb-6">
            Para que o FinanceApp puxe seus dados da Pluggy automaticamente, instale a
            extensão Chrome (instruções em <code class="text-accent">browser-extension/README.md</code>)
            e pareie com este pairing secret.
        </p>

        @if ($plainSecret)
            <div class="mb-6">
                <p class="text-sm text-text-secondary mb-2">
                    Seu pairing secret (mostrado uma única vez):
                </p>
                <div class="flex items-center gap-2 bg-bg-tertiary border border-[color:var(--border-accent)] rounded-card p-3"
                     x-data="{ copied: false, secret: '{{ $plainSecret }}' }">
                    <code class="flex-1 font-mono text-sm break-all">{{ $plainSecret }}</code>
                    <button
                        type="button"
                        class="text-xs px-3 py-1 rounded-card bg-accent text-bg-primary font-semibold"
                        @click="navigator.clipboard.writeText(secret); copied = true; setTimeout(() => copied = false, 2000)"
                    >
                        <span x-show="!copied">Copiar</span>
                        <span x-show="copied" x-cloak>Copiado!</span>
                    </button>
                </div>
                <p class="text-xs text-text-muted mt-2">
                    Cole este secret no popup da extensão Chrome e clique em "Salvar configuração".
                </p>
            </div>
        @else
            <div class="mb-6 bg-bg-tertiary rounded-card p-4 text-text-secondary text-sm">
                @if ($hasSecret)
                    Você já tem um pairing secret ativo. Gerar um novo invalida o anterior.
                @else
                    Nenhum pairing secret gerado ainda.
                @endif
            </div>
        @endif

        <form method="POST" action="{{ route('settings.pluggy-bridge.regenerate') }}">
            @csrf
            <x-button type="submit" variant="primary">
                {{ $hasSecret ? 'Gerar novo pairing secret' : 'Gerar pairing secret' }}
            </x-button>
        </form>

        @if ($hasSecret)
            <p class="text-xs text-text-muted mt-4">
                Atenção: gerar um novo secret invalida o anterior. Você precisará pareá-lo
                novamente na extensão Chrome.
            </p>
        @endif
    </x-card>
</x-layout>
