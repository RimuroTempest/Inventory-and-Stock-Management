@extends('layouts.app')

@section('title', 'Users')
@section('subtitle', 'Who can sign in to the system')
@section('back', route('settings.index'))
@section('back_label', 'Settings')

@section('actions')
    <x-ui.button href="{{ route('settings.users.create') }}"><x-heroicon-o-plus class="size-4" /> Add user</x-ui.button>
@endsection

@section('content')
    <x-ui.table>
        <x-slot:head>
            <tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th class="text-right">Actions</th></tr>
        </x-slot:head>
        @foreach ($users as $u)
            <tr>
                <td class="font-semibold">{{ $u->name }} @if ($u->is(auth()->user())) <span class="text-xs font-normal text-muted">(you)</span> @endif</td>
                <td>{{ $u->email }}</td>
                <td><x-ui.badge :tone="$u->isAdmin() ? 'brand' : 'neutral'">{{ ucfirst($u->role) }}</x-ui.badge></td>
                <td><x-ui.badge :tone="$u->is_active ? 'mint' : 'neutral'" dot>{{ $u->is_active ? 'Active' : 'Inactive' }}</x-ui.badge></td>
                <td class="text-right">
                    @unless ($u->is(auth()->user()))
                        <form method="POST" action="{{ route('settings.users.toggle', $u) }}" data-loading class="inline">
                            @csrf @method('PATCH')
                            <x-ui.button type="submit" variant="ghost" size="sm">{{ $u->is_active ? 'Deactivate' : 'Activate' }}</x-ui.button>
                        </form>
                    @endunless
                </td>
            </tr>
        @endforeach
    </x-ui.table>
@endsection
