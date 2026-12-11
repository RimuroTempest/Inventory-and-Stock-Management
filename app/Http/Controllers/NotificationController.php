<?php

namespace App\Http\Controllers;

use App\Enums\PurchaseOrderStatus;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\StockTransaction;
use Illuminate\Contracts\View\View;

/**
 * Notifications are computed from live data on every request, so they can never be stale.
 */
class NotificationController extends Controller
{
    public function index(): View
    {
        $critical = Product::with('category')->active()->critical()->orderBy('quantity')->get();
        $low = Product::with('category')->active()->lowStock()
            ->whereRaw('quantity * 2 > reorder_level')->orderBy('quantity')->get();

        return view('notifications.index', [
            'critical' => $critical,
            'low' => $low,
            'awaitingApproval' => PurchaseOrder::with('supplier')->where('status', PurchaseOrderStatus::Pending->value)->latest('order_date')->get(),
            'awaitingReceipt' => PurchaseOrder::with('supplier')->whereIn('status', [
                PurchaseOrderStatus::Approved->value, PurchaseOrderStatus::PartiallyReceived->value,
            ])->latest('order_date')->get(),
            'events' => StockTransaction::with(['product', 'user'])->latest('transacted_at')->latest('id')->limit(10)->get(),
        ]);
    }
}
