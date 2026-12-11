{{-- Confirmation dialog for destructive actions.
     <x-ui.confirm name="delete-x" :action="route('x.destroy', $x)" message="…" />
     Open with: x-on:click="$dispatch('open-modal', 'delete-x')" --}}
@props(['name', 'action', 'method' => 'DELETE', 'title' => 'Are you sure?', 'message', 'confirm' => 'Delete'])

<x-ui.modal :name="$name" :title="$title" max-width="max-w-md">
    <p class="text-sm text-ink/70">{{ $message }}</p>

    <form id="{{ $name }}-form" method="POST" action="{{ $action }}" data-loading>
        @csrf
        @method($method)
    </form>

    <x-slot:footer>
        <x-ui.button variant="secondary" x-on:click="open = false">Cancel</x-ui.button>
        <x-ui.button variant="danger" type="submit" form="{{ $name }}-form">{{ $confirm }}</x-ui.button>
    </x-slot:footer>
</x-ui.modal>
