<x-business-layout title="Orders" heading="Orders & Live Sales">
<div class="space-y-6">
    <x-page-header
        title="Orders & Live Sales"
        description="Manage incoming QR orders, dine-in requests, takeaway, and customer delivery orders in real time."
    >
        <x-slot:actions>
            <a href="{{ route('business.orders.live') }}" class="sb-btn-secondary">
                <x-icon name="activity" size="sm" class="text-emerald-500" />
                <span>Live Kanban</span>
            </a>
            <a href="{{ route('business.pos.index') }}" class="sb-btn-primary">
                <x-icon name="shopping-cart" size="sm" />
                <span>{{ __('Open Touch POS') }}</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <!-- Status Filter Tabs -->
    <div class="flex items-center gap-2 pb-2 overflow-x-auto no-scrollbar border-b border-slate-200 dark:border-slate-700/70">
        @php
            $currentStatus = request('status', '');
            $statuses = [
                '' => ['label' => __('All Orders'), 'count' => $statusCounts['all']],
                'pending' => ['label' => __('Pending'), 'count' => $statusCounts['pending']],
                'confirmed' => ['label' => __('Confirmed'), 'count' => $statusCounts['confirmed']],
                'preparing' => ['label' => __('Preparing / Kitchen'), 'count' => $statusCounts['preparing']],
                'ready' => ['label' => __('Ready for Pickup'), 'count' => $statusCounts['ready']],
                'completed' => ['label' => __('Completed'), 'count' => $statusCounts['completed']],
                'cancelled' => ['label' => __('Cancelled'), 'count' => $statusCounts['cancelled']],
            ];
            $statusClasses = [
                'pending' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30',
                'confirmed' => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-500/15 dark:text-blue-300 dark:border-blue-500/30',
                'preparing' => 'bg-purple-50 text-purple-800 border-purple-200 dark:bg-purple-500/15 dark:text-purple-300 dark:border-purple-500/30',
                'ready' => 'bg-teal-50 text-teal-800 border-teal-200 dark:bg-teal-500/15 dark:text-teal-300 dark:border-teal-500/30',
                'out_for_delivery' => 'bg-indigo-50 text-indigo-800 border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30',
                'completed' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30',
                'cancelled' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30',
            ];
        @endphp

        @foreach($statuses as $key => $meta)
            <a href="{{ route('business.orders.index', array_merge(request()->query(), ['status' => $key ?: null])) }}"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold transition whitespace-nowrap shrink-0 {{ $currentStatus === $key ? 'bg-brand-500 text-white shadow-xs' : 'bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-700' }}">
                <span>{{ $meta['label'] }}</span>
                <span class="px-1.5 py-0.5 rounded-full text-[11px] font-bold tabular-nums {{ $currentStatus === $key ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-200' }}">
                    {{ $meta['count'] }}
                </span>
            </a>
        @endforeach
    </div>

    <!-- Search & Channel Filter Bar -->
    <div class="sb-card p-4 sm:p-5">
        <form method="GET" action="{{ route('business.orders.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
            @if(request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            <div class="sm:col-span-6 relative">
                <div class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                    <x-icon name="search" size="sm" />
                </div>
                <input type="text" name="search" value="{{ request('search') }}" aria-label="Search orders"
                       placeholder="{{ __('Search order #, customer name or phone...') }}"
                       class="sb-input pl-10">
            </div>
            <div class="sm:col-span-4">
                <select name="order_type" aria-label="Filter by order type" class="sb-select">
                    <option value="">{{ __('All Order Types') }}</option>
                    <option value="dine_in" {{ request('order_type') === 'dine_in' ? 'selected' : '' }}>Dine-In (Table)</option>
                    <option value="takeaway" {{ request('order_type') === 'takeaway' ? 'selected' : '' }}>Takeaway</option>
                    <option value="delivery" {{ request('order_type') === 'delivery' ? 'selected' : '' }}>Delivery</option>
                </select>
            </div>
            <div class="sm:col-span-2 flex items-center gap-2">
                <button type="submit" class="sb-btn-primary w-full">
                    {{ __('Filter') }}
                </button>
                @if(request()->hasAny(['search', 'order_type', 'status']))
                    <a href="{{ route('business.orders.index') }}" title="{{ __('Reset') }}" aria-label="{{ __('Reset') }}" class="sb-btn-secondary px-3 shrink-0">
                        <x-icon name="x" size="sm" />
                    </a>
                @endif
            </div>
        </form>
    </div>

    @if($orders->isEmpty())
        <x-empty-state
            icon="clipboard-list"
            :title="__('No orders found')"
            :description="__('When customers place orders from your QR menu or POS terminal, they will appear here.')"
        >
            @if(request()->hasAny(['search', 'order_type', 'status']))
                <a href="{{ route('business.orders.index') }}" class="sb-btn-secondary">{{ __('Reset Filters') }}</a>
            @endif
            <a href="{{ route('business.pos.index') }}" class="sb-btn-primary">
                <x-icon name="shopping-cart" size="sm" />
                <span>{{ __('Open Touch POS') }}</span>
            </a>
        </x-empty-state>
    @else
        <!-- Mobile Card Stack -->
        <div class="grid grid-cols-1 gap-3 lg:hidden">
            @foreach($orders as $order)
                <div class="sb-card p-4 space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('business.orders.show', $order) }}" class="font-mono font-bold text-sm text-brand-600 dark:text-brand-400 hover:underline">
                                {{ $order->order_number }}
                            </a>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $order->created_at->format('M d, Y h:i A') }}</p>
                        </div>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border shrink-0 {{ $statusClasses[$order->status] ?? 'bg-slate-100 text-slate-800 border-slate-200' }}">
                            {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div>
                            <p class="font-semibold text-slate-900 dark:text-white">{{ $order->customer_name }}</p>
                            <p class="text-slate-500 dark:text-slate-400 font-mono">{{ $order->customer_phone }}</p>
                        </div>
                        <div class="text-right">
                            <x-khr-price :usd="$order->total_amount" :khr="$order->total_khr" />
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-900 text-slate-700 dark:text-slate-300 font-medium">
                            @if($order->order_type === 'dine_in')
                                <x-icon name="utensils" size="xs" />
                                <span>Table #{{ $order->table?->table_number ?? 'Dine-In' }}</span>
                            @elseif($order->order_type === 'takeaway')
                                <x-icon name="shopping-cart" size="xs" />
                                <span>Takeaway</span>
                            @else
                                <x-icon name="truck" size="xs" />
                                <span>Delivery</span>
                            @endif
                        </span>
                        <span class="px-2 py-0.5 rounded-lg text-[11px] font-semibold {{ $order->payment_status === 'paid' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : (in_array($order->payment_status, ['rejected', 'failed'], true) ? 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300' : 'bg-amber-50 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300') }}">
                            {{ $order->payment_status === 'paid' ? 'Paid' : $order->paymentStatusLabel() }} ({{ strtoupper((string) $order->payment_method) }})
                        </span>
                    </div>

                    <div class="flex items-center gap-2 pt-2 border-t border-slate-100 dark:border-slate-700/70">
                        @if($order->status === 'pending')
                            <form method="POST" action="{{ route('business.orders.update-status', $order) }}" class="flex-1">
                                @csrf
                                <input type="hidden" name="status" value="confirmed">
                                <button type="submit" class="w-full py-2 px-3 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold transition">Accept / Confirm</button>
                            </form>
                        @elseif($order->status === 'confirmed')
                            <form method="POST" action="{{ route('business.orders.update-status', $order) }}" class="flex-1">
                                @csrf
                                <input type="hidden" name="status" value="preparing">
                                <button type="submit" class="w-full py-2 px-3 bg-purple-600 hover:bg-purple-700 text-white rounded-xl text-xs font-semibold transition">Send to Kitchen</button>
                            </form>
                        @elseif($order->status === 'preparing')
                            <form method="POST" action="{{ route('business.orders.update-status', $order) }}" class="flex-1">
                                @csrf
                                <input type="hidden" name="status" value="ready">
                                <button type="submit" class="w-full py-2 px-3 bg-teal-600 hover:bg-teal-700 text-white rounded-xl text-xs font-semibold transition">Mark Ready</button>
                            </form>
                        @elseif($order->status === 'ready')
                            <form method="POST" action="{{ route('business.orders.update-status', $order) }}" class="flex-1">
                                @csrf
                                <input type="hidden" name="status" value="completed">
                                <button type="submit" class="w-full py-2 px-3 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-semibold transition">Complete Order</button>
                            </form>
                        @endif
                        <a href="{{ route('business.orders.show', $order) }}" class="py-2 px-3 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                            {{ __('View') }}
                        </a>
                        <a href="{{ route('business.orders.receipt', $order) }}" target="_blank" rel="noopener noreferrer" aria-label="Print receipt" class="p-2 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                            <x-icon name="printer" size="sm" />
                        </a>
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
                            <th class="sb-th">{{ __('Order Details') }}</th>
                            <th class="sb-th">{{ __('Customer / Channel') }}</th>
                            <th class="sb-th">{{ __('Items Ordered') }}</th>
                            <th class="sb-th">{{ __('Total') }}</th>
                            <th class="sb-th">{{ __('Status') }}</th>
                            <th class="sb-th text-right">{{ __('Quick Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        @foreach($orders as $order)
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-700/30 transition">
                                <td class="py-4 px-4 align-top">
                                    <a href="{{ route('business.orders.show', $order) }}" class="font-mono font-bold text-sm text-brand-600 hover:text-brand-700 dark:text-brand-400 hover:underline">
                                        {{ $order->order_number }}
                                    </a>
                                    <span class="text-xs text-slate-500 dark:text-slate-400 block mt-0.5">{{ $order->created_at->format('M d, Y h:i A') }}</span>
                                    <div class="mt-2">
                                        @if($order->payment_status === 'paid')
                                            <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30">
                                                Paid ({{ strtoupper((string) $order->payment_method) }})
                                            </span>
                                        @elseif(in_array($order->payment_status, ['rejected', 'failed'], true))
                                            <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30">
                                                {{ $order->paymentStatusLabel() }} ({{ strtoupper((string) $order->payment_method) }})
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30">
                                                {{ $order->paymentStatusLabel() }} ({{ strtoupper((string) $order->payment_method) }})
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                <td class="py-4 px-4 align-top">
                                    <div class="font-semibold text-slate-900 dark:text-white">{{ $order->customer_name }}</div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400 font-mono">{{ $order->customer_phone }}</div>
                                    <div class="mt-2">
                                        @if($order->order_type === 'dine_in')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg text-xs font-semibold bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-500/30">
                                                <x-icon name="utensils" size="xs" />
                                                <span>Table #{{ $order->table?->table_number ?? 'Dine-In' }}</span>
                                            </span>
                                        @elseif($order->order_type === 'takeaway')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg text-xs font-semibold bg-amber-50 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300 border border-amber-200 dark:border-amber-500/30">
                                                <x-icon name="shopping-cart" size="xs" />
                                                <span>Takeaway</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg text-xs font-semibold bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300 border border-blue-200 dark:border-blue-500/30">
                                                <x-icon name="truck" size="xs" />
                                                <span>Delivery</span>
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                <td class="py-4 px-4 align-top max-w-xs">
                                    <ul class="space-y-1 text-xs">
                                        @foreach($order->items->take(3) as $item)
                                            <li class="flex items-start justify-between gap-2">
                                                <span class="text-slate-800 dark:text-slate-200">
                                                    <strong class="text-brand-600 dark:text-brand-400 font-bold">{{ (int)$item->quantity }}x</strong> {{ $item->product_name }}
                                                    @if($item->variant_name) <span class="text-slate-500 dark:text-slate-400">({{ $item->variant_name }})</span> @endif
                                                </span>
                                                <span class="text-slate-600 dark:text-slate-300 font-mono tabular-nums">${{ number_format($item->subtotal, 2) }}</span>
                                            </li>
                                        @endforeach
                                        @if($order->items->count() > 3)
                                            <li class="text-[11px] text-slate-500 dark:text-slate-400 italic font-medium">
                                                +{{ $order->items->count() - 3 }} {{ __('more item(s)...') }}
                                            </li>
                                        @endif
                                    </ul>
                                </td>

                                <td class="py-4 px-4 align-top">
                                    <div class="font-bold text-slate-900 dark:text-white text-base font-mono tabular-nums">
                                        ${{ number_format($order->total_amount, 2) }}
                                    </div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400 font-mono tabular-nums">
                                        {{ number_format($order->total_khr) }} ៛
                                    </div>
                                </td>

                                <td class="py-4 px-4 align-top">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border {{ $statusClasses[$order->status] ?? 'bg-slate-100 text-slate-800 border-slate-200' }}">
                                        {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                                    </span>
                                </td>

                                <td class="py-4 px-4 align-top text-right space-y-2">
                                    @if($order->status === 'pending')
                                        <form method="POST" action="{{ route('business.orders.update-status', $order) }}" class="inline-block">
                                            @csrf
                                            <input type="hidden" name="status" value="confirmed">
                                            <button type="submit" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow-2xs transition">
                                                Accept / Confirm
                                            </button>
                                        </form>
                                    @elseif($order->status === 'confirmed')
                                        <form method="POST" action="{{ route('business.orders.update-status', $order) }}" class="inline-block">
                                            @csrf
                                            <input type="hidden" name="status" value="preparing">
                                            <button type="submit" class="px-3 py-1.5 bg-purple-600 hover:bg-purple-700 text-white rounded-xl text-xs font-semibold shadow-2xs transition">
                                                Send to Kitchen
                                            </button>
                                        </form>
                                    @elseif($order->status === 'preparing')
                                        <form method="POST" action="{{ route('business.orders.update-status', $order) }}" class="inline-block">
                                            @csrf
                                            <input type="hidden" name="status" value="ready">
                                            <button type="submit" class="px-3 py-1.5 bg-teal-600 hover:bg-teal-700 text-white rounded-xl text-xs font-semibold shadow-2xs transition">
                                                Mark Ready
                                            </button>
                                        </form>
                                    @elseif($order->status === 'ready')
                                        <form method="POST" action="{{ route('business.orders.update-status', $order) }}" class="inline-block">
                                            @csrf
                                            <input type="hidden" name="status" value="completed">
                                            <button type="submit" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-semibold shadow-2xs transition">
                                                Complete Order
                                            </button>
                                        </form>
                                    @endif

                                    <div class="flex items-center justify-end gap-2.5 pt-1 text-xs">
                                        <a href="{{ route('business.orders.show', $order) }}" class="font-semibold text-slate-600 hover:text-brand-600 dark:text-slate-300 dark:hover:text-brand-400 transition">
                                            {{ __('View') }}
                                        </a>
                                        <span class="text-slate-300 dark:text-slate-600">&middot;</span>
                                        <a href="{{ route('business.orders.receipt', $order) }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-slate-600 hover:text-brand-600 dark:text-slate-300 dark:hover:text-brand-400 transition">
                                            {{ __('Receipt') }}
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($orders->hasPages())
                <div class="p-4 border-t border-slate-100 dark:border-slate-700/70">
                    {{ $orders->links() }}
                </div>
            @endif
        </div>

        @if($orders->hasPages())
            <div class="lg:hidden">
                {{ $orders->links() }}
            </div>
        @endif
    @endif
</div>
</x-business-layout>
