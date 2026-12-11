<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\ReportService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(): View
    {
        return view('reports.index', ['reports' => ReportService::TYPES]);
    }

    public function show(Request $request, string $type, ReportService $reports): View|StreamedResponse
    {
        abort_unless(isset(ReportService::TYPES[$type]), 404);

        $meta = ReportService::TYPES[$type];

        // Date-based reports default to the last 30 days until the user changes the range.
        $filters = [
            'from' => $request->query('from', $meta['dates'] ? now()->subDays(29)->toDateString() : null),
            'to' => $request->query('to', $meta['dates'] ? now()->toDateString() : null),
            'product_id' => $request->query('product_id'),
            'category_id' => $request->query('category_id'),
            'q' => $request->query('q'),
        ];

        $report = $reports->build($type, $filters);

        if ($request->query('export') === 'csv') {
            return $this->csv($type, $report);
        }

        return view('reports.show', [
            'type' => $type,
            'meta' => $meta,
            'report' => $report,
            'filters' => $filters,
            'products' => Product::orderBy('name')->get(['id', 'sku', 'name']),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    protected function csv(string $type, array $report): StreamedResponse
    {
        $filename = $type.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel reads ₱ and accents correctly

            fputcsv($out, array_column($report['columns'], 'label'));

            $rows = $report['rows'];
            if ($report['totals']) {
                $rows[] = $report['totals'];
            }

            foreach ($rows as $row) {
                $line = [];
                foreach ($report['columns'] as $col) {
                    $value = $row[$col['key']] ?? '';
                    // Neutralise spreadsheet formulas in text cells.
                    if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
                        $value = "'".$value;
                    }
                    $line[] = $value;
                }
                fputcsv($out, $line);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
