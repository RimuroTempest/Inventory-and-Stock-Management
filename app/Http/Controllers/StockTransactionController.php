<?php

namespace App\Http\Controllers;

use App\Enums\StockType;
use App\Http\Requests\StockTransactionRequest;
use App\Models\Product;
use App\Models\StockTransaction;
use App\Services\StockService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StockTransactionController extends Controller
{
    public function index(Request $request): View
    {
        $transactions = StockTransaction::query()
            ->with(['product', 'user'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = $request->string('q')->toString();
                $query->where(function ($w) use ($term) {
                    $w->where('reference_no', 'like', "%{$term}%")
                        ->orWhere('external_ref', 'like', "%{$term}%")
                        ->orWhereHas('product', fn ($p) => $p->search($term));
                });
            })
            ->when($request->filled('product_id'), fn ($q) => $q->where('product_id', $request->integer('product_id')))
            ->when(in_array($request->string('type')->toString(), ['in', 'out'], true), fn ($q) => $q->where('type', $request->string('type')->toString()))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('transacted_at', '>=', $request->string('from')->toString()))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('transacted_at', '<=', $request->string('to')->toString()))
            ->latest('transacted_at')->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('stock.index', [
            'transactions' => $transactions,
            'filteredProduct' => $request->filled('product_id') ? Product::find($request->integer('product_id')) : null,
            'todayIn' => (int) StockTransaction::where('type', 'in')->whereDate('transacted_at', today())->sum('quantity'),
            'todayOut' => (int) StockTransaction::where('type', 'out')->whereDate('transacted_at', today())->sum('quantity'),
        ]);
    }

    public function create(Request $request): View
    {
        $type = StockType::tryFrom($request->string('type')->toString()) ?? StockType::In;

        return view('stock.create', [
            'type' => $type,
            'products' => Product::active()->orderBy('name')->get(['id', 'sku', 'name', 'quantity', 'cost_price']),
            'selected' => $request->integer('product') ?: null,
        ]);
    }

    public function store(StockTransactionRequest $request, StockService $stock): RedirectResponse
    {
        $data = $request->validated();
        $type = StockType::from($data['type']);

        // Guard against double entry: same user, product, type and quantity within two minutes.
        if (! $request->boolean('confirm_duplicate')) {
            $recent = StockTransaction::query()
                ->where('product_id', $data['product_id'])
                ->where('type', $type->value)
                ->where('quantity', (int) $data['quantity'])
                ->where('user_id', $request->user()->id)
                ->where('created_at', '>=', now()->subMinutes(2))
                ->latest('id')
                ->first();

            if ($recent) {
                return back()->withInput()->with('possible_duplicate', [
                    'id' => $recent->id,
                    'reference' => $recent->reference_no,
                    'at' => $recent->created_at->format('g:i A'),
                ]);
            }
        }

        $options = [
            'remarks' => $data['remarks'] ?? null,
            'external_ref' => $data['external_ref'] ?? null,
            'unit_cost' => $data['unit_cost'] ?? null,
            'transacted_at' => $data['transacted_at'],
        ];

        $transaction = $type === StockType::In
            ? $stock->stockIn((int) $data['product_id'], (int) $data['quantity'], $request->user()->id, $options)
            : $stock->stockOut((int) $data['product_id'], (int) $data['quantity'], $request->user()->id, $options);

        return redirect()->route('stock.show', $transaction)
            ->with('success', "{$type->label()} recorded ({$transaction->reference_no}).");
    }

    public function show(StockTransaction $stock): View
    {
        $stock->load(['product.category', 'user', 'purchaseOrder']);

        return view('stock.show', ['transaction' => $stock]);
    }
}
