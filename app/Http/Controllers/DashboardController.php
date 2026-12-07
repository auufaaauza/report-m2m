<?php

namespace App\Http\Controllers;

use App\Services\ReportAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ReportAnalyticsService $analytics,
    ) {}

    public function index(Request $request): View
    {
        $customerId = $request->integer('customer_id') ?: null;
        $year = $request->integer('year') ?: null;
        $month = $request->integer('month') ?: null;
        $storeId = $request->integer('store_id') ?: null;
        $categoryId = $request->integer('category_id') ?: null;

        $analysis = $this->analytics->analyze([
            'year' => $year,
            'month' => $month,
            'customer_id' => $customerId,
            'store_id' => $storeId,
            'category_id' => $categoryId,
        ]);

        $options = $this->analytics->getFilterOptions($analysis['filters']['customer_id']);

        return view('dashboard.index', [
            'analysis' => $analysis,
            'options' => $options,
        ]);
    }
}

