<x-business-layout title="Customer Management" heading="Customer Management & CRM">
<div class="space-y-6">
    <x-page-header
        title="Customer Directory & CRM"
        description="Track repeat diners, lifetime spend, average ticket value, and loyalty balances."
    />

    <!-- Customer Metrics -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="sb-card p-5 flex items-center justify-between gap-3">
            <div>
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Total Profiles</span>
                <p class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1 tabular-nums">{{ number_format($stats['total_customers']) }}</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-slate-100 dark:bg-slate-700/70 text-slate-600 dark:text-slate-300 flex items-center justify-center shrink-0">
                <x-icon name="user-round" size="md" />
            </div>
        </div>
        <div class="sb-card p-5 flex items-center justify-between gap-3">
            <div>
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Lifetime Spend</span>
                <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1 font-mono tabular-nums">${{ number_format($stats['total_spent'], 2) }}</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                <x-icon name="banknote" size="md" />
            </div>
        </div>
        <div class="sb-card p-5 flex items-center justify-between gap-3">
            <div>
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Average Order Value</span>
                <p class="text-2xl font-extrabold text-brand-600 dark:text-brand-400 mt-1 font-mono tabular-nums">${{ number_format($stats['avg_order_value'], 2) }}</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-brand-50 dark:bg-brand-500/15 text-brand-600 dark:text-brand-400 flex items-center justify-center shrink-0">
                <x-icon name="trending-up" size="md" />
            </div>
        </div>
    </div>

    <!-- Search Bar -->
    <div class="sb-card p-4 sm:p-5">
        <form method="GET" class="flex flex-col sm:flex-row gap-2.5">
            <div class="relative flex-1 min-w-0">
                <div class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                    <x-icon name="search" size="sm" />
                </div>
                <input type="text" name="search" value="{{ $search }}" aria-label="Search customers"
                       placeholder="Search by customer name, phone, or email..."
                       class="sb-input pl-10" />
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="submit" class="sb-btn-primary">Search</button>
                @if($search)
                    <a href="{{ route('business.customers.index') }}" class="sb-btn-secondary">Reset</a>
                @endif
            </div>
        </form>
    </div>

    @if ($customers->isEmpty())
        <x-empty-state
            icon="user-round"
            title="No customer profiles yet"
            description="Customer profiles build automatically as guests complete orders through your storefront or Touch POS."
        />
    @else
        <!-- Mobile Card List -->
        <div class="grid grid-cols-1 gap-3 md:hidden">
            @foreach ($customers as $c)
                <div class="sb-card p-4 space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="font-bold text-sm text-slate-900 dark:text-white truncate">{{ $c->name }}</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 font-mono truncate">{{ $c->phone ?: ($c->email ?: 'Walk-in guest') }}</p>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-purple-50 text-purple-700 dark:bg-purple-500/15 dark:text-purple-300 font-mono shrink-0">
                            {{ number_format($c->loyalty_points) }} pts
                        </span>
                    </div>
                    <div class="flex items-center justify-between pt-2 border-t border-slate-100 dark:border-slate-700/70 text-xs">
                        <span class="text-slate-600 dark:text-slate-300 font-medium">{{ $c->total_orders }} orders &middot; <strong class="font-mono text-emerald-600 dark:text-emerald-400">${{ number_format($c->total_spent, 2) }}</strong></span>
                        <a href="{{ route('business.customers.show', $c) }}" class="inline-flex items-center gap-1 font-semibold text-brand-600 dark:text-brand-400">
                            <span>History</span>
                            <x-icon name="arrow-right" size="xs" />
                        </a>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Desktop Table -->
        <div class="hidden md:block sb-table-wrap">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-900/60 border-b border-slate-200 dark:border-slate-700/70">
                        <tr>
                            <th class="sb-th">Customer</th>
                            <th class="sb-th">Contact</th>
                            <th class="sb-th">Orders</th>
                            <th class="sb-th">Total Spent</th>
                            <th class="sb-th">Loyalty Pts</th>
                            <th class="sb-th text-right">Profile</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        @foreach ($customers as $c)
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-700/30 transition">
                                <td class="sb-td font-semibold text-slate-900 dark:text-white">{{ $c->name }}</td>
                                <td class="sb-td text-slate-500 dark:text-slate-400 font-mono text-xs">{{ $c->phone ?: ($c->email ?: 'Walk-in guest') }}</td>
                                <td class="sb-td font-semibold whitespace-nowrap tabular-nums">{{ $c->total_orders }} orders</td>
                                <td class="sb-td font-bold text-emerald-600 dark:text-emerald-400 font-mono whitespace-nowrap tabular-nums">${{ number_format($c->total_spent, 2) }}</td>
                                <td class="sb-td font-mono text-purple-600 dark:text-purple-400 font-semibold whitespace-nowrap tabular-nums">{{ number_format($c->loyalty_points) }} pts</td>
                                <td class="sb-td text-right whitespace-nowrap">
                                    <a href="{{ route('business.customers.show', $c) }}" class="sb-btn-secondary py-1.5 px-3 text-xs">
                                        <span>View History</span>
                                        <x-icon name="arrow-right" size="xs" />
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($customers->hasPages())
                <div class="p-4 border-t border-slate-100 dark:border-slate-700/70">
                    {{ $customers->links() }}
                </div>
            @endif
        </div>

        @if ($customers->hasPages())
            <div class="md:hidden">{{ $customers->links() }}</div>
        @endif
    @endif
</div>
</x-business-layout>
