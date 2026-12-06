<x-business-layout title="Subscription & Plan" heading="Subscription & Plan Entitlements">
<div class="space-y-6">

    <x-page-header
        :title="__('Subscription & Plan Entitlements')"
        :subtitle="__('View your active business plan, feature entitlements, and quota status.')">
        <x-slot:actions>
            <x-badge type="success" size="md">
                <span class="w-2 h-2 rounded-full bg-emerald-500 mr-1.5"></span>
                {{ __('Community Free Tier Active') }}
            </x-badge>
        </x-slot:actions>
    </x-page-header>

    <!-- Active Status Banner -->
    <div class="rounded-2xl p-6 sm:p-8 bg-gradient-to-br from-navy-950 via-slate-900 to-emerald-950 text-white border border-slate-800 shadow-lg relative overflow-hidden">
        <div class="max-w-2xl relative z-10 space-y-3">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-400/30">
                <x-icon name="check-circle" size="xs" />
                <span>{{ __('All Features Unlocked') }}</span>
            </span>
            <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight">{{ __('100% Free For Cambodian Businesses') }}</h2>
            <p class="text-sm text-slate-300 leading-relaxed font-khmer">
                {{ __('Your store currently enjoys full, unrestricted access to all SABAYRA capabilities: Unlimited Products, Touch POS, Kitchen Display System (KDS), Bakong KHQR, AI Weekly Insights, Multi-Branch Management, and Thermal Printing.') }}
            </p>
        </div>
    </div>

    <!-- Entitlement Cards Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-stat-card
            :title="__('Products & Menu')"
            :value="__('Unlimited')"
            icon="package"
            color="brand"
            :trend="__('No SKU limit')"
            :trendUp="true" />

        <x-stat-card
            :title="__('Monthly Orders')"
            :value="__('Unlimited')"
            icon="clipboard-list"
            color="emerald"
            :trend="__('0% commission')"
            :trendUp="true" />

        <x-stat-card
            :title="__('Branch Outlets')"
            :value="__('Unlimited')"
            icon="store"
            color="blue"
            :trend="__('Multi-location')"
            :trendUp="true" />

        <x-stat-card
            :title="__('Staff Accounts')"
            :value="__('Unlimited')"
            icon="users"
            color="amber"
            :trend="__('Custom RBAC roles')"
            :trendUp="true" />
    </div>

    @if ($plansEnabled && $availablePlans->isNotEmpty())
        <x-card :title="__('Available Subscription Tiers')" :subtitle="__('Upgrade or compare structured enterprise plans.')">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach ($availablePlans as $plan)
                    <div class="p-6 rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-900/40 flex flex-col justify-between">
                        <div>
                            <h3 class="text-lg font-bold text-slate-900 dark:text-white">{{ $plan->name }}</h3>
                            <div class="mt-2 text-3xl font-extrabold text-brand-600 dark:text-brand-400">
                                ${{ number_format($plan->price, 2) }}<span class="text-xs font-medium text-slate-500 dark:text-slate-400">/{{ __('mo') }}</span>
                            </div>
                            <p class="text-xs text-slate-600 dark:text-slate-300 mt-2 leading-relaxed">{{ $plan->description }}</p>
                        </div>
                        <button type="button" class="sb-btn-primary mt-6 w-full justify-center">
                            {{ __('Select Plan') }}
                        </button>
                    </div>
                @endforeach
            </div>
        </x-card>
    @endif

</div>
</x-business-layout>
