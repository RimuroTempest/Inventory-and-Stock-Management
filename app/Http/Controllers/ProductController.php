<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\StockService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::query()
            ->with(['category', 'supplier'])
            ->when($request->filled('q'), fn ($q) => $q->search($request->string('q')->toString()))
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->integer('category_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->string('stock')->toString() === 'low', fn ($q) => $q->lowStock())
            ->when($request->string('stock')->toString() === 'out', fn ($q) => $q->where('quantity', 0))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('products.index', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('products.form', $this->formData(new Product([
            'status' => 'active', 'reorder_level' => 10, 'unit_price' => 0, 'cost_price' => 0,
        ])));
    }

    public function store(ProductRequest $request, StockService $stock): RedirectResponse
    {
        $data = $request->validated();
        $opening = (int) ($data['quantity'] ?? 0);
        unset($data['quantity']);

        $product = DB::transaction(function () use ($data, $opening, $stock, $request) {
            $product = Product::create($data);

            // Opening stock goes through the ledger like any other movement.
            if ($opening > 0) {
                $stock->stockIn($product->id, $opening, $request->user()->id, [
                    'source' => 'opening',
                    'unit_cost' => $product->cost_price,
                    'remarks' => 'Opening stock',
                ]);
            }

            return $product;
        });

        return redirect()->route('products.show', $product)->with('success', 'Product created.');
    }

    public function show(Product $product): View
    {
        $product->load(['category', 'supplier']);

        return view('products.show', [
            'product' => $product,
            'transactions' => $product->transactions()->with('user')->latest('transacted_at')->latest('id')->limit(10)->get(),
            'orderItems' => $product->purchaseOrderItems()->with('purchaseOrder.supplier')->latest('id')->limit(5)->get(),
        ]);
    }

    public function edit(Product $product): View
    {
        return view('products.form', $this->formData($product));
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($request->safe()->except('quantity'));

        return redirect()->route('products.show', $product)->with('success', 'Product updated.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->transactions()->exists() || $product->purchaseOrderItems()->exists()) {
            return back()->with('error', 'This product has transaction or purchase order history and cannot be deleted. Set it to inactive instead.');
        }

        $product->delete();

        return redirect()->route('products.index')->with('success', 'Product deleted.');
    }

    protected function formData(Product $product): array
    {
        return [
            'product' => $product,
            'categories' => Category::orderBy('name')->get(),
            'suppliers' => Supplier::where('status', 'active')->orWhere('id', $product->supplier_id)->orderBy('name')->get(),
        ];
    }
}
