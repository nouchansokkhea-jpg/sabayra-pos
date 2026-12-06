<x-business-layout title="Delivery Zones" heading="Delivery Zones & Rates">
<div class="space-y-6" x-data="{ addZone: false }" @keydown.escape.window="addZone = false">
    <x-page-header
        title="Delivery Areas, Fees & Minimums"
        description="Configure district delivery fees, estimated arrival windows, and free delivery order thresholds."
    >
        <x-slot:actions>
            <button type="button" @click="addZone = true" class="sb-btn-primary">
                <x-icon name="plus" size="sm" />
                <span>Add Delivery Zone</span>
            </button>
        </x-slot:actions>
    </x-page-header>

    @if ($zones->isEmpty())
        <x-empty-state
            icon="map-pin"
            title="No delivery zones defined yet"
            description="Add district or neighborhood rates so online customers see accurate delivery fees at checkout."
        >
            <button type="button" @click="addZone = true" class="sb-btn-primary">
                <x-icon name="plus" size="sm" />
                <span>Add First Zone</span>
            </button>
        </x-empty-state>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($zones as $zone)
                <div class="sb-card p-5 space-y-3.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-8 h-8 rounded-xl bg-brand-50 dark:bg-brand-500/15 text-brand-600 dark:text-brand-400 flex items-center justify-center shrink-0">
                                <x-icon name="map-pin" size="sm" />
                            </span>
                            <h4 class="text-sm font-bold text-slate-900 dark:text-white truncate">{{ $zone->zone_name }}</h4>
                        </div>
                        <span class="text-sm font-extrabold text-emerald-600 dark:text-emerald-400 font-mono shrink-0">${{ number_format($zone->delivery_fee, 2) }}</span>
                    </div>

                    <div class="text-xs text-slate-500 dark:text-slate-400 space-y-1.5 bg-slate-50 dark:bg-slate-900/50 p-3 rounded-xl border border-slate-200/70 dark:border-slate-700/60">
                        <div class="flex justify-between">
                            <span>Min Order</span>
                            <strong class="text-slate-900 dark:text-white font-mono">${{ number_format($zone->min_order_amount, 2) }}</strong>
                        </div>
                        <div class="flex justify-between">
                            <span>Est. Delivery Time</span>
                            <strong class="text-slate-900 dark:text-white">{{ $zone->estimated_delivery_minutes }} mins</strong>
                        </div>
                        <div class="flex justify-between">
                            <span>Free Delivery Above</span>
                            <strong class="text-purple-600 dark:text-purple-400 font-mono">{{ $zone->free_delivery_threshold ? '$' . number_format($zone->free_delivery_threshold, 2) : 'None' }}</strong>
                        </div>
                    </div>

                    <div class="pt-2 border-t border-slate-100 dark:border-slate-700/70 flex justify-end">
                        <form method="POST" action="{{ route('business.delivery-zones.destroy', $zone) }}"
                              onsubmit="return confirm(@js('Delete delivery zone ' . $zone->zone_name . '?'))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center gap-1 text-xs font-semibold text-rose-600 hover:text-rose-700 dark:text-rose-400">
                                <x-icon name="trash-2" size="xs" />
                                <span>Delete</span>
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Add Zone Modal -->
    <div x-show="addZone" x-cloak role="dialog" aria-modal="true" aria-label="Add Delivery Zone"
         class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center bg-slate-950/75 backdrop-blur-xs p-3 sm:p-4">
        <div @click.outside="addZone = false" class="bg-white dark:bg-slate-800 rounded-3xl max-w-sm w-full max-h-[92dvh] overflow-y-auto p-6 border border-slate-200 dark:border-slate-700 shadow-2xl">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-700">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Add Delivery Zone</h3>
                <button type="button" @click="addZone = false" aria-label="Close modal" class="p-1 text-slate-400 hover:text-slate-700 dark:hover:text-white">
                    <x-icon name="x" size="md" />
                </button>
            </div>

            <form method="POST" action="{{ route('business.delivery-zones.store') }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label for="dz_name" class="sb-label">Zone Name <span class="text-rose-500">*</span></label>
                    <input id="dz_name" type="text" name="zone_name" required placeholder="e.g. BKK1 & Chamkarmon" class="sb-input" />
                    <x-input-error :messages="$errors->get('zone_name')" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="dz_fee" class="sb-label">Delivery Fee ($)</label>
                        <input id="dz_fee" type="number" step="0.01" min="0" name="delivery_fee" value="1.50" required class="sb-input font-mono font-bold" />
                    </div>
                    <div>
                        <label for="dz_min" class="sb-label">Min Order ($)</label>
                        <input id="dz_min" type="number" step="0.01" min="0" name="min_order_amount" value="5.00" required class="sb-input font-mono font-bold" />
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="dz_free" class="sb-label">Free At ($)</label>
                        <input id="dz_free" type="number" step="0.01" min="0" name="free_delivery_threshold" placeholder="e.g. 25.00" class="sb-input font-mono" />
                    </div>
                    <div>
                        <label for="dz_mins" class="sb-label">Est. Minutes</label>
                        <input id="dz_mins" type="number" min="5" name="estimated_delivery_minutes" value="30" required class="sb-input font-mono" />
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 dark:border-slate-700 flex justify-end gap-2.5">
                    <button type="button" @click="addZone = false" class="sb-btn-secondary">Cancel</button>
                    <button type="submit" class="sb-btn-primary">Save Zone</button>
                </div>
            </form>
        </div>
    </div>
</div>
</x-business-layout>
