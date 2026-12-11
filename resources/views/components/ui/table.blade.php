{{-- Usage:
<x-ui.table>
    <x-slot:head><tr><th>Name</th></tr></x-slot:head>
    <tr><td>…</td></tr>
</x-ui.table>
--}}
<div class="overflow-x-auto rounded-2xl border border-line bg-white shadow-card">
    <table class="min-w-full text-left text-sm">
        @isset($head)
            <thead class="border-b border-line bg-neutral-50 text-xs font-semibold text-muted [&_th]:px-5 [&_th]:py-3">
                {{ $head }}
            </thead>
        @endisset
        <tbody class="divide-y divide-line [&_td]:px-5 [&_td]:py-3.5">
            {{ $slot }}
        </tbody>
    </table>
</div>
