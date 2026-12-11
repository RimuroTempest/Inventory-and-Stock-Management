@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
<div class="grid min-h-screen lg:grid-cols-2">
    {{-- Brand panel --}}
    <div class="relative hidden overflow-hidden bg-ink p-12 text-white lg:flex lg:flex-col lg:justify-between">
        <span class="absolute -right-24 -top-24 size-96 rounded-full bg-brand-500/20"></span>
        <span class="absolute -bottom-32 left-10 size-80 rounded-full bg-mint-500/15"></span>
        <div class="relative flex items-center gap-3">
            <span class="grid size-11 place-items-center rounded-xl bg-brand-500 text-ink">
                <x-heroicon-o-archive-box class="size-6" />
            </span>
            <span class="font-display text-xl font-bold">{{ config('app.name') }}</span>
        </div>
        <div class="relative">
            <h1 class="font-display text-5xl font-bold leading-tight">Know what you have.<br>Know what to reorder.</h1>
            <p class="mt-4 max-w-md text-white/70">Products, suppliers, stock movements and purchase orders in one organised place.</p>
        </div>
        <p class="relative text-sm text-white/50">Group 7 · Inventory and Stock Management</p>
    </div>

    {{-- Form --}}
    <div class="flex items-center justify-center p-6">
        <div class="w-full max-w-sm">
            <div class="mb-8 flex items-center gap-3 lg:hidden">
                <span class="grid size-10 place-items-center rounded-xl bg-brand-500 text-ink">
                    <x-heroicon-o-archive-box class="size-6" />
                </span>
                <span class="font-display text-lg font-bold">{{ config('app.name') }}</span>
            </div>

            <h2 class="font-display text-3xl font-bold">Welcome back</h2>
            <p class="mb-8 mt-1 text-ink/70">Sign in to manage your inventory.</p>

            <form method="POST" action="{{ route('login.store') }}" class="space-y-5" data-loading>
                @csrf
                <x-ui.input name="email" type="email" label="Email" autocomplete="username" required autofocus />
                <x-ui.input name="password" type="password" label="Password" autocomplete="current-password" required />

                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="remember" value="1" class="size-4 rounded border-line accent-brand-500">
                    Keep me signed in
                </label>

                <x-ui.button type="submit" size="lg" class="w-full">Sign in</x-ui.button>
            </form>
        </div>
    </div>
</div>
@endsection
