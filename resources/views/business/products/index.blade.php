<x-business-layout :title="$terminology['catalog'] ?? 'Products'" :heading="$terminology['catalog'] ?? 'Product Catalog'">
<div class="space-y-6">
    @php $itemLabel = $terminology['item_singular'] ?? 'Product'; @endphp

    <x-page-header
        :title="$terminology['catalog'] ?? 'Product Catalog'"
        description="Manage pricing in USD & KHR, bilingual names, inventory alerts, and product options."
    >
        <x-slot:actions>
            @if ($catalogFeatures['bulk_import'] ?? false)
                <a href="{{ route('business.products.import') }}" class="sb-btn-secondary">
                    <x-icon name="upload" size="sm" />
                    <span>Bulk CSV / Barcode Import</span>
                </a>
            @endif
            <a href="{{ route('business.products.create') }}" class="sb-btn-primary">
                <x-icon name="plus" size="sm" />
                <span>Add {{ $itemLabel }}</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <!-- Search & Filter Bar -->
    <div class="sb-card p-4 sm:p-5 space-y-3.5">
        <form method="GET" action="{{ route('business.products.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-12">
            <div class="sm:col-span-6 relative">
                <div class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                    <x-icon name="search" size="sm" />
                </div>
                <input type="text" name="search" value="{{ request('search') }}"
                       aria-label="Search catalog"
                       placeholder="{{ ($catalogFeatures['barcode'] ?? false) ? 'Search by name, SKU, barcode, or brand...' : 'Search ' . strtolower($terminology['catalog'] ?? 'products') . ' by name or SKU...' }}"
                       class="sb-input pl-10">
            </div>

            <div class="sm:col-span-4">
                <select name="category_id" aria-label="Filter by category" class="sb-select">
                    <option value="">All Categories</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') === $cat->id ? 'selected' : '' }}>
                            {{ $cat->name_en }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2 flex gap-2">
                <button type="submit" class="sb-btn-primary w-full">
                    <span>Filter</span>
                </button>
                @if (request('search') || request('category_id') || request('filter'))
                    <a href="{{ route('business.products.index') }}" title="Reset filters" aria-label="Reset filters" class="sb-btn-secondary px-3 shrink-0">
                        <x-icon name="x" size="sm" />
                    </a>
                @endif
            </div>
        </form>

        <div class="flex flex-wrap items-center gap-2 pt-1 text-xs">
            <a href="{{ route('business.products.index') }}"
               class="px-3 py-1.5 rounded-xl font-semibold transition {{ !request('filter') ? 'bg-brand-500 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-700' }}">
                All Items
            </a>
            @if ($catalogFeatures['inventory'] ?? false)
                <a href="{{ route('business.products.index', ['filter' => 'low_stock']) }}"
                   class="px-3 py-1.5 rounded-xl font-semibold transition {{ request('filter') === 'low_stock' ? 'bg-rose-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-rose-50 hover:text-rose-700 dark:bg-slate-900 dark:text-slate-300' }}">
                    Low Stock Alerts
                </a>
            @endif
            @if ($catalogFeatures['expiry_tracking'] ?? false)
                <a href="{{ route('business.products.index', ['filter' => 'expiring_soon']) }}"
                   class="px-3 py-1.5 rounded-xl font-semibold transition {{ request('filter') === 'expiring_soon' ? 'bg-amber-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-amber-50 hover:text-amber-700 dark:bg-slate-900 dark:text-slate-300' }}">
                    Expiring Within 30d
                </a>
            @endif
        </div>
    </div>

    @if ($products->isEmpty())
        <x-empty-state
            icon="package"
            :title="'No ' . strtolower($terminology['catalog'] ?? 'products') . ' found'"
            :description="request('search') || request('category_id') || request('filter') ? 'Try adjusting your search query or clearing your active filters.' : 'Start building your catalog so customers can browse and order via your storefront and Touch POS.'"
        >
            @if (request('search') || request('category_id') || request('filter'))
                <a href="{{ route('business.products.index') }}" class="sb-btn-secondary">Reset Filters</a>
            @endif
            <a href="{{ route('business.products.create') }}" class="sb-btn-primary">
                <x-icon name="plus" size="sm" />
                <span>Add {{ $itemLabel }}</span>
            </a>
        </x-empty-state>
    @else
        <!-- Mobile Cards -->
        <div class="grid grid-cols-1 gap-3 lg:hidden">
            @foreach ($products as $prod)
                <div class="sb-card p-4 space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            @if ($prod->primary_image_url)
                                <img src="{{ $prod->primary_image_url }}" alt="{{ $prod->name_en }}" class="w-12 h-12 rounded-xl object-cover shrink-0 border border-slate-200 dark:border-slate-700">
                            @else
                                <div class="w-12 h-12 rounded-xl bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 flex items-center justify-center font-bold text-slate-400 shrink-0">
                                    {{ strtoupper(substr($prod->name_en, 0, 1)) }}
                                </div>
                            @endif
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <h3 class="font-bold text-sm text-slate-900 dark:text-white truncate">{{ $prod->name_en }}</h3>
                                    @if ($prod->is_featured)
                                        <span class="px-1.5 py-0.5 rounded bg-brand-50 text-brand-700 border border-brand-200 dark:bg-brand-500/20 dark:text-brand-300 dark:border-brand-500/30 text-[10px] font-bold">Featured</span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-500 dark:text-slate-400 font-khmer truncate">{{ $prod->name_km ?: '—' }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $prod->category->name_en ?? 'Uncategorized' }}</p>
                            </div>
                        </div>
                        <x-badge :color="$prod->is_available ? 'green' : 'red'">
                            {{ $prod->is_available ? 'Available' : 'Unavailable' }}
                        </x-badge>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-xs">
                        <div>
                            <x-khr-price :usd="$prod->effective_price" />
                            @if ($prod->discount_price && $prod->discount_price < $prod->base_price)
                                <span class="ml-1.5 text-[11px] text-slate-400 line-through">${{ number_format($prod->base_price, 2) }}</span>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-[11px]">
                            @if ($prod->variants->count() > 0)
                                <span class="px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-900 text-slate-600 dark:text-slate-300 font-medium">{{ $prod->variants->count() }} options</span>
                            @endif
                            @if ($prod->track_inventory)
                                <span class="px-2 py-0.5 rounded-lg font-semibold {{ $prod->stock_quantity <= $prod->low_stock_threshold ? 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300' : 'bg-slate-100 text-slate-700 dark:bg-slate-900 dark:text-slate-300' }}">
                                    {{ $prod->stock_quantity }} {{ $prod->unit }}
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pt-2 border-t border-slate-100 dark:border-slate-700/70">
                        <a href="{{ route('business.products.edit', $prod) }}"
                           class="flex-1 inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                            <x-icon name="pencil" size="xs" />
                            <span>Edit</span>
                        </a>
                        <form method="POST" action="{{ route('business.products.toggle-availability', $prod) }}" class="flex-1">
                            @csrf
                            <button type="submit" class="w-full py-2 px-3 rounded-xl border text-xs font-semibold transition {{ $prod->is_available ? 'border-amber-200 text-amber-700 bg-amber-50 hover:bg-amber-100 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300' : 'border-emerald-200 text-emerald-700 bg-emerald-50 hover:bg-emerald-100 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300' }}">
                                {{ $prod->is_available ? 'Disable' : 'Enable' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('business.products.destroy', $prod) }}"
                              onsubmit="return confirm(@js('Are you sure you want to delete this item from your catalog?'))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" aria-label="Delete {{ $prod->name_en }}" class="p-2 rounded-xl border border-rose-200 dark:border-rose-800/60 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition">
                                <x-icon name="trash-2" size="sm" />
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Desktop Table -->
        <div class="hidden lg:block sb-table-wrap">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700/70">
                    <thead class="bg-slate-50 dark:bg-slate-900/60">
                        <tr>
                            <th class="sb-th">Product</th>
                            <th class="sb-th">Category</th>
                            <th class="sb-th">Price (USD / KHR)</th>
                            <th class="sb-th text-center">Variants</th>
                            <th class="sb-th">Stock</th>
                            <th class="sb-th">Status</th>
                            <th class="sb-th text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        @foreach ($products as $prod)
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-700/30 transition">
                                <td class="sb-td">
                                    <div class="flex items-center gap-3">
                                        @if ($prod->primary_image_url)
                                            <img src="{{ $prod->primary_image_url }}" alt="{{ $prod->name_en }}" class="w-10 h-10 rounded-xl object-cover shrink-0 border border-slate-200 dark:border-slate-700">
                                        @else
                                            <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 flex items-center justify-center font-bold text-slate-400 shrink-0">
                                                {{ strtoupper(substr($prod->name_en, 0, 1)) }}
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2">
                                                <p class="font-semibold text-slate-900 dark:text-white truncate max-w-[240px]">{{ $prod->name_en }}</p>
                                                @if ($prod->is_featured)
                                                    <span class="px-1.5 py-0.5 rounded bg-brand-50 text-brand-700 border border-brand-200 dark:bg-brand-500/20 dark:text-brand-300 dark:border-brand-500/30 text-[10px] font-bold shrink-0">Featured</span>
                                                @endif
                                            </div>
                                            <p class="text-xs text-slate-500 dark:text-slate-400 font-khmer truncate">{{ $prod->name_km ?? '—' }}</p>
                                            <div class="flex flex-wrap items-center gap-1.5 text-[11px] text-slate-400 font-mono mt-0.5">
                                                <span>SKU: {{ $prod->sku ?? 'N/A' }}</span>
                                                @if ($prod->barcode)
                                                    <span>&middot; Barcode: {{ $prod->barcode }}</span>
                                                @endif
                                                @if ($prod->brand)
                                                    <span class="font-sans font-semibold text-brand-600 dark:text-brand-400">&middot; {{ $prod->brand }}</span>
                                                @endif
                                                @if ($prod->duration_minutes)
                                                    <span class="font-sans font-semibold text-sky-600 dark:text-sky-400">&middot; {{ $prod->duration_minutes }}m</span>
                                                @endif
                                                @if ($prod->expiry_date)
                                                    <span class="font-sans font-semibold text-amber-600 dark:text-amber-400">&middot; Exp: {{ $prod->expiry_date->format('Y-m-d') }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="sb-td text-slate-700 dark:text-slate-300 font-medium">
                                    {{ $prod->category->name_en ?? 'Uncategorized' }}
                                </td>
                                <td class="sb-td">
                                    <x-khr-price :usd="$prod->effective_price" />
                                    @if ($prod->discount_price && $prod->discount_price < $prod->base_price)
                                        <p class="text-[11px] text-slate-400 line-through font-mono">${{ number_format($prod->base_price, 2) }}</p>
                                    @endif
                                </td>
                                <td class="sb-td text-center">
                                    @if ($prod->variants->count() > 0)
                                        <span class="px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-900 text-slate-700 dark:text-slate-300 text-xs font-medium">{{ $prod->variants->count() }} options</span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="sb-td">
                                    @if ($prod->track_inventory)
                                        <span class="font-semibold tabular-nums {{ $prod->stock_quantity <= $prod->low_stock_threshold ? 'text-rose-600 dark:text-rose-400' : 'text-slate-800 dark:text-slate-200' }}">
                                            {{ $prod->stock_quantity }} {{ $prod->unit }}
                                        </span>
                                    @else
                                        <span class="text-slate-400 text-xs">Unlimited</span>
                                    @endif
                                </td>
                                <td class="sb-td">
                                    <x-badge :color="$prod->is_available ? 'green' : 'red'">
                                        {{ $prod->is_available ? 'Available' : 'Unavailable' }}
                                    </x-badge>
                                </td>
                                <td class="sb-td text-right">
                                    <div class="inline-flex items-center justify-end gap-3">
                                        <a href="{{ route('business.products.edit', $prod) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400">
                                            <x-icon name="pencil" size="xs" />
                                            <span>Edit</span>
                                        </a>
                                        <form method="POST" action="{{ route('business.products.toggle-availability', $prod) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="text-xs font-semibold {{ $prod->is_available ? 'text-amber-600 hover:text-amber-700 dark:text-amber-400' : 'text-emerald-600 hover:text-emerald-700 dark:text-emerald-400' }}">
                                                {{ $prod->is_available ? 'Disable' : 'Enable' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('business.products.destroy', $prod) }}" class="inline"
                                              onsubmit="return confirm(@js('Are you sure you want to delete this item from your catalog?'))">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-700 dark:text-rose-400">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($products->hasPages())
                <div class="px-6 py-4 border-t border-slate-100 dark:border-slate-700/70">
                    {{ $products->links() }}
                </div>
            @endif
        </div>

        @if ($products->hasPages())
            <div class="lg:hidden">
                {{ $products->links() }}
            </div>
        @endif
    @endif
</div>
</x-business-layout>
