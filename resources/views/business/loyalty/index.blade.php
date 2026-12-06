<x-business-layout title="Loyalty Program" heading="Customer Loyalty & Rewards">
<div class="space-y-6">
    <x-page-header
        title="Customer Loyalty & Rewards"
        description="Configure how regular shoppers earn and redeem reward points on every purchase."
    />

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Program Settings -->
        <x-card title="Loyalty Rules & Earning Rate">
            <form method="POST" action="{{ route('business.loyalty.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="loy_earn" class="sb-label">Points Earned Per $1 Spent</label>
                    <input id="loy_earn" type="number" name="points_per_dollar" value="{{ old('points_per_dollar', $settings['points_per_dollar']) }}" min="1" max="1000" class="sb-input font-mono font-bold" />
                    <x-input-error :messages="$errors->get('points_per_dollar')" />
                </div>

                <div>
                    <label for="loy_redeem" class="sb-label">Points Required For $1 Discount</label>
                    <input id="loy_redeem" type="number" name="redemption_rate" value="{{ old('redemption_rate', $settings['redemption_rate']) }}" min="10" max="10000" class="sb-input font-mono font-bold" />
                    <x-input-error :messages="$errors->get('redemption_rate')" />
                </div>

                <label class="flex items-center gap-2.5 pt-2 cursor-pointer text-sm">
                    <input type="checkbox" name="is_enabled" value="1" {{ $settings['is_enabled'] ? 'checked' : '' }} class="rounded border-slate-300 text-brand-500 focus:ring-brand-500" />
                    <span class="font-medium text-slate-900 dark:text-white">Enable Loyalty Program on Digital Checkout</span>
                </label>

                <button type="submit" class="sb-btn-primary w-full">
                    <x-icon name="check" size="sm" />
                    <span>Save Loyalty Rules</span>
                </button>
            </form>
        </x-card>

        <!-- Leaderboard -->
        <div class="lg:col-span-2 sb-card p-6">
            <h4 class="text-sm font-bold text-slate-900 dark:text-white mb-4 pb-3 border-b border-slate-100 dark:border-slate-700/70">Top Loyalty Point Holders</h4>

            @if ($topMembers->isEmpty())
                <x-empty-state icon="award" title="No loyalty point holders yet" description="Customers earn points automatically when their phone number is attached at checkout." />
            @else
                <div class="divide-y divide-slate-100 dark:divide-slate-700/60">
                    @foreach ($topMembers as $mem)
                        <div class="py-3 flex items-center justify-between gap-3 text-xs">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="w-7 h-7 rounded-lg bg-brand-50 dark:bg-brand-500/15 text-brand-600 dark:text-brand-400 font-bold font-mono flex items-center justify-center shrink-0">
                                    #{{ $loop->iteration }}
                                </span>
                                <div class="min-w-0">
                                    <a href="{{ route('business.customers.show', $mem) }}" class="font-bold text-slate-900 dark:text-white hover:text-brand-600 truncate block">{{ $mem->name }}</a>
                                    <span class="text-slate-400 font-mono text-[11px]">{{ $mem->phone }}</span>
                                </div>
                            </div>
                            <span class="font-bold text-purple-600 dark:text-purple-400 font-mono text-sm shrink-0">{{ number_format($mem->loyalty_points) }} pts</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
</x-business-layout>
