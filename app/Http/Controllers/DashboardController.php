<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __invoke(DashboardService $dashboard): View
    {
        return view('dashboard.index', [
            'stats' => $dashboard->stats(),
            'movement' => $dashboard->movementChart(30),
            'categoryChart' => $dashboard->categoryChart(),
            'recent' => $dashboard->recentTransactions(8),
            'lowStock' => $dashboard->lowStockProducts(6),
        ]);
    }
}
