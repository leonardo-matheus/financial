<x-auth-layout title="Entrar no FinanceApp">
    <h1 class="text-2xl font-display font-bold mb-6">Entrar no FinanceApp</h1>

    @if ($errors->has('email') && $errors->first('email') === 'Credenciais inválidas.')
        <div class="mb-4">
            <x-alert type="error">Credenciais inválidas.</x-alert>
        </div>
    @endif

    <form method="POST" action="{{ route('login.attempt') }}" class="flex flex-col gap-4" x-data="{ show: false }">
        @csrf

        <x-input
            name="email"
            type="email"
            label="E-mail"
            autocomplete="username"
            :required="true"
        />

        <div class="flex flex-col gap-1">
            <label for="input-password" class="text-sm text-text-secondary font-medium">
                Senha <span class="text-accent-danger" aria-label="obrigatório">*</span>
            </label>
            <div class="relative">
                <input
                    id="input-password"
                    name="password"
                    :type="show ? 'text' : 'password'"
                    autocomplete="current-password"
                    required
                    class="w-full bg-bg-tertiary border border-[color:var(--border-subtle)] rounded-card px-4 py-2 pr-10 text-text-primary placeholder:text-text-muted focus-visible:border-accent"
                />
                <button
                    type="button"
                    class="absolute inset-y-0 right-2 flex items-center text-text-secondary hover:text-text-primary"
                    @click="show = !show"
                    :aria-label="show ? 'Esconder senha' : 'Mostrar senha'"
                >
                    <x-icon x-show="!show" name="eye" />
                    <x-icon x-show="show"  name="eye-off" x-cloak />
                </button>
            </div>
            @error('password')
                <p class="text-sm text-accent-danger" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-text-secondary">
            <input type="checkbox" name="remember" value="1" class="rounded border-[color:var(--border-subtle)] bg-bg-tertiary text-accent focus-visible:outline-accent">
            Lembrar de mim neste dispositivo
        </label>

        <x-button type="submit" variant="primary">Entrar</x-button>
    </form>
</x-auth-layout>
