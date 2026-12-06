<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-navy-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $business->name }} - {{ __('Touch POS Terminal') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $posCfg = $posConfig ?? [];
    $allowedOrderTypes = (array) ($posCfg['allowed_order_types'] ?? ['dine_in', 'takeaway', 'delivery']);
    $defaultOrderType = (string) ($posCfg['default_order_type'] ?? ($allowedOrderTypes[0] ?? 'dine_in'));
    $showTableSelector = (bool) ($posCfg['show_table_selector'] ?? true);
    $showBarcodeScanner = (bool) ($posCfg['show_barcode_scanner'] ?? false);
    $showDrinkPresets = (bool) ($posCfg['show_drink_presets'] ?? false);
    $showVariantMatrix = (bool) ($posCfg['show_variant_matrix'] ?? false);
    $showPreOrder = (bool) ($posCfg['show_pre_order'] ?? false);
    $showServiceBooking = (bool) ($posCfg['show_service_booking'] ?? false);
    $orderTypeLabels = [
        'dine_in' => ['label' => 'Dine-In', 'icon' => 'utensils'],
        'takeaway' => ['label' => 'Takeaway', 'icon' => 'shopping-cart'],
        'delivery' => ['label' => 'Delivery', 'icon' => 'truck'],
        'service' => ['label' => 'In-Shop Service', 'icon' => 'sparkles'],
    ];
    $posOrderGridClass = match (count($allowedOrderTypes)) {
        1 => 'grid-cols-1',
        2 => 'grid-cols-2',
        3 => 'grid-cols-3',
        default => 'grid-cols-2 sm:grid-cols-4',
    };
    $bookingsJs = \Illuminate\Support\Js::from(
        ($upcomingBookings ?? collect())->map(fn ($b): array => [
            'id' => $b->id,
            'booking_code' => $b->booking_code,
            'customer_name' => $b->customer_name,
            'customer_phone' => $b->customer_phone,
            'staff_member_id' => $b->staff_member_id,
            'service_product_id' => $b->service_product_id,
            'label' => trim(($b->booking_code ?: 'Booking') . ' - ' . $b->customer_name . ' (' . ($b->serviceProduct?->name_en ?? 'Service') . ' @ ' . $b->reservation_time . ')'),
        ])->values()->all()
    );
    $totalCatalogCount = $categories->sum(fn ($cat) => $cat->products->count());
@endphp

<body class="h-full overflow-hidden select-none bg-slate-900 text-slate-100 font-sans {{ app()->getLocale() === 'km' ? 'font-khmer' : '' }}"
      x-data="posApp()"
      @keydown.window.escape="showCustomizerModal = false; showPaymentModal = false; showCloseSessionModal = false; mobileCartOpen = false"
      x-cloak>

    @if(!$activeSession)
        <!-- Open Register Shift Screen -->
        <div class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center bg-slate-950/85 backdrop-blur-md p-3 sm:p-4">
            <div class="w-full max-w-md max-h-[92dvh] overflow-y-auto bg-slate-900 border border-slate-700/80 rounded-3xl p-6 sm:p-8 shadow-2xl text-center space-y-6">
                <div class="w-16 h-16 mx-auto rounded-2xl bg-brand-500/15 text-brand-400 border border-brand-500/30 flex items-center justify-center">
                    <x-icon name="banknote" size="2xl" />
                </div>

                <div>
                    <h2 class="text-2xl font-extrabold text-white tracking-tight">{{ __('Open Register Shift') }}</h2>
                    <p class="text-sm text-slate-400 mt-1">
                        {{ __('Enter opening drawer cash to start serving customers.') }}
                    </p>
                </div>

                <form method="POST" action="{{ route('business.pos.open-session') }}" class="space-y-4 text-left">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">{{ __('Cashier') }}</label>
                        <div class="w-full bg-slate-800 border border-slate-700/80 rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-200">
                            {{ auth()->user()->name }} ({{ auth()->user()->email }})
                        </div>
                    </div>

                    @if($branches->isNotEmpty())
                        <div>
                            <label for="pos_branch_id" class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">{{ __('Branch') }}</label>
                            <select id="pos_branch_id" name="branch_id" class="w-full bg-slate-800 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-slate-200 focus:ring-brand-500 focus:border-brand-500">
                                @foreach($branches as $branch)
                                    <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div>
                        <label for="pos_opening_cash" class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1.5">{{ __('Opening Float Cash (USD $)') }} *</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 font-bold">$</span>
                            <input id="pos_opening_cash" type="number" step="0.01" name="opening_cash" value="50.00" min="0" required
                                   class="w-full bg-slate-800 border border-slate-700 rounded-xl pl-8 pr-4 py-3 text-lg font-bold font-mono text-white focus:ring-brand-500 focus:border-brand-500">
                        </div>
                    </div>

                    <div class="pt-2 flex items-center gap-3">
                        <a href="{{ route('business.dashboard') }}" class="w-1/3 py-3 text-center bg-slate-800 hover:bg-slate-700 text-slate-300 font-semibold rounded-xl text-sm transition">
                            {{ __('Cancel') }}
                        </a>
                        <button type="submit" class="w-2/3 py-3 bg-brand-500 hover:bg-brand-600 text-white font-bold rounded-xl text-sm transition shadow-lg shadow-brand-950/50 flex items-center justify-center gap-2">
                            <span>{{ __('Start Shift') }}</span>
                            <x-icon name="arrow-right" size="sm" />
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Main Touch POS Shell -->
    <div class="h-dvh flex flex-col overflow-hidden min-w-0">
        <!-- Top Terminal Header -->
        <header class="h-14 bg-navy-950 border-b border-slate-800 px-3 sm:px-4 flex items-center justify-between gap-2 shrink-0 min-w-0">
            <div class="flex items-center gap-2.5 min-w-0 flex-1">
                <a href="{{ route('business.dashboard') }}" class="p-2 min-w-[40px] min-h-[40px] flex items-center justify-center rounded-xl bg-slate-900 text-slate-400 hover:text-white hover:bg-slate-800 border border-slate-800 transition shrink-0" title="{{ __('Back to Dashboard') }}" aria-label="{{ __('Back to Dashboard') }}">
                    <x-icon name="arrow-left" size="md" />
                </a>
                <div class="flex items-center gap-2 min-w-0 flex-1">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse shrink-0"></span>
                    <h1 class="font-bold text-sm sm:text-base text-white tracking-tight flex items-center gap-2 min-w-0">
                        <span class="truncate">{{ $business->name }}</span>
                        <span class="text-[11px] px-2 py-0.5 rounded-md bg-brand-500/20 text-brand-300 border border-brand-500/30 font-mono font-bold shrink-0">POS</span>
                        @if(!empty($categoryMeta['name_en']))
                            <span class="hidden lg:inline-block text-[11px] px-2.5 py-0.5 rounded-md bg-slate-800 text-slate-300 border border-slate-700 font-medium shrink-0">
                                {{ $categoryMeta['name_en'] }}
                            </span>
                        @endif
                    </h1>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3 text-xs shrink-0">
                <span class="hidden xl:inline-flex items-center px-2.5 py-1.5 rounded-xl bg-slate-900 border border-slate-800 text-slate-400 font-mono">
                    $1 = {{ number_format((float) ($business->exchange_rate_khr > 0 ? $business->exchange_rate_khr : 4100)) }} ៛
                </span>
                @if($activeSession)
                    <div class="hidden lg:flex items-center gap-2 text-slate-400 bg-slate-900 px-3 py-1.5 rounded-xl border border-slate-800">
                        <span>Cashier: <strong class="text-slate-200">{{ auth()->user()->name }}</strong></span>
                        <span>&middot;</span>
                        <span>Float: <strong class="text-emerald-400 font-mono">${{ number_format($activeSession->opening_cash, 2) }}</strong></span>
                    </div>

                    <button type="button" @click="showCloseSessionModal = true" class="px-3 py-2 min-h-[38px] bg-rose-600/20 text-rose-300 border border-rose-500/30 hover:bg-rose-600 hover:text-white rounded-xl font-semibold transition whitespace-nowrap">
                        {{ __('End Shift') }}
                    </button>
                @endif
            </div>
        </header>

        <!-- Main Workspace -->
        <div class="flex-1 flex overflow-hidden relative min-w-0">
            <!-- Left: Catalog Area -->
            <div class="flex-1 min-w-0 flex flex-col bg-slate-900 overflow-hidden md:border-r md:border-slate-800">
                <!-- Search, Barcode Scan & Category Pills -->
                <div class="p-3 bg-navy-950/70 border-b border-slate-800/80 space-y-2.5">
                    <div class="flex flex-col sm:flex-row gap-2">
                        <div class="relative flex-1">
                            <div class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                                <x-icon name="search" size="sm" />
                            </div>
                            <input type="text" x-model="searchQuery" aria-label="Search POS items"
                                   placeholder="Search {{ strtolower($terminology['catalog'] ?? 'items') }} by name, SKU, barcode or brand..."
                                   class="w-full min-h-[42px] bg-slate-900 border border-slate-700/80 rounded-xl pl-10 pr-10 py-2 text-sm text-slate-100 placeholder-slate-400 focus:ring-brand-500 focus:border-brand-500">
                            <button type="button" x-show="searchQuery" @click="searchQuery = ''" aria-label="Clear search"
                                    class="absolute inset-y-0 right-2.5 flex items-center text-slate-400 hover:text-white p-1">
                                <x-icon name="x" size="sm" />
                            </button>
                        </div>

                        @if ($showBarcodeScanner)
                            <div class="flex items-center gap-1.5 sm:w-80">
                                <div class="relative flex-1">
                                    <div class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-brand-400">
                                        <x-icon name="scan-barcode" size="sm" />
                                    </div>
                                    <input type="text" x-model="barcodeInput" @keydown.enter.prevent="scanBarcode()" autofocus
                                           placeholder="Scan barcode / SKU..."
                                           class="w-full min-h-[42px] bg-slate-900 border border-brand-500/50 rounded-xl pl-9 pr-3 py-2 text-sm font-mono text-brand-300 placeholder-slate-400 focus:ring-brand-500 focus:border-brand-500">
                                </div>
                                <button type="button" @click="scanBarcode()"
                                        class="px-3.5 py-2 min-h-[42px] rounded-xl bg-brand-500 hover:bg-brand-600 text-white text-xs font-bold shrink-0 transition">
                                    Scan
                                </button>
                            </div>
                        @endif
                    </div>

                    <div x-show="scanStatus" x-cloak
                         :class="scanStatusType === 'error' ? 'bg-rose-500/15 text-rose-300 border-rose-500/35' : 'bg-emerald-500/15 text-emerald-300 border-emerald-500/35'"
                         class="text-xs font-semibold px-3 py-1.5 rounded-xl border flex items-center justify-between gap-2">
                        <span x-text="scanStatus"></span>
                        <button type="button" @click="scanStatus = ''" aria-label="Dismiss scan message" class="opacity-70 hover:opacity-100">
                            <x-icon name="x" size="xs" />
                        </button>
                    </div>

                    <!-- Category Filter Pills -->
                    <div class="flex items-center gap-2 overflow-x-auto no-scrollbar py-0.5">
                        <button type="button" @click="selectedCategory = 'all'"
                                :class="selectedCategory === 'all' ? 'bg-brand-500 text-white shadow-sm' : 'bg-slate-800/90 text-slate-300 hover:bg-slate-800 hover:text-white border border-slate-700/70'"
                                class="px-3.5 py-2 min-h-[38px] rounded-xl text-xs font-semibold whitespace-nowrap transition flex items-center gap-1.5 shrink-0">
                            <span>All Items</span>
                            <span class="text-[11px] px-1.5 py-0.2 rounded-full" :class="selectedCategory === 'all' ? 'bg-white/20 text-white' : 'bg-slate-700 text-slate-300'">{{ $totalCatalogCount }}</span>
                        </button>
                        @foreach($categories as $category)
                            <button type="button" @click="selectedCategory = '{{ $category->id }}'"
                                    :class="selectedCategory === '{{ $category->id }}' ? 'bg-brand-500 text-white shadow-sm' : 'bg-slate-800/90 text-slate-300 hover:bg-slate-800 hover:text-white border border-slate-700/70'"
                                    class="px-3.5 py-2 min-h-[38px] rounded-xl text-xs font-semibold whitespace-nowrap transition flex items-center gap-1.5 shrink-0">
                                <span>{{ $category->localized_name }}</span>
                                <span class="text-[11px] px-1.5 py-0.2 rounded-full" :class="selectedCategory === '{{ $category->id }}' ? 'bg-white/20 text-white' : 'bg-slate-700 text-slate-300'">{{ $category->products->count() }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Product Touch Grid -->
                <div class="flex-1 overflow-y-auto p-3 sm:p-4 pb-24 md:pb-4">
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-2.5 sm:gap-3">
                        @foreach($categories as $category)
                            @foreach($category->products as $item)
                                @php
                                    $itemSearchKey = strtolower(trim($item->name_en . ' ' . ($item->name_km ?? '') . ' ' . ($item->sku ?? '') . ' ' . ($item->barcode ?? '') . ' ' . ($item->brand ?? '')));
                                    $itemJson = \Illuminate\Support\Js::from($item);
                                    $isOut = $item->track_inventory && (float) $item->stock_quantity <= 0;
                                    $isDiscounted = $item->discount_price && (float) $item->discount_price > 0 && (float) $item->discount_price < (float) $item->base_price;
                                @endphp
                                <button type="button"
                                     x-show="matchesFilter('{{ $category->id }}', {{ \Illuminate\Support\Js::from($itemSearchKey) }})"
                                     @click="addItem({{ $itemJson }})"
                                     class="text-left bg-slate-800/90 hover:bg-slate-800 active:scale-98 border border-slate-700/70 hover:border-brand-500/70 rounded-2xl p-3 flex flex-col justify-between cursor-pointer transition-all shadow-sm group focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 {{ $isOut ? 'opacity-65' : '' }}">
                                    <div class="w-full">
                                        <div class="aspect-video w-full rounded-xl bg-slate-900 overflow-hidden mb-2.5 relative flex items-center justify-center">
                                            @if($item->primary_image_url)
                                                <img src="{{ $item->primary_image_url }}" alt="{{ $item->name_en }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200">
                                            @else
                                                <span class="font-bold text-slate-600 text-xl">{{ strtoupper(substr($item->name_en, 0, 1)) }}</span>
                                            @endif
                                            @if($isDiscounted)
                                                <span class="absolute top-1.5 left-1.5 bg-brand-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-md shadow">
                                                    SALE
                                                </span>
                                            @endif
                                            @if($item->variants->isNotEmpty() || $item->addons->isNotEmpty() || $showDrinkPresets)
                                                <span class="absolute top-1.5 right-1.5 bg-emerald-600/95 text-white text-[10px] font-semibold px-1.5 py-0.5 rounded-md shadow">
                                                    {{ $showDrinkPresets ? 'Customize' : 'Options' }}
                                                </span>
                                            @endif
                                            @if($item->duration_minutes)
                                                <span class="absolute bottom-1.5 left-1.5 bg-slate-950/90 text-sky-300 text-[10px] font-semibold px-1.5 py-0.5 rounded-md">
                                                    {{ $item->duration_minutes }}m
                                                </span>
                                            @endif
                                            @if($isOut)
                                                <span class="absolute bottom-1.5 right-1.5 bg-rose-600 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-md">
                                                    Out of stock
                                                </span>
                                            @endif
                                        </div>
                                        <h4 class="font-bold text-xs sm:text-[13px] text-slate-100 line-clamp-2 leading-snug group-hover:text-white">
                                            {{ $item->name_en }}
                                        </h4>
                                        @if($item->name_km)
                                            <p class="text-[11px] text-slate-400 font-khmer mt-0.5 truncate">{{ $item->name_km }}</p>
                                        @endif
                                        @if($item->barcode || $item->brand)
                                            <p class="text-[10px] text-slate-400 font-mono mt-0.5 truncate">{{ $item->brand ? $item->brand . ' · ' : '' }}{{ $item->barcode ?? $item->sku }}</p>
                                        @endif
                                    </div>

                                    <div class="w-full mt-2.5 pt-2 border-t border-slate-700/60 flex items-baseline justify-between gap-1">
                                        <div class="flex items-baseline gap-1.5">
                                            <span class="font-mono font-extrabold text-sm text-emerald-400 tabular-nums">
                                                ${{ number_format($item->effective_price, 2) }}
                                            </span>
                                            @if($isDiscounted)
                                                <span class="font-mono text-[10px] text-slate-500 line-through">${{ number_format($item->base_price, 2) }}</span>
                                            @endif
                                        </div>
                                        <span class="font-mono text-[11px] text-slate-400 tabular-nums">
                                            {{ number_format($business->khrEquivalent($item->effective_price)) }}៛
                                        </span>
                                    </div>
                                </button>
                            @endforeach
                        @endforeach
                    </div>

                    @if($totalCatalogCount === 0)
                        <div class="h-full flex flex-col items-center justify-center text-center py-12 text-slate-400">
                            <x-icon name="package" size="2xl" class="text-slate-600 mb-3" />
                            <p class="text-sm font-semibold text-white">No active products in catalog</p>
                            <p class="text-xs text-slate-400 mt-1 mb-4">Add items to start selling on Touch POS.</p>
                            <a href="{{ route('business.products.create') }}" class="sb-btn-primary">Add First Item</a>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Sticky Mobile Bottom Cart CTA (only when cart has items) -->
            <div class="fixed bottom-3 inset-x-3 z-30 md:hidden" x-show="!mobileCartOpen && cart.length > 0" x-transition>
                <button type="button"
                        @click="mobileCartOpen = true"
                        class="w-full min-h-[52px] px-4 py-3 rounded-2xl bg-brand-500 hover:bg-brand-600 text-white shadow-2xl flex items-center justify-between gap-2 font-bold text-sm active:scale-98 transition">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-7 h-7 rounded-full bg-white text-brand-600 font-extrabold text-xs flex items-center justify-center shrink-0" x-text="cartItemCount()"></span>
                        <span class="truncate">{{ __('Review Ticket & Charge') }}</span>
                    </div>
                    <div class="text-right font-mono shrink-0">
                        <span x-text="'$' + total().toFixed(2)"></span>
                        <span class="text-[11px] opacity-90 ml-1 hidden sm:inline" x-text="'(' + totalKhr() + ' ៛)'"></span>
                    </div>
                </button>
            </div>

            <!-- Right: Cart Register -->
            <div :class="mobileCartOpen ? 'fixed inset-0 z-40 flex' : 'hidden md:flex md:w-80 lg:w-96 xl:w-[420px]'"
                 class="w-full bg-navy-950 flex-col shrink-0 min-w-0">
                <!-- Mobile Sheet Header -->
                <div class="flex md:hidden items-center justify-between px-4 py-3 border-b border-slate-800 bg-navy-950 shrink-0">
                    <div class="flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-brand-500 text-white text-xs font-extrabold flex items-center justify-center" x-text="cartItemCount()"></span>
                        <span class="font-bold text-sm text-white">{{ __('Current Ticket') }}</span>
                    </div>
                    <button type="button" @click="mobileCartOpen = false"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold transition">
                        <x-icon name="arrow-left" size="xs" />
                        <span>{{ __('Catalog') }}</span>
                    </button>
                </div>

                <!-- Order Type, Table, Customer & Staff Options -->
                <div class="p-3 border-b border-slate-800 space-y-2.5 shrink-0">
                    <div class="flex items-center justify-between gap-2">
                        <div class="grid {{ $posOrderGridClass }} gap-1 bg-slate-900 p-1 rounded-xl flex-1">
                            @foreach($allowedOrderTypes as $ot)
                                @php $meta = $orderTypeLabels[$ot] ?? ['label' => ucfirst(str_replace('_', ' ', $ot)), 'icon' => 'clipboard-list']; @endphp
                                <button type="button" @click="orderType = '{{ $ot }}'"
                                        :class="orderType === '{{ $ot }}' ? 'bg-brand-500 text-white font-semibold shadow-2xs' : 'text-slate-400 hover:text-white font-medium'"
                                        class="py-2 px-2 rounded-lg text-xs transition flex items-center justify-center gap-1.5">
                                    <x-icon :name="$meta['icon']" size="xs" />
                                    <span class="truncate">{{ $meta['label'] }}</span>
                                </button>
                            @endforeach
                        </div>
                        <button type="button" x-show="cart.length > 0" @click="clearCart()" title="Clear ticket" aria-label="Clear ticket"
                                class="p-2 rounded-xl bg-slate-900 border border-slate-800 text-slate-400 hover:text-rose-400 hover:border-rose-500/40 transition shrink-0">
                            <x-icon name="trash-2" size="sm" />
                        </button>
                    </div>

                    @if($showTableSelector)
                        <div x-show="orderType === 'dine_in'" class="flex items-center gap-2">
                            <label for="pos_table_select" class="text-xs font-medium text-slate-400 shrink-0">Table:</label>
                            <select id="pos_table_select" x-model="selectedTable" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-200 focus:ring-brand-500 focus:border-brand-500">
                                <option value="">Select Table...</option>
                                @foreach($tables as $t)
                                    <option value="{{ $t->table_number }}">Table #{{ $t->table_number }} ({{ $t->name ?? 'Standard' }})</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    @if($showPreOrder)
                        <div class="flex items-center gap-2">
                            <label for="pos_pickup_time" class="text-xs text-slate-400 shrink-0">Pickup:</label>
                            <input id="pos_pickup_time" type="datetime-local" x-model="scheduledFor"
                                   class="w-full bg-slate-900 border border-slate-800 rounded-xl px-2.5 py-1.5 text-xs text-slate-200 focus:ring-brand-500">
                        </div>
                    @endif

                    @if($showServiceBooking)
                        <div class="space-y-2">
                            @if(($upcomingBookings ?? collect())->isNotEmpty())
                                <select x-model="reservationId" @change="applyBookingPreset()"
                                        class="w-full bg-slate-900 border border-sky-500/40 rounded-xl px-2.5 py-2 text-xs text-sky-200 focus:ring-sky-500">
                                    <option value="">Load Booked Appointment (Optional)...</option>
                                    @foreach($upcomingBookings as $bk)
                                        <option value="{{ $bk->id }}">{{ $bk->booking_code ?: 'Booking' }} &middot; {{ $bk->customer_name }} ({{ $bk->reservation_time }})</option>
                                    @endforeach
                                </select>
                            @endif
                            <select x-model="assignedStaffId" class="w-full bg-slate-900 border border-slate-800 rounded-xl px-2.5 py-2 text-xs text-slate-200 focus:ring-brand-500">
                                <option value="">Assign {{ $terminology['staff_assignee'] ?? 'Staff' }}...</option>
                                @foreach(($staffMembers ?? collect()) as $member)
                                    <option value="{{ $member->id }}">{{ $member->user?->name ?? 'Staff' }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <!-- Customer Quick Attach (Walk-in / Loyalty / Delivery) -->
                    <div class="grid grid-cols-2 gap-1.5">
                        <input type="text" x-model="customerName" placeholder="Customer name (opt.)"
                               aria-label="Customer name"
                               class="bg-slate-900 border border-slate-800 rounded-xl px-2.5 py-1.5 text-xs text-slate-200 placeholder-slate-500 focus:ring-brand-500 focus:border-brand-500">
                        <input type="tel" x-model="customerPhone" placeholder="Phone (012...)"
                               aria-label="Customer phone"
                               class="bg-slate-900 border border-slate-800 rounded-xl px-2.5 py-1.5 text-xs font-mono text-slate-200 placeholder-slate-500 focus:ring-brand-500 focus:border-brand-500">
                    </div>
                </div>

                <!-- Cart Items List -->
                <div class="flex-1 overflow-y-auto p-3 divide-y divide-slate-800/80">
                    <template x-if="cart.length === 0">
                        <div class="h-full flex flex-col items-center justify-center text-center text-slate-500 py-12 px-4">
                            <div class="w-12 h-12 rounded-2xl bg-slate-900 border border-slate-800 flex items-center justify-center text-slate-500 mb-3">
                                <x-icon name="shopping-cart" size="lg" />
                            </div>
                            <p class="text-sm font-semibold text-slate-300">Ticket is empty</p>
                            <p class="text-xs text-slate-500 mt-1">Tap products or scan a barcode to start billing</p>
                        </div>
                    </template>

                    <template x-for="(item, index) in cart" :key="index">
                        <div class="py-3 flex items-start justify-between gap-2.5">
                            <div class="flex-1 min-w-0">
                                <h5 class="text-xs sm:text-[13px] font-semibold text-slate-100 truncate" x-text="item.name"></h5>
                                <template x-if="item.variant_name">
                                    <span class="text-[11px] text-slate-400" x-text="item.variant_name"></span>
                                </template>
                                <template x-if="item.options_summary">
                                    <div class="text-[11px] text-brand-300 font-medium" x-text="item.options_summary"></div>
                                </template>
                                <template x-if="item.addons && item.addons.length > 0">
                                    <div class="text-[11px] text-slate-400" x-text="item.addons.map(a => '+' + a.name).join(', ')"></div>
                                </template>
                                <div class="text-xs font-mono text-emerald-400 mt-0.5 tabular-nums" x-text="'$' + Number(item.unit_price).toFixed(2) + ' each'"></div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <div class="flex items-center bg-slate-900 border border-slate-700/80 rounded-xl overflow-hidden">
                                    <button type="button" @click="decreaseQty(index)" aria-label="Decrease quantity"
                                            class="w-9 h-9 flex items-center justify-center text-slate-300 hover:text-white hover:bg-slate-800 transition">
                                        <x-icon name="minus" size="xs" />
                                    </button>
                                    <span class="px-2.5 text-xs font-bold text-white font-mono tabular-nums" x-text="item.quantity"></span>
                                    <button type="button" @click="increaseQty(index)" aria-label="Increase quantity"
                                            class="w-9 h-9 flex items-center justify-center text-slate-300 hover:text-white hover:bg-slate-800 transition">
                                        <x-icon name="plus" size="xs" />
                                    </button>
                                </div>
                                <div class="w-16 text-right font-mono font-bold text-xs text-white tabular-nums" x-text="'$' + (item.unit_price * item.quantity).toFixed(2)"></div>
                                <button type="button" @click="removeItem(index)" aria-label="Remove item"
                                        class="p-1.5 text-slate-500 hover:text-rose-400 transition">
                                    <x-icon name="x" size="sm" />
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Summary & Settlement CTA -->
                <div class="p-3.5 bg-slate-900 border-t border-slate-800 space-y-3 shrink-0">
                    <div class="space-y-1.5 text-xs">
                        <div class="flex justify-between text-slate-400">
                            <span>{{ $business->tax_inclusive ? 'Subtotal (Incl. Tax):' : 'Subtotal:' }}</span>
                            <span class="font-mono text-slate-200 tabular-nums" x-text="'$' + subtotal().toFixed(2)"></span>
                        </div>
                        @if($business->service_charge_enabled && ($business->service_charge_rate ?? 0) > 0)
                            <div class="flex justify-between text-slate-400">
                                <span>Service Charge ({{ number_format((float) $business->service_charge_rate, 2) }}%):</span>
                                <span class="font-mono text-slate-200 tabular-nums" x-text="'$' + serviceCharge().toFixed(2)"></span>
                            </div>
                        @endif
                        @if(($business->tax_percent ?? 0) > 0)
                            <div class="flex justify-between text-slate-400">
                                <span>{{ $business->tax_name ?: 'VAT' }} ({{ number_format((float) $business->tax_percent, 2) }}%{{ $business->tax_inclusive ? ' incl.' : '' }}):</span>
                                <span class="font-mono text-slate-200 tabular-nums" x-text="'$' + tax().toFixed(2)"></span>
                            </div>
                        @endif
                        <div class="flex justify-between items-baseline text-base font-extrabold text-white pt-2 border-t border-slate-800">
                            <span>TOTAL</span>
                            <div class="text-right">
                                <div class="font-mono text-emerald-400 text-xl tabular-nums" x-text="'$' + total().toFixed(2)"></div>
                                <div class="text-xs font-mono text-slate-400 tabular-nums" x-text="totalKhr() + ' ៛'"></div>
                            </div>
                        </div>
                    </div>

                    <button type="button"
                            :disabled="cart.length === 0 || isCheckingOut"
                            @click="openPaymentModal()"
                            class="w-full min-h-[48px] py-3.5 bg-brand-500 hover:bg-brand-600 disabled:opacity-40 disabled:pointer-events-none text-white font-bold rounded-2xl text-base transition shadow-lg flex items-center justify-center gap-2">
                        <span>{{ __('Charge') }}</span>
                        <span class="font-mono" x-text="'$' + total().toFixed(2)"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Variant / Addon Customizer -->
    <div x-show="showCustomizerModal" x-cloak role="dialog" aria-modal="true" aria-label="Customize item"
         class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center bg-black/80 backdrop-blur-xs p-3 sm:p-4">
        <div @click.outside="showCustomizerModal = false" class="w-full max-w-md max-h-[92dvh] overflow-y-auto bg-slate-900 border border-slate-700/80 rounded-3xl p-5 sm:p-6 shadow-2xl space-y-4">
            <div class="flex justify-between items-center pb-3 border-b border-slate-800">
                <h3 class="font-bold text-base text-white pr-4 truncate" x-text="customizingItem?.name_en"></h3>
                <button type="button" @click="showCustomizerModal = false" aria-label="Close modal" class="text-slate-400 hover:text-white p-1.5 rounded-lg hover:bg-slate-800 transition">
                    <x-icon name="x" size="md" />
                </button>
            </div>

            <template x-if="customizingItem?.variants && customizingItem.variants.length > 0">
                <div>
                    <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">
                        {{ $showVariantMatrix ? 'Select Size / Color / Shade' : 'Select Variant' }}
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <template x-for="v in customizingItem.variants" :key="v.id">
                            <button type="button" @click="selectedVariant = v"
                                    :class="selectedVariant?.id === v.id ? 'bg-brand-500 text-white border-brand-400 shadow-xs' : 'bg-slate-800 text-slate-200 border-slate-700 hover:border-slate-600'"
                                    class="p-3 rounded-xl border text-left text-xs font-semibold transition min-h-[44px]">
                                <div x-text="v.name_en"></div>
                                <div class="text-[11px] opacity-85 flex items-center justify-between gap-2 mt-0.5 font-mono">
                                    <span x-text="(Number(v.price_adjustment) >= 0 ? '+$' : '-$') + Math.abs(Number(v.price_adjustment)).toFixed(2)"></span>
                                    <span x-show="v.stock_quantity > 0" x-text="Number(v.stock_quantity) + ' left'"></span>
                                </div>
                            </button>
                        </template>
                    </div>
                </div>
            </template>

            @if ($showDrinkPresets)
                <div class="space-y-3 p-3.5 rounded-2xl bg-slate-950/80 border border-slate-800">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-400 uppercase mb-1.5">Temperature</label>
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <template x-for="t in ['Iced', 'Hot']" :key="t">
                                <button type="button" @click="drinkOptions.temp = t"
                                        :class="drinkOptions.temp === t ? 'bg-brand-500 text-white font-semibold' : 'bg-slate-800 text-slate-300 hover:bg-slate-700'"
                                        class="py-2 rounded-xl transition min-h-[38px]" x-text="t"></button>
                            </template>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-400 uppercase mb-1.5">Sugar Level</label>
                        <div class="grid grid-cols-3 sm:grid-cols-5 gap-1.5 text-xs">
                            <template x-for="s in ['0%', '25%', '50%', '75%', '100%']" :key="s">
                                <button type="button" @click="drinkOptions.sugar = s"
                                        :class="drinkOptions.sugar === s ? 'bg-emerald-600 text-white font-semibold' : 'bg-slate-800 text-slate-300 hover:bg-slate-700'"
                                        class="py-2 rounded-xl transition min-h-[38px]" x-text="s"></button>
                            </template>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-400 uppercase mb-1.5">Ice Level</label>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5 text-xs">
                            <template x-for="ice in ['No Ice', 'Less Ice', 'Normal', 'Extra']" :key="ice">
                                <button type="button" @click="drinkOptions.ice = ice"
                                        :class="drinkOptions.ice === ice ? 'bg-sky-600 text-white font-semibold' : 'bg-slate-800 text-slate-300 hover:bg-slate-700'"
                                        class="py-2 rounded-xl transition min-h-[38px]" x-text="ice"></button>
                            </template>
                        </div>
                    </div>
                </div>
            @endif

            <template x-if="customizingItem?.addons && customizingItem.addons.length > 0">
                <div>
                    <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Add-ons</label>
                    <div class="space-y-2 max-h-44 overflow-y-auto">
                        <template x-for="a in customizingItem.addons" :key="a.id">
                            <label class="flex items-center justify-between p-3 rounded-xl bg-slate-800 border border-slate-700/70 cursor-pointer text-xs hover:border-brand-500/50 transition">
                                <span class="text-slate-100 font-medium" x-text="a.name_en"></span>
                                <div class="flex items-center gap-2.5">
                                    <span class="font-mono text-emerald-400 font-semibold" x-text="'+$' + Number(a.price).toFixed(2)"></span>
                                    <input type="checkbox" :value="a.id" @change="toggleAddon(a)" class="rounded bg-slate-900 border-slate-600 text-brand-500 focus:ring-brand-500">
                                </div>
                            </label>
                        </template>
                    </div>
                </div>
            </template>

            <button type="button" @click="confirmCustomization()" class="w-full min-h-[46px] py-3 bg-brand-500 hover:bg-brand-600 text-white font-bold rounded-xl text-sm transition">
                Add to Ticket
            </button>
        </div>
    </div>

    <!-- Modal: Payment Settlement & Change Calculator -->
    <div x-show="showPaymentModal" x-cloak role="dialog" aria-modal="true" aria-label="Payment Settlement"
         class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center bg-black/80 backdrop-blur-xs p-3 sm:p-4">
        <div @click.outside="showPaymentModal = false" class="w-full max-w-lg max-h-[92dvh] overflow-y-auto bg-slate-900 border border-slate-700/80 rounded-3xl p-5 sm:p-6 shadow-2xl space-y-4">
            <div class="flex justify-between items-center pb-3 border-b border-slate-800">
                <h3 class="font-bold text-base sm:text-lg text-white">Select Payment &amp; Settle</h3>
                <button type="button" @click="showPaymentModal = false" aria-label="Close modal" class="text-slate-400 hover:text-white p-1.5 rounded-lg hover:bg-slate-800 transition">
                    <x-icon name="x" size="md" />
                </button>
            </div>

            <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800 flex justify-between items-center gap-2">
                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Due</span>
                <div class="text-right">
                    <span class="font-mono font-extrabold text-2xl text-emerald-400 tabular-nums" x-text="'$' + total().toFixed(2)"></span>
                    <div class="text-xs font-mono text-slate-400 tabular-nums" x-text="totalKhr() + ' ៛'"></div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                <button type="button" @click="paymentMethod = 'cash'"
                        :class="paymentMethod === 'cash' ? 'bg-emerald-600 text-white border-emerald-500 shadow-xs' : 'bg-slate-800 text-slate-300 border-slate-700 hover:text-white'"
                        class="py-3 px-3 rounded-xl border text-xs font-bold transition flex items-center justify-center gap-2 min-h-[44px]">
                    <x-icon name="banknote" size="sm" />
                    <span>Cash (USD / KHR)</span>
                </button>
                <button type="button" @click="paymentMethod = 'khqr'"
                        :class="paymentMethod === 'khqr' ? 'bg-rose-600 text-white border-rose-500 shadow-xs' : 'bg-slate-800 text-slate-300 border-slate-700 hover:text-white'"
                        class="py-3 px-3 rounded-xl border text-xs font-bold transition flex items-center justify-center gap-2 min-h-[44px]">
                    <x-icon name="qr-code" size="sm" />
                    <span>Bakong KHQR</span>
                </button>
                <button type="button" @click="paymentMethod = 'card'"
                        :class="paymentMethod === 'card' ? 'bg-blue-600 text-white border-blue-500 shadow-xs' : 'bg-slate-800 text-slate-300 border-slate-700 hover:text-white'"
                        class="py-3 px-3 rounded-xl border text-xs font-bold transition flex items-center justify-center gap-2 min-h-[44px]">
                    <x-icon name="credit-card" size="sm" />
                    <span>Card Terminal</span>
                </button>
            </div>

            <div x-show="paymentMethod === 'cash'" class="space-y-3">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    <button type="button" @click="setTendered(total())" class="py-2.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-semibold text-white rounded-xl transition">Exact</button>
                    <button type="button" @click="setTendered(10)" class="py-2.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-semibold font-mono text-white rounded-xl transition">$10</button>
                    <button type="button" @click="setTendered(20)" class="py-2.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-semibold font-mono text-white rounded-xl transition">$20</button>
                    <button type="button" @click="setTendered(50)" class="py-2.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-semibold font-mono text-white rounded-xl transition">$50</button>
                    <button type="button" @click="setTenderedKhr(20000)" class="py-2 bg-slate-800/80 hover:bg-slate-700 border border-slate-700/80 text-xs font-medium font-mono text-amber-300 rounded-xl transition">20,000 ៛</button>
                    <button type="button" @click="setTenderedKhr(50000)" class="py-2 bg-slate-800/80 hover:bg-slate-700 border border-slate-700/80 text-xs font-medium font-mono text-amber-300 rounded-xl transition">50,000 ៛</button>
                    <button type="button" @click="setTenderedKhr(100000)" class="py-2 bg-slate-800/80 hover:bg-slate-700 border border-slate-700/80 text-xs font-medium font-mono text-amber-300 rounded-xl transition">100,000 ៛</button>
                    <button type="button" @click="setTendered(100)" class="py-2 bg-slate-800/80 hover:bg-slate-700 border border-slate-700/80 text-xs font-medium font-mono text-white rounded-xl transition">$100</button>
                </div>

                <div>
                    <label for="pos_cash_tendered" class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">Cash Tendered (USD $)</label>
                    <input id="pos_cash_tendered" type="number" step="0.01" x-model.number="amountTendered" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-lg font-mono font-bold text-white focus:ring-brand-500 focus:border-brand-500">
                </div>

                <div class="p-3.5 bg-slate-950 rounded-xl border border-slate-800 flex justify-between items-center">
                    <span class="text-xs font-semibold text-slate-400 uppercase">Change Due</span>
                    <div class="text-right">
                        <span class="font-mono font-bold text-lg text-amber-400 tabular-nums" x-text="'$' + Math.max(0, amountTendered - total()).toFixed(2)"></span>
                        <div class="text-xs font-mono text-slate-400 tabular-nums" x-text="formatKhr(Math.max(0, amountTendered - total()) * {{ (float) ($business->exchange_rate_khr ?: 4100) }}) + ' ៛'"></div>
                    </div>
                </div>
            </div>

            <button type="button" @click="submitOrder()" :disabled="isCheckingOut || (paymentMethod === 'cash' && amountTendered < total())"
                    class="w-full min-h-[48px] py-3.5 bg-brand-500 hover:bg-brand-600 disabled:opacity-40 text-white font-bold rounded-2xl text-base transition shadow-lg flex items-center justify-center gap-2">
                <x-icon name="check-circle-2" size="sm" x-show="!isCheckingOut" />
                <span x-show="!isCheckingOut">Complete Sale &amp; Print Receipt</span>
                <span x-show="isCheckingOut">Processing...</span>
            </button>
        </div>
    </div>

    <!-- Modal: Close Register Shift -->
    @if($activeSession)
        <div x-show="showCloseSessionModal" x-cloak role="dialog" aria-modal="true" aria-label="Close Register Shift"
             class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center bg-black/80 backdrop-blur-xs p-3 sm:p-4">
            <div @click.outside="showCloseSessionModal = false" class="w-full max-w-md max-h-[92dvh] overflow-y-auto bg-slate-900 border border-slate-700/80 rounded-3xl p-5 sm:p-6 shadow-2xl space-y-4">
                <div class="flex justify-between items-center pb-3 border-b border-slate-800">
                    <h3 class="font-bold text-base text-white">{{ __('Close POS Register Shift') }}</h3>
                    <button type="button" @click="showCloseSessionModal = false" aria-label="Close modal" class="text-slate-400 hover:text-white p-1.5 rounded-lg hover:bg-slate-800">
                        <x-icon name="x" size="md" />
                    </button>
                </div>

                <div class="space-y-2 text-xs text-slate-400 bg-slate-950 p-3.5 rounded-2xl border border-slate-800">
                    <div class="flex justify-between">
                        <span>Opening Cash:</span>
                        <span class="font-mono font-bold text-slate-200">${{ number_format($activeSession->opening_cash, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Total Cash Transactions:</span>
                        <span class="font-mono font-bold text-emerald-400">
                            ${{ number_format($activeSession->transactions()->where('payment_method', 'cash')->sum('amount'), 2) }}
                        </span>
                    </div>
                </div>

                <form method="POST" action="{{ route('business.pos.close-session', $activeSession) }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="pos_closing_cash" class="block text-xs font-semibold text-slate-400 uppercase mb-1.5">{{ __('Actual Cash in Drawer ($)') }} *</label>
                        <input id="pos_closing_cash" type="number" step="0.01" name="closing_cash" required min="0" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-base font-mono font-bold text-white focus:ring-brand-500 focus:border-brand-500">
                    </div>

                    <div class="flex items-center gap-3">
                        <button type="button" @click="showCloseSessionModal = false" class="w-1/3 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 font-semibold rounded-xl text-xs transition">
                            {{ __('Cancel') }}
                        </button>
                        <button type="submit" class="w-2/3 py-2.5 bg-rose-600 hover:bg-rose-500 text-white font-semibold rounded-xl text-xs transition">
                            {{ __('Reconcile & Close Shift') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <x-toast-container />

    <script>
        function posApp() {
            const exchangeRate = {{ (float) ($business->exchange_rate_khr > 0 ? $business->exchange_rate_khr : 4100) }};

            return {
                searchQuery: '',
                barcodeInput: '',
                scanStatus: '',
                scanStatusType: 'success',
                selectedCategory: 'all',
                orderType: '{{ $defaultOrderType }}',
                selectedTable: '',
                scheduledFor: '',
                assignedStaffId: '',
                reservationId: '',
                customerName: '',
                customerPhone: '',
                bookingsList: {{ $bookingsJs }},
                showDrinkPresets: {{ $showDrinkPresets ? 'true' : 'false' }},
                drinkOptions: { temp: 'Iced', sugar: '50%', ice: 'Normal' },
                cart: [],
                mobileCartOpen: false,
                showCustomizerModal: false,
                customizingItem: null,
                selectedVariant: null,
                selectedAddons: [],
                showPaymentModal: false,
                showCloseSessionModal: false,
                paymentMethod: 'cash',
                amountTendered: 0.00,
                isCheckingOut: false,

                matchesFilter(categoryId, searchKey) {
                    const catOk = this.selectedCategory === 'all' || this.selectedCategory === categoryId;
                    if (!catOk) return false;
                    const q = (this.searchQuery || '').trim().toLowerCase();
                    if (!q) return true;
                    return searchKey.includes(q);
                },

                clearCart() {
                    this.cart = [];
                    this.mobileCartOpen = false;
                    window.sbToast?.({ type: 'info', message: 'Ticket cleared.' });
                },

                applyBookingPreset() {
                    const b = this.bookingsList.find(x => x.id === this.reservationId);
                    if (b) {
                        this.customerName = b.customer_name || '';
                        this.customerPhone = b.customer_phone || '';
                        this.assignedStaffId = b.staff_member_id || '';
                    }
                },

                async scanBarcode() {
                    const code = (this.barcodeInput || '').trim();
                    if (!code) return;
                    this.scanStatus = '';
                    try {
                        const res = await fetch("{{ route('business.pos.lookup-barcode') }}?code=" + encodeURIComponent(code));
                        const data = await res.json();
                        if (res.ok && data.found && data.product) {
                            this.addToCartDirect(data.product, data.variant || null, [], null);
                            this.scanStatusType = 'success';
                            this.scanStatus = 'Added: ' + data.product.name_en + (data.variant ? ' (' + data.variant.name_en + ')' : '');
                            this.barcodeInput = '';
                        } else {
                            this.scanStatusType = 'error';
                            this.scanStatus = data.message || 'Item not found for code: ' + code;
                        }
                    } catch (e) {
                        this.scanStatusType = 'error';
                        this.scanStatus = 'Barcode lookup failed. Check network connection.';
                    }
                },

                addItem(product) {
                    const needsDrinkCustomizer = this.showDrinkPresets && ['beverage', 'food'].includes(product.product_type || 'beverage');
                    if ((product.variants && product.variants.length > 0) || (product.addons && product.addons.length > 0) || needsDrinkCustomizer) {
                        this.customizingItem = product;
                        this.selectedVariant = (product.variants && product.variants.length > 0) ? product.variants[0] : null;
                        this.selectedAddons = [];
                        this.drinkOptions = { temp: 'Iced', sugar: '50%', ice: 'Normal' };
                        this.showCustomizerModal = true;
                    } else {
                        this.addToCartDirect(product, null, [], null);
                    }
                },

                toggleAddon(addon) {
                    const idx = this.selectedAddons.findIndex(a => a.id === addon.id);
                    if (idx > -1) {
                        this.selectedAddons.splice(idx, 1);
                    } else {
                        this.selectedAddons.push(addon);
                    }
                },

                confirmCustomization() {
                    const opts = this.showDrinkPresets ? { ...this.drinkOptions } : null;
                    this.addToCartDirect(this.customizingItem, this.selectedVariant, this.selectedAddons, opts);
                    this.showCustomizerModal = false;
                },

                addToCartDirect(product, variant, addons, options = null) {
                    const base = Number(product.base_price || 0);
                    const disc = (product.discount_price !== null && product.discount_price !== '' && product.discount_price !== undefined)
                        ? Number(product.discount_price)
                        : null;
                    let unitPrice = (disc !== null && disc > 0 && disc < base) ? disc : base;

                    if (variant) unitPrice += Number(variant.price_adjustment || 0);
                    let addonCost = 0;
                    if (addons && addons.length > 0) {
                        addons.forEach(a => addonCost += Number(a.price || 0));
                    }
                    unitPrice = Math.max(0, unitPrice + addonCost);

                    const optionsKey = JSON.stringify(options || {});
                    const existingIndex = this.cart.findIndex(i =>
                        i.product_id === product.id &&
                        i.variant_id === (variant ? variant.id : null) &&
                        JSON.stringify(i.options || {}) === optionsKey &&
                        JSON.stringify(i.addons?.map(a => a.id).sort()) === JSON.stringify(addons?.map(a => a.id).sort())
                    );

                    const optionsSummary = options ? [options.temp, options.sugar, options.ice].filter(Boolean).join(' · ') : '';

                    if (existingIndex > -1) {
                        this.cart[existingIndex].quantity += 1;
                    } else {
                        this.cart.push({
                            product_id: product.id,
                            name: product.name_en,
                            variant_id: variant ? variant.id : null,
                            variant_name: variant ? variant.name_en : null,
                            addons: addons ? [...addons] : [],
                            options: options,
                            options_summary: optionsSummary,
                            unit_price: unitPrice,
                            quantity: 1,
                        });
                    }
                },

                increaseQty(idx) {
                    this.cart[idx].quantity += 1;
                },

                decreaseQty(idx) {
                    if (this.cart[idx].quantity > 1) {
                        this.cart[idx].quantity -= 1;
                    } else {
                        this.cart.splice(idx, 1);
                    }
                },

                cartItemCount() {
                    return this.cart.reduce((sum, item) => sum + Number(item.quantity || 1), 0);
                },

                removeItem(idx) {
                    this.cart.splice(idx, 1);
                },

                subtotal() {
                    return Number(this.cart.reduce((sum, item) => sum + (item.unit_price * item.quantity), 0).toFixed(2));
                },

                serviceCharge() {
                    const enabled = {{ ($business->service_charge_enabled && ($business->service_charge_rate ?? 0) > 0) ? 'true' : 'false' }};
                    const rate = {{ (float) ($business->service_charge_rate ?? 0) }};
                    if (!enabled || rate <= 0) return 0;
                    return Number((this.subtotal() * (rate / 100)).toFixed(2));
                },

                tax() {
                    const rate = {{ (float) ($business->tax_percent ?? 0) }};
                    const inclusive = {{ $business->tax_inclusive ? 'true' : 'false' }};
                    if (rate <= 0) return 0;
                    if (inclusive) {
                        return Number((this.subtotal() * (rate / (100 + rate))).toFixed(2));
                    }
                    return Number((this.subtotal() * (rate / 100)).toFixed(2));
                },

                total() {
                    const inclusive = {{ $business->tax_inclusive ? 'true' : 'false' }};
                    const svc = this.serviceCharge();
                    if (inclusive) {
                        return Number((this.subtotal() + svc).toFixed(2));
                    }
                    return Number((this.subtotal() + svc + this.tax()).toFixed(2));
                },

                totalKhr() {
                    const khr = Math.round((this.total() * exchangeRate) / 100) * 100;
                    return new Intl.NumberFormat().format(khr);
                },

                formatKhr(val) {
                    const rounded = Math.round(val / 100) * 100;
                    return new Intl.NumberFormat().format(rounded);
                },

                openPaymentModal() {
                    this.amountTendered = this.total();
                    this.showPaymentModal = true;
                },

                setTendered(val) {
                    this.amountTendered = Number(Number(val).toFixed(2));
                },

                setTenderedKhr(khrVal) {
                    this.amountTendered = Number((Number(khrVal) / exchangeRate).toFixed(2));
                },

                async submitOrder() {
                    this.isCheckingOut = true;
                    try {
                        const payload = {
                            order_type: this.orderType,
                            table_number: this.orderType === 'dine_in' ? this.selectedTable : null,
                            customer_name: this.customerName || null,
                            customer_phone: this.customerPhone || null,
                            assigned_staff_id: this.assignedStaffId || null,
                            reservation_id: this.reservationId || null,
                            scheduled_for: this.scheduledFor || null,
                            payment_method: this.paymentMethod,
                            amount_tendered: this.amountTendered,
                            items: this.cart.map(i => ({
                                product_id: i.product_id,
                                variant_id: i.variant_id,
                                addons: i.addons ? i.addons.map(a => a.id) : [],
                                options: i.options || null,
                                quantity: i.quantity,
                            })),
                        };

                        const response = await fetch("{{ route('business.pos.checkout') }}", {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            },
                            body: JSON.stringify(payload)
                        });

                        const data = await response.json();
                        if (response.ok && data.success) {
                            this.cart = [];
                            this.customerName = '';
                            this.customerPhone = '';
                            this.mobileCartOpen = false;
                            this.showPaymentModal = false;
                            if (data.receipt_url) {
                                window.open(data.receipt_url + '?print=true', '_blank', 'width=350,height=600');
                            }
                            window.sbToast?.({ type: 'success', title: 'Sale Complete', message: 'Order settled successfully and receipt opened.' });
                        } else {
                            window.sbToast?.({ type: 'error', title: 'Checkout Failed', message: data.error || 'Failed to process POS checkout.' });
                        }
                    } catch (e) {
                        window.sbToast?.({ type: 'error', title: 'Connection Error', message: 'Unable to reach POS server. Please try again.' });
                    } finally {
                        this.isCheckingOut = false;
                    }
                }
            };
        }
    </script>
</body>
</html>
