<x-layout title="Dashboard">
    <x-card>
        <h2 class="text-xl font-display font-bold mb-2">
            Bem-vindo, {{ auth()->user()->name }}.
        </h2>
        <p class="text-text-secondary">
            Próximo: conectar um banco. Os recursos financeiros chegam nas próximas fatias.
        </p>
    </x-card>
</x-layout>
