@extends('layouts.app')

@section('title', $supplier->exists ? 'Edit supplier' : 'Add supplier')
@section('back', route('suppliers.index'))
@section('back_label', 'Suppliers')

@section('content')
    <form method="POST" data-loading
          action="{{ $supplier->exists ? route('suppliers.update', $supplier) : route('suppliers.store') }}"
          class="max-w-2xl space-y-5 rounded-2xl border border-line bg-white p-6 shadow-card">
        @csrf
        @if ($supplier->exists) @method('PUT') @endif

        <x-ui.input name="name" label="Supplier name" :value="$supplier->name" required />

        <div class="grid gap-5 sm:grid-cols-2">
            <x-ui.input name="contact_person" label="Contact person" :value="$supplier->contact_person" />
            <x-ui.input name="phone" label="Phone" :value="$supplier->phone" />
            <x-ui.input name="email" type="email" label="Email" :value="$supplier->email" />
            <x-ui.select name="status" label="Status">
                @foreach (['active' => 'Active', 'inactive' => 'Inactive'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('status', $supplier->status?->value ?? 'active') === $value)>{{ $label }}</option>
                @endforeach
            </x-ui.select>
        </div>

        <x-ui.textarea name="address" label="Address" :value="$supplier->address" />

        <div class="flex gap-2 pt-2">
            <x-ui.button type="submit">{{ $supplier->exists ? 'Save changes' : 'Add supplier' }}</x-ui.button>
            <x-ui.button href="{{ route('suppliers.index') }}" variant="secondary">Cancel</x-ui.button>
        </div>
    </form>
@endsection
