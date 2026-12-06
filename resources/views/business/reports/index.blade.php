<x-business-layout title="Reports" heading="Analytics & Reports">
<div class="space-y-6 min-w-0">
    <x-page-header
        :title="__('Financial Analytics & Sales Reports')"
        :description="__('Monitor revenue in USD & KHR, track best sellers, sales by channel, and export audit sheets.')"
    >
        <x-slot:actions>
            <a href="{{ route('business.reports.export') }}" class="sb-btn-secondary">
                <x-icon name="download" size="sm" class="text-emerald-600 dark:text-emerald-400" />
                <span>{{ __('Export CSV') }}</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <!-- Period Filter Tabs -->
    <div class="flex flex-wrap items-center gap-1.5 bg-white dark:bg-slate-800 p-1.5 rounded-2xl border border-slate-200/80 dark:border-slate-700 w-full sm:w-fit shadow-2xs">
        @php
            $periods = [
                'today' => __('Today'),
                'week' => __('This Week'),
                'month' => __('This Month'),
                'year' => __('This Year'),
            ];
        @endphp
        @foreach($periods as $key => $label)
            <a href="{{ route('business.reports.index', ['period' => $key]) }}"
               class="px-4 py-2 rounded-xl text-xs font-semibold transition {{ $period === $key ? 'bg-brand-500 text-white shadow-2xs' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <!-- Primary KPI Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="sb-card p-5">
            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Total Revenue') }}</span>
            <div class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1 font-mono tabular-nums">
                ${{ number_format($totalRevenue, 2) }}
            </div>
            <div class="text-xs text-slate-500 dark:text-slate-400 font-mono mt-0.5 tabular-nums">
                &approx; {{ number_format($totalRevenueKhr) }} ៛
            </div>
        </div>

        <div class="sb-card p-5">
            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Total Orders') }}</span>
            <div class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1 tabular-nums">
                {{ $totalOrders }}
            </div>
            <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                {{ $completedOrders }} {{ __('completed') }}
            </div>
        </div>

        <div class="sb-card p-5">
            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Menu Views / Scans') }}</span>
            <div class="text-2xl font-extrabold text-brand-600 dark:text-brand-400 mt-1 font-mono tabular-nums">
                {{ number_format($periodQrScans ?? $totalQrScans) }}
            </div>
            <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                {{ number_format($totalQrScans) }} {{ __('all-time scans') }}
            </div>
        </div>

        <div class="sb-card p-5">
            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Avg Order Value (AOV)') }}</span>
            <div class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1 font-mono tabular-nums">
                ${{ number_format($avgOrderValue, 2) }}
            </div>
            <div class="text-xs text-slate-500 dark:text-slate-400 font-mono mt-0.5 tabular-nums">
                &approx; {{ number_format($business->khrEquivalent($avgOrderValue)) }} ៛
            </div>
        </div>

        <div class="sb-card p-5">
            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Fulfillment Rate') }}</span>
            <div class="text-2xl font-extrabold text-indigo-600 dark:text-indigo-400 mt-1 tabular-nums">
                {{ $totalOrders > 0 ? round(($completedOrders / $totalOrders) * 100) : 100 }}%
            </div>
            <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                {{ __('Success rate') }}
            </div>
        </div>
    </div>

    <!-- Tax, Service Charge & Settlement Breakdown -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="sb-card p-4">
            <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Gross Sales (Paid)</span>
            <div class="text-lg font-extrabold text-slate-900 dark:text-white mt-1 font-mono tabular-nums">${{ number_format($totalGrossSales ?? 0, 2) }}</div>
            <div class="text-xs text-slate-500 dark:text-slate-400">Discounts: -${{ number_format($totalDiscounts ?? 0, 2) }}</div>
        </div>

        <div class="sb-card p-4">
            <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Tax Collected</span>
            <div class="text-lg font-extrabold text-brand-600 dark:text-brand-400 mt-1 font-mono tabular-nums">${{ number_format($totalTaxCollected ?? 0, 2) }}</div>
            <div class="text-xs text-slate-500 dark:text-slate-400">From paid orders</div>
        </div>

        <div class="sb-card p-4">
            <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Service Charges</span>
            <div class="text-lg font-extrabold text-slate-900 dark:text-white mt-1 font-mono tabular-nums">${{ number_format($totalServiceCharges ?? 0, 2) }}</div>
            <div class="text-xs text-slate-500 dark:text-slate-400">Settled service fees</div>
        </div>

        <div class="sb-card p-4">
            <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Net Revenue (Ex-Tax)</span>
            <div class="text-lg font-extrabold text-emerald-600 dark:text-emerald-400 mt-1 font-mono tabular-nums">${{ number_format($netRevenue ?? 0, 2) }}</div>
            <div class="text-xs text-slate-500 dark:text-slate-400">{{ $paidOrdersCount ?? 0 }} paid orders</div>
        </div>

        <div class="sb-card p-4 space-y-0.5">
            <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider block">Pending Settlement</span>
            <div class="text-xs font-semibold text-amber-700 dark:text-amber-300 mt-1">
                Verification: {{ $pendingVerificationCount ?? 0 }} (${{ number_format($pendingVerificationAmount ?? 0, 2) }})
            </div>
            <div class="text-xs font-semibold text-blue-700 dark:text-blue-300">
                COD Collection: {{ $pendingCollectionCount ?? 0 }} (${{ number_format($pendingCollectionAmount ?? 0, 2) }})
            </div>
            <div class="text-xs text-slate-500 dark:text-slate-400">
                Unpaid: {{ $unpaidCount ?? 0 }} (${{ number_format($unpaidAmount ?? 0, 2) }})
            </div>
        </div>
    </div>

    <!-- 14-Day Sales Trend Chart -->
    <div class="sb-card p-5 sm:p-6 min-w-0">
        <div class="flex items-center justify-between gap-2 mb-4">
            <h3 class="font-bold text-base text-slate-900 dark:text-white">{{ __('14-Day Daily Revenue Trend (USD $)') }}</h3>
            @if (collect($chartData)->sum() <= 0)
                <span class="text-xs text-slate-400">No paid orders recorded in the last 14 days</span>
            @endif
        </div>
        <div class="relative w-full max-w-full h-56 sm:h-64 overflow-hidden">
            <div id="salesTrendChartSkeleton" class="sb-skeleton w-full h-full rounded-xl" aria-hidden="true"></div>
            <canvas id="salesTrendChart"></canvas>
        </div>
    </div>

    <!-- Breakdowns & Best Sellers -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="sb-card p-5 sm:p-6 space-y-6 min-w-0">
            <div>
                <h3 class="font-bold text-base text-slate-900 dark:text-white pb-3 border-b border-slate-100 dark:border-slate-700/70">
                    {{ __('Revenue by Payment Method') }}
                </h3>
                <div class="space-y-3 mt-4">
                    @forelse($paymentBreakdown as $pay)
                        @php
                            $payLabel = match ($pay->payment_method) {
                                'khqr', 'bakong_khqr' => 'Bakong KHQR',
                                'aba_payway' => 'ABA PayWay',
                                'bank_transfer' => 'Bank Transfer',
                                'static_qr' => 'Static QR Payment',
                                'cod' => 'Cash on Delivery',
                                'cash' => 'Cash',
                                'card' => 'Card',
                                default => ucfirst(str_replace('_', ' ', (string) $pay->payment_method)),
                            };
                        @endphp
                        <div class="flex items-center justify-between text-xs p-2.5 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200/70 dark:border-slate-700/60">
                            <span class="font-semibold text-slate-800 dark:text-slate-200">
                                {{ $payLabel }}
                                <span class="text-slate-500 dark:text-slate-400 font-normal ml-1">({{ $pay->count }} orders)</span>
                            </span>
                            <span class="font-mono font-bold text-slate-900 dark:text-white text-sm tabular-nums">${{ number_format($pay->total, 2) }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500 dark:text-slate-400 py-3">{{ __('No settled payments for this period.') }}</p>
                    @endforelse
                </div>
            </div>

            <div>
                <h3 class="font-bold text-base text-slate-900 dark:text-white pb-3 border-b border-slate-100 dark:border-slate-700/70">
                    {{ __('Sales by Order Channel') }}
                </h3>
                <div class="space-y-3 mt-4">
                    @forelse($channelBreakdown as $chan)
                        <div class="flex items-center justify-between text-xs p-2.5 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200/70 dark:border-slate-700/60">
                            <span class="font-semibold text-slate-800 dark:text-slate-200 flex items-center gap-2">
                                @if($chan->order_type === 'dine_in')
                                    <x-icon name="utensils" size="xs" class="text-indigo-500" />
                                    <span>Dine-In</span>
                                @elseif($chan->order_type === 'takeaway')
                                    <x-icon name="shopping-cart" size="xs" class="text-amber-500" />
                                    <span>Takeaway</span>
                                @elseif($chan->order_type === 'service')
                                    <x-icon name="sparkles" size="xs" class="text-brand-500" />
                                    <span>In-Shop Service</span>
                                @else
                                    <x-icon name="truck" size="xs" class="text-blue-500" />
                                    <span>Delivery</span>
                                @endif
                                <span class="text-slate-500 dark:text-slate-400 font-normal">({{ $chan->count }} orders)</span>
                            </span>
                            <span class="font-mono font-bold text-slate-900 dark:text-white text-sm tabular-nums">${{ number_format($chan->total, 2) }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500 dark:text-slate-400 py-3">{{ __('No orders for this period.') }}</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Top 5 Selling Items -->
        <div class="sb-card p-5 sm:p-6">
            <h3 class="font-bold text-base text-slate-900 dark:text-white pb-3 border-b border-slate-100 dark:border-slate-700/70">
                Top 5 Best Selling {{ $terminology['catalog'] ?? 'Items' }}
            </h3>

            @if($topProducts->isEmpty())
                <div class="py-10 text-center text-xs text-slate-500 dark:text-slate-400">
                    {{ __('No sales data recorded for this period.') }}
                </div>
            @else
                <div class="divide-y divide-slate-100 dark:divide-slate-700/70 mt-2">
                    @foreach($topProducts as $top)
                        <div class="py-3.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <h4 class="text-sm font-semibold text-slate-900 dark:text-white truncate">{{ $top->product_name }}</h4>
                                <span class="text-xs text-slate-500 dark:text-slate-400">{{ (int)$top->total_qty }} {{ __('units sold') }}</span>
                            </div>
                            <div class="font-mono font-bold text-sm text-emerald-600 dark:text-emerald-400 shrink-0 tabular-nums">${{ number_format($top->total_sales, 2) }}</div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    @if (!empty($sectorReport['kpis']))
        <div class="sb-card p-5 sm:p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-700/70 pb-3">
                <h3 class="font-bold text-base text-slate-900 dark:text-white">{{ $sectorReport['title'] }}</h3>
                <span class="text-xs font-semibold text-brand-600 dark:text-brand-400">{{ $categoryMeta['name_en'] ?? '' }}</span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                @foreach ($sectorReport['kpis'] as $kpi)
                    <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/70 dark:border-slate-700">
                        <span class="text-[11px] font-semibold uppercase text-slate-500 dark:text-slate-400">{{ $kpi['label'] }}</span>
                        <div class="mt-1 text-xl font-extrabold text-slate-900 dark:text-white font-mono tabular-nums">{{ $kpi['value'] }}</div>
                    </div>
                @endforeach
            </div>

            @if (!empty($sectorReport['rows']))
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-2">
                    @foreach ($sectorReport['rows'] as $row)
                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/70 dark:border-slate-700 flex items-center justify-between text-xs">
                            <span class="font-semibold text-slate-900 dark:text-white">{{ $row['name'] }} <span class="text-slate-500 font-normal">({{ $row['count'] }})</span></span>
                            <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">{{ $row['value'] }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const ctx = document.getElementById('salesTrendChart');
        if (!ctx) return;

        const initReportChart = () => {
            if (typeof window.Chart === 'undefined') {
                setTimeout(initReportChart, 60);
                return;
            }
            const sk = document.getElementById('salesTrendChartSkeleton');
            if (sk) sk.style.display = 'none';

            const isDark = document.documentElement.classList.contains('dark');
            const tickColor = isDark ? '#94a3b8' : '#64748b';
            const gridColor = isDark ? 'rgba(148, 163, 184, 0.12)' : 'rgba(148, 163, 184, 0.22)';

            new window.Chart(ctx, {
                type: 'line',
                data: {
                    labels: @js($chartLabels),
                    datasets: [{
                        label: 'Daily Revenue ($)',
                        data: @js($chartData),
                        borderColor: '#10B981',
                        backgroundColor: 'rgba(16, 185, 129, 0.12)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2.5,
                        pointBackgroundColor: '#10B981',
                        pointBorderColor: '#FFFFFF',
                        pointBorderWidth: 1.5,
                        pointRadius: 4,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0F172A',
                            cornerRadius: 10,
                            callbacks: {
                                label: (context) => ' $' + Number(context.parsed.y || 0).toFixed(2)
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                maxTicksLimit: 6,
                                callback: (val) => '$' + val,
                                color: tickColor,
                                font: { size: window.innerWidth < 640 ? 10 : 11 }
                            },
                            grid: { color: gridColor }
                        },
                        x: {
                            ticks: {
                                autoSkip: true,
                                maxTicksLimit: window.innerWidth < 640 ? 5 : 10,
                                maxRotation: 0,
                                color: tickColor,
                                font: { size: window.innerWidth < 640 ? 10 : 11 }
                            },
                            grid: { display: false }
                        }
                    }
                }
            });
        };

        initReportChart();
    });
</script>
</x-business-layout>
