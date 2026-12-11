@extends('layouts.app')

@section('title', 'Reports')
@section('subtitle', 'Filter, print or export your inventory data')

@section('content')
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($reports as $key => $r)
            @php
                $tones = ['brand' => 'bg-brand-100 text-brand-700', 'mint' => 'bg-mint-100 text-mint-700', 'sun' => 'bg-sun-100 text-sun-700', 'info' => 'bg-info-50 text-info-700', 'danger' => 'bg-danger-50 text-danger-700'];
            @endphp
            <a href="{{ route('reports.show', $key) }}" class="group rounded-2xl border border-line bg-white p-6 shadow-card transition hover:-translate-y-0.5 hover:border-ink">
                <span class="grid size-12 place-items-center rounded-xl {{ $tones[$r['tone']] }}"><x-dynamic-component :component="$r['icon']" class="size-6" /></span>
                <h2 class="mt-4 font-display text-xl font-bold">{{ $r['title'] }}</h2>
                <p class="mt-1 text-sm text-muted">{{ $r['description'] }}</p>
                <p class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-brand-700">Open report <x-heroicon-o-arrow-right class="size-4 transition group-hover:translate-x-1" /></p>
            </a>
        @endforeach
    </div>
@endsection
