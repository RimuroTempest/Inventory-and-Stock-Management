<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,500..700;1,9..144,500..700&display=swap" rel="stylesheet">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen" x-data="{ sidebarOpen: false }" x-on:keydown.escape.window="sidebarOpen = false">

    @include('partials.sidebar')

    <div class="lg:pl-64 print:pl-0">
        {{-- Mobile top bar --}}
        <div class="no-print sticky top-0 z-30 flex items-center gap-3 bg-canvas px-4 py-3 lg:hidden">
            <button type="button" x-on:click="sidebarOpen = true" aria-label="Open navigation"
                    class="grid size-10 place-items-center rounded-xl border border-line bg-white">
                <x-heroicon-o-bars-3 class="size-6" />
            </button>
            <span class="font-display text-lg font-bold">{{ config('app.name') }}</span>
        </div>

        <main class="mx-auto max-w-7xl px-4 pb-12 pt-4 sm:px-6 lg:px-10 lg:pt-10">
            <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
                <div>
                    @hasSection('back')
                        <a href="@yield('back')" class="no-print mb-2 inline-flex items-center gap-1 text-sm font-semibold text-ink/70 hover:text-ink">
                            <x-heroicon-o-arrow-left class="size-4" /> @yield('back_label', 'Back')
                        </a>
                    @endif
                    <h1 class="font-display text-3xl font-bold tracking-tight sm:text-4xl">@yield('title', 'Dashboard')</h1>
                    @hasSection('subtitle')
                        <p class="mt-1 text-ink/70">@yield('subtitle')</p>
                    @endif
                </div>
                @hasSection('actions')
                    <div class="no-print flex flex-wrap gap-2">@yield('actions')</div>
                @endif
            </div>

            {{-- Action-level errors (e.g. "Only draft orders can be edited") --}}
            @error('general')
                <x-ui.alert tone="danger" class="mb-6">{{ $message }}</x-ui.alert>
            @enderror

            @yield('content')
        </main>
    </div>

    <x-ui.toast />
    @stack('scripts')
</body>
</html>
