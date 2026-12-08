@extends('layouts.app')

@section('title', 'Dashboard Analytics')
@section('header', 'Dashboard Analytics — ' . $analysis['filters']['period_label'])

@section('content')
@php
    $kpi = $analysis['kpi'];
    $filters = $analysis['filters'];
    $consistency = $analysis['consistency'];
    $ticketBaseParams = array_filter([
        'month' => $filters['month'],
        'year' => $filters['year'],
        'customer_id' => $filters['customer_id'],
        'store_id' => $filters['store_id'],
        'category_id' => $filters['category_id'],
    ]);
@endphp

<!-- Filter Bar -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-5">
    <form method="GET" action="{{ route('dashboard') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Bulan</label>
            <select name="month" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                @foreach ($options['months'] as $mNum => $mLabel)
                    <option value="{{ $mNum }}" @selected($filters['month'] === $mNum)>{{ $mLabel }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Tahun</label>
            <select name="year" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                @foreach ($options['years'] as $y)
                    <option value="{{ $y }}" @selected($filters['year'] === $y)>{{ $y }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Customer</label>
            <select name="customer_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Customer</option>
                @foreach ($options['customers'] as $cust)
                    <option value="{{ $cust->id }}" @selected($filters['customer_id'] === $cust->id)>{{ $cust->short_name }} — {{ $cust->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Store</label>
            <select name="store_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Store</option>
                @foreach ($options['stores'] as $st)
                    <option value="{{ $st->id }}" @selected($filters['store_id'] === $st->id)>{{ $st->store_code }} — {{ $st->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Kategori</label>
            <select name="category_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Kategori</option>
                @foreach ($options['categories'] as $cat)
                    <option value="{{ $cat->id }}" @selected($filters['category_id'] === $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="flex-1 py-2 px-4 rounded-xl bg-[#182B72] hover:bg-[#0787A5] btn-primary text-white text-sm font-semibold transition cursor-pointer">
                Terapkan
            </button>
            <a href="{{ route('dashboard') }}" class="py-2 px-3 rounded-xl border border-slate-300 text-sm text-slate-700 hover:bg-slate-50">
                Reset
            </a>
        </div>
    </form>
</div>

<!-- KPI Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
    <a href="{{ route('tickets.index', $ticketBaseParams) }}" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 hover:border-[#0787A5] transition block">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Tiket</div>
        <div class="mt-2 flex items-baseline justify-between">
            <span class="text-3xl font-bold text-[#182B72]">{{ number_format($kpi['total_tickets']) }}</span>
            <span class="text-xs text-slate-500">Rata-rata {{ number_format($kpi['avg_tickets_per_day'], 1) }} tiket/hari</span>
        </div>
        <div class="mt-2 text-xs text-slate-500">
            Perlu validasi: <strong class="text-amber-600">{{ $kpi['needs_validation_count'] }}</strong> &middot;
            Tanpa store: <strong class="text-slate-700">{{ $kpi['no_store_count'] }}</strong>
        </div>
    </a>

    <a href="{{ route('tickets.index', array_merge($ticketBaseParams, ['sla' => 'eligible'])) }}" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 hover:border-[#0787A5] transition block">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tiket Gangguan (SLA Eligible)</div>
        <div class="mt-2 flex items-baseline justify-between">
            <span class="text-3xl font-bold text-[#0787A5]">{{ number_format($kpi['sla_eligible_tickets']) }}</span>
            <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $kpi['sla_performance_percent'] >= 99 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                SLA {{ number_format($kpi['sla_performance_percent'], 2) }}%
            </span>
        </div>
        <div class="mt-2 text-xs text-slate-500">
            Durasi SLA: <strong>{{ number_format($kpi['sla_duration_minutes']) }}</strong> mnt
            (Total PDF/All: {{ number_format($kpi['total_duration_minutes']) }} mnt)
        </div>
    </a>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
        <div class="flex items-start justify-between gap-2">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Kategori Terbanyak</div>
                <div class="mt-1 text-base font-bold text-slate-900">{{ $kpi['top_category']['name'] }}</div>
                <div class="text-xs text-slate-500">{{ number_format($kpi['top_category']['count']) }} tiket ({{ $kpi['top_category']['percent'] }}%)</div>
            </div>
            @if ($kpi['top_category']['id'])
                <a href="{{ route('tickets.index', array_merge($ticketBaseParams, ['category_id' => $kpi['top_category']['id']])) }}" class="text-xs text-[#0787A5] hover:underline font-medium">Drill-down</a>
            @endif
        </div>
        <div class="pt-2 border-t border-slate-100 flex items-start justify-between gap-2">
            <div class="min-w-0">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Store Terbanyak</div>
                <div class="mt-0.5 text-sm font-bold text-slate-900 truncate" title="{{ $kpi['top_store']['name'] }}">{{ $kpi['top_store']['name'] }}</div>
                <div class="text-xs text-slate-500">{{ number_format($kpi['top_store']['count']) }} tiket</div>
            </div>
            @if (!empty($kpi['top_store']['store_id']))
                <a href="{{ route('tickets.index', array_merge($ticketBaseParams, ['store_id' => $kpi['top_store']['store_id']])) }}" class="text-xs text-[#0787A5] hover:underline font-medium shrink-0">Drill-down</a>
            @endif
        </div>
    </div>
</div>

<!-- Category Breakdown Pills & Report Actions -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
    <div class="flex flex-wrap items-center gap-2">
        @foreach ($analysis['categories'] as $catRow)
            <a href="{{ $catRow['id'] ? route('tickets.index', array_merge($ticketBaseParams, ['category_id' => $catRow['id']])) : route('tickets.index', $ticketBaseParams) }}"
               class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border border-slate-200 hover:border-[#0787A5] text-xs transition">
                <span class="w-2.5 h-2.5 rounded-full" style="background-color: {{ $catRow['color'] }}"></span>
                <span class="font-medium text-slate-700">{{ $catRow['name'] }}</span>
                <span class="font-bold text-slate-900">{{ $catRow['count'] }}</span>
                <span class="text-slate-400">({{ $catRow['percent'] }}%)</span>
            </a>
        @endforeach
    </div>

    <div class="flex items-center gap-2 shrink-0">
        <a href="{{ route('reports.index', $ticketBaseParams) }}" class="px-3.5 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">
            Lihat Laporan Web
        </a>
        @if ($filters['customer_id'])
            <a href="{{ route('reports.export', $ticketBaseParams) }}" class="px-3.5 py-2 rounded-xl bg-[#182B72] hover:bg-[#0787A5] btn-primary text-white text-xs font-semibold">
                Export Excel (.xlsx)
            </a>
        @endif
    </div>
</div>

@if ($kpi['total_tickets'] === 0)
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-12 text-center">
        <div class="text-base font-semibold text-slate-700">Belum ada data tiket untuk periode & filter ini</div>
        <p class="mt-1 text-sm text-slate-500">Unggah laporan PDF bulanan di menu Import PDF atau ubah filter bulan/tahun/customer di atas.</p>
        <a href="{{ route('imports.index') }}" class="mt-4 inline-flex px-4 py-2 rounded-xl bg-[#182B72] text-white text-sm font-semibold">
            Upload PDF Sekarang
        </a>
    </div>
@else
    <!-- Charts Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Chart 1: Komposisi Kategori -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Komposisi Tiket per Kategori</h3>
                    <p class="text-xs text-slate-500">Klik segmen grafik untuk melihat detail tiket kategori terkait</p>
                </div>
                <span class="text-xs font-mono text-slate-400">Total: {{ $consistency['category_sum'] }}</span>
            </div>
            <div class="h-72 relative">
                <canvas id="chartCategory"></canvas>
            </div>
        </div>

        <!-- Chart 2: Jumlah Tiket per Minggu -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Jumlah Tiket per Minggu</h3>
                    <p class="text-xs text-slate-500">Mencakup seluruh minggu kalender (termasuk awal & akhir bulan)</p>
                </div>
                <span class="text-xs font-mono text-slate-400">Total: {{ $consistency['weekly_sum'] }}</span>
            </div>
            <div class="h-72 relative">
                <canvas id="chartWeekly"></canvas>
            </div>
        </div>

        <!-- Chart 3: Tiket per Minggu menurut Kategori -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Tiket per Minggu Berdasarkan Kategori</h3>
                    <p class="text-xs text-slate-500">Distribusi kategori gangguan per minggu</p>
                </div>
            </div>
            <div class="h-72 relative">
                <canvas id="chartWeeklyCategory"></canvas>
            </div>
        </div>

        <!-- Chart 4: Store dengan Gangguan Berulang -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Store Dengan Gangguan Berulang (&ge;2 Tiket)</h3>
                    <p class="text-xs text-slate-500">Klik batang store untuk membuka daftar tiket store tersebut</p>
                </div>
                <span class="text-xs font-mono text-slate-400">{{ count($analysis['stores_recurring']) }} store</span>
            </div>
            <div class="h-72 relative">
                <canvas id="chartRecurringStores"></canvas>
            </div>
        </div>

        <!-- Chart 5: Tren Jumlah Tiket Harian -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Tren Jumlah Tiket Harian</h3>
                    <p class="text-xs text-slate-500">Pergerakan jumlah laporan per tanggal di bulan terpilih</p>
                </div>
                <span class="text-xs font-mono text-slate-400">Total: {{ $consistency['daily_sum'] }}</span>
            </div>
            <div class="h-72 relative">
                <canvas id="chartDaily"></canvas>
            </div>
        </div>
    </div>
@endif

@if ($kpi['total_tickets'] > 0)
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const categories = @json($analysis['categories']);
    const weeks = @json($analysis['weeks']);
    const recurringStores = @json($analysis['stores_recurring']);
    const daily = @json($analysis['daily']);
    const ticketsBaseUrl = @json(route('tickets.index', $ticketBaseParams));

    // 1. Doughnut: Categories
    new Chart(document.getElementById('chartCategory'), {
        type: 'doughnut',
        data: {
            labels: categories.map(c => c.name),
            datasets: [{
                data: categories.map(c => c.count),
                backgroundColor: categories.map(c => c.color),
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'right' } },
            onClick: (_, elements) => {
                if (elements.length > 0) {
                    const cat = categories[elements[0].index];
                    if (cat && cat.id) {
                        const url = new URL(ticketsBaseUrl, window.location.origin);
                        url.searchParams.set('category_id', cat.id);
                        window.location.href = url.toString();
                    }
                }
            }
        }
    });

    // 2. Bar: Weekly
    new Chart(document.getElementById('chartWeekly'), {
        type: 'bar',
        data: {
            labels: weeks.map(w => w.label),
            datasets: [{
                label: 'Jumlah Tiket',
                data: weeks.map(w => w.count),
                backgroundColor: '#0787A5',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });

    // 3. Stacked Bar: Weekly x Category
    new Chart(document.getElementById('chartWeeklyCategory'), {
        type: 'bar',
        data: {
            labels: weeks.map(w => w.label),
            datasets: categories.map(cat => ({
                label: cat.name,
                data: weeks.map(w => w.by_category[cat.name] || 0),
                backgroundColor: cat.color
            }))
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { stacked: true },
                y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } }
            }
        }
    });

    // 4. Bar: Recurring Stores
    new Chart(document.getElementById('chartRecurringStores'), {
        type: 'bar',
        data: {
            labels: recurringStores.map(s => s.code),
            datasets: [{
                label: 'Jumlah Tiket',
                data: recurringStores.map(s => s.count),
                backgroundColor: '#182B72',
                borderRadius: 6
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            scales: { x: { beginAtZero: true, ticks: { precision: 0 } } },
            plugins: {
                tooltip: {
                    callbacks: {
                        title: (items) => {
                            const idx = items[0].dataIndex;
                            return recurringStores[idx]?.name || '';
                        }
                    }
                }
            },
            onClick: (_, elements) => {
                if (elements.length > 0) {
                    const st = recurringStores[elements[0].index];
                    if (st && st.store_id) {
                        const url = new URL(ticketsBaseUrl, window.location.origin);
                        url.searchParams.set('store_id', st.store_id);
                        window.location.href = url.toString();
                    }
                }
            }
        }
    });

    // 5. Daily Trend
    new Chart(document.getElementById('chartDaily'), {
        type: 'bar',
        data: {
            labels: daily.map(d => d.short_label),
            datasets: [{
                label: 'Tiket Harian',
                data: daily.map(d => d.count),
                backgroundColor: '#0787A5',
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: {
                    offset: true,
                    ticks: {
                        autoSkip: false,
                        maxRotation: 0,
                        minRotation: 0,
                        callback: (_, index) => {
                            const isFirstOrLastDay = index === 0 || index === daily.length - 1;
                            return isFirstOrLastDay || index % 3 === 0 ? daily[index].short_label : '';
                        }
                    }
                },
                y: { beginAtZero: true, ticks: { precision: 0 } }
            },
            plugins: {
                tooltip: {
                    callbacks: {
                        title: (items) => daily[items[0].dataIndex]?.short_label || ''
                    }
                }
            }
        }
    });
});
</script>
@endpush
@endif
@endsection

