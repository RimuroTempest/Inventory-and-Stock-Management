@extends('layouts.app')

@section('title', 'Add user')
@section('back', route('settings.users.index'))
@section('back_label', 'Users')

@section('content')
    <form method="POST" action="{{ route('settings.users.store') }}" data-loading class="max-w-xl space-y-5 rounded-2xl border border-line bg-white p-6 shadow-card">
        @csrf
        <x-ui.input name="name" label="Name" required />
        <x-ui.input name="email" type="email" label="Email" required />
        <x-ui.select name="role" label="Role">
            <option value="staff" @selected(old('role') === 'staff')>Staff: view data, record stock in/out, draft purchase orders</option>
            <option value="admin" @selected(old('role') === 'admin')>Admin: full access, approvals, user management</option>
        </x-ui.select>
        <x-ui.input name="password" type="password" label="Password" hint="At least 8 characters." autocomplete="new-password" required />
        <x-ui.input name="password_confirmation" type="password" label="Confirm password" autocomplete="new-password" required />
        <div class="flex gap-2">
            <x-ui.button type="submit">Create user</x-ui.button>
            <x-ui.button href="{{ route('settings.users.index') }}" variant="secondary">Cancel</x-ui.button>
        </div>
    </form>
@endsection
