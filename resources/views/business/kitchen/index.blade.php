<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Kitchen Display System (KDS) - {{ $business->name ?? 'SABAYRA' }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #0f172a; }
        ::-webkit-scrollbar-thumb { background: #334155; border-radius: 9999px; }
    </style>
</head>
<body class="min-h-dvh lg:h-dvh text-slate-100 bg-slate-950 font-sans antialiased flex flex-col overflow-x-clip lg:overflow-hidden select-none {{ app()->getLocale() === 'km' ? 'font-khmer' : '' }}"
      x-data="kitchenDisplay()"
      x-init="initKds()"
      x-cloak>

    <!-- Top Control Bar -->
    <header class="h-16 bg-navy-950 border-b border-slate-800 px-3 sm:px-5 flex items-center justify-between gap-2 shrink-0 shadow-lg z-20 min-w-0">
        <div class="flex items-center gap-3 min-w-0 flex-1">
            <a href="{{ route('business.dashboard') }}" aria-label="Back to Dashboard" title="Back to Dashboard"
               class="p-2 rounded-xl bg-slate-900 border border-slate-800 text-slate-400 hover:text-white hover:bg-slate-800 transition shrink-0">
                <x-icon name="arrow-left" size="md" />
            </a>
            <div class="flex items-center gap-2.5 min-w-0 flex-1">
                <img src="{{ asset('images/sabayra-icon.png') }}" alt="SABAYRA" class="w-8 h-8 rounded-lg object-contain shrink-0" />
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="text-brand-500 font-black tracking-tight text-base sm:text-lg leading-none truncate">SABAYRA</span>
                        <span class="bg-rose-500/20 text-rose-400 text-[10px] font-mono font-bold px-1.5 py-0.5 rounded border border-rose-500/30 shrink-0">KDS</span>
                    </div>
                    <p class="text-xs text-slate-400 font-medium truncate">{{ $business->name ?? 'Kitchen' }}</p>
                </div>
            </div>
        </div>

        <!-- Desktop Order Type Filter Tabs -->
        <div class="hidden lg:flex items-center gap-1.5 bg-slate-900 p-1 rounded-xl border border-slate-800 shrink-0">
            <button type="button" @click="filterType = 'all'"
                    :class="filterType === 'all' ? 'bg-brand-500 text-white font-semibold shadow-sm' : 'text-slate-400 hover:text-slate-200'"
                    class="px-3 py-1.5 rounded-lg text-xs transition flex items-center gap-1.5">
                <span>All Orders</span>
                <span class="bg-black/30 text-[10px] px-1.5 py-0.5 rounded-full font-mono" x-text="orders.length"></span>
            </button>
            <button type="button" @click="filterType = 'dine_in'"
                    :class="filterType === 'dine_in' ? 'bg-indigo-600 text-white font-semibold shadow-sm' : 'text-slate-400 hover:text-slate-200'"
                    class="px-3 py-1.5 rounded-lg text-xs transition flex items-center gap-1.5">
                <span>Dine-In</span>
                <span class="bg-black/30 text-[10px] px-1.5 py-0.5 rounded-full font-mono" x-text="orders.filter(o => o.order_type === 'dine_in').length"></span>
            </button>
            <button type="button" @click="filterType = 'takeaway'"
                    :class="filterType === 'takeaway' ? 'bg-emerald-600 text-white font-semibold shadow-sm' : 'text-slate-400 hover:text-slate-200'"
                    class="px-3 py-1.5 rounded-lg text-xs transition flex items-center gap-1.5">
                <span>Takeaway</span>
                <span class="bg-black/30 text-[10px] px-1.5 py-0.5 rounded-full font-mono" x-text="orders.filter(o => o.order_type === 'takeaway').length"></span>
            </button>
            <button type="button" @click="filterType = 'delivery'"
                    :class="filterType === 'delivery' ? 'bg-purple-600 text-white font-semibold shadow-sm' : 'text-slate-400 hover:text-slate-200'"
                    class="px-3 py-1.5 rounded-lg text-xs transition flex items-center gap-1.5">
                <span>Delivery</span>
                <span class="bg-black/30 text-[10px] px-1.5 py-0.5 rounded-full font-mono" x-text="orders.filter(o => o.order_type === 'delivery').length"></span>
            </button>
        </div>

        <!-- Right Controls -->
        <div class="flex items-center gap-2 sm:gap-3 shrink-0">
            <div class="hidden lg:flex flex-col text-right">
                <span class="text-sm font-mono font-bold text-slate-200 tabular-nums" x-text="currentTime"></span>
                <span class="text-[10px] text-slate-400 uppercase tracking-wider">Phnom Penh Time</span>
            </div>

            <div class="h-6 w-px bg-slate-800 hidden lg:block"></div>

            <button type="button" @click="soundEnabled = !soundEnabled; if(soundEnabled) playChime();"
                    :class="soundEnabled ? 'bg-emerald-500/20 text-emerald-400 border-emerald-500/40' : 'bg-slate-800 text-slate-400 border-slate-700'"
                    class="px-3 py-2 rounded-xl border text-xs font-semibold flex items-center gap-1.5 transition"
                    title="Audio Chime Alert on New Orders">
                <x-icon name="volume-2" size="sm" x-show="soundEnabled" />
                <x-icon name="volume-x" size="sm" x-show="!soundEnabled" x-cloak />
                <span class="text-xs hidden sm:inline" x-text="soundEnabled ? 'Chime ON' : 'Muted'"></span>
            </button>

            <button type="button" @click="fetchOrders()"
                    aria-label="Refresh kitchen feed"
                    class="px-3 py-2 rounded-xl bg-slate-800 text-slate-300 hover:text-white border border-slate-700 flex items-center gap-1.5 transition text-xs">
                <x-icon name="refresh-cw" size="sm" x-bind:class="isFetching ? 'animate-spin text-brand-400' : ''" />
                <span class="font-mono text-[11px] hidden sm:inline tabular-nums" x-text="pollCountdown + 's'"></span>
            </button>

            <button type="button" @click="toggleFullscreen()"
                    class="p-2 rounded-xl bg-slate-800 text-slate-300 hover:text-white border border-slate-700 transition"
                    title="Toggle Fullscreen" aria-label="Toggle Fullscreen">
                <x-icon name="external-link" size="sm" />
            </button>
        </div>
    </header>

    <!-- Mobile & Tablet Filter Strip -->
    <div class="lg:hidden bg-slate-900/90 border-b border-slate-800 px-3 py-2 flex items-center gap-2 overflow-x-auto no-scrollbar shrink-0">
        <button type="button" @click="filterType = 'all'"
                :class="filterType === 'all' ? 'bg-brand-500 text-white font-semibold shadow-sm' : 'bg-slate-800 text-slate-300'"
                class="px-3 py-1.5 rounded-xl text-xs whitespace-nowrap transition flex items-center gap-1.5">
            <span>All</span>
            <span class="bg-black/30 text-[10px] px-1.5 py-0.5 rounded-full font-mono" x-text="orders.length"></span>
        </button>
        <button type="button" @click="filterType = 'dine_in'"
                :class="filterType === 'dine_in' ? 'bg-indigo-600 text-white font-semibold shadow-sm' : 'bg-slate-800 text-slate-300'"
                class="px-3 py-1.5 rounded-xl text-xs whitespace-nowrap transition flex items-center gap-1.5">
            <span>Dine-In</span>
            <span class="bg-black/30 text-[10px] px-1.5 py-0.5 rounded-full font-mono" x-text="orders.filter(o => o.order_type === 'dine_in').length"></span>
        </button>
        <button type="button" @click="filterType = 'takeaway'"
                :class="filterType === 'takeaway' ? 'bg-emerald-600 text-white font-semibold shadow-sm' : 'bg-slate-800 text-slate-300'"
                class="px-3 py-1.5 rounded-xl text-xs whitespace-nowrap transition flex items-center gap-1.5">
            <span>Takeaway</span>
            <span class="bg-black/30 text-[10px] px-1.5 py-0.5 rounded-full font-mono" x-text="orders.filter(o => o.order_type === 'takeaway').length"></span>
        </button>
        <button type="button" @click="filterType = 'delivery'"
                :class="filterType === 'delivery' ? 'bg-purple-600 text-white font-semibold shadow-sm' : 'bg-slate-800 text-slate-300'"
                class="px-3 py-1.5 rounded-xl text-xs whitespace-nowrap transition flex items-center gap-1.5">
            <span>Delivery</span>
            <span class="bg-black/30 text-[10px] px-1.5 py-0.5 rounded-full font-mono" x-text="orders.filter(o => o.order_type === 'delivery').length"></span>
        </button>
    </div>

    <!-- Main Ticket Stage -->
    <main class="flex-1 p-3 sm:p-4 md:p-6 overflow-y-auto lg:overflow-x-auto lg:overflow-y-hidden min-h-0">
        <div x-show="filteredOrders().length === 0" x-cloak
             class="h-full flex flex-col items-center justify-center text-center p-6 sm:p-8">
            <div class="w-20 h-20 rounded-2xl bg-slate-900 border border-slate-800 flex items-center justify-center text-emerald-400 mb-4 shadow-xl">
                <x-icon name="check-circle-2" size="2xl" />
            </div>
            <h2 class="text-xl font-bold text-slate-100">Kitchen Queue All Clear!</h2>
            <p class="text-slate-400 text-sm mt-1 max-w-sm">No pending or cooking tickets right now. Incoming orders will appear here automatically with an audio chime.</p>
        </div>

        <div x-show="filteredOrders().length > 0"
             class="grid grid-cols-1 md:grid-cols-2 lg:flex lg:flex-nowrap gap-4 lg:h-full lg:pb-2">
            <template x-for="order in filteredOrders()" :key="order.id">
                <div class="w-full lg:w-80 xl:w-96 shrink-0 lg:h-full flex flex-col rounded-2xl border shadow-2xl overflow-hidden transition-all duration-300"
                     :class="{
                        'bg-slate-900 border-amber-500/50': order.status === 'confirmed',
                        'bg-slate-900 border-blue-500/50': order.status === 'preparing',
                        'bg-slate-900 border-emerald-500/50': order.status === 'ready',
                        'border-rose-500 ring-2 ring-rose-500/30': order.elapsed_minutes >= 15
                     }">

                    <!-- Ticket Header -->
                    <div class="p-3.5 border-b border-slate-800 shrink-0"
                         :class="{
                            'bg-amber-500/10': order.status === 'confirmed',
                            'bg-blue-500/10': order.status === 'preparing',
                            'bg-emerald-500/10': order.status === 'ready'
                         }">
                        <div class="flex items-center justify-between">
                            <span class="font-mono font-extrabold text-lg tracking-wider"
                                  :class="{
                                    'text-amber-400': order.status === 'confirmed',
                                    'text-blue-400': order.status === 'preparing',
                                    'text-emerald-400': order.status === 'ready'
                                  }"
                                  x-text="'#' + order.order_number.slice(-4)">
                            </span>

                            <div class="flex items-center gap-1.5">
                                <span class="text-[11px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full"
                                      :class="{
                                        'bg-indigo-500/20 text-indigo-300 border border-indigo-500/30': order.order_type === 'dine_in',
                                        'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30': order.order_type === 'takeaway',
                                        'bg-purple-500/20 text-purple-300 border border-purple-500/30': order.order_type === 'delivery'
                                      }"
                                      x-text="order.order_type.replace('_', ' ')">
                                </span>

                                <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full font-mono"
                                      :class="{
                                        'bg-amber-500 text-slate-950': order.status === 'confirmed',
                                        'bg-blue-500 text-white': order.status === 'preparing',
                                        'bg-emerald-500 text-white': order.status === 'ready'
                                      }"
                                      x-text="order.status">
                                </span>
                            </div>
                        </div>

                        <div class="mt-2 flex items-center justify-between text-xs">
                            <div class="flex items-center gap-1.5 text-slate-300 font-semibold truncate">
                                <x-icon name="store" size="sm" class="text-slate-400 shrink-0" />
                                <span x-text="order.table_name || order.customer_name || 'Counter Order'"></span>
                            </div>

                            <div class="flex items-center gap-1 font-mono font-bold text-xs tabular-nums"
                                 :class="{
                                    'text-slate-400': order.elapsed_minutes < 10,
                                    'text-amber-400': order.elapsed_minutes >= 10 && order.elapsed_minutes < 15,
                                    'text-rose-400 font-extrabold animate-pulse': order.elapsed_minutes >= 15
                                 }">
                                <x-icon name="clock" size="xs" />
                                <span x-text="order.elapsed_minutes + 'm'"></span>
                            </div>
                        </div>

                        <template x-if="order.notes">
                            <div class="mt-2 p-2 rounded-xl bg-rose-950/40 border border-rose-500/30 text-xs text-rose-200 flex items-start gap-1.5">
                                <span class="font-bold text-rose-400 shrink-0">NOTE:</span>
                                <span class="break-words" x-text="order.notes"></span>
                            </div>
                        </template>
                    </div>

                    <!-- Items List -->
                    <div class="p-3.5 space-y-3 overflow-y-auto flex-1 divide-y divide-slate-800/80">
                        <template x-for="item in order.items" :key="item.id">
                            <div class="pt-2.5 first:pt-0">
                                <div class="flex items-start gap-2.5">
                                    <span class="w-7 h-7 rounded-lg bg-slate-800 text-brand-400 font-mono font-extrabold flex items-center justify-center text-xs shrink-0 border border-slate-700"
                                          x-text="item.quantity + 'x'">
                                    </span>
                                    <div>
                                        <p class="font-semibold text-sm text-slate-100 leading-snug" x-text="item.product_name"></p>
                                        <template x-if="item.variant_name">
                                            <p class="text-xs text-brand-400 font-medium" x-text="'Option: ' + item.variant_name"></p>
                                        </template>
                                    </div>
                                </div>

                                <template x-if="item.addons && item.addons.length > 0">
                                    <div class="ml-9 mt-1 space-y-0.5">
                                        <template x-for="addon in item.addons" :key="addon.addon_name">
                                            <p class="text-xs text-slate-400 flex items-center gap-1">
                                                <span class="text-slate-500">+</span>
                                                <span x-text="addon.addon_name"></span>
                                                <span x-show="addon.quantity > 1" class="font-mono text-slate-500" x-text="'(' + addon.quantity + 'x)'"></span>
                                            </p>
                                        </template>
                                    </div>
                                </template>

                                <template x-if="item.notes">
                                    <p class="ml-9 mt-1 text-xs text-amber-300 bg-amber-950/30 px-2 py-0.5 rounded-lg border border-amber-500/20 inline-block"
                                       x-text="'Note: ' + item.notes">
                                    </p>
                                </template>
                            </div>
                        </template>
                    </div>

                    <!-- Bump Footer -->
                    <div class="p-3 bg-slate-950/90 border-t border-slate-800 shrink-0">
                        <template x-if="order.status === 'confirmed'">
                            <button type="button" @click="bumpOrder(order, 'preparing')"
                                    :disabled="order.isBumping"
                                    class="w-full min-h-[46px] py-3 px-4 rounded-xl bg-blue-600 hover:bg-blue-500 active:scale-98 disabled:opacity-50 text-white font-bold text-sm uppercase tracking-wider flex items-center justify-center gap-2 transition shadow-lg">
                                <x-icon name="activity" size="sm" />
                                <span>Start Preparing</span>
                            </button>
                        </template>

                        <template x-if="order.status === 'preparing'">
                            <button type="button" @click="bumpOrder(order, 'ready')"
                                    :disabled="order.isBumping"
                                    class="w-full min-h-[46px] py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-500 active:scale-98 disabled:opacity-50 text-white font-bold text-sm uppercase tracking-wider flex items-center justify-center gap-2 transition shadow-lg">
                                <x-icon name="check" size="sm" />
                                <span>Mark Ready</span>
                            </button>
                        </template>

                        <template x-if="order.status === 'ready'">
                            <button type="button" @click="bumpOrder(order, 'completed')"
                                    :disabled="order.isBumping"
                                    class="w-full min-h-[46px] py-3 px-4 rounded-xl bg-slate-700 hover:bg-slate-600 active:scale-98 disabled:opacity-50 text-white font-bold text-sm uppercase tracking-wider flex items-center justify-center gap-2 transition border border-slate-600">
                                <x-icon name="check-circle-2" size="sm" class="text-emerald-400" />
                                <span>Served / Completed</span>
                            </button>
                        </template>
                    </div>
                </div>
            </template>
        </div>
    </main>

    <x-toast-container />

    <script>
        function kitchenDisplay() {
            return {
                orders: @json($formattedOrders),
                filterType: 'all',
                soundEnabled: true,
                currentTime: '',
                pollCountdown: 8,
                pollInterval: null,
                clockInterval: null,
                isFetching: false,
                knownOrderIds: new Set(),

                initKds() {
                    this.orders.forEach(o => this.knownOrderIds.add(o.id));
                    this.updateClock();
                    this.clockInterval = setInterval(() => this.updateClock(), 1000);

                    this.pollInterval = setInterval(() => {
                        this.pollCountdown--;
                        if (this.pollCountdown <= 0) {
                            this.fetchOrders();
                            this.pollCountdown = 8;
                        }
                    }, 1000);
                },

                updateClock() {
                    const now = new Date();
                    this.currentTime = now.toLocaleTimeString('en-US', {
                        timeZone: 'Asia/Phnom_Penh',
                        hour12: false,
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit'
                    });

                    this.orders.forEach(order => {
                        const created = new Date(order.created_at);
                        order.elapsed_minutes = Math.max(0, Math.floor((now - created) / 60000));
                    });
                },

                filteredOrders() {
                    if (this.filterType === 'all') return this.orders;
                    return this.orders.filter(o => o.order_type === this.filterType);
                },

                async fetchOrders() {
                    if (this.isFetching) return;
                    this.isFetching = true;

                    try {
                        const res = await fetch('{{ route("business.kitchen.api") }}', {
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });
                        if (!res.ok) return;
                        const data = await res.json();

                        let hasNewOrders = false;
                        data.orders.forEach(order => {
                            if (!this.knownOrderIds.has(order.id)) {
                                this.knownOrderIds.add(order.id);
                                hasNewOrders = true;
                            }
                        });

                        if (hasNewOrders && this.soundEnabled) {
                            this.playChime();
                        }

                        this.orders = data.orders;
                    } catch (err) {
                        console.error('KDS poll error', err);
                    } finally {
                        this.isFetching = false;
                    }
                },

                async bumpOrder(order, targetStatus) {
                    order.isBumping = true;

                    try {
                        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                        const res = await fetch(`/app/kitchen/orders/${order.id}/bump`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({ target_status: targetStatus })
                        });

                        const data = await res.json();
                        if (res.ok && data.success) {
                            if (targetStatus === 'completed') {
                                this.orders = this.orders.filter(o => o.id !== order.id);
                                window.sbToast?.({ type: 'success', message: `Order #${order.order_number.slice(-4)} completed.` });
                            } else {
                                order.status = targetStatus;
                            }
                        } else {
                            window.sbToast?.({ type: 'error', message: data.message || 'Unable to update ticket status.' });
                        }
                    } catch (err) {
                        window.sbToast?.({ type: 'error', message: 'Network error updating order.' });
                    } finally {
                        order.isBumping = false;
                    }
                },

                playChime() {
                    try {
                        const ctx = new (window.AudioContext || window.webkitAudioContext)();
                        const now = ctx.currentTime;

                        const osc1 = ctx.createOscillator();
                        const gain1 = ctx.createGain();
                        osc1.type = 'sine';
                        osc1.frequency.setValueAtTime(587.33, now);
                        gain1.gain.setValueAtTime(0.3, now);
                        gain1.gain.exponentialRampToValueAtTime(0.001, now + 0.3);
                        osc1.connect(gain1);
                        gain1.connect(ctx.destination);
                        osc1.start(now);
                        osc1.stop(now + 0.3);

                        const osc2 = ctx.createOscillator();
                        const gain2 = ctx.createGain();
                        osc2.type = 'sine';
                        osc2.frequency.setValueAtTime(880, now + 0.15);
                        gain2.gain.setValueAtTime(0.3, now + 0.15);
                        gain2.gain.exponentialRampToValueAtTime(0.001, now + 0.5);
                        osc2.connect(gain2);
                        gain2.connect(ctx.destination);
                        osc2.start(now + 0.15);
                        osc2.stop(now + 0.5);
                    } catch (e) {}
                },

                toggleFullscreen() {
                    if (!document.fullscreenElement) {
                        document.documentElement.requestFullscreen().catch(() => {});
                    } else if (document.exitFullscreen) {
                        document.exitFullscreen().catch(() => {});
                    }
                }
            };
        }
    </script>
    <x-toast-container />
</body>
</html>
