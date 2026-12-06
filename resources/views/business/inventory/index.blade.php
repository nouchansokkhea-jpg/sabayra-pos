<x-business-layout title="Inventory" heading="Inventory & Raw Materials">
<div class="space-y-6">
    <x-page-header
        title="Inventory & Raw Materials"
        description="Track raw ingredients, automatic recipe deductions, low-stock alerts, and stock adjustments."
    >
        <x-slot:actions>
            <button type="button" @click="$dispatch('open-modal', 'add-item-modal')" class="sb-btn-primary">
                <x-icon name="plus" size="sm" />
                <span>{{ __('Add Raw Material') }}</span>
            </button>
        </x-slot:actions>
    </x-page-header>

    <!-- KPI Cards Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <div class="sb-card p-5 flex items-center justify-between gap-4">
            <div>
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Total Materials') }}</span>
                <div class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1 tabular-nums">{{ $totalItems }}</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-700/70 text-slate-600 dark:text-slate-200 flex items-center justify-center shrink-0">
                <x-icon name="warehouse" size="lg" />
            </div>
        </div>

        <div class="sb-card p-5 flex items-center justify-between gap-4">
            <div>
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Low Stock Alerts') }}</span>
                <div class="text-2xl font-extrabold {{ $lowStockCount > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-white' }} mt-1 tabular-nums">
                    {{ $lowStockCount }}
                </div>
            </div>
            <div class="w-12 h-12 rounded-2xl {{ $lowStockCount > 0 ? 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400' : 'bg-slate-100 text-slate-400 dark:bg-slate-700/70 dark:text-slate-300' }} flex items-center justify-center shrink-0">
                <x-icon name="alert-triangle" size="lg" />
            </div>
        </div>

        <div class="sb-card p-5 flex items-center justify-between gap-4">
            <div>
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Total Stock Value') }}</span>
                <div class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1 font-mono tabular-nums">
                    ${{ number_format($totalInventoryValue, 2) }}
                </div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                <x-icon name="banknote" size="lg" />
            </div>
        </div>
    </div>

    <!-- Search & Filter Bar -->
    <div class="sb-card p-4 sm:p-5">
        <form method="GET" action="{{ route('business.inventory.index') }}" class="flex flex-col sm:flex-row sm:items-center gap-3">
            <div class="relative flex-1 sm:max-w-sm">
                <div class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                    <x-icon name="search" size="sm" />
                </div>
                <input type="text" name="search" value="{{ request('search') }}" aria-label="Search inventory"
                       placeholder="{{ __('Search ingredient name or SKU...') }}"
                       class="sb-input pl-10">
            </div>

            <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                <input type="checkbox" name="low_stock" value="1" {{ request('low_stock') ? 'checked' : '' }} onchange="this.form.submit()" class="rounded border-slate-300 text-brand-500 focus:ring-brand-500">
                <span>{{ __('Show Only Low Stock') }}</span>
            </label>

            <div class="flex items-center gap-2 sm:ml-auto">
                <button type="submit" class="sb-btn-primary">
                    {{ __('Filter') }}
                </button>
                @if(request()->hasAny(['search', 'low_stock']))
                    <a href="{{ route('business.inventory.index') }}" class="sb-btn-secondary">
                        {{ __('Reset') }}
                    </a>
                @endif
            </div>
        </form>
    </div>

    @if($items->isEmpty())
        <x-empty-state
            icon="warehouse"
            :title="__('No inventory items recorded')"
            :description="__('Add raw materials (e.g. Rice, Beef, Coffee Beans, Cups) to link with product recipes and track usage.')"
        >
            <button type="button" @click="$dispatch('open-modal', 'add-item-modal')" class="sb-btn-primary">
                <x-icon name="plus" size="sm" />
                <span>{{ __('Add First Item') }}</span>
            </button>
        </x-empty-state>
    @else
        <!-- Mobile Card List -->
        <div class="grid grid-cols-1 gap-3 lg:hidden">
            @foreach($items as $item)
                @php
                    $isLow = $item->current_stock <= $item->low_stock_threshold;
                    $isOut = $item->current_stock <= 0;
                @endphp
                <div class="sb-card p-4 space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="font-bold text-sm text-slate-900 dark:text-white truncate">{{ $item->name_en }}</h3>
                            @if($item->name_km)
                                <p class="text-xs text-slate-500 dark:text-slate-400 font-khmer truncate">{{ $item->name_km }}</p>
                            @endif
                            <p class="text-[11px] font-mono text-slate-400 mt-0.5">SKU: {{ $item->sku ?? '-' }}</p>
                        </div>
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold font-mono shrink-0 {{ $isOut ? 'bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30' : ($isLow ? 'bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30' : 'bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30') }}">
                            @if($isLow) <x-icon name="alert-triangle" size="xs" /> @endif
                            {{ (float)$item->current_stock }} {{ $item->unit }}
                        </span>
                    </div>

                    <div class="grid grid-cols-3 gap-2 text-xs bg-slate-50 dark:bg-slate-900/60 rounded-xl p-2.5 border border-slate-200/70 dark:border-slate-700/60">
                        <div>
                            <span class="text-[10px] uppercase text-slate-400 block">Alert Level</span>
                            <span class="font-mono font-semibold text-slate-700 dark:text-slate-200">{{ (float)$item->low_stock_threshold }} {{ $item->unit }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] uppercase text-slate-400 block">Unit Cost</span>
                            <span class="font-mono font-semibold text-slate-700 dark:text-slate-200">${{ number_format($item->unit_cost, 2) }}</span>
                        </div>
                        <div class="text-right">
                            <span class="text-[10px] uppercase text-slate-400 block">Value</span>
                            <span class="font-mono font-bold text-slate-900 dark:text-white">${{ number_format($item->current_stock * $item->unit_cost, 2) }}</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pt-2 border-t border-slate-100 dark:border-slate-700/70">
                        <button type="button" @click="$dispatch('open-modal', 'adjust-modal-{{ $item->id }}')"
                                class="flex-1 inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                            <x-icon name="sliders" size="xs" />
                            <span>{{ __('Adjust Stock') }}</span>
                        </button>
                        <form method="POST" action="{{ route('business.inventory.destroy', $item) }}"
                              onsubmit="return confirm(@js('Delete ' . $item->name_en . ' from inventory?'))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" aria-label="Delete {{ $item->name_en }}" class="p-2 rounded-xl border border-rose-200 dark:border-rose-800/60 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition">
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
                <table class="w-full text-left text-sm text-slate-700 dark:text-slate-200">
                    <thead class="bg-slate-50 dark:bg-slate-900/60 border-b border-slate-200 dark:border-slate-700/70">
                        <tr>
                            <th class="sb-th">{{ __('Ingredient / Item') }}</th>
                            <th class="sb-th">{{ __('SKU') }}</th>
                            <th class="sb-th">{{ __('Current Stock') }}</th>
                            <th class="sb-th">{{ __('Alert Threshold') }}</th>
                            <th class="sb-th">{{ __('Unit Cost') }}</th>
                            <th class="sb-th">{{ __('Stock Value') }}</th>
                            <th class="sb-th text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        @foreach($items as $item)
                            @php
                                $isLow = $item->current_stock <= $item->low_stock_threshold;
                                $isOut = $item->current_stock <= 0;
                            @endphp
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-700/30 transition">
                                <td class="sb-td">
                                    <div class="font-semibold text-slate-900 dark:text-white">{{ $item->name_en }}</div>
                                    @if($item->name_km)
                                        <div class="text-xs text-slate-500 dark:text-slate-400 font-khmer">{{ $item->name_km }}</div>
                                    @endif
                                </td>
                                <td class="sb-td font-mono text-xs text-slate-500 dark:text-slate-400">
                                    {{ $item->sku ?? '-' }}
                                </td>
                                <td class="sb-td">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold font-mono {{ $isOut ? 'bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30' : ($isLow ? 'bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30' : 'bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30') }}">
                                        @if($isLow) <x-icon name="alert-triangle" size="xs" /> @endif
                                        {{ (float)$item->current_stock }} {{ $item->unit }}
                                    </span>
                                </td>
                                <td class="sb-td font-mono text-xs text-slate-600 dark:text-slate-300">
                                    {{ (float)$item->low_stock_threshold }} {{ $item->unit }}
                                </td>
                                <td class="sb-td font-mono text-xs text-slate-800 dark:text-slate-200 font-semibold">
                                    ${{ number_format($item->unit_cost, 2) }}
                                </td>
                                <td class="sb-td font-mono font-bold text-xs text-slate-900 dark:text-white tabular-nums">
                                    ${{ number_format($item->current_stock * $item->unit_cost, 2) }}
                                </td>
                                <td class="sb-td text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <button type="button"
                                                @click="$dispatch('open-modal', 'adjust-modal-{{ $item->id }}')"
                                                class="inline-flex items-center gap-1 px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-800 dark:bg-slate-700 dark:text-slate-200 dark:hover:bg-slate-600 rounded-xl text-xs font-semibold transition">
                                            <x-icon name="sliders" size="xs" />
                                            <span>{{ __('Adjust') }}</span>
                                        </button>

                                        <form method="POST" action="{{ route('business.inventory.destroy', $item) }}" class="inline-block"
                                              onsubmit="return confirm(@js('Delete ' . $item->name_en . ' from inventory?'))">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 text-xs font-semibold text-rose-600 hover:text-rose-700 dark:text-rose-400 rounded-xl hover:bg-rose-50 dark:hover:bg-rose-950/30 transition">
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

            @if($items->hasPages())
                <div class="p-4 border-t border-slate-100 dark:border-slate-700/70">
                    {{ $items->links() }}
                </div>
            @endif
        </div>

        @if($items->hasPages())
            <div class="lg:hidden">
                {{ $items->links() }}
            </div>
        @endif

        <!-- Adjust Stock Modals (rendered once per item for both mobile & desktop) -->
        @foreach($items as $item)
            <x-modal name="adjust-modal-{{ $item->id }}" :show="false" focusable>
                <form method="POST" action="{{ route('business.inventory.adjust-stock', $item) }}" class="p-6 text-left">
                    @csrf
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white pb-3 border-b border-slate-100 dark:border-slate-700">
                        {{ __('Adjust Stock') }}: {{ $item->name_en }}
                    </h3>
                    <div class="space-y-4 py-4">
                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/70 dark:border-slate-700 flex items-center justify-between">
                            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase">{{ __('Current Stock') }}</span>
                            <span class="text-base font-bold font-mono text-slate-900 dark:text-white">{{ (float)$item->current_stock }} {{ $item->unit }}</span>
                        </div>

                        <div>
                            <label for="adj_type_{{ $item->id }}" class="sb-label">{{ __('Movement Type') }} <span class="text-rose-500">*</span></label>
                            <select id="adj_type_{{ $item->id }}" name="type" class="sb-select">
                                <option value="in">Stock In / Restock (+)</option>
                                <option value="out">Stock Out (-)</option>
                                <option value="waste">Waste / Spoilage (-)</option>
                                <option value="adjustment">Recount (Set Exact Balance)</option>
                            </select>
                        </div>

                        <div>
                            <label for="adj_qty_{{ $item->id }}" class="sb-label">{{ __('Quantity') }} ({{ $item->unit }}) <span class="text-rose-500">*</span></label>
                            <input id="adj_qty_{{ $item->id }}" type="number" step="0.001" min="0.001" name="quantity" required class="sb-input font-mono font-bold">
                        </div>

                        <div>
                            <label for="adj_reason_{{ $item->id }}" class="sb-label">{{ __('Reason / Note') }}</label>
                            <input id="adj_reason_{{ $item->id }}" type="text" name="reason" placeholder="e.g. Weekly supermarket purchase" class="sb-input">
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-700">
                        <button type="button" @click="$dispatch('close')" class="sb-btn-secondary">Cancel</button>
                        <button type="submit" class="sb-btn-primary">Save Adjustment</button>
                    </div>
                </form>
            </x-modal>
        @endforeach
    @endif

    <!-- Recent Stock Movements Audit Trail -->
    @if($recentMovements->isNotEmpty())
        <x-card :title="__('Recent Stock Movements Audit Log')">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700 dark:text-slate-200">
                    <thead class="text-slate-500 dark:text-slate-400 font-bold uppercase border-b border-slate-100 dark:border-slate-700">
                        <tr>
                            <th class="py-2.5 pr-4">{{ __('Date/Time') }}</th>
                            <th class="py-2.5 pr-4">{{ __('Item') }}</th>
                            <th class="py-2.5 pr-4">{{ __('Type') }}</th>
                            <th class="py-2.5 pr-4">{{ __('Quantity Changed') }}</th>
                            <th class="py-2.5 pr-4">{{ __('Balance After') }}</th>
                            <th class="py-2.5">{{ __('Reason / Reference') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60 font-medium">
                        @foreach($recentMovements as $mov)
                            <tr>
                                <td class="py-3 pr-4 text-slate-500 dark:text-slate-400 font-mono whitespace-nowrap">{{ $mov->created_at->format('d/m/Y H:i') }}</td>
                                <td class="py-3 pr-4 font-semibold text-slate-900 dark:text-white">{{ $mov->inventoryItem?->name_en }}</td>
                                <td class="py-3 pr-4">
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-bold uppercase {{ $mov->quantity > 0 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300' }}">
                                        {{ str_replace('_', ' ', $mov->type) }}
                                    </span>
                                </td>
                                <td class="py-3 pr-4 font-mono font-bold {{ $mov->quantity > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                    {{ $mov->quantity > 0 ? '+' : '' }}{{ (float)$mov->quantity }}
                                </td>
                                <td class="py-3 pr-4 font-mono font-bold text-slate-900 dark:text-white">{{ (float)$mov->balance_after }}</td>
                                <td class="py-3 text-slate-600 dark:text-slate-300">{{ $mov->reason ?? $mov->reference_id ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    @endif
</div>

<!-- Modal: Add Raw Material -->
<x-modal name="add-item-modal" :show="false" focusable>
    <form method="POST" action="{{ route('business.inventory.store') }}" class="p-6">
        @csrf
        <h3 class="text-lg font-bold text-slate-900 dark:text-white pb-3 border-b border-slate-100 dark:border-slate-700">
            {{ __('Add New Raw Material / Ingredient') }}
        </h3>

        <div class="space-y-4 py-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="name_en" :value="__('Name (English) *')" />
                    <x-text-input id="name_en" name="name_en" type="text" :value="old('name_en')" placeholder="e.g. Jasmine Rice" required />
                    <x-input-error :messages="$errors->get('name_en')" />
                </div>
                <div>
                    <x-input-label for="name_km" :value="__('Name (Khmer)')" />
                    <x-text-input id="name_km" name="name_km" type="text" :value="old('name_km')" class="font-khmer" placeholder="e.g. អង្ករផ្កាម្លិះ" />
                    <x-input-error :messages="$errors->get('name_km')" />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="sku" :value="__('SKU / Code')" />
                    <x-text-input id="sku" name="sku" type="text" :value="old('sku')" class="font-mono" placeholder="e.g. RAW-RIC-01" />
                    <x-input-error :messages="$errors->get('sku')" />
                </div>
                <div>
                    <x-input-label for="unit" :value="__('Unit of Measure *')" />
                    <x-select id="unit" name="unit" required>
                        <option value="kg">kg (Kilogram)</option>
                        <option value="g">g (Gram)</option>
                        <option value="liter">liter</option>
                        <option value="ml">ml (Milliliter)</option>
                        <option value="piece">piece</option>
                        <option value="can">can</option>
                        <option value="bottle">bottle</option>
                    </x-select>
                    <x-input-error :messages="$errors->get('unit')" />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <x-input-label for="current_stock" :value="__('Opening Stock *')" />
                    <x-text-input id="current_stock" name="current_stock" type="number" step="0.001" min="0" :value="old('current_stock', 10)" class="font-mono" required />
                    <x-input-error :messages="$errors->get('current_stock')" />
                </div>
                <div>
                    <x-input-label for="low_stock_threshold" :value="__('Alert Level *')" />
                    <x-text-input id="low_stock_threshold" name="low_stock_threshold" type="number" step="0.001" min="0" :value="old('low_stock_threshold', 5)" class="font-mono" required />
                    <x-input-error :messages="$errors->get('low_stock_threshold')" />
                </div>
                <div>
                    <x-input-label for="unit_cost" :value="__('Cost per Unit ($) *')" />
                    <x-text-input id="unit_cost" name="unit_cost" type="number" step="0.0001" min="0" :value="old('unit_cost', '1.00')" class="font-mono" required />
                    <x-input-error :messages="$errors->get('unit_cost')" />
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-700">
            <button type="button" @click="$dispatch('close')" class="sb-btn-secondary">Cancel</button>
            <button type="submit" class="sb-btn-primary">Create Raw Material</button>
        </div>
    </form>
</x-modal>
</x-business-layout>
