<x-layout title="Pluggy Bridge">
    <x-card class="max-w-2xl mb-6">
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

    <x-card class="max-w-2xl">
        <h3 class="font-display font-bold mb-2">Auto-renovação por magic link</h3>
        <p class="text-text-secondary text-sm mb-4">
            O FinanceApp pode renovar sozinho o token da Pluggy via magic link enviado por e-mail
            (configurado em <code class="text-accent">.env</code> com PLUGGY_RENEW_*).
            Rode o servidor com <code class="text-accent">php artisan finance:dev</code> para ativar
            o worker em background.
        </p>

        @if ($token)
            <div class="space-y-2 text-sm mb-4">
                <div class="flex justify-between">
                    <span class="text-text-secondary">Token atual expira</span>
                    <span class="font-mono">
                        @if ($token->expires_at)
                            {{ $token->expires_at->format('d/m/Y H:i') }}
                            @if ($token->expires_at->isPast())
                                <span class="text-accent-danger">(expirado)</span>
                            @else
                                <span class="text-text-muted">({{ $token->expires_at->diffForHumans() }})</span>
                            @endif
                        @else
                            —
                        @endif
                    </span>
                </div>
                @if ($token->last_renew_attempt_at)
                    <div class="flex justify-between">
                        <span class="text-text-secondary">Última tentativa de renovação</span>
                        <span class="font-mono text-text-muted">{{ $token->last_renew_attempt_at->diffForHumans() }}</span>
                    </div>
                @endif
                @if ($token->last_renew_error)
                    <div class="bg-accent-danger/10 border border-accent-danger/30 rounded-card p-3 text-accent-danger text-xs">
                        {{ $token->last_renew_error }}
                    </div>
                @endif
            </div>

            <form method="POST" action="{{ route('settings.pluggy-bridge.renew') }}">
                @csrf
                <x-button type="submit" variant="secondary">↻ Renovar token agora</x-button>
            </form>
            <p class="text-xs text-text-muted mt-2">
                A renovação síncrona pode levar até 60 segundos (espera o e-mail chegar).
            </p>
        @else
            <p class="text-text-muted text-sm">
                Antes de renovar via magic link, faça o primeiro pareamento (extensão Chrome) para
                que o sistema saiba qual usuário renovar.
            </p>
        @endif
    </x-card>
</x-layout>
