<!DOCTYPE html>
<html lang="pt-BR" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} - FinanceApp</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full" x-data="{ sidebarOpen: false }">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 bg-accent text-bg-primary px-3 py-1 rounded-card">
        Pular para o conteúdo
    </a>

    <div class="flex min-h-screen">
        <x-sidebar />

        <div class="flex-1 flex flex-col">
            <x-topbar :title="$title" />

            <main id="main" class="flex-1 p-6">
                @if (session('success'))
                    <div class="mb-4">
                        <x-alert type="success">{{ session('success') }}</x-alert>
                    </div>
                @endif
                @if (session('warning'))
                    <div class="mb-4">
                        <x-alert type="warning">{{ session('warning') }}</x-alert>
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>
