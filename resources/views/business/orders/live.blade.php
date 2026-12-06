<x-business-layout title="Live Orders Feed" heading="Live Orders Kanban">
<div class="space-y-6" x-data="{
    soundEnabled: localStorage.getItem('sabayra_kds_sound') !== 'false',
    lastPendingCount: {{ $pending->count() }},
    lastSignature: @js(collect([$pending, $confirmed, $preparing, $ready])->flatten(1)->map(fn($o) => $o->id . ':' . $o->status)->sort()->implode('|')),
    isRefreshing: false,
    toggleSound() {
        this.soundEnabled = !this.soundEnabled;
        localStorage.setItem('sabayra_kds_sound', this.soundEnabled);
        if (this.soundEnabled) this.playAlert();
    },
    playAlert() {
        if (!this.soundEnabled) return;
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'triangle';
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.frequency.setValueAtTime(587.33, ctx.currentTime);
            osc.frequency.exponentialRampToValueAtTime(880, ctx.currentTime + 0.15);
            gain.gain.setValueAtTime(0.3, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.3);
            osc.start();
            osc.stop(ctx.currentTime + 0.3);
        } catch (e) {}
    },
    async syncBoardHtml() {
        try {
            const htmlRes = await fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!htmlRes.ok) return;
            const html = await htmlRes.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const freshBoard = doc.getElementById('live-kanban-board');
            if (freshBoard && this.$refs.kanbanBoard) {
                this.$refs.kanbanBoard.innerHTML = freshBoard.innerHTML;
            }
        } catch (e) {}
    },
    async pollLiveOrders(manual = false) {
        if (this.isRefreshing) return;
        this.isRefreshing = true;
        try {
            const res = await fetch('{{ route('business.orders.live.poll') }}');
            const data = await res.json();
            const newPending = (data.orders || []).filter(o => o.status === 'pending').length;
            const newSig = (data.orders || []).map(o => o.id + ':' + o.status).sort().join('|');
            if (data.has_pending && newPending > this.lastPendingCount) {
                this.playAlert();
                window.sbToast?.({ type: 'info', title: 'New Order Received', message: 'A new order arrived in Pending.' });
            }
            this.lastPendingCount = newPending;
            if (manual || newSig !== this.lastSignature) {
                this.lastSignature = newSig;
                await this.syncBoardHtml();
            }
        } catch (e) {
            if (manual) {
                window.sbToast?.({ type: 'error', message: 'Failed to refresh live orders.' });
            }
        } finally {
            this.isRefreshing = false;
        }
    },
    init() {
        setInterval(() => this.pollLiveOrders(false), 10000);
    }
}">

    <!-- Top Live Status & Control Bar -->
    <div class="sb-card p-4 sm:p-5 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <span class="relative flex h-3 w-3 shrink-0">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-3 w-3 bg-emerald-500"></span>
            </span>
            <div>
                <h3 class="text-sm font-bold text-slate-900 dark:text-white flex flex-wrap items-center gap-2">
                    <span>Real-Time Kitchen &amp; Floor Feed</span>
                    <span class="text-[11px] bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30 px-2 py-0.5 rounded-full font-mono font-semibold">10s AUTO-SYNC</span>
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">Incoming QR orders, Touch POS checkouts, and fulfillment queue</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" @click="toggleSound()"
                    class="px-3 py-2 rounded-xl text-xs font-semibold border transition flex items-center gap-1.5"
                    :class="soundEnabled ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30' : 'bg-slate-100 text-slate-500 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700'">
                <x-icon name="volume-2" size="sm" x-show="soundEnabled" />
                <x-icon name="volume-x" size="sm" x-show="!soundEnabled" x-cloak />
                <span x-text="soundEnabled ? 'Sound Alerts: ON' : 'Sound Alerts: OFF'"></span>
            </button>

            <button type="button" @click="pollLiveOrders(true)" :disabled="isRefreshing"
                    class="sb-btn-secondary py-2 px-3 text-xs">
                <x-icon name="refresh-cw" size="sm" x-bind:class="isRefreshing ? 'animate-spin text-brand-500' : ''" />
                <span>Refresh</span>
            </button>

            <a href="{{ route('business.kitchen.index') }}" target="_blank" rel="noopener noreferrer"
               class="sb-btn-primary py-2 px-3.5 text-xs">
                <x-icon name="chef-hat" size="sm" />
                <span>Fullscreen KDS</span>
                <x-icon name="arrow-right" size="xs" />
            </a>
        </div>
    </div>

    <!-- 4-Column Live Kanban Board -->
    <div id="live-kanban-board" x-ref="kanbanBoard" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4 items-start">

        <!-- Column 1: New / Pending -->
        <div class="bg-amber-50/70 dark:bg-slate-900/50 p-3.5 rounded-2xl border border-amber-200/80 dark:border-slate-800 flex flex-col min-h-[460px]">
            <div class="flex items-center justify-between pb-3 mb-3 border-b border-amber-200/70 dark:border-slate-800">
                <span class="text-xs font-bold uppercase text-amber-800 dark:text-amber-400 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                    1. New Pending ({{ $pending->count() }})
                </span>
                <span class="text-[10px] text-amber-700 dark:text-amber-300 font-mono font-bold bg-amber-100 dark:bg-amber-500/20 px-2 py-0.5 rounded-full">ACTION NEEDED</span>
            </div>

            <div class="space-y-3 flex-1 overflow-y-auto max-h-[75vh]">
                @forelse ($pending as $order)
                    @php
                        $pendingKhr = $order->total_khr > 0 ? $order->total_khr : $business->khrEquivalent($order->total_amount);
                    @endphp
                    <div class="p-4 bg-white dark:bg-slate-800 rounded-xl border border-amber-200 dark:border-amber-500/30 shadow-xs space-y-3 transition hover:shadow-md">
                        <div class="flex items-center justify-between">
                            <a href="{{ route('business.orders.show', $order) }}" class="font-bold font-mono text-slate-900 dark:text-white text-sm hover:text-brand-600">#{{ $order->order_number }}</a>
                            <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ $order->created_at->diffForHumans() }}</span>
                        </div>
                        <div class="flex items-center justify-between text-xs gap-2">
                            <span class="font-semibold text-slate-700 dark:text-slate-200 truncate">
                                {{ $order->table ? ($order->table->name ?? 'Table ' . $order->table->table_number) : ($order->customer_name ?: 'Takeaway Guest') }}
                            </span>
                            <span class="text-[10px] uppercase font-bold px-2 py-0.5 rounded shrink-0 {{ $order->order_type === 'dine_in' ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300' }}">
                                {{ str_replace('_', ' ', $order->order_type) }}
                            </span>
                        </div>
                        <div class="text-xs text-slate-600 dark:text-slate-300 divide-y divide-slate-100 dark:divide-slate-700/60 pt-1">
                            @foreach ($order->items as $it)
                                <div class="py-1 flex justify-between items-start gap-2">
                                    <span>
                                        <strong class="text-brand-600 dark:text-brand-400 font-bold">{{ (int) $it->quantity }}x</strong> {{ $it->product_name }}
                                        @if ($it->variant)
                                            <span class="text-[11px] text-slate-500 dark:text-slate-400">({{ $it->variant->name }})</span>
                                        @endif
                                    </span>
                                    <span class="font-mono text-slate-500 dark:text-slate-400 tabular-nums shrink-0">${{ number_format($it->subtotal, 2) }}</span>
                                </div>
                            @endforeach
                        </div>
                        @if ($order->notes)
                            <div class="p-2 rounded-lg bg-amber-50 dark:bg-amber-950/30 border border-amber-200/70 dark:border-amber-900/40 text-xs text-amber-800 dark:text-amber-300">
                                <strong>Note:</strong> {{ $order->notes }}
                            </div>
                        @endif
                        <div class="pt-2 flex justify-between items-center border-t border-slate-100 dark:border-slate-700/60">
                            <div>
                                <span class="text-sm font-bold text-emerald-600 dark:text-emerald-400 font-mono tabular-nums">${{ number_format($order->total_amount, 2) }}</span>
                                <span class="text-[11px] text-slate-500 dark:text-slate-400 block font-mono tabular-nums">{{ number_format($pendingKhr) }} ៛</span>
                            </div>
                            <form method="POST" action="{{ route('business.orders.update-status', $order) }}">
                                @csrf
                                <input type="hidden" name="status" value="confirmed" />
                                <button type="submit" class="px-3 py-2 bg-amber-600 hover:bg-amber-500 text-white rounded-xl text-xs font-semibold shadow-2xs transition flex items-center gap-1">
                                    <span>Accept</span>
                                    <x-icon name="check" size="xs" />
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-xs text-slate-500 dark:text-slate-400 font-medium">No new pending tickets.</div>
                @endforelse
            </div>
        </div>

        <!-- Column 2: Confirmed / Queued -->
        <div class="bg-blue-50/70 dark:bg-slate-900/50 p-3.5 rounded-2xl border border-blue-200/80 dark:border-slate-800 flex flex-col min-h-[460px]">
            <div class="flex items-center justify-between pb-3 mb-3 border-b border-blue-200/70 dark:border-slate-800">
                <span class="text-xs font-bold uppercase text-blue-800 dark:text-blue-400 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                    2. Confirmed ({{ $confirmed->count() }})
                </span>
                <span class="text-[10px] text-blue-700 dark:text-blue-300 font-mono font-bold bg-blue-100 dark:bg-blue-500/20 px-2 py-0.5 rounded-full">QUEUED</span>
            </div>

            <div class="space-y-3 flex-1 overflow-y-auto max-h-[75vh]">
                @forelse ($confirmed as $order)
                    <div class="p-4 bg-white dark:bg-slate-800 rounded-xl border border-blue-200 dark:border-blue-500/30 shadow-xs space-y-3 transition hover:shadow-md">
                        <div class="flex items-center justify-between">
                            <a href="{{ route('business.orders.show', $order) }}" class="font-bold font-mono text-slate-900 dark:text-white text-sm hover:text-brand-600">#{{ $order->order_number }}</a>
                            <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ $order->created_at->diffForHumans() }}</span>
                        </div>
                        <div class="flex items-center justify-between text-xs gap-2">
                            <span class="font-semibold text-slate-700 dark:text-slate-200 truncate">
                                {{ $order->table ? ($order->table->name ?? 'Table ' . $order->table->table_number) : ($order->customer_name ?: 'Takeaway Guest') }}
                            </span>
                            <span class="text-[10px] text-blue-700 dark:text-blue-300 font-semibold bg-blue-50 dark:bg-blue-500/20 px-2 py-0.5 rounded shrink-0">Queued</span>
                        </div>
                        <div class="text-xs text-slate-600 dark:text-slate-300 divide-y divide-slate-100 dark:divide-slate-700/60 pt-1">
                            @foreach ($order->items as $it)
                                <div class="py-1 flex justify-between items-start gap-2">
                                    <span><strong class="text-blue-600 dark:text-blue-400 font-bold">{{ (int) $it->quantity }}x</strong> {{ $it->product_name }}</span>
                                    <span class="font-mono text-slate-500 dark:text-slate-400 tabular-nums shrink-0">${{ number_format($it->subtotal, 2) }}</span>
                                </div>
                            @endforeach
                        </div>
                        <div class="pt-2 flex justify-between items-center border-t border-slate-100 dark:border-slate-700/60">
                            <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400 font-mono tabular-nums">${{ number_format($order->total_amount, 2) }}</span>
                            <form method="POST" action="{{ route('business.orders.update-status', $order) }}">
                                @csrf
                                <input type="hidden" name="status" value="preparing" />
                                <button type="submit" class="px-3 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-semibold shadow-2xs transition flex items-center gap-1">
                                    <span>Send to Kitchen</span>
                                    <x-icon name="arrow-right" size="xs" />
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-xs text-slate-500 dark:text-slate-400 font-medium">No confirmed tickets queued.</div>
                @endforelse
            </div>
        </div>

        <!-- Column 3: In Kitchen / Preparing -->
        <div class="bg-purple-50/70 dark:bg-slate-900/50 p-3.5 rounded-2xl border border-purple-200/80 dark:border-slate-800 flex flex-col min-h-[460px]">
            <div class="flex items-center justify-between pb-3 mb-3 border-b border-purple-200/70 dark:border-slate-800">
                <span class="text-xs font-bold uppercase text-purple-800 dark:text-purple-400 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-purple-500 animate-pulse"></span>
                    3. In Kitchen ({{ $preparing->count() }})
                </span>
                <span class="text-[10px] text-purple-700 dark:text-purple-300 font-mono font-bold bg-purple-100 dark:bg-purple-500/20 px-2 py-0.5 rounded-full">PREPARING</span>
            </div>

            <div class="space-y-3 flex-1 overflow-y-auto max-h-[75vh]">
                @forelse ($preparing as $order)
                    <div class="p-4 bg-white dark:bg-slate-800 rounded-xl border border-purple-200 dark:border-purple-500/30 shadow-xs space-y-3 transition hover:shadow-md">
                        <div class="flex items-center justify-between">
                            <a href="{{ route('business.orders.show', $order) }}" class="font-bold font-mono text-slate-900 dark:text-white text-sm hover:text-brand-600">#{{ $order->order_number }}</a>
                            <span class="text-[10px] text-purple-700 dark:text-purple-300 font-mono font-semibold bg-purple-50 dark:bg-purple-500/20 px-2 py-0.5 rounded">Preparing</span>
                        </div>
                        <div class="flex items-center justify-between text-xs gap-2">
                            <span class="font-semibold text-slate-700 dark:text-slate-200 truncate">
                                {{ $order->table ? ($order->table->name ?? 'Table ' . $order->table->table_number) : ($order->customer_name ?: 'Takeaway Guest') }}
                            </span>
                            <span class="text-[11px] text-slate-500 dark:text-slate-400 shrink-0">{{ $order->created_at->diffForHumans() }}</span>
                        </div>
                        <div class="text-xs text-slate-600 dark:text-slate-300 divide-y divide-slate-100 dark:divide-slate-700/60 pt-1">
                            @foreach ($order->items as $it)
                                <div class="py-1 flex justify-between items-start gap-2">
                                    <span><strong class="text-purple-600 dark:text-purple-400 font-bold">{{ (int) $it->quantity }}x</strong> {{ $it->product_name }}</span>
                                    <span class="font-mono text-slate-500 dark:text-slate-400 tabular-nums shrink-0">${{ number_format($it->subtotal, 2) }}</span>
                                </div>
                            @endforeach
                        </div>
                        <div class="pt-2 flex justify-between items-center border-t border-slate-100 dark:border-slate-700/60">
                            <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400 font-mono tabular-nums">${{ number_format($order->total_amount, 2) }}</span>
                            <form method="POST" action="{{ route('business.orders.update-status', $order) }}">
                                @csrf
                                <input type="hidden" name="status" value="ready" />
                                <button type="submit" class="px-3 py-2 bg-purple-600 hover:bg-purple-500 text-white rounded-xl text-xs font-semibold shadow-2xs transition flex items-center gap-1">
                                    <span>Mark Ready</span>
                                    <x-icon name="arrow-right" size="xs" />
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-xs text-slate-500 dark:text-slate-400">Kitchen is idle. No active tickets.</div>
                @endforelse
            </div>
        </div>

        <!-- Column 4: Ready for Service / Pickup -->
        <div class="bg-emerald-50/70 dark:bg-slate-900/50 p-3.5 rounded-2xl border border-emerald-200/80 dark:border-slate-800 flex flex-col min-h-[460px]">
            <div class="flex items-center justify-between pb-3 mb-3 border-b border-emerald-200/70 dark:border-slate-800">
                <span class="text-xs font-bold uppercase text-emerald-800 dark:text-emerald-400 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    4. Ready ({{ $ready->count() }})
                </span>
                <span class="text-[10px] text-emerald-700 dark:text-emerald-300 font-mono font-bold bg-emerald-100 dark:bg-emerald-500/20 px-2 py-0.5 rounded-full">PICKUP</span>
            </div>

            <div class="space-y-3 flex-1 overflow-y-auto max-h-[75vh]">
                @forelse ($ready as $order)
                    @php
                        $readyKhr = $order->total_khr > 0 ? $order->total_khr : $business->khrEquivalent($order->total_amount);
                    @endphp
                    <div class="p-4 bg-white dark:bg-slate-800 rounded-xl border border-emerald-200 dark:border-emerald-500/30 shadow-xs space-y-3 transition hover:shadow-md">
                        <div class="flex items-center justify-between">
                            <a href="{{ route('business.orders.show', $order) }}" class="font-bold font-mono text-slate-900 dark:text-white text-sm hover:text-brand-600">#{{ $order->order_number }}</a>
                            <span class="text-[10px] text-emerald-700 dark:text-emerald-300 font-mono font-semibold bg-emerald-50 dark:bg-emerald-500/20 px-2 py-0.5 rounded">Ready</span>
                        </div>
                        <div class="flex items-center justify-between text-xs gap-2">
                            <span class="font-semibold text-slate-700 dark:text-slate-200 truncate">
                                {{ $order->table ? ($order->table->name ?? 'Table ' . $order->table->table_number) : ($order->customer_name ?: 'Takeaway Guest') }}
                            </span>
                            <span class="text-[11px] text-slate-500 dark:text-slate-400 shrink-0">{{ $order->created_at->diffForHumans() }}</span>
                        </div>
                        <div class="text-xs text-slate-600 dark:text-slate-300 divide-y divide-slate-100 dark:divide-slate-700/60 pt-1">
                            @foreach ($order->items as $it)
                                <div class="py-1 flex justify-between items-start gap-2">
                                    <span><strong class="text-emerald-600 dark:text-emerald-400 font-bold">{{ (int) $it->quantity }}x</strong> {{ $it->product_name }}</span>
                                    <span class="font-mono text-slate-500 dark:text-slate-400 tabular-nums shrink-0">${{ number_format($it->subtotal, 2) }}</span>
                                </div>
                            @endforeach
                        </div>
                        <div class="pt-2 flex justify-between items-center border-t border-slate-100 dark:border-slate-700/60 gap-2">
                            <div>
                                <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400 font-mono tabular-nums">${{ number_format($order->total_amount, 2) }}</span>
                                <span class="text-[11px] text-slate-500 dark:text-slate-400 block font-mono tabular-nums">{{ number_format($readyKhr) }} ៛</span>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <a href="{{ route('business.orders.receipt', $order) }}" target="_blank" rel="noopener noreferrer"
                                   class="p-2 bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200 rounded-xl text-xs font-semibold transition" title="Print Receipt">
                                    <x-icon name="printer" size="xs" />
                                </a>
                                <form method="POST" action="{{ route('business.orders.update-status', $order) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="completed" />
                                    <button type="submit" class="px-3 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-semibold shadow-2xs transition flex items-center gap-1">
                                        <span>Complete</span>
                                        <x-icon name="check" size="xs" />
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-xs text-slate-500 dark:text-slate-400 font-medium">No orders awaiting pickup or delivery.</div>
                @endforelse
            </div>
        </div>

    </div>
</div>
</x-business-layout>
