{{-- Usage: <x-ui.pagination :paginator="$products" />  (controller: ->paginate(15)->withQueryString()) --}}
@props(['paginator'])

@if ($paginator->hasPages())
    @php
        $current = $paginator->currentPage();
        $pages = $paginator->getUrlRange(max(1, $current - 2), min($paginator->lastPage(), $current + 2));
        $btn = 'grid h-9 min-w-9 place-items-center rounded-lg px-2 text-sm font-semibold';
    @endphp

    <nav class="flex flex-wrap items-center justify-between gap-3 pt-4 text-sm" aria-label="Pagination">
        <p class="text-ink/70">
            Showing <span class="font-semibold text-ink">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span>
            of <span class="font-semibold text-ink">{{ $paginator->total() }}</span>
        </p>

        <div class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="{{ $btn }} text-ink/30" aria-disabled="true">Previous</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $btn }} hover:bg-white">Previous</a>
            @endif

            @foreach ($pages as $page => $url)
                @if ($page === $current)
                    <span class="{{ $btn }} bg-ink text-white" aria-current="page">{{ $page }}</span>
                @else
                    <a href="{{ $url }}" class="{{ $btn }} hover:bg-white">{{ $page }}</a>
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $btn }} hover:bg-white">Next</a>
            @else
                <span class="{{ $btn }} text-ink/30" aria-disabled="true">Next</span>
            @endif
        </div>
    </nav>
@endif
