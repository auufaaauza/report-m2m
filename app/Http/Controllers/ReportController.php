<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Services\ExcelExportService;
use App\Services\ReportAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportAnalyticsService $analytics,
        private readonly ExcelExportService $excelExport,
    ) {}

    public function index(Request $request): View
    {
        $options = $this->analytics->getFilterOptions();
        $defaultCustomerId = $options['customers']->first()?->id;

        $customerId = $request->integer('customer_id') ?: $defaultCustomerId;
        $year = $request->integer('year') ?: null;
        $month = $request->integer('month') ?: null;

        $analysis = $this->analytics->analyze([
            'year' => $year,
            'month' => $month,
            'customer_id' => $customerId,
            'include_tickets' => true,
        ]);

        $masterStores = $customerId
            ? Store::query()->where('customer_id', $customerId)->orderBy('id')->get()
            : collect();

        $options = $this->analytics->getFilterOptions($customerId);

        return view('reports.index', [
            'analysis' => $analysis,
            'options' => $options,
            'masterStores' => $masterStores,
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
        ]);

        $path = $this->excelExport->export([
            'customer_id' => (int) $validated['customer_id'],
            'month' => (int) $validated['month'],
            'year' => (int) $validated['year'],
        ]);

        return response()->download($path, basename($path))->deleteFileAfterSend(true);
    }
}

