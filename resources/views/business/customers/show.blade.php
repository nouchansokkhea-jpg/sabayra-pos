<x-business-layout title="Customer Profile" heading="Customer Profile & History">
<div class="space-y-6">
    <x-breadcrumbs :items="[
        ['label' => 'Dashboard', 'url' => route('business.dashboard')],
        ['label' => 'Customers', 'url' => route('business.customers.index')],
        ['label' => $customer->name],
    ]" />

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left: Customer Information & Notes Form -->
        <div class="sb-card p-6 space-y-5">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-brand-500 text-white font-bold text-lg flex items-center justify-center shrink-0">
                    {{ strtoupper(substr($customer->name, 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white truncate">{{ $customer->name }}</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Client since {{ $customer->created_at->format('M Y') }}</p>
                </div>
            </div>

            <div class="p-4 bg-slate-50 dark:bg-slate-900/60 border border-slate-200/70 dark:border-slate-700/70 rounded-2xl space-y-2 text-xs">
                <div class="flex justify-between">
                    <span class="text-slate-500 dark:text-slate-400">Total Spent</span>
                    <strong class="font-mono text-emerald-600 dark:text-emerald-400">${{ number_format($customer->total_spent, 2) }}</strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500 dark:text-slate-400">Completed Orders</span>
                    <strong class="font-mono text-slate-900 dark:text-white">{{ $customer->total_orders }}</strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500 dark:text-slate-400">Loyalty Points</span>
                    <strong class="font-mono text-purple-600 dark:text-purple-400">{{ number_format($customer->loyalty_points) }} pts</strong>
                </div>
            </div>

            <form method="POST" action="{{ route('business.customers.update', $customer) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label for="cust_name" class="sb-label">Full Name <span class="text-rose-500">*</span></label>
                    <input id="cust_name" type="text" name="name" value="{{ old('name', $customer->name) }}" required class="sb-input font-semibold" />
                    <x-input-error :messages="$errors->get('name')" />
                </div>
                <div>
                    <label for="cust_phone" class="sb-label">Phone</label>
                    <input id="cust_phone" type="tel" name="phone" value="{{ old('phone', $customer->phone) }}" class="sb-input font-mono" />
                    <x-input-error :messages="$errors->get('phone')" />
                </div>
                <div>
                    <label for="cust_email" class="sb-label">Email</label>
                    <input id="cust_email" type="email" name="email" value="{{ old('email', $customer->email) }}" class="sb-input" />
                    <x-input-error :messages="$errors->get('email')" />
                </div>
                <div>
                    <label for="cust_address" class="sb-label">Delivery Address</label>
                    <textarea id="cust_address" name="address" rows="2" class="sb-textarea">{{ old('address', $customer->address) }}</textarea>
                </div>
                <div>
                    <label for="cust_notes" class="sb-label">VIP &amp; Dietary Notes</label>
                    <textarea id="cust_notes" name="notes" rows="2" placeholder="e.g. VIP guest, peanut allergy..." class="sb-textarea">{{ old('notes', $customer->notes) }}</textarea>
                </div>

                <button type="submit" class="sb-btn-primary w-full">
                    <x-icon name="check" size="sm" />
                    <span>Save Profile Updates</span>
                </button>
            </form>
        </div>

        <!-- Right: Order History -->
        <div class="lg:col-span-2">
            <x-card title="Past Transactions & Orders">
                @if ($orders->isEmpty())
                    <div class="py-12 text-center text-xs text-slate-500 dark:text-slate-400">
                        No orders logged under this profile yet.
                    </div>
                @else
                    <div class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        @foreach ($orders as $ord)
                            <div class="py-3.5 flex items-center justify-between gap-4 text-xs">
                                <div class="min-w-0">
                                    <a href="{{ route('business.orders.show', $ord) }}" class="font-mono font-bold text-slate-900 dark:text-white hover:text-brand-600 dark:hover:text-brand-400">
                                        #{{ $ord->order_number }}
                                    </a>
                                    <span class="text-slate-400 text-[11px] ml-2">{{ $ord->created_at->format('M d, Y H:i') }}</span>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 capitalize">{{ str_replace('_', ' ', $ord->order_type) }} &middot; {{ $ord->payment_method }}</p>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="font-bold text-emerald-600 dark:text-emerald-400 font-mono text-sm tabular-nums">${{ number_format($ord->total_amount, 2) }}</span>
                                    <span class="block text-[11px] font-semibold uppercase {{ $ord->status === 'completed' ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                                        {{ $ord->status }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>
    </div>
</div>
</x-business-layout>
