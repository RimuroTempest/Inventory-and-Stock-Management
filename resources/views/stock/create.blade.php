@extends('layouts.app')

@php
    $isIn = $type->value === 'in';
    $catalog = $products->mapWithKeys(fn ($p) => [$p->id => ['qty' => (int) $p->quantity, 'cost' => (float) $p->cost_price]]);
@endphp

@section('title', $type->label())
@section('subtitle', $isIn ? 'Record stock received into the warehouse' : 'Record stock issued or sold')
@section('back', route('stock.index'))
@section('back_label', 'Transactions')

@section('content')
    {{-- Type switch --}}
    <div class="mb-6 inline-flex rounded-2xl border border-line bg-white p-1 shadow-card" role="tablist">
        <a href="{{ route('stock.create', array_filter(['type' => 'in', 'product' => $selected])) }}" role="tab" aria-selected="{{ $isIn ? 'true' : 'false' }}"
           class="flex items-center gap-2 rounded-xl px-5 py-2.5 text-sm font-semibold {{ $isIn ? 'bg-mint-500 text-ink' : 'text-ink/70 hover:bg-ink/5' }}">
            <x-heroicon-o-arrow-down-tray class="size-4" /> Stock in
        </a>
        <a href="{{ route('stock.create', array_filter(['type' => 'out', 'product' => $selected])) }}" role="tab" aria-selected="{{ $isIn ? 'false' : 'true' }}"
           class="flex items-center gap-2 rounded-xl px-5 py-2.5 text-sm font-semibold {{ ! $isIn ? 'bg-brand-500 text-ink' : 'text-ink/70 hover:bg-ink/5' }}">
            <x-heroicon-o-arrow-up-tray class="size-4" /> Stock out
        </a>
    </div>

    @if ($products->isEmpty())
        <x-ui.empty-state icon="heroicon-o-cube" title="No active products" description="Add a product first, then record stock movements against it." />
    @else
    <form method="POST" action="{{ route('stock.store') }}" data-loading
          x-data="{
              product: @js((string) old('product_id', $selected)),
              qty: @js((int) old('quantity', 1)),
              catalog: @js($catalog),
              isIn: @js($isIn),
              get current() { return this.catalog[this.product]?.qty ?? null },
              get after() { if (this.current === null) return null; const q = Number(this.qty) || 0; return this.isIn ? this.current + q : this.current - q },
          }"
          class="grid gap-6 lg:grid-cols-3">
        @csrf
        <input type="hidden" name="type" value="{{ $type->value }}">

        <section class="space-y-5 rounded-2xl border border-line bg-white p-6 shadow-card lg:col-span-2">
            @if (session('possible_duplicate'))
                @php $dup = session('possible_duplicate'); @endphp
                <div role="alert" class="rounded-xl border border-l-4 border-line border-l-brand-500 bg-brand-50 p-4">
                    <p class="font-semibold">This looks like a repeat entry</p>
                    <p class="mt-1 text-sm text-ink/80">
                        You already recorded the same product and quantity at {{ $dup['at'] }}
                        (<a class="font-semibold underline" target="_blank" rel="noopener" href="{{ route('stock.show', $dup['id']) }}">{{ $dup['reference'] }}</a>).
                        If this is a second, separate movement, confirm below.
                    </p>
                    <button type="submit" name="confirm_duplicate" value="1"
                            class="mt-3 inline-flex items-center rounded-xl bg-ink px-4 py-2.5 text-sm font-semibold text-white hover:bg-ink/85">
                        Record it again
                    </button>
                </div>
            @endif

            <x-ui.select name="product_id" label="Product" x-model="product" required>
                <option value="">Choose a product…</option>
                @foreach ($products as $p)
                    <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->sku }}) · {{ $p->quantity }} on hand</option>
                @endforeach
            </x-ui.select>

            <div class="grid gap-5 sm:grid-cols-2">
                <x-ui.input name="quantity" type="number" min="1" step="1" label="Quantity" x-model="qty" required />
                <x-ui.input name="transacted_at" type="datetime-local" label="Date and time" :value="now()->format('Y-m-d\TH:i')" max="{{ now()->format('Y-m-d\TH:i') }}" required />
                <x-ui.input name="external_ref" label="Reference no. (optional)" :hint="$isIn ? 'Delivery receipt or invoice number' : 'Sales invoice or request number'" maxlength="60" />
                @if ($isIn)
                    <x-ui.input name="unit_cost" type="number" step="0.01" min="0" label="Unit cost (₱, optional)" />
                @endif
            </div>

            <x-ui.textarea name="remarks" label="Remarks (optional)" />

            <div class="flex gap-2">
                <x-ui.button type="submit" :variant="$isIn ? 'mint' : 'primary'">Record {{ strtolower($type->label()) }}</x-ui.button>
                <x-ui.button href="{{ route('stock.index') }}" variant="secondary">Cancel</x-ui.button>
            </div>
        </section>

        {{-- Live preview --}}
        <aside class="h-fit rounded-2xl p-6 shadow-card {{ $isIn ? 'bg-mint-50' : 'bg-brand-50' }}">
            <h2 class="font-display text-lg font-bold">Stock preview</h2>
            <template x-if="current === null">
                <p class="mt-2 text-sm text-ink/70">Choose a product to see its stock before and after this transaction.</p>
            </template>
            <template x-if="current !== null">
                <div class="mt-4 space-y-4">
                    <div class="flex items-center justify-between"><span class="text-sm text-ink/70">Currently on hand</span><span class="font-display text-2xl font-bold tabular-nums" x-text="current"></span></div>
                    <div class="flex items-center justify-between"><span class="text-sm text-ink/70">{{ $isIn ? 'Adding' : 'Removing' }}</span><span class="font-semibold tabular-nums" x-text="(isIn ? '+' : '−') + (Number(qty) || 0)"></span></div>
                    <hr class="border-ink/10">
                    <div class="flex items-center justify-between"><span class="text-sm font-semibold">After</span>
                        <span class="font-display text-3xl font-bold tabular-nums" :class="after < 0 ? 'text-danger-700' : ''" x-text="after"></span></div>
                    <p x-show="after < 0" x-cloak class="rounded-lg bg-danger-50 p-3 text-sm font-semibold text-danger-700">Not enough stock for this quantity.</p>
                </div>
            </template>
        </aside>
    </form>
    @endif
@endsection
