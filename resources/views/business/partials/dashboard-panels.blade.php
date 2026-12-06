<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    @if(in_array('revenue_chart', $activePanels, true))
        <div class="lg:col-span-2 min-w-0 p-5 sm:p-6 bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700/70 rounded-2xl shadow-card">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <div class="min-w-0">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Revenue Trend (Last 7 Days)</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Daily paid checkout revenue in USD</p>
                </div>
                <a href="{{ route('business.analytics.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300 shrink-0 transition">
                    <span>Deep Analytics</span>
                    <x-icon name="arrow-right" size="xs" />
                </a>
            </div>
            <div class="relative w-full max-w-full h-56 sm:h-64 overflow-hidden">
                <div id="revenueTrendChartSkeleton" class="sb-skeleton w-full h-full rounded-xl" aria-hidden="true"></div>
                <canvas id="revenueTrendChart"></canvas>
            </div>
        </div>
    @endif

    <!-- Security & Health Overview -->
    <div class="{{ in_array('revenue_chart', $activePanels, true) ? '' : 'lg:col-span-3' }} min-w-0 p-5 sm:p-6 bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700/70 rounded-2xl shadow-card flex flex-col justify-between">
        <div>
            <h3 class="text-base font-bold text-slate-900 dark:text-white mb-1 flex items-center gap-2">
                <x-icon name="shield-check" size="sm" class="text-emerald-500 shrink-0" />
                <span>Security &amp; Workspace</span>
            </h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">{{ $categoryMeta['display_name'] }} isolation &amp; account health</p>

            <div class="space-y-2.5 text-xs">
                <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200/70 dark:border-slate-700/60">
                    <span class="text-slate-700 dark:text-slate-200 font-semibold">2FA Protection</span>
                    @if ($securityOverview['two_factor_enabled'])
                        <span class="font-semibold text-xs px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/20 dark:text-emerald-300 dark:border-emerald-500/30">Enabled</span>
                    @else
                        <span class="font-semibold text-xs px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-500/20 dark:text-amber-300 dark:border-amber-500/30">Disabled</span>
                    @endif
                </div>

                <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200/70 dark:border-slate-700/60">
                    <span class="text-slate-700 dark:text-slate-200 font-semibold">Last Owner Login</span>
                    <span class="font-semibold text-slate-900 dark:text-white">{{ $securityOverview['last_login'] }}</span>
                </div>

                <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200/70 dark:border-slate-700/60">
                    <span class="text-slate-700 dark:text-slate-200 font-semibold">Tenant Isolation</span>
                    <span class="font-semibold text-xs px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/20 dark:text-emerald-300 dark:border-emerald-500/30">Enforced</span>
                </div>
            </div>
        </div>

        <div class="pt-4 border-t border-slate-100 dark:border-slate-700/70 mt-4">
            <a href="{{ route('business.settings.index', ['section' => 'experience']) }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300 flex items-center justify-between transition">
                <span>Configure Category &amp; Modules</span>
                <x-icon name="arrow-right" size="xs" />
            </a>
        </div>
    </div>
</div>

