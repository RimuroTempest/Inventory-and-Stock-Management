@php
    // Items become clickable automatically once their route exists.
    $groups = [
        'Overview' => [
            ['Dashboard', 'heroicon-o-home', 'dashboard', 'dashboard'],
            ['Notifications', 'heroicon-o-bell', 'notifications.index', 'notifications.*'],
        ],
        'Inventory' => [
            ['Products', 'heroicon-o-cube', 'products.index', 'products.*'],
            ['Categories', 'heroicon-o-squares-2x2', 'categories.index', 'categories.*'],
            ['Suppliers', 'heroicon-o-truck', 'suppliers.index', 'suppliers.*'],
        ],
        'Operations' => [
            ['Stock Transactions', 'heroicon-o-arrows-right-left', 'stock.index', 'stock.*'],
            ['Purchase Orders', 'heroicon-o-clipboard-document-list', 'purchase-orders.index', 'purchase-orders.*'],
        ],
        'Insights' => [
            ['Reports', 'heroicon-o-chart-bar', 'reports.index', 'reports.*'],
        ],
        'System' => [
            ['Settings', 'heroicon-o-cog-6-tooth', 'settings.index', 'settings.*'],
        ],
    ];
@endphp

<div x-show="sidebarOpen" x-cloak x-transition.opacity
     class="no-print fixed inset-0 z-40 bg-ink/60 lg:hidden" x-on:click="sidebarOpen = false"></div>

<aside class="no-print fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-ink text-white transition-transform duration-200 lg:translate-x-0"
       :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
       aria-label="Main navigation">

    <div class="flex items-center justify-between px-5 py-6">
        <div class="flex items-center gap-3">
            <span class="grid size-10 place-items-center rounded-xl bg-brand-500 text-ink">
                <x-heroicon-o-archive-box class="size-6" />
            </span>
            <div class="leading-tight">
                <p class="font-display text-base font-bold">{{ config('app.name') }}</p>
                <p class="text-xs text-white/60">Stock management</p>
            </div>
        </div>
        <button type="button" class="lg:hidden" x-on:click="sidebarOpen = false" aria-label="Close navigation">
            <x-heroicon-o-x-mark class="size-6" />
        </button>
    </div>

    <nav class="flex-1 space-y-6 overflow-y-auto px-3 pb-6">
        @foreach ($groups as $group => $items)
            <div>
                <p class="mb-2 px-3 text-xs font-semibold text-white/50">{{ $group }}</p>
                <ul class="space-y-1">
                    @foreach ($items as [$label, $icon, $route, $match])
                        @php
                            $enabled = \Illuminate\Support\Facades\Route::has($route);
                            $active = $enabled && request()->routeIs($match);
                        @endphp
                        <li>
                            @if ($enabled)
                                <a href="{{ route($route) }}"
                                   @if ($active) aria-current="page" @endif
                                   class="relative flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition
                                          {{ $active
                                              ? 'bg-white/10 text-white before:absolute before:inset-y-2 before:left-0 before:w-1 before:rounded-r before:bg-brand-500'
                                              : 'text-white/70 hover:bg-white/5 hover:text-white' }}">
                                    <x-dynamic-component :component="$icon" class="size-5" />
                                    {{ $label }}
                                    @if ($route === 'notifications.index' && ($alertCount ?? 0) > 0)
                                        <span class="ml-auto grid min-w-6 place-items-center rounded-full bg-brand-500 px-1.5 py-0.5 text-xs font-bold text-ink">{{ $alertCount }}</span>
                                    @endif
                                </a>
                            @else
                                <span aria-disabled="true"
                                      class="flex cursor-not-allowed items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-white/35">
                                    <x-dynamic-component :component="$icon" class="size-5" />
                                    {{ $label }}
                                </span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    <div class="border-t border-white/10 p-4">
        @auth
            <div class="flex items-center gap-3">
                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-brand-500 font-bold text-ink">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold">{{ auth()->user()->name }}</p>
                    <p class="truncate text-xs text-white/60">{{ ucfirst(auth()->user()->role) }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="Sign out" aria-label="Sign out"
                            class="grid size-9 place-items-center rounded-lg text-white/70 hover:bg-white/10 hover:text-white">
                        <x-heroicon-o-arrow-right-start-on-rectangle class="size-5" />
                    </button>
                </form>
            </div>
        @endauth
    </div>
</aside>
