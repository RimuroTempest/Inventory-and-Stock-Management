@extends('layouts.app')

@section('title', 'Suppliers')
@section('subtitle', 'Who you buy from, and how to reach them')

@section('actions')
    @can('admin')
        <x-ui.button href="{{ route('suppliers.create') }}"><x-heroicon-o-plus class="size-4" /> Add supplier</x-ui.button>
    @endcan
@endsection

@section('content')
    <x-ui.search placeholder="Search name, contact or email" class="mb-5">
        <x-ui.select name="status">
            <option value="">All statuses</option>
            <option value="active" @selected(request('status') === 'active')>Active</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
        </x-ui.select>
    </x-ui.search>

    @if ($suppliers->isEmpty())
        <x-ui.empty-state icon="heroicon-o-truck" title="No suppliers found" description="Add a supplier, or change your search." />
    @else
        <x-ui.table>
            <x-slot:head>
                <tr><th>Supplier</th><th>Contact</th><th class="text-right">Products</th><th class="text-right">Orders</th><th>Status</th><th class="text-right">Actions</th></tr>
            </x-slot:head>
            @foreach ($suppliers as $s)
                <tr>
                    <td><a href="{{ route('suppliers.show', $s) }}" class="font-semibold hover:underline">{{ $s->name }}</a></td>
                    <td>
                        <p>{{ $s->contact_person ?: '—' }}</p>
                        <p class="text-xs text-muted">{{ $s->email }} {{ $s->phone ? '· '.$s->phone : '' }}</p>
                    </td>
                    <td class="text-right tabular-nums">{{ $s->products_count }}</td>
                    <td class="text-right tabular-nums">{{ $s->purchase_orders_count }}</td>
                    <td><x-ui.badge :tone="$s->status->tone()" dot>{{ $s->status->label() }}</x-ui.badge></td>
                    <td class="text-right">
                        <div class="flex justify-end gap-1">
                            <x-ui.button href="{{ route('suppliers.show', $s) }}" variant="ghost" size="sm">View</x-ui.button>
                            @can('admin')
                                <x-ui.button href="{{ route('suppliers.edit', $s) }}" variant="ghost" size="sm">Edit</x-ui.button>
                                <x-ui.button variant="ghost" size="sm" class="text-danger-700"
                                             x-on:click="$dispatch('open-modal', 'delete-supplier-{{ $s->id }}')">Delete</x-ui.button>
                            @endcan
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
        <x-ui.pagination :paginator="$suppliers" />

        @can('admin')
            @foreach ($suppliers as $s)
                <x-ui.confirm :name="'delete-supplier-'.$s->id" :action="route('suppliers.destroy', $s)"
                              title="Delete supplier?" :message="'“'.$s->name.'” will be deleted. Suppliers with products or orders cannot be deleted; mark them inactive instead.'" />
            @endforeach
        @endcan
    @endif
@endsection
