<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Customer;
use App\Models\MonthlyReport;
use App\Models\Store;
use App\Models\Ticket;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ReportAnalyticsService
{
    /**
     * Build complete KPIs, charts, tables, and consistency checks from the database (single source of truth).
     *
     * @param  array{
     *     year?: int|null,
     *     month?: int|null,
     *     customer_id?: int|null,
     *     store_id?: int|null,
     *     category_id?: int|null,
     *     include_tickets?: bool
     * }  $filters
     * @return array<string, mixed>
     */
    public function analyze(array $filters = []): array
    {
        $year = ! empty($filters['year']) ? (int) $filters['year'] : null;
        $month = ! empty($filters['month']) ? (int) $filters['month'] : null;
        $customerId = ! empty($filters['customer_id']) ? (int) $filters['customer_id'] : null;
        $storeId = ! empty($filters['store_id']) ? (int) $filters['store_id'] : null;
        $categoryId = ! empty($filters['category_id']) ? (int) $filters['category_id'] : null;
        $includeTickets = (bool) ($filters['include_tickets'] ?? false);

        // Determine default period from latest monthly report if not specified
        if ($year === null || $month === null) {
            $latest = MonthlyReport::query()
                ->when($customerId !== null, fn ($q) => $q->where('customer_id', $customerId))
                ->orderByDesc('period_year')
                ->orderByDesc('period_month')
                ->first();

            $year = $year ?? ($latest?->period_year ?? (int) now()->year);
            $month = $month ?? ($latest?->period_month ?? (int) now()->month);
        }

        $periodStart = Carbon::create($year, $month, 1)->startOfDay();
        $daysInMonth = $periodStart->daysInMonth;
        $periodLabel = $periodStart->format('F Y');

        $query = $this->baseQuery($year, $month, $customerId, $storeId, $categoryId);

        /** @var Collection<int, Ticket> $tickets */
        $tickets = $query->with(['category', 'primaryStore', 'customer', 'monthlyReport'])
            ->orderBy('started_at')
            ->orderBy('sequence_no')
            ->orderBy('id')
            ->get();

        $totalTickets = $tickets->count();
        $slaEligibleTickets = $tickets->where('is_sla_eligible', true)->count();
        $needsValidationCount = $tickets->where('validation_status', 'needs_validation')->count();
        $noStoreCount = $tickets->where('has_no_store', true)->count();
        $totalDuration = (int) $tickets->sum('duration_minutes');
        $slaDuration = (int) $tickets->where('is_sla_eligible', true)->sum('duration_minutes');

        $totalMonthMinutes = max(1, $daysInMonth * 1440);
        $slaPerformance = round(100 - ($slaDuration / $totalMonthMinutes * 100), 2);
        $rawPerformance = round(100 - ($totalDuration / $totalMonthMinutes * 100), 2);
        $avgPerDay = round($totalTickets / max(1, $daysInMonth), 1);

        // 1. Categories breakdown
        $activeCategories = Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $categoryRows = [];
        foreach ($activeCategories as $cat) {
            $count = $tickets->where('category_id', $cat->id)->count();
            $categoryRows[] = [
                'id' => $cat->id,
                'name' => $cat->name,
                'color' => $cat->color,
                'count' => $count,
                'percent' => $totalTickets > 0 ? round(($count / $totalTickets) * 100, 1) : 0.0,
            ];
        }

        $uncategorizedCount = $tickets->whereNull('category_id')->count();
        if ($uncategorizedCount > 0) {
            $categoryRows[] = [
                'id' => null,
                'name' => 'Belum Dikategorikan',
                'color' => '#94A3B8',
                'count' => $uncategorizedCount,
                'percent' => $totalTickets > 0 ? round(($uncategorizedCount / $totalTickets) * 100, 1) : 0.0,
            ];
        }

        $topCategory = collect($categoryRows)->sortByDesc('count')->first() ?? [
            'id' => null,
            'name' => '-',
            'color' => '#1F3864',
            'count' => 0,
            'percent' => 0.0,
        ];

        // 2. Calendar weekly buckets (Mon-Sun, e.g. 1 Nov, 2-8 Nov, ..., 30 Nov)
        $calendarWeeks = $this->buildCalendarWeeks($year, $month);
        $weekCategoryNames = array_column($categoryRows, 'name');

        $weeklyRows = [];
        foreach ($calendarWeeks as $week) {
            $weekTickets = $tickets->filter(function (Ticket $t) use ($week): bool {
                $day = (int) $t->started_at->day;

                return $day >= $week['start_day'] && $day <= $week['end_day'];
            });

            $count = $weekTickets->count();
            $byCategory = [];
            foreach ($categoryRows as $catRow) {
                $catCount = $catRow['id'] === null
                    ? $weekTickets->whereNull('category_id')->count()
                    : $weekTickets->where('category_id', $catRow['id'])->count();
                $byCategory[$catRow['name']] = $catCount;
            }

            $weeklyRows[] = [
                'label' => $week['label'],
                'start_day' => $week['start_day'],
                'end_day' => $week['end_day'],
                'days' => $week['days'],
                'count' => $count,
                'percent' => $totalTickets > 0 ? round(($count / $totalTickets) * 100, 1) : 0.0,
                'avg_per_day' => round($count / max(1, $week['days']), 2),
                'by_category' => $byCategory,
            ];
        }

        // 3. Store breakdown (explicitly isolating tickets without store)
        $storeGroups = [];
        foreach ($tickets as $ticket) {
            if ($ticket->has_no_store || ($ticket->primary_store_id === null && ($ticket->detected_store_code === null || $ticket->detected_store_code === '-'))) {
                $key = '__NO_STORE__';
                if (! isset($storeGroups[$key])) {
                    $storeGroups[$key] = [
                        'store_id' => null,
                        'code' => '-',
                        'name' => '- (Tanpa Kode Store)',
                        'has_no_store' => true,
                        'count' => 0,
                        'duration_minutes' => 0,
                    ];
                }
                $storeGroups[$key]['count']++;
                $storeGroups[$key]['duration_minutes'] += $ticket->duration_minutes;

                continue;
            }

            $code = strtoupper((string) ($ticket->primaryStore?->store_code ?? $ticket->detected_store_code ?? '-'));
            $key = 'STORE_' . ($ticket->primary_store_id ?? $code);

            if (! isset($storeGroups[$key])) {
                $displayName = $ticket->primaryStore
                    ? trim($ticket->primaryStore->store_code . ' ' . $ticket->primaryStore->name)
                    : (string) ($ticket->store_display_name ?: $code);

                $storeGroups[$key] = [
                    'store_id' => $ticket->primary_store_id,
                    'code' => $code,
                    'name' => $displayName,
                    'has_no_store' => false,
                    'count' => 0,
                    'duration_minutes' => 0,
                ];
            }
            $storeGroups[$key]['count']++;
            $storeGroups[$key]['duration_minutes'] += $ticket->duration_minutes;
        }

        $storesAll = collect(array_values($storeGroups))
            ->sort(function (array $left, array $right): int {
                return ($left['has_no_store'] <=> $right['has_no_store'])
                    ?: ($right['count'] <=> $left['count'])
                    ?: strcmp($left['code'], $right['code']);
            })
            ->values()
            ->map(function (array $row) use ($totalTickets): array {
                $row['percent'] = $totalTickets > 0 ? round(($row['count'] / $totalTickets) * 100, 1) : 0.0;

                return $row;
            })
            ->all();

        $storesRecurring = array_values(array_filter(
            $storesAll,
            static fn (array $row): bool => ! $row['has_no_store'] && $row['count'] >= 2,
        ));

        $topStore = collect($storesAll)->first(fn (array $row): bool => ! $row['has_no_store']) ?? [
            'store_id' => null,
            'code' => '-',
            'name' => '-',
            'has_no_store' => true,
            'count' => 0,
            'percent' => 0.0,
        ];

        // 4. Daily breakdown (1..daysInMonth)
        $dailyRows = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $dayDate = Carbon::create($year, $month, $d);
            $dayCount = $tickets->filter(fn (Ticket $t): bool => (int) $t->started_at->day === $d)->count();
            $dailyRows[] = [
                'day' => $d,
                'date' => $dayDate->toDateString(),
                'label' => $dayDate->format('j-M-y'),
                'short_label' => $dayDate->format('d M'),
                'count' => $dayCount,
            ];
        }

        $categorySum = (int) array_sum(array_column($categoryRows, 'count'));
        $weeklySum = (int) array_sum(array_column($weeklyRows, 'count'));
        $storeSum = (int) array_sum(array_column($storesAll, 'count'));
        $dailySum = (int) array_sum(array_column($dailyRows, 'count'));

        $selectedCustomer = $customerId ? Customer::query()->find($customerId) : null;
        $monthlyReport = $customerId
            ? MonthlyReport::query()
                ->where('customer_id', $customerId)
                ->where('period_year', $year)
                ->where('period_month', $month)
                ->first()
            : null;

        return [
            'filters' => [
                'year' => $year,
                'month' => $month,
                'customer_id' => $customerId,
                'store_id' => $storeId,
                'category_id' => $categoryId,
                'period_label' => $periodLabel,
                'days_in_month' => $daysInMonth,
            ],
            'customer' => $selectedCustomer,
            'monthly_report' => $monthlyReport,
            'kpi' => [
                'total_tickets' => $totalTickets,
                'sla_eligible_tickets' => $slaEligibleTickets,
                'needs_validation_count' => $needsValidationCount,
                'no_store_count' => $noStoreCount,
                'total_duration_minutes' => $totalDuration,
                'sla_duration_minutes' => $slaDuration,
                'sla_performance_percent' => $slaPerformance,
                'raw_performance_percent' => $rawPerformance,
                'avg_tickets_per_day' => $avgPerDay,
                'top_category' => $topCategory,
                'top_store' => $topStore,
            ],
            'categories' => $categoryRows,
            'week_category_names' => $weekCategoryNames,
            'weeks' => $weeklyRows,
            'stores_all' => $storesAll,
            'stores_recurring' => $storesRecurring,
            'daily' => $dailyRows,
            'consistency' => [
                'total_tickets' => $totalTickets,
                'category_sum' => $categorySum,
                'weekly_sum' => $weeklySum,
                'store_sum' => $storeSum,
                'daily_sum' => $dailySum,
                'category_ok' => $categorySum === $totalTickets,
                'weekly_ok' => $weeklySum === $totalTickets,
                'store_ok' => $storeSum === $totalTickets,
                'daily_ok' => $dailySum === $totalTickets,
            ],
            'tickets' => $includeTickets ? $tickets : collect(),
        ];
    }

    /**
     * Build calendar Monday-Sunday weekly buckets for a given year/month.
     *
     * @return array<int, array{label: string, start_day: int, end_day: int, days: int}>
     */
    public function buildCalendarWeeks(int $year, int $month): array
    {
        $start = Carbon::create($year, $month, 1);
        $daysInMonth = $start->daysInMonth;
        $monthShort = $start->format('M');

        $weeks = [];
        $bucketStart = 1;

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $current = Carbon::create($year, $month, $day);
            if ($current->dayOfWeekIso === 7 || $day === $daysInMonth) {
                $label = $bucketStart === $day
                    ? "{$day} {$monthShort}"
                    : "{$bucketStart}-{$day} {$monthShort}";

                $weeks[] = [
                    'label' => $label,
                    'start_day' => $bucketStart,
                    'end_day' => $day,
                    'days' => ($day - $bucketStart) + 1,
                ];
                $bucketStart = $day + 1;
            }
        }

        return $weeks;
    }

    /**
     * @return Builder<Ticket>
     */
    private function baseQuery(int $year, int $month, ?int $customerId, ?int $storeId, ?int $categoryId): Builder
    {
        return Ticket::query()
            ->whereHas('monthlyReport', function (Builder $q) use ($year, $month): void {
                $q->where('period_year', $year)->where('period_month', $month);
            })
            ->when($customerId !== null, fn (Builder $q) => $q->where('customer_id', $customerId))
            ->when($categoryId !== null, fn (Builder $q) => $q->where('category_id', $categoryId))
            ->when($storeId !== null, function (Builder $q) use ($storeId): void {
                $q->where(function (Builder $sub) use ($storeId): void {
                    $sub->where('primary_store_id', $storeId)
                        ->orWhereHas('stores', fn (Builder $sq) => $sq->where('stores.id', $storeId));
                });
            });
    }

    /**
     * Helper to populate filter dropdowns consistently across Dashboard and Report.
     *
     * @return array<string, mixed>
     */
    public function getFilterOptions(?int $customerId = null): array
    {
        $years = MonthlyReport::query()
            ->select('period_year')
            ->distinct()
            ->orderByDesc('period_year')
            ->pluck('period_year')
            ->all();

        if ($years === []) {
            $years = [(int) now()->year];
        }

        return [
            'years' => $years,
            'months' => [
                1 => 'Januari',
                2 => 'Februari',
                3 => 'Maret',
                4 => 'April',
                5 => 'Mei',
                6 => 'Juni',
                7 => 'Juli',
                8 => 'Agustus',
                9 => 'September',
                10 => 'Oktober',
                11 => 'November',
                12 => 'Desember',
            ],
            'customers' => Customer::query()->where('is_active', true)->orderBy('customer_code')->get(),
            'categories' => Category::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'stores' => Store::query()
                ->when($customerId !== null, fn ($q) => $q->where('customer_id', $customerId))
                ->where('is_active', true)
                ->orderBy('store_code')
                ->get(),
        ];
    }
}

