@php
    $biz = $currentBusiness ?? \App\Services\Tenant\TenantContext::get();
    $expService = app(\App\Services\Business\CategoryExperienceService::class);
    $can = fn (string $feature): bool => $expService->isModuleEnabled($biz, $feature);
    $term = $expService->terminology($biz);
    $catMeta = $expService->meta($biz);
    $isBookingBiz = $can('service_bookings');

    $navLinkBase = 'group flex items-center gap-x-3 rounded-xl px-3 py-2 text-[13px] font-medium transition-all min-h-[38px]';
    $navLinkActive = 'bg-brand-500 text-white shadow-sm font-semibold';
    $navLinkIdle = 'text-slate-300 hover:bg-slate-800/80 hover:text-white';
@endphp

<ul role="list" class="flex flex-col flex-1 gap-y-1 pb-6 text-sm">
    @if (Auth::user()?->isSuperAdmin())
        <li class="pb-2">
            <a href="{{ route('admin.dashboard') }}"
               class="flex items-center justify-between rounded-xl px-3 py-2 text-xs font-bold uppercase tracking-wider bg-slate-800/90 text-purple-300 border border-purple-500/40 hover:bg-purple-950/60 hover:text-purple-200 transition shadow-xs group">
                <span class="flex items-center gap-2">
                    <x-icon name="shield-check" size="sm" class="text-purple-400 shrink-0" />
                    <span>Super Admin</span>
                </span>
                <x-icon name="arrow-right" size="xs" class="text-purple-400 group-hover:translate-x-0.5 transition-transform" />
            </a>
        </li>
    @endif

    {{-- ============================================================== --}}
    {{-- 1. OVERVIEW --}}
    {{-- ============================================================== --}}
    <li>
        @php $active = request()->routeIs('business.dashboard'); @endphp
        <a href="{{ route('business.dashboard') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
            <x-icon name="layout-dashboard" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span class="truncate">Business Overview</span>
        </a>
    </li>

    {{-- ============================================================== --}}
    {{-- 2. CATALOG / SERVICES / MENU --}}
    {{-- ============================================================== --}}
    <li class="pt-4 pb-1">
        <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-wider">{{ $term['catalog'] ?? 'Catalog & Menu' }}</p>
    </li>

    <li>
        @php $active = request()->routeIs('business.products.index', 'business.products.create', 'business.products.edit', 'business.products.show'); @endphp
        <a href="{{ route('business.products.index') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
            <x-icon name="package" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span class="truncate">{{ $term['catalog'] ?? 'Products & Catalog' }}</span>
        </a>
    </li>

    @if ($can('bulk_import'))
        <li>
            @php $active = request()->routeIs('business.products.import*'); @endphp
            <a href="{{ route('business.products.import') }}"
               @if($active) aria-current="page" @endif
               class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
                <x-icon name="upload" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
                <span class="truncate">Bulk CSV / Barcode Import</span>
            </a>
        </li>
    @endif

    <li>
        @php $active = request()->routeIs('business.categories.*'); @endphp
        <a href="{{ route('business.categories.index') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
            <x-icon name="tags" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span class="truncate">Categories</span>
        </a>
    </li>

    <li>
        @php $active = request()->routeIs('business.storefront.templates*'); @endphp
        <a href="{{ route('business.storefront.templates') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
            <x-icon name="layers" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span class="truncate">Storefront Templates</span>
        </a>
    </li>

    <li>
        @php $active = request()->routeIs('business.translations.*'); @endphp
        <a href="{{ route('business.translations.index') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
            <x-icon name="globe" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span class="truncate">Translations</span>
        </a>
    </li>

    {{-- ============================================================== --}}
    {{-- 3. SALES & OPERATIONS --}}
    {{-- ============================================================== --}}
    <li class="pt-4 pb-1">
        <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-wider">{{ $term['operations'] ?? 'Sales & Operations' }}</p>
    </li>

    @if ($can('pos'))
        <li>
            @php $active = request()->routeIs('business.pos.*'); @endphp
            <a href="{{ route('business.pos.index') }}"
               @if($active) aria-current="page" @endif
               class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
                <x-icon name="shopping-cart" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
                <span class="truncate">Touch POS</span>
            </a>
        </li>
    @endif

    <li>
        @php $active = request()->routeIs('business.orders.index') || request()->routeIs('business.orders.show'); @endphp
        <a href="{{ route('business.orders.index') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
            <x-icon name="clipboard-list" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span class="truncate">{{ $term['orders'] ?? 'Orders Management' }}</span>
        </a>
    </li>

    <li>
        @php $active = request()->routeIs('business.orders.live'); @endphp
        <a href="{{ route('business.orders.live') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navLinkBase }} justify-between {{ $active ? $navLinkActive : $navLinkIdle }}">
            <span class="flex items-center gap-x-3 min-w-0">
                <x-icon name="activity" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
                <span class="truncate">Live Orders</span>
            </span>
            <span class="text-[10px] bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 px-1.5 py-0.5 rounded-md font-mono font-bold shrink-0">FEED</span>
        </a>
    </li>

    @if ($can('kitchen'))
        <li>
            @php $active = request()->routeIs('business.kitchen.*'); @endphp
            <a href="{{ route('business.kitchen.index') }}" target="_blank" rel="noopener noreferrer"
               @if($active) aria-current="page" @endif
               class="{{ $navLinkBase }} justify-between {{ $active ? $navLinkActive : $navLinkIdle }}">
                <span class="flex items-center gap-x-3 min-w-0">
                    <x-icon name="chef-hat" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
                    <span class="truncate">Kitchen (KDS)</span>
                </span>
                <span class="text-[10px] bg-rose-500/20 text-rose-300 border border-rose-500/30 px-1.5 py-0.5 rounded-md font-mono font-bold shrink-0">LIVE</span>
            </a>
        </li>
    @endif

    @if ($isBookingBiz || $can('reservations'))
        <li>
            @php $active = request()->routeIs('business.reservations.*'); @endphp
            <a href="{{ route('business.reservations.index') }}"
               @if($active) aria-current="page" @endif
               class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
                <x-icon name="calendar-days" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
                <span class="truncate">{{ $isBookingBiz ? 'Service Appointments' : 'Table Reservations' }}</span>
            </a>
        </li>
    @endif

    @if ($can('waitlist'))
        <li>
            @php $active = request()->routeIs('business.waitlist.*'); @endphp
            <a href="{{ route('business.waitlist.index') }}"
               @if($active) aria-current="page" @endif
               class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
                <x-icon name="clock" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
                <span class="truncate">Queue Waitlist</span>
            </a>
        </li>
    @endif

    @if ($can('tables'))
        <li>
            @php $active = request()->routeIs('business.tables.*'); @endphp
            <a href="{{ route('business.tables.index') }}"
               @if($active) aria-current="page" @endif
               class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
                <x-icon name="table-2" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
                <span class="truncate">Tables & QR Standees</span>
            </a>
        </li>
    @endif

    @if ($can('printers'))
        <li>
            @php $active = request()->routeIs('business.printers.*'); @endphp
            <a href="{{ route('business.printers.index') }}"
               @if($active) aria-current="page" @endif
               class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
                <x-icon name="printer" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
                <span class="truncate">Printers & Hardware</span>
            </a>
        </li>
    @endif

    {{-- ============================================================== --}}
    {{-- 4. INVENTORY & BRANCH MANAGEMENT --}}
    {{-- ============================================================== --}}
    <li class="pt-4 pb-1">
        <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-wider">Management</p>
    </li>

    @if ($can('inventory'))
        <li>
            @php $active = request()->routeIs('business.inventory.*'); @endphp
            <a href="{{ route('business.inventory.index') }}"
               @if($active) aria-current="page" @endif
               class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
                <x-icon name="warehouse" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
                <span class="truncate">{{ $can('recipes') ? 'Inventory & Ingredients' : 'Inventory & Stock' }}</span>
            </a>
        </li>
    @endif

    @if ($can('recipes'))
        <li>
            @php $active = request()->routeIs('business.recipes.*'); @endphp
            <a href="{{ route('business.recipes.index') }}"
               @if($active) aria-current="page" @endif
               class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
                <x-icon name="layers" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
                <span class="truncate">Recipes &amp; BOM</span>
            </a>
        </li>
    @endif

    @if ($can('suppliers') || $can('purchase_orders'))
        <li>
            @php $active = request()->routeIs('business.suppliers.*'); @endphp
            <a href="{{ route('business.suppliers.index') }}"
               @if($active) aria-current="page" @endif
               class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
                <x-icon name="truck" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
                <span class="truncate">Suppliers &amp; PO</span>
            </a>
        </li>
    @endif

    <li>
        @php $active = request()->routeIs('business.staff.*'); @endphp
        <a href="{{ route('business.staff.index') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
            <x-icon name="users" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span class="truncate">Staff & Permissions</span>
        </a>
    </li>

    <li>
        @php $active = request()->routeIs('business.branches.*'); @endphp
        <a href="{{ route('business.branches.index') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
            <x-icon name="store" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span class="truncate">Branch Outlets</span>
        </a>
    </li>

    @if ($can('delivery_zones'))
        <li>
            @php $active = request()->routeIs('business.delivery-zones.*'); @endphp
            <a href="{{ route('business.delivery-zones.index') }}"
               @if($active) aria-current="page" @endif
               class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
                <x-icon name="map-pin" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
                <span class="truncate">Delivery Zones</span>
            </a>
        </li>
    @endif

    {{-- ============================================================== --}}
    {{-- 5. CUSTOMERS & MARKETING --}}
    {{-- ============================================================== --}}
    <li class="pt-4 pb-1">
        <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-wider">{{ $term['customer'] ?? 'Customers' }} &amp; Growth</p>
    </li>

    <li>
        @php $active = request()->routeIs('business.customers.*'); @endphp
        <a href="{{ route('business.customers.index') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
            <x-icon name="user-round" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span class="truncate">{{ $term['customer'] ?? 'Customers' }}</span>
        </a>
    </li>

    <li>
        @php $active = request()->routeIs('business.reviews.*'); @endphp
        <a href="{{ route('business.reviews.index') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
            <x-icon name="star" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span class="truncate">Customer Reviews</span>
        </a>
    </li>

    <li>
        @php $active = request()->routeIs('business.coupons.*'); @endphp
        <a href="{{ route('business.coupons.index') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
            <x-icon name="ticket" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span class="truncate">Coupons & Discounts</span>
        </a>
    </li>

    @if ($can('happy_hours'))
        <li>
            @php $active = request()->routeIs('business.happy-hours.*'); @endphp
            <a href="{{ route('business.happy-hours.index') }}"
               @if($active) aria-current="page" @endif
               class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
                <x-icon name="flame" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
                <span class="truncate">Happy Hours</span>
            </a>
        </li>
    @endif

    <li>
        @php $active = request()->routeIs('business.loyalty.*'); @endphp
        <a href="{{ route('business.loyalty.index') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
            <x-icon name="award" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span class="truncate">Loyalty Program</span>
        </a>
    </li>

    <li>
        @php $active = request()->routeIs('business.referrals.*'); @endphp
        <a href="{{ route('business.referrals.index') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
            <x-icon name="gift" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span class="truncate">Referrals</span>
        </a>
    </li>

    <li>
        @php $active = request()->routeIs('business.qr*'); @endphp
        <a href="{{ route('business.qr.index') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
            <x-icon name="qr-code" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span class="truncate">QR Studio</span>
        </a>
    </li>

    {{-- ============================================================== --}}
    {{-- 6. ANALYTICS & AI --}}
    {{-- ============================================================== --}}
    <li class="pt-4 pb-1">
        <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-wider">Analytics &amp; AI</p>
    </li>

    <li>
        @php $active = request()->routeIs('business.analytics.*'); @endphp
        <a href="{{ route('business.analytics.index') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
            <x-icon name="trending-up" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span class="truncate">Smart Analytics</span>
        </a>
    </li>

    <li>
        @php $active = request()->routeIs('business.reports.*'); @endphp
        <a href="{{ route('business.reports.index') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
            <x-icon name="bar-chart-3" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span class="truncate">Reports & Exports</span>
        </a>
    </li>

    @php
        $aiAllowedAreas = ($biz && Auth::check())
            ? app(\App\Services\AI\AiAccessService::class)->allowedAreas(Auth::user(), $biz)
            : [];
    @endphp
    @if ($aiAllowedAreas['overview'] ?? false)
        <li class="pt-1.5" x-data="{ aiMenuOpen: {{ request()->routeIs('business.ai.*') ? 'true' : 'false' }} }">
            <button type="button"
                    @click="aiMenuOpen = !aiMenuOpen"
                    :aria-expanded="aiMenuOpen.toString()"
                    class="w-full flex items-center justify-between rounded-xl px-3 py-2 text-[13px] font-semibold transition-all min-h-[38px] {{ request()->routeIs('business.ai.*') ? 'bg-brand-500 text-white shadow-sm' : 'bg-amber-500/10 text-amber-300 border border-amber-500/25 hover:bg-amber-500/20' }}">
                <span class="flex items-center gap-x-2.5 min-w-0">
                    <x-icon name="sparkles" size="sm" class="shrink-0 {{ request()->routeIs('business.ai.*') ? 'text-white' : 'text-amber-400' }}" />
                    <span class="truncate">AI Center</span>
                </span>
                <x-icon name="chevron-down" size="xs" class="shrink-0 transition-transform duration-150" x-bind:class="aiMenuOpen ? 'rotate-180' : ''" />
            </button>

            <ul x-show="aiMenuOpen" x-cloak class="mt-1.5 pl-3 space-y-1 border-l border-slate-700/80 ml-3.5 text-xs">
                <li>
                    <a href="{{ route('business.ai.overview') }}"
                       class="block rounded-lg px-2.5 py-1.5 font-medium transition {{ request()->routeIs('business.ai.overview') ? 'bg-slate-800 text-amber-300 font-semibold' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                        AI Overview
                    </a>
                </li>
                @if ($aiAllowedAreas['assistant'] ?? false)
                    <li>
                        <a href="{{ route('business.ai.assistant') }}"
                           class="block rounded-lg px-2.5 py-1.5 font-medium transition {{ request()->routeIs('business.ai.assistant*') ? 'bg-slate-800 text-amber-300 font-semibold' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            AI Business Assistant
                        </a>
                    </li>
                @endif
                @if ($aiAllowedAreas['menu_creator'] ?? false)
                    <li>
                        <a href="{{ route('business.ai.menu-creator') }}"
                           class="block rounded-lg px-2.5 py-1.5 font-medium transition {{ request()->routeIs('business.ai.menu-creator*') ? 'bg-slate-800 text-amber-300 font-semibold' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            AI Menu Creator
                        </a>
                    </li>
                @endif
                @if ($aiAllowedAreas['marketing_studio'] ?? false)
                    <li>
                        <a href="{{ route('business.ai.marketing') }}"
                           class="block rounded-lg px-2.5 py-1.5 font-medium transition {{ request()->routeIs('business.ai.marketing*') ? 'bg-slate-800 text-amber-300 font-semibold' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            AI Marketing Studio
                        </a>
                    </li>
                @endif
                @if ($aiAllowedAreas['inventory_forecast'] ?? false)
                    <li>
                        <a href="{{ route('business.ai.inventory-forecast') }}"
                           class="block rounded-lg px-2.5 py-1.5 font-medium transition {{ request()->routeIs('business.ai.inventory-forecast*') ? 'bg-slate-800 text-amber-300 font-semibold' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            AI Inventory Forecast
                        </a>
                    </li>
                @endif
                @if ($aiAllowedAreas['sales_prediction'] ?? false)
                    <li>
                        <a href="{{ route('business.ai.sales-prediction') }}"
                           class="block rounded-lg px-2.5 py-1.5 font-medium transition {{ request()->routeIs('business.ai.sales-prediction*') ? 'bg-slate-800 text-amber-300 font-semibold' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            AI Sales Prediction
                        </a>
                    </li>
                @endif
                @if ($aiAllowedAreas['usage'] ?? false)
                    <li>
                        <a href="{{ route('business.ai.usage') }}"
                           class="block rounded-lg px-2.5 py-1.5 font-medium transition {{ request()->routeIs('business.ai.usage*') ? 'bg-slate-800 text-amber-300 font-semibold' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            AI Usage &amp; History
                        </a>
                    </li>
                @endif
                @if ($aiAllowedAreas['settings'] ?? false)
                    <li>
                        <a href="{{ route('business.ai.settings') }}"
                           class="block rounded-lg px-2.5 py-1.5 font-medium transition {{ request()->routeIs('business.ai.settings*') ? 'bg-slate-800 text-amber-300 font-semibold' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                            AI Settings
                        </a>
                    </li>
                @endif
            </ul>
        </li>
    @endif

    {{-- ============================================================== --}}
    {{-- 7. ACCOUNT, SETTINGS & HELP --}}
    {{-- ============================================================== --}}
    <li class="pt-4 pb-1">
        <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-wider">Account &amp; Settings</p>
    </li>

    <li>
        @php $active = request()->routeIs('business.settings.*') && !request()->fullUrlIs('*section=notifications*'); @endphp
        <a href="{{ route('business.settings.index') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
            <x-icon name="settings" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span class="truncate">Business Settings</span>
        </a>
    </li>

    @if ($biz && Auth::user()?->canManageBusinessSettings($biz))
        <li>
            @php $active = request()->fullUrlIs('*section=notifications*'); @endphp
            <a href="{{ route('business.settings.index', ['section' => 'notifications']) }}"
               @if($active) aria-current="page" @endif
               class="{{ $navLinkBase }} {{ $active ? 'bg-slate-800 text-brand-400 font-semibold' : $navLinkIdle }}">
                <x-icon name="bell" size="sm" class="shrink-0 {{ $active ? 'text-brand-400' : 'text-slate-400 group-hover:text-white' }}" />
                <span class="truncate">Telegram &amp; Alerts</span>
            </a>
        </li>
    @endif

    <li>
        @php $active = request()->routeIs('business.subscription.*'); @endphp
        <a href="{{ route('business.subscription.index') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
            <x-icon name="credit-card" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span class="truncate">Subscription & Billing</span>
        </a>
    </li>

    <li>
        @php $active = request()->routeIs('business.security.*') || request()->fullUrlIs('*section=security*'); @endphp
        <a href="{{ route('business.security.index') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navLinkBase }} justify-between {{ $active ? $navLinkActive : $navLinkIdle }}">
            <span class="flex items-center gap-x-3 min-w-0">
                <x-icon name="shield-check" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
                <span class="truncate">Security &amp; 2FA</span>
            </span>
            @if (Auth::user()?->two_factor_enabled)
                <span class="w-2 h-2 rounded-full bg-emerald-400 shrink-0" title="2FA Active"></span>
            @endif
        </a>
    </li>

    <li>
        @php $active = request()->routeIs('business.guides.order-flow', 'business.workflow-guide'); @endphp
        <a href="{{ route('business.workflow-guide') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
            <x-icon name="book-open" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span class="truncate">Order Flow Guide</span>
        </a>
    </li>

    <li>
        @php $active = request()->routeIs('business.guides.tutorials'); @endphp
        <a href="{{ route('business.guides.tutorials') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
            <x-icon name="book-open" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span class="truncate">Tutorials &amp; Guides</span>
        </a>
    </li>

    <li>
        @php $active = request()->routeIs('business.help.*'); @endphp
        <a href="{{ route('business.help.index') }}"
           @if($active) aria-current="page" @endif
           class="{{ $navLinkBase }} {{ $active ? $navLinkActive : $navLinkIdle }}">
            <x-icon name="help-circle" size="sm" class="shrink-0 {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" />
            <span class="truncate">Help Center</span>
        </a>
    </li>
</ul>
