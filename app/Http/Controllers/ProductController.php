<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\StockService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Database\UniqueConstraintViolationException;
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
        ])) + $this->duplicateData());
    }

    public function store(ProductRequest $request, StockService $stock): RedirectResponse
    {
        $data = $request->validated();
        $action = $data['duplicate_action'] ?? null;
        $opening = (int) ($data['quantity'] ?? 0);
        unset($data['quantity'], $data['duplicate_action']);

        // Never silently create a second copy of something already in the inventory.
        if ($match = $this->findDuplicate($data['sku'], $data['name'])) {
            ['product' => $existing, 'reason' => $reason] = $match;

            if ($action === 'merge') {
                return $this->mergeInto($existing, $opening, (float) $data['cost_price'], $request, $stock);
            }

            // A matching SKU can never be created twice. A matching name alone can, if the person confirms.
            if (! ($action === 'create' && $reason === 'name')) {
                return back()->withInput()->with('duplicate', ['id' => $existing->id, 'reason' => $reason]);
            }
        }

        try {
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
        } catch (UniqueConstraintViolationException) {
            // Someone else saved the same SKU a moment ago.
            return back()->withInput()->withErrors(['sku' => 'That SKU was just added by someone else. Review the existing product, or use a different SKU.']);
        }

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
        $product->update($request->safe()->except(['quantity', 'duplicate_action']));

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

    /**
     * Looks for a product that is already in the inventory: same SKU (any letter case),
     * otherwise same name. Returns the product and why it matched.
     *
     * @return array{product: Product, reason: string}|null
     */
    protected function findDuplicate(string $sku, string $name): ?array
    {
        $bySku = Product::whereRaw('LOWER(TRIM(sku)) = ?', [mb_strtolower(trim($sku))])->first();
        if ($bySku) {
            return ['product' => $bySku, 'reason' => 'sku'];
        }

        $byName = Product::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($name))])->first();

        return $byName ? ['product' => $byName, 'reason' => 'name'] : null;
    }

    /** Adds the quantity typed on the new-product form to the product that already exists. */
    protected function mergeInto(Product $existing, int $quantity, float $cost, Request $request, StockService $stock): RedirectResponse
    {
        if ($quantity > 0) {
            $stock->stockIn($existing->id, $quantity, $request->user()->id, [
                'source' => 'manual',
                'unit_cost' => $cost,
                'remarks' => 'Merged from a duplicate product entry',
            ]);

            $message = number_format($quantity).' unit(s) added to the existing “'.$existing->name.'”. No duplicate was created.';
        } else {
            $message = '“'.$existing->name.'” already exists, so nothing new was created.';
        }

        return redirect()->route('products.show', $existing)->with('success', $message);
    }

    /** Data for the duplicate warning, taken from the one-request flash set by store(). */
    protected function duplicateData(): array
    {
        $info = session('duplicate');

        return [
            'duplicate' => $info ? Product::with('category')->find($info['id']) : null,
            'duplicateReason' => $info['reason'] ?? null,
        ];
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
