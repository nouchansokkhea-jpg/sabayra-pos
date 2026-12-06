@php
    $statusClasses = [
        'pending' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30',
        'confirmed' => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-500/15 dark:text-blue-300 dark:border-blue-500/30',
        'preparing' => 'bg-purple-50 text-purple-800 border-purple-200 dark:bg-purple-500/15 dark:text-purple-300 dark:border-purple-500/30',
        'ready' => 'bg-teal-50 text-teal-800 border-teal-200 dark:bg-teal-500/15 dark:text-teal-300 dark:border-teal-500/30',
        'out_for_delivery' => 'bg-indigo-50 text-indigo-800 border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30',
        'completed' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30',
        'cancelled' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30',
    ];
    $hasUnsettledProof = $order->proofs->isNotEmpty() && $order->payment_status !== 'paid';
@endphp

<x-business-layout :title="'Order ' . $order->order_number" :heading="'Order #' . $order->order_number">
<div class="space-y-6">
    <!-- Header Bar -->
    <div class="sb-card p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-start sm:items-center gap-3.5 min-w-0">
            <a href="{{ route('business.orders.index') }}" aria-label="Back to orders"
               class="p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-slate-700 transition shrink-0">
                <x-icon name="arrow-left" size="md" />
            </a>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white font-mono tracking-tight">
                        {{ $order->order_number }}
                    </h2>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold border {{ $statusClasses[$order->status] ?? 'bg-slate-100 text-slate-800 border-slate-200 dark:bg-slate-700 dark:text-slate-200' }}">
                        {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                    </span>
                </div>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                    {{ __('Placed on') }} {{ $order->created_at->format('M d, Y \a\t h:i A') }} ({{ $order->created_at->diffForHumans() }})
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('business.orders.kitchen-ticket', $order) }}" target="_blank" rel="noopener noreferrer" class="sb-btn-secondary">
                <x-icon name="chef-hat" size="sm" />
                <span>{{ __('Kitchen Docket') }}</span>
            </a>
            <a href="{{ route('business.orders.receipt', $order) }}" target="_blank" rel="noopener noreferrer" class="sb-btn-secondary">
                <x-icon name="printer" size="sm" />
                <span>{{ __('Print 80mm Receipt') }}</span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Left Column (2 cols) -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Order Items Card -->
            <div class="sb-card overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700/70 flex flex-wrap items-center justify-between gap-2">
                    <h3 class="font-bold text-base text-slate-900 dark:text-white">
                        <span>{{ __('Order Items') }} ({{ $order->items->count() }})</span>
                    </h3>
                    @if($order->order_type === 'dine_in')
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-xs font-semibold bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-500/30">
                            <x-icon name="utensils" size="xs" />
                            <span>Table #{{ $order->table?->table_number ?? 'Dine-In' }}</span>
                        </span>
                    @elseif($order->order_type === 'takeaway')
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-xs font-semibold bg-amber-50 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300 border border-amber-200 dark:border-amber-500/30">
                            <x-icon name="shopping-cart" size="xs" />
                            <span>Takeaway</span>
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-xs font-semibold bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300 border border-blue-200 dark:border-blue-500/30">
                            <x-icon name="truck" size="xs" />
                            <span>Delivery</span>
                        </span>
                    @endif
                </div>

                <div class="divide-y divide-slate-100 dark:divide-slate-700/60 px-6">
                    @foreach($order->items as $item)
                        <div class="py-4 flex items-start justify-between gap-4">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-baseline gap-2 text-sm font-semibold text-slate-900 dark:text-white">
                                    <span class="text-brand-600 dark:text-brand-400 font-extrabold">{{ (int)$item->quantity }}x</span>
                                    <span>{{ $item->product_name }}</span>
                                    @if($item->variant_name)
                                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400">({{ $item->variant_name }})</span>
                                    @endif
                                </div>

                                @if($item->addons->isNotEmpty())
                                    <div class="mt-1.5 pl-4 text-xs text-slate-600 dark:text-slate-300 space-y-0.5">
                                        <div class="font-semibold text-slate-700 dark:text-slate-200">{{ __('Add-ons') }}:</div>
                                        @foreach($item->addons as $addon)
                                            <div class="flex items-center gap-1.5">
                                                <span>+ {{ $addon->name }}</span>
                                                <span class="font-mono text-slate-500 dark:text-slate-400">(+${{ number_format($addon->price, 2) }})</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                @if($item->notes)
                                    <div class="mt-1.5 pl-4 text-xs text-amber-700 dark:text-amber-300 bg-amber-50/70 dark:bg-amber-950/30 rounded-lg px-2.5 py-1 inline-block">
                                        <strong>{{ __('Note') }}:</strong> {{ $item->notes }}
                                    </div>
                                @endif
                            </div>

                            <div class="text-right shrink-0">
                                <div class="font-bold text-slate-900 dark:text-white font-mono tabular-nums">${{ number_format($item->subtotal, 2) }}</div>
                                <div class="text-xs text-slate-500 dark:text-slate-400 font-mono tabular-nums">${{ number_format($item->unit_price, 2) }} / each</div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Totals Breakdown -->
                <div class="bg-slate-50 dark:bg-slate-900/60 border-t border-slate-200/80 dark:border-slate-700/70 px-6 py-4 space-y-2 text-sm">
                    <div class="flex justify-between text-slate-600 dark:text-slate-300">
                        <span>{{ $order->tax_inclusive ? __('Subtotal (Tax Inclusive)') : __('Subtotal') }}</span>
                        <span class="font-mono font-semibold text-slate-900 dark:text-white tabular-nums">${{ number_format($order->subtotal, 2) }}</span>
                    </div>

                    @if($order->discount_amount > 0)
                        <div class="flex justify-between text-emerald-700 dark:text-emerald-400">
                            <span>{{ __('Discount') }}</span>
                            <span class="font-mono font-semibold tabular-nums">-${{ number_format($order->discount_amount, 2) }}</span>
                        </div>
                    @endif

                    @if(($order->service_charge_amount ?? 0) > 0)
                        <div class="flex justify-between text-slate-600 dark:text-slate-300">
                            <span>{{ __('Service Charge') }} ({{ number_format((float) $order->service_charge_rate, 2) }}%)</span>
                            <span class="font-mono font-semibold text-slate-900 dark:text-white tabular-nums">${{ number_format($order->service_charge_amount, 2) }}</span>
                        </div>
                    @endif

                    @if($order->tax_amount > 0)
                        <div class="flex justify-between text-slate-600 dark:text-slate-300">
                            <span>{{ $order->tax_name ?: 'VAT' }} ({{ number_format((float) $order->tax_rate, 2) }}%{{ $order->tax_inclusive ? ' included' : '' }})</span>
                            <span class="font-mono font-semibold text-slate-900 dark:text-white tabular-nums">${{ number_format($order->tax_amount, 2) }}</span>
                        </div>
                    @endif

                    <div class="pt-3 border-t border-slate-200 dark:border-slate-700 flex justify-between items-baseline">
                        <span class="font-bold text-base text-slate-900 dark:text-white">{{ __('Grand Total') }}</span>
                        <div class="text-right">
                            <div class="font-mono font-extrabold text-xl text-emerald-600 dark:text-emerald-400 tabular-nums">${{ number_format((float) $order->total_amount, 2) }}</div>
                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 font-mono tabular-nums">{{ number_format((float) $order->total_khr) }} ៛</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Status History Timeline -->
            <div class="sb-card p-6">
                <h3 class="font-bold text-base text-slate-900 dark:text-white pb-4 border-b border-slate-100 dark:border-slate-700/70">
                    {{ __('Status History & Audit Trail') }}
                </h3>

                <div class="mt-4 space-y-4">
                    @foreach($order->statusHistories->sortByDesc('created_at') as $history)
                        <div class="flex items-start gap-3">
                            <div class="w-2.5 h-2.5 rounded-full bg-brand-500 mt-1.5 shrink-0"></div>
                            <div class="flex-1 min-w-0">
                                <div class="text-sm font-semibold text-slate-900 dark:text-white">
                                    {{ ucfirst(str_replace('_', ' ', $history->to_status)) }}
                                    @if($history->from_status)
                                        <span class="text-xs font-normal text-slate-500 dark:text-slate-400">({{ __('was') }} {{ ucfirst(str_replace('_', ' ', $history->from_status)) }})</span>
                                    @endif
                                </div>
                                @if($history->note)
                                    <div class="text-xs text-slate-600 dark:text-slate-300 mt-0.5">{{ $history->note }}</div>
                                @endif
                                <div class="text-[11px] text-slate-400 mt-0.5">
                                    {{ $history->created_at?->format('M d, Y h:i A') ?? '—' }}
                                    @if($history->user) &middot; {{ $history->user->name }} @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Sidebar Actions Column (1 col) -->
        <div class="space-y-6">
            <!-- Update Order Status -->
            <div class="sb-card p-6">
                <h3 class="font-bold text-base text-slate-900 dark:text-white mb-4">{{ __('Update Order Status') }}</h3>
                <form method="POST" action="{{ route('business.orders.update-status', $order) }}" class="space-y-3"
                      onsubmit="return this.status.value !== 'cancelled' || confirm(@js('Are you sure you want to cancel this order?'))">
                    @csrf
                    <div>
                        <label for="order_status_select" class="sb-label">{{ __('Status') }}</label>
                        <select id="order_status_select" name="status"
                                class="w-full text-sm font-semibold text-slate-900 dark:text-white bg-white dark:bg-gray-900 border-slate-300 dark:border-gray-700 rounded-xl py-2.5 px-3 focus:ring-brand-500 focus:border-brand-500">
                            <option value="pending" {{ $order->status === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="confirmed" {{ $order->status === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                            <option value="preparing" {{ $order->status === 'preparing' ? 'selected' : '' }}>Preparing (Kitchen)</option>
                            <option value="ready" {{ $order->status === 'ready' ? 'selected' : '' }}>Ready for Pickup</option>
                            <option value="out_for_delivery" {{ $order->status === 'out_for_delivery' ? 'selected' : '' }}>Out for Delivery</option>
                            <option value="completed" {{ $order->status === 'completed' ? 'selected' : '' }}>Completed</option>
                            <option value="cancelled" {{ $order->status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                    </div>

                    <div>
                        <label for="order_status_note" class="sb-label">{{ __('Internal Note (Optional)') }}</label>
                        <input id="order_status_note" type="text" name="note" placeholder="e.g. Cooked without peanuts" class="sb-input">
                    </div>

                    <button type="submit" class="sb-btn-primary w-full">
                        {{ __('Save Status Change') }}
                    </button>
                </form>
            </div>

            <!-- Payment Verification & Settlement -->
            <div class="sb-card p-6 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-bold text-base text-slate-900 dark:text-white">{{ __('Payment Settlement') }}</h3>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $order->payment_status === 'paid' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30' : ($order->payment_status === 'pending_verification' ? 'bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30' : 'bg-slate-100 text-slate-800 dark:bg-slate-700 dark:text-slate-200') }}">
                        {{ $order->paymentStatusLabel() }}
                    </span>
                </div>

                <div class="rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 p-3.5 text-xs space-y-1.5 text-slate-600 dark:text-slate-300">
                    <div class="flex justify-between gap-2">
                        <span>Method:</span>
                        <span class="font-semibold text-slate-900 dark:text-white">{{ $order->paymentMethodLabel() }}</span>
                    </div>
                    @if($order->payment_reference)
                        <div class="flex justify-between gap-2">
                            <span>Reference:</span>
                            <span class="font-mono text-slate-900 dark:text-white">{{ $order->payment_reference }}</span>
                        </div>
                    @endif
                    @if($order->payment_verified_at)
                        <div class="flex justify-between gap-2">
                            <span>Verified:</span>
                            <span class="text-right">{{ $order->payment_verified_at->format('M d, h:i A') }} @if($order->paymentVerifiedBy) by {{ $order->paymentVerifiedBy->name }} @endif</span>
                        </div>
                    @endif
                    @if($order->payment_collected_at)
                        <div class="flex justify-between gap-2">
                            <span>COD Collected:</span>
                            <span class="text-right">{{ $order->payment_collected_at->format('M d, h:i A') }} @if($order->paymentCollectedBy) by {{ $order->paymentCollectedBy->name }} @endif</span>
                        </div>
                    @endif
                </div>

                @if($order->proofs->isNotEmpty())
                    <div class="space-y-3 border-t border-slate-100 dark:border-slate-700/70 pt-3">
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">Customer Payment Proofs</div>
                        @foreach($order->proofs as $proof)
                            <div class="rounded-xl border border-slate-200 dark:border-slate-700 p-3 space-y-2.5 text-xs">
                                @if($proof->hasStoredBinary())
                                    <a href="{{ route('business.orders.payment-proof.show', [$order, $proof]) }}" target="_blank" rel="noopener noreferrer" class="block">
                                        <img src="{{ route('business.orders.payment-proof.show', [$order, $proof]) }}"
                                             alt="Payment proof"
                                             onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');"
                                             class="max-h-48 w-full object-contain rounded-lg bg-slate-100 dark:bg-slate-900">
                                        <div class="hidden rounded-lg border border-amber-200 bg-amber-50 dark:border-amber-800/60 dark:bg-amber-950/30 p-3 text-xs text-amber-800 dark:text-amber-300 text-center">
                                            Proof image preview unavailable on disk (reference and metadata remain stored).
                                        </div>
                                    </a>
                                @else
                                    <div class="rounded-lg border border-amber-200 bg-amber-50 dark:border-amber-800/60 dark:bg-amber-950/30 p-3 space-y-1.5 text-xs text-amber-900 dark:text-amber-200">
                                        <div class="font-semibold">Screenshot expired on temporary storage</div>
                                        <p class="text-amber-800/90 dark:text-amber-300/90">
                                            Reference &amp; audit details are preserved below.
                                        </p>
                                        <div class="flex flex-wrap items-center gap-3 pt-1">
                                            <a href="{{ route('business.orders.payment-proof.show', [$order, $proof]) }}" class="font-semibold underline hover:no-underline">
                                                View Proof Record
                                            </a>
                                            @if(!empty($customerTrackingUrl) && $order->payment_status !== 'paid')
                                                <a href="{{ $customerTrackingUrl }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-emerald-700 dark:text-emerald-400 underline hover:no-underline">
                                                    Customer Re-upload Link &rarr;
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                                <div class="flex justify-between items-center gap-2">
                                    <span class="font-mono text-xs truncate">{{ $proof->customer_reference ?: $proof->original_filename }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold uppercase shrink-0 {{ $proof->status === 'approved' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300' : ($proof->status === 'rejected' ? 'bg-rose-100 text-rose-800 dark:bg-rose-500/20 dark:text-rose-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300') }}">
                                        {{ $proof->status }}
                                    </span>
                                </div>
                                @if($proof->customer_note)
                                    <p class="text-xs text-slate-600 dark:text-slate-300">Customer note: {{ $proof->customer_note }}</p>
                                @endif
                                @if($proof->reviewedBy || $proof->review_note)
                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        @if($proof->reviewedBy) Reviewed by {{ $proof->reviewedBy->name }} @endif
                                        @if($proof->reviewed_at) on {{ $proof->reviewed_at->format('M d, h:i A') }} @endif
                                        @if($proof->review_note) &mdash; {{ $proof->review_note }} @endif
                                    </p>
                                @endif
                            </div>
                        @endforeach

                        @if($order->payment_status !== 'paid')
                            <div class="space-y-3 pt-1">
                                <form method="POST" action="{{ route('business.orders.payment.approve', $order) }}" class="space-y-2">
                                    @csrf
                                    <input type="text" name="review_note" placeholder="Approval note (optional)" class="sb-input py-2 text-xs">
                                    <button type="submit" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-semibold transition cursor-pointer flex items-center justify-center gap-1.5">
                                        <x-icon name="check-circle-2" size="sm" />
                                        <span>Approve Payment Proof</span>
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('business.orders.payment.reject', $order) }}" class="space-y-2"
                                      onsubmit="return confirm(@js('Reject this payment proof? The customer will need to upload a valid transfer receipt.'))">
                                    @csrf
                                    <input type="text" name="review_note" required placeholder="Rejection reason (required)" class="sb-input py-2 text-xs">
                                    <button type="submit" class="w-full py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-semibold transition cursor-pointer flex items-center justify-center gap-1.5">
                                        <x-icon name="x" size="sm" />
                                        <span>Reject Payment Proof</span>
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                @endif

                @if($order->payment_method === 'cod' && $order->payment_status !== 'paid')
                    <form method="POST" action="{{ route('business.orders.payment.collect-cod', $order) }}" class="space-y-2 border-t border-slate-100 dark:border-slate-700/70 pt-3">
                        @csrf
                        <input type="text" name="collection_note" placeholder="Delivery collection note (optional)" class="sb-input py-2 text-xs">
                        <button type="submit" class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold transition cursor-pointer">
                            Mark Cash on Delivery Collected
                        </button>
                    </form>
                @endif

                <!-- Manual Payment Override (collapsible when proofs are awaiting review to reduce decision clutter) -->
                <details {{ $hasUnsettledProof ? '' : 'open' }} class="border-t border-slate-100 dark:border-slate-700/70 pt-3">
                    <summary class="text-xs font-semibold text-slate-600 dark:text-slate-300 cursor-pointer hover:text-brand-600 dark:hover:text-brand-400 select-none">
                        {{ $hasUnsettledProof ? 'Manual Payment Override (Advanced)' : 'Update Payment Status & Method' }}
                    </summary>
                    <form method="POST" action="{{ route('business.orders.update-payment', $order) }}" class="space-y-3 mt-3"
                          onsubmit="return (this.payment_status.value !== 'refunded' && this.payment_status.value !== 'rejected') || confirm('Are you sure you want to mark this payment as ' + this.payment_status.value + '?')">
                        @csrf
                        <div>
                            <label for="order_pay_status" class="sb-label">{{ __('Payment Status') }}</label>
                            <select id="order_pay_status" name="payment_status"
                                    class="w-full text-sm font-semibold text-slate-900 dark:text-white bg-white dark:bg-gray-900 border border-slate-300 dark:border-gray-700 rounded-xl py-2.5 px-3 focus:ring-brand-500 focus:border-brand-500">
                                <option value="unpaid" {{ $order->payment_status === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                                <option value="pending_verification" {{ $order->payment_status === 'pending_verification' ? 'selected' : '' }}>Pending Verification</option>
                                <option value="pending_collection" {{ $order->payment_status === 'pending_collection' ? 'selected' : '' }}>Pending Collection</option>
                                <option value="paid" {{ $order->payment_status === 'paid' ? 'selected' : '' }}>Paid</option>
                                <option value="rejected" {{ $order->payment_status === 'rejected' ? 'selected' : '' }}>Rejected</option>
                                <option value="failed" {{ $order->payment_status === 'failed' ? 'selected' : '' }}>Failed</option>
                                <option value="refunded" {{ $order->payment_status === 'refunded' ? 'selected' : '' }}>Refunded</option>
                            </select>
                        </div>

                        <div>
                            <label for="order_pay_method" class="sb-label">{{ __('Payment Method') }}</label>
                            <select id="order_pay_method" name="payment_method"
                                    class="w-full text-sm font-semibold text-slate-900 dark:text-white bg-white dark:bg-gray-900 border border-slate-300 dark:border-gray-700 rounded-xl py-2.5 px-3 focus:ring-brand-500 focus:border-brand-500">
                                <option value="cash" {{ $order->payment_method === 'cash' ? 'selected' : '' }}>Cash</option>
                                <option value="cod" {{ $order->payment_method === 'cod' ? 'selected' : '' }}>Cash on Delivery</option>
                                <option value="khqr" {{ $order->payment_method === 'khqr' ? 'selected' : '' }}>Bakong KHQR</option>
                                <option value="aba_payway" {{ $order->payment_method === 'aba_payway' ? 'selected' : '' }}>ABA PayWay</option>
                                <option value="bank_transfer" {{ $order->payment_method === 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                                <option value="static_qr" {{ $order->payment_method === 'static_qr' ? 'selected' : '' }}>Static QR</option>
                                <option value="card" {{ $order->payment_method === 'card' ? 'selected' : '' }}>Credit / Debit Card</option>
                            </select>
                        </div>

                        <button type="submit" class="w-full py-2.5 bg-navy-950 hover:bg-slate-800 dark:bg-slate-700 dark:hover:bg-slate-600 text-white rounded-xl text-sm font-semibold shadow-xs transition cursor-pointer">
                            {{ __('Update Payment') }}
                        </button>
                    </form>
                </details>
            </div>

            <!-- Customer Information -->
            <div class="sb-card p-6 space-y-3">
                <h3 class="font-bold text-base text-slate-900 dark:text-white">{{ __('Customer Information') }}</h3>

                <div>
                    <span class="text-xs text-slate-500 dark:text-slate-400 block">{{ __('Name') }}</span>
                    <span class="font-semibold text-slate-900 dark:text-white text-sm">{{ $order->customer_name }}</span>
                </div>

                <div>
                    <span class="text-xs text-slate-500 dark:text-slate-400 block">{{ __('Phone') }}</span>
                    <a href="tel:{{ $order->customer_phone }}" class="font-semibold text-brand-600 dark:text-brand-400 text-sm font-mono hover:underline">
                        {{ $order->customer_phone }}
                    </a>
                </div>

                @if($order->delivery_address)
                    <div>
                        <span class="text-xs text-slate-500 dark:text-slate-400 block">{{ __('Delivery Address') }}</span>
                        <span class="text-sm text-slate-800 dark:text-slate-200 leading-relaxed">{{ $order->delivery_address }}</span>
                    </div>
                @endif

                @if($order->notes)
                    <div class="pt-2 border-t border-slate-100 dark:border-slate-700/70">
                        <span class="text-xs text-slate-500 dark:text-slate-400 block">{{ __('Customer Instructions') }}</span>
                        <p class="text-xs text-slate-600 dark:text-slate-300 italic mt-0.5">{{ $order->notes }}</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
</x-business-layout>
