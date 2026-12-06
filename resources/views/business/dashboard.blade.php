<x-business-layout title="Dashboard" :heading="$dashboardCfg['headline_en'] ?? 'Business Overview'">
<div class="space-y-6" x-data="{ qrModalOpen: false, copied: false, customizeOpen: false }">

    <!-- 1. STOREFRONT COMMAND HEADER -->
    <div class="p-5 sm:p-6 bg-gradient-to-br from-navy-950 via-slate-900 to-slate-800 rounded-3xl text-white shadow-card relative overflow-hidden border border-slate-800">
        <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-5 relative z-10">
            <div class="space-y-2.5 max-w-2xl min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold bg-brand-500/20 text-brand-200 border border-brand-500/35">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span>{{ $categoryMeta['name_en'] }} &middot; <span class="font-khmer">{{ $categoryMeta['name_km'] }}</span></span>
                    </span>
                    <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-white/10 text-slate-200 border border-white/15 capitalize">
                        {{ $storefrontCfg['title_en'] ?? 'Digital Storefront' }}
                    </span>
                </div>
                <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight text-white">
                    {{ $dashboardCfg['headline_en'] ?? $business->name }}
                </h2>
                <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                    {{ $categoryMeta['description'] ?: 'Manage daily operations, POS checkouts, inventory, and customer orders in USD & KHR.' }}
                </p>
                <div class="pt-1 flex items-center gap-2 font-mono text-xs bg-black/30 px-3 py-2 rounded-xl border border-white/15 text-brand-200 break-all select-all">
                    <x-icon name="globe" size="xs" class="text-brand-400 shrink-0" />
                    <span>{{ $publicMenuUrl }}</span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button
                    type="button"
                    @click='navigator.clipboard.writeText(@json($publicMenuUrl)); copied = true; window.sbToast?.({ type: "success", message: "Storefront link copied to clipboard." }); setTimeout(() => copied = false, 2500)'
                    class="px-4 py-2.5 min-h-[40px] bg-white text-slate-900 hover:bg-brand-50 font-semibold rounded-xl text-xs shadow-xs transition flex items-center gap-1.5"
                >
                    <x-icon name="copy" size="sm" class="text-brand-600 shrink-0" />
                    <span x-text="copied ? 'Copied!' : 'Copy Link'"></span>
                </button>

                <a href="{{ $publicMenuUrl }}" target="_blank" rel="noopener noreferrer"
                   class="px-4 py-2.5 min-h-[40px] bg-brand-500 hover:bg-brand-600 text-white font-semibold rounded-xl text-xs shadow-xs transition flex items-center gap-1.5">
                    <span>Open {{ $storefrontCfg['title_en'] ?? 'Storefront' }}</span>
                    <x-icon name="external-link" size="xs" class="shrink-0" />
                </a>

                <button type="button" @click="qrModalOpen = true"
                        class="px-4 py-2.5 min-h-[40px] bg-white/10 hover:bg-white/20 text-white font-semibold rounded-xl text-xs border border-white/20 transition flex items-center gap-1.5">
                    <x-icon name="qr-code" size="sm" class="shrink-0" />
                    <span>Storefront QR</span>
                </button>

                <button type="button" @click="customizeOpen = !customizeOpen" :aria-expanded="customizeOpen.toString()"
                        class="px-3.5 py-2.5 min-h-[40px] bg-white/10 hover:bg-white/20 text-white font-semibold rounded-xl text-xs border border-white/20 transition flex items-center gap-1.5">
                    <x-icon name="sliders" size="sm" class="shrink-0" />
                    <span>Customize Widgets</span>
                </button>
            </div>
        </div>

        <!-- Personalized Widget Visibility Drawer -->
        <div x-show="customizeOpen" x-transition x-cloak class="mt-5 pt-4 border-t border-white/15">
            <form method="POST" action="{{ route('business.dashboard.widgets.update') }}" class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                @csrf
                <div class="flex flex-wrap items-center gap-2.5 text-xs">
                    <span class="font-bold text-brand-300 uppercase tracking-wider text-[11px] mr-1">Visible Panels:</span>
                    @foreach ($availablePanels as $panelKey => $panelLabel)
                        <input type="hidden" name="available_panels[]" value="{{ $panelKey }}">
                        <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-black/25 hover:bg-black/40 border border-white/15 cursor-pointer transition">
                            <input type="checkbox" name="visible_panels[]" value="{{ $panelKey }}"
                                   {{ !in_array($panelKey, $hiddenWidgets, true) ? 'checked' : '' }}
                                   class="rounded border-slate-400 text-brand-500 focus:ring-brand-500">
                            <span class="font-medium text-slate-100">{{ $panelLabel }}</span>
                        </label>
                    @endforeach
                </div>
                <button type="submit" class="px-4 py-2 rounded-xl bg-brand-500 hover:bg-brand-600 text-white text-xs font-semibold transition shrink-0">
                    Save Layout
                </button>
            </form>
        </div>
    </div>

    <!-- 2. CATEGORY-SPECIFIC KPI GRID -->
    @php
        $kpiGridXlClass = match (min(6, max(4, count($kpiCards)))) {
            4 => 'xl:grid-cols-4',
            5 => 'xl:grid-cols-5',
            default => 'xl:grid-cols-6',
        };
    @endphp
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 {{ $kpiGridXlClass }} gap-4">
        @foreach ($kpiCards as $card)
            <div class="p-5 bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700/70 rounded-2xl shadow-card hover:shadow-card-hover transition-all duration-200">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider truncate">{{ $card['label'] }}</span>
                    @if (!empty($card['badge']))
                        <span class="inline-flex items-center text-[11px] font-semibold px-2 py-0.5 rounded-full shrink-0 {{ ($card['badge_tone'] ?? 'emerald') === 'emerald' ? 'text-emerald-700 bg-emerald-50 border border-emerald-200 dark:text-emerald-300 dark:bg-emerald-500/15 dark:border-emerald-500/30' : 'text-rose-700 bg-rose-50 border border-rose-200 dark:text-rose-300 dark:bg-rose-500/15 dark:border-rose-500/30' }}">
                            {{ $card['badge'] }}
                        </span>
                    @endif
                </div>
                <div class="mt-2.5 text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight tabular-nums">
                    {{ $card['value'] }}
                </div>
                <div class="mt-1.5 flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                    <span class="truncate">{{ $card['subtext'] }}</span>
                    @if (!empty($card['accent_right']))
                        <span class="font-semibold text-brand-600 dark:text-brand-400 shrink-0 ml-2">{{ $card['accent_right'] }}</span>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <!-- 3. SABAYRA AI SNAPSHOT STRIP -->
    @if(($aiOverviewWidget['enabled'] ?? false))
        <div class="p-5 bg-gradient-to-r from-amber-50/90 via-white to-orange-50/70 dark:from-navy-950 dark:via-slate-900 dark:to-slate-800 border border-amber-200/80 dark:border-slate-700 rounded-2xl shadow-card flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="space-y-1.5 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 text-sm font-bold text-amber-700 dark:text-amber-300">
                        <x-icon name="sparkles" size="sm" class="text-brand-500 shrink-0" />
                        <span>SABAYRA AI Center</span>
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-white dark:bg-white/10 text-slate-700 dark:text-slate-200 border border-amber-200 dark:border-white/15">
                        {{ number_format($aiOverviewWidget['remaining_credits']) }} / {{ number_format($aiOverviewWidget['total_credits']) }} Credits Left
                    </span>
                    @if($aiOverviewWidget['low_stock_alerts_count'] > 0)
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-500/20 dark:text-rose-200 dark:border-rose-400/40">
                            {{ $aiOverviewWidget['low_stock_alerts_count'] }} Low-Stock Alerts
                        </span>
                    @endif
                </div>
                @if($aiOverviewWidget['latest_insight'])
                    <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-200">
                        <strong class="text-slate-900 dark:text-white">{{ $aiOverviewWidget['latest_insight']->title ?: 'Latest Insight' }}:</strong>
                        {{ \Illuminate\Support\Str::limit($aiOverviewWidget['latest_insight']->summary ?? '', 140) }}
                    </p>
                @else
                    <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                        Ask Business Assistant for {{ strtolower($categoryMeta['name_en']) }} insights, pricing strategy, and real inventory or sales forecasts.
                    </p>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('business.ai.assistant') }}"
                   class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 hover:bg-brand-600 px-4 py-2 text-xs font-semibold text-white shadow-xs transition">
                    <x-icon name="sparkles" size="xs" />
                    <span>Ask AI Assistant</span>
                </a>
                <a href="{{ route('business.ai.overview') }}"
                   class="inline-flex items-center gap-1.5 rounded-xl bg-white dark:bg-white/10 hover:bg-slate-50 dark:hover:bg-white/20 border border-slate-200 dark:border-white/15 px-4 py-2 text-xs font-semibold text-slate-700 dark:text-white transition">
                    <span>Open AI Center</span>
                    <x-icon name="arrow-right" size="xs" />
                </a>
            </div>
        </div>
    @endif

    <!-- 4. QUICK ACTIONS & COMPACT OVERVIEW BAR -->
    <div class="bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700/70 rounded-2xl shadow-card p-5">
        <div class="flex items-center justify-between mb-3.5">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                Quick {{ $categoryMeta['name_en'] }} Actions
            </h3>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-3">
            @foreach ($quickActionButtons as $action)
                <a href="{{ $action['route'] }}"
                   class="group p-3.5 rounded-xl bg-slate-50 hover:bg-brand-50/80 dark:bg-slate-900/70 dark:hover:bg-slate-900 border border-slate-200/80 dark:border-slate-700 hover:border-brand-400 dark:hover:border-brand-500/70 text-slate-700 dark:text-slate-200 hover:text-brand-700 dark:hover:text-white font-semibold text-xs flex flex-col items-center justify-center gap-2 transition-all text-center min-h-[68px]">
                    <span class="w-2.5 h-2.5 rounded-full bg-brand-500 group-hover:scale-125 transition-transform"></span>
                    <span>{{ $action['label'] }}</span>
                </a>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
        <div class="p-4 bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700/70 rounded-2xl shadow-card">
            <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ $terminology['catalog'] ?? 'Total Items' }}</span>
            <div class="mt-1 text-2xl font-extrabold text-slate-900 dark:text-white tabular-nums">{{ $totalProducts }}</div>
            <span class="text-xs text-emerald-600 dark:text-emerald-400 font-medium">{{ $activeProducts }} active</span>
        </div>

        <div class="p-4 bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700/70 rounded-2xl shadow-card">
            <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Featured</span>
            <div class="mt-1 text-2xl font-extrabold text-brand-600 dark:text-brand-400 tabular-nums">{{ $featuredProducts }}</div>
            <span class="text-xs text-slate-500 dark:text-slate-400 font-medium">highlighted</span>
        </div>

        <div class="p-4 bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700/70 rounded-2xl shadow-card">
            <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Categories</span>
            <div class="mt-1 text-2xl font-extrabold text-slate-900 dark:text-white tabular-nums">{{ $totalCategories }}</div>
            <span class="text-xs text-slate-500 dark:text-slate-400 font-medium">catalog sections</span>
        </div>

        <div class="p-4 bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700/70 rounded-2xl shadow-card">
            <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">QR / Store Views</span>
            <div class="mt-1 text-2xl font-extrabold text-sky-600 dark:text-cyan-400 tabular-nums">{{ number_format($totalMenuViews) }}</div>
            <span class="text-xs text-slate-500 dark:text-slate-400 font-medium">{{ $todayMenuViews }} views today</span>
        </div>

        <div class="p-4 bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700/70 rounded-2xl shadow-card">
            <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">New {{ $terminology['customer'] ?? 'Customers' }}</span>
            <div class="mt-1 text-2xl font-extrabold text-purple-600 dark:text-purple-400 tabular-nums">{{ $newCustomersThisWeek }}</div>
            <span class="text-xs text-slate-500 dark:text-slate-400 font-medium">this week</span>
        </div>

        <div class="p-4 bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700/70 rounded-2xl shadow-card">
            <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Weekly Revenue</span>
            <div class="mt-1 text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 tabular-nums">${{ number_format($weeklyRevenue, 2) }}</div>
            <span class="text-xs text-slate-500 dark:text-slate-400 font-medium">{{ $weeklyOrdersCount }} orders</span>
        </div>
    </div>

    <!-- 5. DYNAMIC INDUSTRY PANELS (Charts, Appointments, Expiry, Variants, Best Sellers, Low Stock) -->
    @include('business.partials.dashboard-panels')

    <!-- STOREFRONT QR MODAL -->
    <div x-show="qrModalOpen" x-cloak role="dialog" aria-modal="true" aria-label="Storefront QR Code"
         @keydown.escape.window="qrModalOpen = false"
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
        <div @click.outside="qrModalOpen = false" class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-3xl max-w-lg w-full max-h-[92dvh] overflow-y-auto p-5 sm:p-6 text-center space-y-4 shadow-2xl"
             x-data="{
                 mode: (!['localhost', '127.0.0.1'].includes(window.location.hostname)) ? 'live' : 'cellular',
                 qrLoaded: false,
                 publicDomain: (function() {
                     let stored = localStorage.getItem('sabayra_public_url_{{ $business->id }}');
                     if (stored && stored.includes('kheatopup.store')) {
                         localStorage.removeItem('sabayra_public_url_{{ $business->id }}');
                         stored = null;
                     }
                     let themeVal = '{{ $business->theme_settings['public_url'] ?? '' }}';
                     if (themeVal.includes('kheatopup.store')) {
                         themeVal = '';
                     }
                     return stored || themeVal;
                 })(),
                 lanUrl: 'http://172.20.10.3:8000/{{ $business->slug }}',
                 localUrl: window.location.origin + '/{{ $business->slug }}',
                 get currentUrl() {
                     if (!['localhost', '127.0.0.1'].includes(window.location.hostname)) {
                         return window.location.origin + '/{{ $business->slug }}';
                     }
                     if (this.mode === 'cellular') {
                         if (this.publicDomain && this.publicDomain.trim().length > 0 && !this.publicDomain.includes('kheatopup.store')) {
                             let d = this.publicDomain.trim().replace(/\/+$/, '');
                             if (!d.startsWith('http://') && !d.startsWith('https://')) {
                                 d = 'https://' + d;
                             }
                             return d + '/{{ $business->slug }}';
                         }
                         return window.location.origin + '/{{ $business->slug }}';
                     } else if (this.mode === 'wifi') {
                         return this.lanUrl;
                     }
                     return this.localUrl;
                 },
                 savePublicDomain() {
                     if (this.publicDomain && !this.publicDomain.includes('kheatopup.store')) {
                         localStorage.setItem('sabayra_public_url_{{ $business->id }}', this.publicDomain);
                     }
                 }
             }">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-700">
                <div class="flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-xl bg-brand-500/15 text-brand-600 dark:text-brand-400 border border-brand-500/30 flex items-center justify-center">
                        <x-icon name="qr-code" size="sm" />
                    </span>
                    <div class="text-left">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Storefront QR Code</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Scan from table standees or counter displays</p>
                    </div>
                </div>
                <button type="button" @click="qrModalOpen = false" aria-label="Close modal" class="text-slate-400 hover:text-slate-700 dark:hover:text-white p-1.5 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700 transition">
                    <x-icon name="x" size="md" />
                </button>
            </div>

            <!-- Network Mode Switcher -->
            <div class="text-left space-y-2">
                <span class="text-xs font-semibold text-slate-600 dark:text-slate-300 block">Storefront Address Mode</span>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs">
                    <button type="button" @click="mode = 'cellular'; qrLoaded = false"
                            :class="mode === 'cellular' ? 'bg-brand-500 text-white font-semibold border-brand-500 shadow-xs' : 'bg-slate-50 dark:bg-slate-900 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 border-slate-200 dark:border-slate-700'"
                            class="px-3 py-2.5 rounded-xl border text-center transition flex flex-col items-center gap-0.5">
                        <span class="font-semibold">Public Domain</span>
                        <span class="text-[11px] opacity-80">5G &amp; Internet</span>
                    </button>
                    <button type="button" @click="mode = 'wifi'; qrLoaded = false"
                            :class="mode === 'wifi' ? 'bg-brand-500 text-white font-semibold border-brand-500 shadow-xs' : 'bg-slate-50 dark:bg-slate-900 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 border-slate-200 dark:border-slate-700'"
                            class="px-3 py-2.5 rounded-xl border text-center transition flex flex-col items-center gap-0.5">
                        <span class="font-semibold">Local Wi-Fi</span>
                        <span class="text-[11px] opacity-80">Same Router</span>
                    </button>
                    <button type="button" @click="mode = 'local'; qrLoaded = false"
                            :class="mode === 'local' ? 'bg-brand-500 text-white font-semibold border-brand-500 shadow-xs' : 'bg-slate-50 dark:bg-slate-900 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 border-slate-200 dark:border-slate-700'"
                            class="px-3 py-2.5 rounded-xl border text-center transition flex flex-col items-center gap-0.5">
                        <span class="font-semibold">This Device</span>
                        <span class="text-[11px] opacity-80">Browser Preview</span>
                    </button>
                </div>
            </div>

            <div x-show="mode === 'cellular'" class="text-left bg-slate-50 dark:bg-slate-900/80 p-3 rounded-xl border border-slate-200 dark:border-slate-700 space-y-2">
                <label for="qr_public_domain" class="text-xs font-semibold text-slate-700 dark:text-slate-200 block">
                    Hosted Storefront Domain (optional custom override)
                </label>
                <input id="qr_public_domain" type="text" x-model="publicDomain" @input="savePublicDomain(); qrLoaded = false"
                       placeholder="e.g. https://menu.yourshop.com"
                       class="sb-input font-mono text-xs">
            </div>

            <!-- QR Code Display Box -->
            <div class="p-4 bg-white rounded-2xl border-2 border-brand-500/25 inline-flex items-center justify-center shadow-sm relative min-w-[208px] min-h-[208px]">
                <div x-show="!qrLoaded" class="sb-skeleton w-44 h-44 rounded-xl" aria-hidden="true"></div>
                <img :src="'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' + encodeURIComponent(currentUrl) + '&color=0F172A'"
                     @load="qrLoaded = true"
                     alt="Storefront QR"
                     class="w-44 h-44 mx-auto transition-opacity duration-200"
                     :class="qrLoaded ? 'opacity-100' : 'opacity-0 absolute'">
            </div>

            <div class="text-xs text-slate-600 dark:text-slate-300 font-mono bg-slate-50 dark:bg-slate-900 p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 break-all select-all"
                 x-text="currentUrl">
            </div>

            <div class="flex gap-2.5 pt-2 border-t border-slate-100 dark:border-slate-700">
                <a :href="'https://api.qrserver.com/v1/create-qr-code/?size=800x800&data=' + encodeURIComponent(currentUrl)"
                   download="{{ $business->slug }}-qr.png" target="_blank" rel="noopener noreferrer"
                   class="flex-1 py-2.5 px-4 bg-brand-500 hover:bg-brand-600 text-white rounded-xl text-xs font-semibold transition shadow-xs flex items-center justify-center gap-1.5">
                    <x-icon name="download" size="sm" />
                    <span>Download High-Res QR</span>
                </a>
                <button type="button" @click="qrModalOpen = false"
                        class="py-2.5 px-4 bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 dark:hover:bg-slate-600 text-slate-700 dark:text-white rounded-xl text-xs font-semibold transition">
                    Close
                </button>
            </div>
        </div>
    </div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const ctx = document.getElementById('revenueTrendChart');
        if (!ctx) return;

        const renderChart = () => {
            if (typeof window.Chart === 'undefined') {
                setTimeout(renderChart, 60);
                return;
            }
            const skeleton = document.getElementById('revenueTrendChartSkeleton');
            if (skeleton) skeleton.style.display = 'none';

            const isDark = document.documentElement.classList.contains('dark');
            const tickColor = isDark ? '#94a3b8' : '#64748b';
            const gridColor = isDark ? 'rgba(148, 163, 184, 0.12)' : 'rgba(148, 163, 184, 0.22)';

            new window.Chart(ctx, {
                type: 'line',
                data: {
                    labels: @json($chartDates),
                    datasets: [{
                        label: 'Revenue ($)',
                        data: @json($chartSales),
                        borderColor: '#F97316',
                        backgroundColor: 'rgba(249, 115, 22, 0.14)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2.5,
                        pointBackgroundColor: '#F97316',
                        pointBorderColor: '#FFFFFF',
                        pointBorderWidth: 1.5,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0F172A',
                            padding: 10,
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
                                callback: (value) => '$' + value,
                                color: tickColor,
                                font: { size: window.innerWidth < 640 ? 10 : 11, weight: '600' }
                            },
                            grid: { color: gridColor }
                        },
                        x: {
                            ticks: {
                                autoSkip: true,
                                maxTicksLimit: window.innerWidth < 640 ? 5 : 8,
                                maxRotation: 0,
                                color: tickColor,
                                font: { size: window.innerWidth < 640 ? 10 : 11, weight: '600' }
                            },
                            grid: { display: false }
                        }
                    }
                }
            });
        };

        renderChart();
    });
</script>
</x-business-layout>
