<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\ReportService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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
        $from = $this->cleanDate($request->query('from')) ?? ($meta['dates'] ? now()->subDays(29)->toDateString() : null);
        $to = $this->cleanDate($request->query('to')) ?? ($meta['dates'] ? now()->toDateString() : null);

        // A reversed range would always be empty, so put the dates in order.
        if ($from && $to && $from > $to) {
            [$from, $to] = [$to, $from];
        }

        $filters = [
            'from' => $meta['dates'] ? $from : null,
            'to' => $meta['dates'] ? $to : null,
            'product_id' => $this->cleanId($request->query('product_id')),
            'category_id' => $this->cleanId($request->query('category_id')),
            'q' => is_string($request->query('q')) ? trim($request->query('q')) : null,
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

    /** Accepts only a real Y-m-d date; anything else (including arrays) is ignored. */
    protected function cleanDate(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('!Y-m-d', $value)->toDateString() === $value ? $value : null;
        } catch (\Throwable) {
            return null;
        }
    }

    protected function cleanId(mixed $value): ?string
    {
        return is_string($value) && ctype_digit($value) ? $value : null;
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
