<?php

namespace App\Http\Controllers;

use App\Enums\PurchaseOrderStatus;
use App\Http\Requests\PurchaseOrderRequest;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Services\PurchaseOrderService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PurchaseOrderController extends Controller
{
    public function __construct(protected PurchaseOrderService $orders)
    {
    }

    public function index(Request $request): View
    {
        $purchaseOrders = PurchaseOrder::query()
            ->with(['supplier', 'items'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = $request->string('q')->toString();
                $query->where(fn ($w) => $w->where('po_number', 'like', "%{$term}%")
                    ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', "%{$term}%")));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->latest('order_date')->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('purchase-orders.index', [
            'purchaseOrders' => $purchaseOrders,
            'statuses' => PurchaseOrderStatus::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('purchase-orders.form', $this->formData(new PurchaseOrder([
            'order_date' => today(),
            'supplier_id' => $request->integer('supplier') ?: null,
        ])));
    }

    public function store(PurchaseOrderRequest $request): RedirectResponse
    {
        $order = $this->orders->create($request->validated(), $request->user());

        return redirect()->route('purchase-orders.show', $order)->with('success', "{$order->po_number} saved as a draft.");
    }

    public function show(PurchaseOrder $purchaseOrder): View
    {
        $purchaseOrder->load(['supplier', 'creator', 'approver', 'items.product', 'transactions.user', 'transactions.product']);

        return view('purchase-orders.show', ['order' => $purchaseOrder]);
    }

    public function edit(PurchaseOrder $purchaseOrder): View|RedirectResponse
    {
        if ($purchaseOrder->status !== PurchaseOrderStatus::Draft) {
            return redirect()->route('purchase-orders.show', $purchaseOrder)->with('error', 'Only draft orders can be edited.');
        }

        $purchaseOrder->load('items');

        return view('purchase-orders.form', $this->formData($purchaseOrder));
    }

    public function update(PurchaseOrderRequest $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $this->orders->update($purchaseOrder, $request->validated());

        return redirect()->route('purchase-orders.show', $purchaseOrder)->with('success', 'Order updated.');
    }

    public function submit(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $this->orders->submit($purchaseOrder);

        return back()->with('success', 'Order submitted for approval.');
    }

    public function approve(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $this->orders->approve($purchaseOrder, $request->user());

        return back()->with('success', 'Order approved. It can now be received.');
    }

    public function cancel(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $this->orders->cancel($purchaseOrder);

        return back()->with('success', 'Order cancelled.');
    }

    public function receive(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $data = $request->validate([
            'received' => ['required', 'array'],
            'received.*' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ]);

        $this->orders->receive($purchaseOrder, array_filter($data['received'], fn ($q) => $q !== null && $q !== ''), $request->user());

        return back()->with('success', 'Items received and stock updated.');
    }

    public function destroy(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $this->orders->delete($purchaseOrder);

        return redirect()->route('purchase-orders.index')->with('success', 'Order deleted.');
    }

    protected function formData(PurchaseOrder $order): array
    {
        return [
            'order' => $order,
            'suppliers' => Supplier::where('status', 'active')->orWhere('id', $order->supplier_id)->orderBy('name')->get(),
            // Keep products already on this draft even if they were deactivated since,
            // otherwise the dropdown would silently blank them out on save.
            'products' => Product::query()
                ->where(function ($q) use ($order) {
                    $q->active();
                    if ($order->exists) {
                        $q->orWhereIn('id', $order->items->pluck('product_id'));
                    }
                })
                ->orderBy('name')->get(['id', 'sku', 'name', 'cost_price']),
        ];
    }
}