<!-- Dynamic Industry & Operational Panels -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    @if(in_array('upcoming_appointments_panel', $activePanels, true))
        <div class="p-5 sm:p-6 bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700/70 rounded-2xl shadow-card">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Upcoming Appointments</h3>
                <a href="{{ route('business.reservations.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400">
                    <span>Open Schedule</span>
                    <x-icon name="arrow-right" size="xs" />
                </a>
            </div>
            @if ($upcomingAppointments->isEmpty())
                <div class="py-8 text-center text-xs text-slate-500 dark:text-slate-400">
                    No upcoming service bookings yet. Share your online booking page to accept appointments 24/7.
                </div>
            @else
                <div class="space-y-2.5">
                    @foreach ($upcomingAppointments as $booking)
                        <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200/70 dark:border-slate-700/60">
                            <div class="min-w-0">
                                <h4 class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ $booking->customer_name }} &middot; {{ $booking->serviceProduct?->name_en ?? 'Service Booking' }}</h4>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                    {{ $booking->reservation_date?->format('M d') }} at {{ $booking->reservation_time }}
                                    @if($booking->staffMember?->user?->name)
                                        &middot; Staff: {{ $booking->staffMember->user->name }}
                                    @endif
                                </p>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold uppercase shrink-0 bg-sky-50 text-sky-700 border border-sky-200 dark:bg-sky-500/20 dark:text-sky-300 dark:border-sky-500/30">
                                {{ $booking->status }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    @if(in_array('staff_performance_panel', $activePanels, true))
        <div class="p-5 sm:p-6 bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700/70 rounded-2xl shadow-card">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Team &amp; Specialist Performance</h3>
                <a href="{{ route('business.staff.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400">
                    <span>Manage Staff</span>
                    <x-icon name="arrow-right" size="xs" />
                </a>
            </div>
            @if ($staffPerformance->isEmpty())
                <div class="py-8 text-center text-xs text-slate-500 dark:text-slate-400">Add staff members to track completed services and assigned sales.</div>
            @else
                <div class="space-y-2.5">
                    @foreach ($staffPerformance as $sp)
                        <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200/70 dark:border-slate-700/60">
                            <div class="min-w-0">
                                <h4 class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ $sp['name'] }}</h4>
                                <span class="text-xs text-slate-500 dark:text-slate-400">{{ $sp['role'] }} &middot; {{ $sp['completed'] }}/{{ $sp['bookings'] }} bookings completed</span>
                            </div>
                            <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400 font-mono tabular-nums shrink-0">${{ number_format($sp['revenue_usd'], 2) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    @if(in_array('expiring_soon', $activePanels, true))
        <div class="p-5 sm:p-6 bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700/70 rounded-2xl shadow-card">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Expiry &amp; Batch Monitor</h3>
                <a href="{{ route('business.products.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400">
                    <span>Review Catalog</span>
                    <x-icon name="arrow-right" size="xs" />
                </a>
            </div>
            @if ($expiringSoonProducts->isEmpty())
                <div class="py-8 text-center text-xs text-slate-500 dark:text-slate-400">
                    No products expiring within the next 30 days. Add expiry dates &amp; batch numbers on products for automatic alerts.
                </div>
            @else
                <div class="space-y-2.5">
                    @foreach ($expiringSoonProducts as $expItem)
                        @php $daysLeft = (int) now()->startOfDay()->diffInDays($expItem->expiry_date, false); @endphp
                        <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200/70 dark:border-slate-700/60">
                            <div class="min-w-0">
                                <h4 class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ $expItem->name_en }}</h4>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Batch: {{ $expItem->batch_number ?: 'N/A' }} &middot; Expires {{ $expItem->expiry_date?->format('Y-m-d') }}
                                </p>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold shrink-0 {{ $daysLeft <= 7 ? 'bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-500/20 dark:text-rose-300 dark:border-rose-500/30' : 'bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-500/20 dark:text-amber-300 dark:border-amber-500/30' }}">
                                {{ $daysLeft < 0 ? 'Expired' : ($daysLeft . 'd left') }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    @if(in_array('fashion_variant_breakdown', $activePanels, true))
        <div class="p-5 sm:p-6 bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700/70 rounded-2xl shadow-card">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Size &amp; Color Variant Stock</h3>
                <a href="{{ route('business.products.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400">
                    <span>All Styles</span>
                    <x-icon name="arrow-right" size="xs" />
                </a>
            </div>
            @if ($fashionVariantBreakdown->isEmpty())
                <div class="py-8 text-center text-xs text-slate-500 dark:text-slate-400">
                    No size/color variants recorded yet. Add variants (S, M, L, XL / colors) inside any fashion product.
                </div>
            @else
                <div class="space-y-2.5">
                    @foreach ($fashionVariantBreakdown as $row)
                        <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200/70 dark:border-slate-700/60">
                            <div class="min-w-0">
                                <h4 class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ $row['label'] }}</h4>
                                <span class="text-xs text-slate-500 dark:text-slate-400">{{ $row['variants_count'] }} SKU variants</span>
                            </div>
                            <span class="text-xs font-bold text-sky-600 dark:text-sky-400 font-mono tabular-nums shrink-0">{{ $row['stock_total'] }} pcs</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    @if(in_array('peak_hours_compact', $activePanels, true))
        <div class="p-5 sm:p-6 bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700/70 rounded-2xl shadow-card">
            <h3 class="text-base font-bold text-slate-900 dark:text-white mb-4">Peak Order Hours (7 Days)</h3>
            @if ($peakHoursCompact->isEmpty())
                <div class="py-8 text-center text-xs text-slate-500 dark:text-slate-400">Peak hour patterns will appear once orders are completed.</div>
            @else
                <div class="space-y-2.5">
                    @foreach ($peakHoursCompact as $hour)
                        <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200/70 dark:border-slate-700/60">
                            <span class="text-xs font-bold text-slate-900 dark:text-white font-mono">{{ $hour['label'] }}</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-brand-50 text-brand-700 border border-brand-200 dark:bg-brand-500/20 dark:text-brand-300 dark:border-brand-500/30 text-xs font-semibold">{{ $hour['orders'] }} orders</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    @if(in_array('top_toppings', $activePanels, true))
        <div class="p-5 sm:p-6 bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700/70 rounded-2xl shadow-card">
            <h3 class="text-base font-bold text-slate-900 dark:text-white mb-4">Most Popular Toppings &amp; Add-ons</h3>
            @if ($topToppings->isEmpty())
                <div class="py-8 text-center text-xs text-slate-500 dark:text-slate-400">Add beverage toppings &amp; modifiers to track customer favorites.</div>
            @else
                <div class="space-y-2.5">
                    @foreach ($topToppings as $topping)
                        <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200/70 dark:border-slate-700/60">
                            <span class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ $topping['name'] }}</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/20 dark:text-emerald-300 dark:border-emerald-500/30 text-xs font-semibold shrink-0">{{ $topping['count'] }}x added</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    @if(in_array('best_sellers', $activePanels, true))
        <div class="p-5 sm:p-6 bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700/70 rounded-2xl shadow-card">
            <h3 class="text-base font-bold text-slate-900 dark:text-white mb-4">Top Selling {{ $terminology['catalog'] ?? 'Items' }}</h3>
            @if ($bestSellers->isEmpty())
                <div class="py-8 text-center text-xs text-slate-500 dark:text-slate-400">
                    No sales recorded yet. As orders are placed via POS or customer storefront, top performers will appear here.
                </div>
            @else
                <div class="space-y-2.5">
                    @foreach ($bestSellers as $item)
                        <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200/70 dark:border-slate-700/60 hover:border-slate-300 dark:hover:border-slate-600 transition">
                            <div class="min-w-0">
                                <h4 class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ $item->product_name }}</h4>
                                <span class="text-xs text-slate-500 dark:text-slate-400">{{ (float) $item->total_sold }} units sold</span>
                            </div>
                            <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400 font-mono tabular-nums shrink-0">${{ number_format((float) $item->total_earned, 2) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    @if(in_array('low_stock_products', $activePanels, true) || in_array('low_stock_ingredients', $activePanels, true))
        @php $lowCount = $lowStockProducts->count() + $lowStockIngredients->count(); @endphp
        <div class="p-5 sm:p-6 bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700/70 rounded-2xl shadow-card">
            <div class="flex items-center justify-between gap-2 mb-4">
                <div class="flex items-center gap-2 min-w-0">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white truncate">
                        {{ in_array('low_stock_ingredients', $activePanels, true) ? 'Low Stock Ingredients & Supplies' : 'Low Stock Product Alerts' }}
                    </h3>
                    @if ($lowCount > 0)
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-500/20 dark:text-rose-300 dark:border-rose-500/30 shrink-0">{{ $lowCount }}</span>
                    @endif
                </div>
                @if(app(\App\Services\Business\CategoryExperienceService::class)->isModuleEnabled($business, 'inventory'))
                    <a href="{{ route('business.inventory.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400 shrink-0">
                        <span>Restock</span>
                        <x-icon name="arrow-right" size="xs" />
                    </a>
                @endif
            </div>
            @if ($lowStockProducts->isEmpty() && $lowStockIngredients->isEmpty())
                <div class="py-8 text-center text-xs text-slate-500 dark:text-slate-400">
                    All tracked stock levels are currently healthy.
                </div>
            @else
                <div class="space-y-2.5">
                    @foreach ($lowStockIngredients as $ing)
                        <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-rose-50/70 dark:bg-rose-950/25 border border-rose-200/80 dark:border-rose-900/50">
                            <div class="min-w-0">
                                <h4 class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ $ing->name_en }}</h4>
                                <span class="text-xs text-slate-500 dark:text-slate-400">Alert at &le; {{ (float) $ing->low_stock_threshold }} {{ $ing->unit }}</span>
                            </div>
                            <span class="text-xs font-bold text-rose-600 dark:text-rose-400 font-mono tabular-nums shrink-0">{{ (float) $ing->current_stock }} {{ $ing->unit }}</span>
                        </div>
                    @endforeach
                    @foreach ($lowStockProducts as $lp)
                        <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-amber-50/70 dark:bg-amber-950/25 border border-amber-200/80 dark:border-amber-900/50">
                            <div class="min-w-0">
                                <h4 class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ $lp->name_en }}</h4>
                                <span class="text-xs text-slate-500 dark:text-slate-400">Threshold: {{ (float) $lp->low_stock_threshold }}</span>
                            </div>
                            <span class="text-xs font-bold text-amber-700 dark:text-amber-400 font-mono tabular-nums shrink-0">{{ (float) $lp->stock_quantity }} left</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    @if(in_array('recent_products', $activePanels, true))
        <div class="p-5 sm:p-6 bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700/70 rounded-2xl shadow-card">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Recent {{ $terminology['catalog'] ?? 'Catalog Items' }}</h3>
                <a href="{{ route('business.products.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400">
                    <span>View All</span>
                    <x-icon name="arrow-right" size="xs" />
                </a>
            </div>
            @if ($recentProducts->isEmpty())
                <div class="py-8 text-center text-xs text-slate-500 dark:text-slate-400">
                    No items added yet. Click <a href="{{ route('business.products.create') }}" class="text-brand-600 dark:text-brand-400 font-semibold hover:underline">+ Add First {{ $terminology['item_singular'] ?? 'Item' }}</a> to start.
                </div>
            @else
                <div class="space-y-2.5">
                    @foreach ($recentProducts as $p)
                        <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200/70 dark:border-slate-700/60 hover:border-slate-300 dark:hover:border-slate-600 transition">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 rounded-xl bg-slate-200 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 overflow-hidden shrink-0">
                                    @if ($p->primary_image_url)
                                        <img src="{{ $p->primary_image_url }}" alt="{{ $p->name_en }}" class="w-full h-full object-cover">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center text-slate-400">
                                            <x-icon name="package" size="sm" />
                                        </div>
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <h4 class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ $p->name_en }}</h4>
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400 truncate block">{{ $p->category?->name_en ?? 'General' }}</span>
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="text-xs font-bold text-slate-900 dark:text-white font-mono tabular-nums">${{ number_format((float) $p->base_price, 2) }}</span>
                                <div class="text-[11px] font-semibold {{ $p->is_available ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">
                                    {{ $p->is_available ? 'Active' : 'Hidden' }}
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</div>
