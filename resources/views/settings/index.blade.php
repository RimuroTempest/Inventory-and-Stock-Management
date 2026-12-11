@extends('layouts.app')

@section('title', 'Settings')
@section('subtitle', 'Your account')

@section('actions')
    @can('admin')
        <x-ui.button href="{{ route('settings.users.index') }}" variant="secondary"><x-heroicon-o-users class="size-4" /> Manage users</x-ui.button>
    @endcan
@endsection

@section('content')
    <div class="grid max-w-4xl gap-6 lg:grid-cols-2">
        <form method="POST" action="{{ route('settings.profile') }}" data-loading class="space-y-5 rounded-2xl border border-line bg-white p-6 shadow-card">
            @csrf @method('PUT')
            <h2 class="font-display text-xl font-bold">Profile</h2>
            <x-ui.input name="name" label="Name" :value="auth()->user()->name" required />
            <x-ui.input name="email" type="email" label="Email" :value="auth()->user()->email" required />
            <p class="text-sm text-muted">Role: <strong>{{ ucfirst(auth()->user()->role) }}</strong></p>
            <x-ui.button type="submit">Save profile</x-ui.button>
        </form>

        <form method="POST" action="{{ route('settings.password') }}" data-loading class="space-y-5 rounded-2xl border border-line bg-white p-6 shadow-card">
            @csrf @method('PUT')
            <h2 class="font-display text-xl font-bold">Change password</h2>
            <x-ui.input name="current_password" type="password" label="Current password" autocomplete="current-password" required />
            <x-ui.input name="password" type="password" label="New password" hint="At least 8 characters." autocomplete="new-password" required />
            <x-ui.input name="password_confirmation" type="password" label="Confirm new password" autocomplete="new-password" required />
            <x-ui.button type="submit">Update password</x-ui.button>
        </form>
    </div>
@endsection
