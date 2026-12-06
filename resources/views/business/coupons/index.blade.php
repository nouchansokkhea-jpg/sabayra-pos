<x-business-layout title="Coupons & Discounts" heading="Coupons & Discount Vouchers">
<div class="space-y-6" x-data="{ addCoupon: false }" @keydown.escape.window="addCoupon = false">
    <x-page-header
        title="Promotional Codes & Vouchers"
        description="Offer percentage or fixed dollar discounts during marketing campaigns."
    >
        <x-slot:actions>
            <button type="button" @click="addCoupon = true" class="sb-btn-primary">
                <x-icon name="plus" size="sm" />
                <span>Create Coupon</span>
            </button>
        </x-slot:actions>
    </x-page-header>

    @if ($coupons->isEmpty())
        <x-empty-state
            icon="ticket"
            title="No active promotional coupons"
            description="Create discount codes like WELCOME10 or LUNCH20 to share on Facebook, Instagram, or Telegram."
        >
            <button type="button" @click="addCoupon = true" class="sb-btn-primary">
                <x-icon name="plus" size="sm" />
                <span>Create First Coupon</span>
            </button>
        </x-empty-state>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($coupons as $coup)
                <div class="sb-card p-5 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="text-base font-extrabold font-mono text-brand-600 dark:text-brand-400 bg-brand-50 dark:bg-brand-500/15 px-3 py-1 rounded-xl border border-brand-200 dark:border-brand-500/30 truncate">
                                {{ $coup->code }}
                            </span>
                            <button type="button" title="Copy coupon code" aria-label="Copy {{ $coup->code }}"
                                    @click='navigator.clipboard.writeText(@json($coup->code)); window.sbToast?.({ type: "success", message: "Copied code " + @json($coup->code) })'
                                    class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-700 transition">
                                <x-icon name="copy" size="xs" />
                            </button>
                        </div>
                        <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full shrink-0 {{ $coup->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30' : 'bg-slate-100 text-slate-500 dark:bg-slate-700 dark:text-slate-300' }}">
                            {{ $coup->is_active ? 'ACTIVE' : 'INACTIVE' }}
                        </span>
                    </div>

                    <div class="text-xs text-slate-500 dark:text-slate-400 space-y-1">
                        <p class="font-bold text-sm text-slate-900 dark:text-white">
                            Discount: {{ $coup->discount_type === 'percentage' ? (float) $coup->discount_value . '% OFF' : '$' . number_format($coup->discount_value, 2) . ' OFF' }}
                        </p>
                        <p>Min Order: <span class="font-mono">${{ number_format($coup->min_order_amount, 2) }}</span> &middot; Used: <strong class="text-slate-700 dark:text-slate-200">{{ $coup->used_count }}</strong> times</p>
                        @if ($coup->expires_at)
                            <p class="text-[11px]">Expires: {{ $coup->expires_at->format('M d, Y') }}</p>
                        @endif
                    </div>

                    <div class="pt-3 border-t border-slate-100 dark:border-slate-700/70 flex items-center justify-between text-xs">
                        <form method="POST" action="{{ route('business.coupons.toggle', $coup) }}">
                            @csrf
                            <button type="submit" class="font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400">
                                {{ $coup->is_active ? 'Pause Coupon' : 'Activate Coupon' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('business.coupons.destroy', $coup) }}"
                              onsubmit="return confirm(@js('Delete promotional code ' . $coup->code . '?'))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="font-semibold text-rose-600 hover:text-rose-700 dark:text-rose-400">Delete</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Create Coupon Modal -->
    <div x-show="addCoupon" x-cloak role="dialog" aria-modal="true" aria-label="Create Coupon Code"
         class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center bg-slate-950/75 backdrop-blur-xs p-3 sm:p-4">
        <div @click.outside="addCoupon = false" class="bg-white dark:bg-slate-800 rounded-3xl max-w-sm w-full max-h-[92dvh] overflow-y-auto p-6 border border-slate-200 dark:border-slate-700 shadow-2xl">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-700">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Create Coupon Code</h3>
                <button type="button" @click="addCoupon = false" aria-label="Close modal" class="p-1 text-slate-400 hover:text-slate-700 dark:hover:text-white rounded-lg">
                    <x-icon name="x" size="md" />
                </button>
            </div>

            <form method="POST" action="{{ route('business.coupons.store') }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label for="coup_code" class="sb-label">Coupon Code <span class="text-rose-500">*</span></label>
                    <input id="coup_code" type="text" name="code" required placeholder="e.g. WELCOME10" class="sb-input font-mono font-bold uppercase" />
                    <x-input-error :messages="$errors->get('code')" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="coup_type" class="sb-label">Type</label>
                        <select id="coup_type" name="discount_type" class="sb-select">
                            <option value="percentage">Percentage (%)</option>
                            <option value="fixed">Fixed Dollar ($)</option>
                        </select>
                    </div>
                    <div>
                        <label for="coup_val" class="sb-label">Value <span class="text-rose-500">*</span></label>
                        <input id="coup_val" type="number" step="0.01" name="discount_value" value="10.00" required class="sb-input font-mono font-bold" />
                    </div>
                </div>
                <div>
                    <label for="coup_min" class="sb-label">Minimum Order ($)</label>
                    <input id="coup_min" type="number" step="0.01" name="min_order_amount" value="5.00" class="sb-input font-mono" />
                </div>

                <div class="pt-3 border-t border-slate-100 dark:border-slate-700 flex justify-end gap-2.5">
                    <button type="button" @click="addCoupon = false" class="sb-btn-secondary">Cancel</button>
                    <button type="submit" class="sb-btn-primary">Publish Coupon</button>
                </div>
            </form>
        </div>
    </div>
</div>
</x-business-layout>
