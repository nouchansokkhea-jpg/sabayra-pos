<x-business-layout title="Analytics" heading="Business Intelligence & Analytics">
<div class="space-y-6">
    <x-page-header
        :title="($categoryMeta['name_en'] ?? 'Commercial') . ' Velocity & Analytics'"
        description="Tailored peak hours, sector performance metrics, and payment distribution."
        :badge="$categoryMeta['name_km'] ?? ''"
    />

    @if (!empty($sectorInsights['cards']))
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            @foreach ($sectorInsights['cards'] as $card)
                <div class="sb-card p-5">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ $card['label'] }}</span>
                    <div class="mt-1.5 text-2xl font-extrabold text-slate-900 dark:text-white tabular-nums">{{ $card['value'] }}</div>
                </div>
            @endforeach
        </div>
    @endif

    @if (!empty($sectorInsights['rows']))
        <x-card :title="$sectorInsights['rows_title']">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach ($sectorInsights['rows'] as $row)
                    <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-700 flex items-center justify-between text-xs">
                        <span class="font-semibold text-slate-900 dark:text-white">{{ $row['label'] }}</span>
                        <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400">{{ $row['value'] }}</span>
                    </div>
                @endforeach
            </div>
        </x-card>
    @endif

    <!-- Row 1: Peak Hours Distribution -->
    <x-card title="Hourly Traffic & Order Volume (Peak Hours)" subtitle="Actual 24h order distribution">
        <div class="overflow-x-auto pb-2">
            <div class="min-w-[540px] h-52 flex items-end gap-1.5 sm:gap-2.5 pt-8">
                @php $maxCount = max(1, collect($peakHours)->max('count')); @endphp
                @foreach ($peakHours as $ph)
                    <div class="flex-1 flex flex-col items-center gap-1 group relative min-w-0">
                        <div class="absolute -top-7 opacity-0 group-hover:opacity-100 transition text-[10px] font-bold bg-navy-950 text-white px-2 py-0.5 rounded-md pointer-events-none whitespace-nowrap shadow">
                            {{ $ph['count'] }} orders
                        </div>
                        <div class="w-full rounded-t-lg bg-brand-500/85 hover:bg-brand-500 transition"
                             style="height: {{ max(4, round(($ph['count'] / $maxCount) * 100)) }}%;"></div>
                        <span class="text-[10px] text-slate-400 font-mono mt-1">{{ substr($ph['hour'], 0, 5) }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </x-card>

    <!-- Row 2: Category Breakdown & Payment Methods -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <x-card title="Revenue by Category">
            @php
                $totalCategoryRevenue = max(0.01, (float) collect($categoryBreakdown)->sum('total_revenue'));
            @endphp
            @if (collect($categoryBreakdown)->isEmpty())
                <div class="py-10 text-center text-xs text-slate-500 dark:text-slate-400">No category sales recorded yet.</div>
            @else
                <div class="space-y-4">
                    @foreach ($categoryBreakdown as $cat)
                        @php $pct = min(100, max(2, round(((float) $cat->total_revenue / $totalCategoryRevenue) * 100))); @endphp
                        <div>
                            <div class="flex justify-between text-xs font-semibold mb-1.5">
                                <span class="text-slate-900 dark:text-white">{{ $cat->category_name }} <span class="text-slate-400 font-normal">({{ $pct }}%)</span></span>
                                <span class="text-emerald-600 dark:text-emerald-400 font-mono tabular-nums">${{ number_format($cat->total_revenue, 2) }}</span>
                            </div>
                            <div class="w-full bg-slate-100 dark:bg-slate-700/70 rounded-full h-2.5 overflow-hidden">
                                <div class="bg-brand-500 h-2.5 rounded-full transition-all duration-300" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>

        <x-card title="Payment Method Distribution">
            @if (collect($paymentMethods)->isEmpty())
                <div class="py-10 text-center text-xs text-slate-500 dark:text-slate-400">No checkout payments recorded yet.</div>
            @else
                <div class="space-y-3">
                    @foreach ($paymentMethods as $pm)
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/70 dark:border-slate-700/60 flex items-center justify-between text-xs">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-slate-900 dark:text-white uppercase">{{ str_replace('_', ' ', $pm->payment_method) }}</span>
                                <span class="text-slate-500 dark:text-slate-400">({{ $pm->count }} checkouts)</span>
                            </div>
                            <span class="font-bold text-emerald-600 dark:text-emerald-400 font-mono tabular-nums">${{ number_format($pm->amount, 2) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>
    </div>
</div>
</x-business-layout>
