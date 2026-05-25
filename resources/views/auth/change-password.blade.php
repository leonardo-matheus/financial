<x-auth-layout title="Trocar senha">
    <h1 class="text-2xl font-display font-bold mb-2">Trocar senha</h1>
    <p class="text-text-secondary mb-6">Defina uma nova senha de pelo menos 10 caracteres antes de continuar.</p>

    @if (session('warning'))
        <div class="mb-4">
            <x-alert type="warning">{{ session('warning') }}</x-alert>
        </div>
    @endif

    <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-4">
        @csrf

        <x-input
            name="current_password"
            type="password"
            label="Senha atual"
            autocomplete="current-password"
            :required="true"
        />

        <x-input
            name="password"
            type="password"
            label="Nova senha"
            autocomplete="new-password"
            :required="true"
        />

        <x-input
            name="password_confirmation"
            type="password"
            label="Confirmar nova senha"
            autocomplete="new-password"
            :required="true"
        />

        <x-button type="submit" variant="primary">Salvar nova senha</x-button>
    </form>
</x-auth-layout>
