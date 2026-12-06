<x-business-layout title="Order Flow Guide" heading="Order Flow & Operations Guide">
<div class="space-y-8" x-data="{ activeFaq: 1, copied: false }">

    <x-breadcrumbs :items="[
        ['label' => 'Dashboard', 'url' => route('business.dashboard')],
        ['label' => 'Order Flow Guide'],
    ]" />

    <!-- PAGE HEADER & VISUAL WORKFLOW BANNER -->
    <div class="bg-gradient-to-br from-navy-950 via-slate-900 to-brand-950 rounded-3xl p-6 sm:p-8 text-white shadow-lg border border-slate-800 relative overflow-hidden">
        <div class="absolute right-0 top-0 w-80 h-80 bg-brand-500/15 rounded-full blur-3xl pointer-events-none"></div>
        <div class="relative z-10 space-y-4 max-w-4xl">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold bg-brand-500/20 text-brand-200 border border-brand-400/30">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span>Interactive Operational Flow Architecture</span>
            </div>
            <div>
                <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-white">Order Flow Guide</h1>
                <p class="text-sm text-slate-300 font-medium mt-1 leading-relaxed">
                    Complete workflow from customer ordering to kitchen preparation, payment, and invoice generation.
                </p>
            </div>

            <!-- VISUAL WORKFLOW PIPELINE -->
            <div class="pt-3">
                <div class="flex items-center gap-1.5 overflow-x-auto pb-2 scrollbar-none text-xs font-bold text-white/95">
                    @foreach([
                        ['1', 'Customer Order'],
                        ['2', 'Staff Confirmation'],
                        ['3', 'Kitchen Preparation'],
                        ['4', 'Ready to Serve'],
                        ['5', 'Invoice & Payment'],
                    ] as [$num, $stepLabel])
                        <div class="flex items-center gap-2 shrink-0 px-3 py-1.5 bg-white/10 rounded-xl border border-white/15">
                            <span class="w-5 h-5 rounded-full bg-brand-500 text-white flex items-center justify-center text-[10px] font-black">{{ $num }}</span>
                            <span>{{ $stepLabel }}</span>
                        </div>
                        <x-icon name="chevron-right" size="sm" class="text-slate-400 shrink-0" />
                    @endforeach

                    <div class="flex items-center gap-2 shrink-0 px-3 py-1.5 bg-emerald-500/20 rounded-xl border border-emerald-400/40 text-emerald-200">
                        <x-icon name="check-circle-2" size="sm" class="text-emerald-400" />
                        <span>Complete</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- QUICK LINKS FOR YOUR SHOP -->
    <div class="sb-card p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white uppercase tracking-wider">Quick Links for Your Shop</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">Direct shortcuts to active store operations and customer touchpoints</p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-xs text-slate-700 dark:text-slate-200 font-mono font-medium truncate max-w-xs bg-slate-50 dark:bg-slate-900/60 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700">
                    {{ $publicMenuUrl }}
                </span>
                <button
                    type="button"
                    @click='navigator.clipboard.writeText(@json($publicMenuUrl)); copied = true; window.sbToast?.("Public menu URL copied!"); setTimeout(() => copied = false, 2500)'
                    class="sb-btn-primary py-1.5 px-3 text-xs shrink-0"
                >
                    <x-icon name="copy" size="xs" />
                    <span x-text="copied ? 'Copied!' : 'Copy URL'"></span>
                </button>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3 pt-2">
            <a href="{{ $publicMenuUrl }}" target="_blank" rel="noopener" class="p-3 bg-slate-50 dark:bg-slate-900/50 hover:bg-brand-50 dark:hover:bg-brand-950/20 border border-slate-200 dark:border-slate-700 rounded-2xl text-center group transition">
                <div class="w-8 h-8 mx-auto rounded-xl bg-brand-100 dark:bg-brand-900/40 text-brand-600 dark:text-brand-400 flex items-center justify-center mb-1.5 group-hover:scale-110 transition">
                    <x-icon name="external-link" size="sm" />
                </div>
                <span class="text-xs font-bold text-slate-800 dark:text-slate-200 block truncate">View Menu</span>
                <span class="text-[10px] text-slate-500 dark:text-slate-400 font-medium block">Customer Web</span>
            </a>

            <a href="{{ route('business.orders.live') }}" class="p-3 bg-slate-50 dark:bg-slate-900/50 hover:bg-brand-50 dark:hover:bg-brand-950/20 border border-slate-200 dark:border-slate-700 rounded-2xl text-center group transition">
                <div class="w-8 h-8 mx-auto rounded-xl bg-amber-100 dark:bg-amber-900/40 text-amber-600 dark:text-amber-400 flex items-center justify-center mb-1.5 group-hover:scale-110 transition">
                    <x-icon name="flame" size="sm" />
                </div>
                <span class="text-xs font-bold text-slate-800 dark:text-slate-200 block truncate">Live Orders</span>
                <span class="text-[10px] text-slate-500 dark:text-slate-400 font-medium block">Kanban Stream</span>
            </a>

            <a href="{{ route('business.kitchen.index') }}" target="_blank" rel="noopener" class="p-3 bg-slate-50 dark:bg-slate-900/50 hover:bg-brand-50 dark:hover:bg-brand-950/20 border border-slate-200 dark:border-slate-700 rounded-2xl text-center group transition">
                <div class="w-8 h-8 mx-auto rounded-xl bg-rose-100 dark:bg-rose-900/40 text-rose-600 dark:text-rose-400 flex items-center justify-center mb-1.5 group-hover:scale-110 transition">
                    <x-icon name="chef-hat" size="sm" />
                </div>
                <span class="text-xs font-bold text-slate-800 dark:text-slate-200 block truncate">Kitchen (KDS)</span>
                <span class="text-[10px] text-slate-500 dark:text-slate-400 font-medium block">Chef Screen</span>
            </a>

            <a href="{{ route('business.pos.index') }}" class="p-3 bg-slate-50 dark:bg-slate-900/50 hover:bg-brand-50 dark:hover:bg-brand-950/20 border border-slate-200 dark:border-slate-700 rounded-2xl text-center group transition">
                <div class="w-8 h-8 mx-auto rounded-xl bg-blue-100 dark:bg-blue-900/40 text-blue-600 dark:text-blue-400 flex items-center justify-center mb-1.5 group-hover:scale-110 transition">
                    <x-icon name="shopping-cart" size="sm" />
                </div>
                <span class="text-xs font-bold text-slate-800 dark:text-slate-200 block truncate">Touch POS</span>
                <span class="text-[10px] text-slate-500 dark:text-slate-400 font-medium block">Cashier Desk</span>
            </a>

            <a href="{{ route('business.qr-studio.index') }}" class="p-3 bg-slate-50 dark:bg-slate-900/50 hover:bg-brand-50 dark:hover:bg-brand-950/20 border border-slate-200 dark:border-slate-700 rounded-2xl text-center group transition">
                <div class="w-8 h-8 mx-auto rounded-xl bg-purple-100 dark:bg-purple-900/40 text-purple-600 dark:text-purple-400 flex items-center justify-center mb-1.5 group-hover:scale-110 transition">
                    <x-icon name="qr-code" size="sm" />
                </div>
                <span class="text-xs font-bold text-slate-800 dark:text-slate-200 block truncate">QR Studio</span>
                <span class="text-[10px] text-slate-500 dark:text-slate-400 font-medium block">Standees &amp; Menus</span>
            </a>

            <a href="{{ route('business.printers.index') }}" class="p-3 bg-slate-50 dark:bg-slate-900/50 hover:bg-brand-50 dark:hover:bg-brand-950/20 border border-slate-200 dark:border-slate-700 rounded-2xl text-center group transition">
                <div class="w-8 h-8 mx-auto rounded-xl bg-emerald-100 dark:bg-emerald-900/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mb-1.5 group-hover:scale-110 transition">
                    <x-icon name="printer" size="sm" />
                </div>
                <span class="text-xs font-bold text-slate-800 dark:text-slate-200 block truncate">Printers</span>
                <span class="text-[10px] text-slate-500 dark:text-slate-400 font-medium block">Receipts &amp; KDS</span>
            </a>

            <a href="{{ route('business.reports.index') }}" class="p-3 bg-slate-50 dark:bg-slate-900/50 hover:bg-brand-50 dark:hover:bg-brand-950/20 border border-slate-200 dark:border-slate-700 rounded-2xl text-center group transition">
                <div class="w-8 h-8 mx-auto rounded-xl bg-indigo-100 dark:bg-indigo-900/40 text-indigo-600 dark:text-indigo-400 flex items-center justify-center mb-1.5 group-hover:scale-110 transition">
                    <x-icon name="chart-no-axes-combined" size="sm" />
                </div>
                <span class="text-xs font-bold text-slate-800 dark:text-slate-200 block truncate">Reports</span>
                <span class="text-[10px] text-slate-500 dark:text-slate-400 font-medium block">Sales &amp; Insights</span>
            </a>
        </div>
    </div>

    <!-- 6-STEP OPERATIONAL WALKTHROUGH -->
    <div class="space-y-4">
        <h2 class="text-sm font-bold text-slate-900 dark:text-white uppercase tracking-wider">Detailed Operational Steps</h2>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach([
                [
                    'num' => '1',
                    'tone' => 'amber',
                    'status' => 'Status: pending',
                    'title' => 'Customer Orders & Order Placement',
                    'desc' => 'Guest scans the QR code at their table or counter. The storefront opens instantly in mobile browser without installing any app. Customer browses food, sets options/sugar/notes, adds to cart, and submits order.',
                    'tags' => ['Table QR Standee', 'Web Mobile Menu', 'Live Cart'],
                    'footer' => 'Order registered with Table / Takeaway ID',
                ],
                [
                    'num' => '2',
                    'tone' => 'blue',
                    'status' => 'Status: confirmed',
                    'title' => 'Staff Confirmation',
                    'desc' => 'A real-time notification with sound alert rings on cashier POS and Live Orders feed. Staff reviews customer requests, checks kitchen availability, confirms order, and dispatches it for preparation.',
                    'tags' => ['Audio Chime Alert', 'Live Orders Feed', 'Item Modifications'],
                    'footer' => 'Ticket routed to Kitchen / Barista station',
                ],
                [
                    'num' => '3',
                    'tone' => 'purple',
                    'status' => 'Status: preparing',
                    'title' => 'Kitchen Preparation',
                    'desc' => 'Ticket appears on the chef\'s Kitchen Display System (KDS) and prints to 80mm thermal kitchen printer. Kitchen staff clicks "Start Preparing", and the preparation timer measures cooking speed.',
                    'tags' => ['Digital KDS Screen', '80mm Thermal Docket', 'Prep Speed Timer'],
                    'footer' => 'Color changes from green to red if delayed',
                ],
                [
                    'num' => '4',
                    'tone' => 'cyan',
                    'status' => 'Status: ready',
                    'title' => 'Ready to Serve',
                    'desc' => 'Kitchen chef bumps card to "Ready". Floor staff or delivery runners receive visual alert with Table Number. Food is picked up at the pass and served promptly to the customer.',
                    'tags' => ['Floor Runner Alert', 'Table Dispatch', 'Takeaway Pickup'],
                    'footer' => 'Customer served hot & fresh',
                ],
                [
                    'num' => '5',
                    'tone' => 'emerald',
                    'status' => 'Status: paid',
                    'title' => 'Invoice & Payment',
                    'desc' => 'Cashier presents bill with dual USD ($) and Khmer Riel (៛) totals. Customer pays with Cash or scans Bakong KHQR dynamic QR code. System automatically generates printed 58mm/80mm customer invoice.',
                    'tags' => ['Bakong KHQR Dynamic', 'USD & KHR Dual Rate', 'Thermal Tax Receipt'],
                    'footer' => 'Instant payment ledger & digital receipt',
                ],
                [
                    'num' => '6',
                    'tone' => 'indigo',
                    'status' => 'Status: completed',
                    'title' => 'Complete & Analytics',
                    'desc' => 'Order is completed. Dining table automatically resets to available for next guests. Recipe ingredients auto-deplete from inventory, and revenue analytics update in real time on the owner\'s dashboard.',
                    'tags' => ['Inventory Depletion', 'Instant Table Release', 'Daily Sales Sync'],
                    'footer' => 'Full transaction archived for tax reports',
                ],
            ] as $step)
                <div class="sb-card p-6 flex flex-col justify-between hover:border-brand-500/40 transition">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="w-8 h-8 rounded-xl bg-{{ $step['tone'] }}-500/10 text-{{ $step['tone'] }}-600 dark:text-{{ $step['tone'] }}-400 font-black text-sm flex items-center justify-center border border-{{ $step['tone'] }}-500/20">
                                {{ $step['num'] }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold bg-{{ $step['tone'] }}-50 dark:bg-{{ $step['tone'] }}-900/30 text-{{ $step['tone'] }}-700 dark:text-{{ $step['tone'] }}-300 border border-{{ $step['tone'] }}-200 dark:border-{{ $step['tone'] }}-700">
                                {{ $step['status'] }}
                            </span>
                        </div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-white">{{ $step['title'] }}</h3>
                        <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">{{ $step['desc'] }}</p>
                    </div>
                    <div class="mt-4 pt-4 border-t border-slate-100 dark:border-slate-700/60 space-y-2">
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($step['tags'] as $tag)
                                <span class="px-2 py-0.5 rounded-lg text-[10px] font-medium bg-slate-100 dark:bg-slate-700/70 text-slate-600 dark:text-slate-300">{{ $tag }}</span>
                            @endforeach
                        </div>
                        <p class="text-[11px] text-{{ $step['tone'] }}-600 dark:text-{{ $step['tone'] }}-400 font-semibold flex items-center gap-1">
                            <x-icon name="arrow-right" size="xs" />
                            <span>{{ $step['footer'] }}</span>
                        </p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- RECOMMENDED HARDWARE SETUP -->
    <div class="space-y-4">
        <div>
            <h2 class="text-sm font-bold text-slate-900 dark:text-white uppercase tracking-wider">Recommended Hardware Setup</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Scale SABAYRA seamlessly across mobile phones, tablets, thermal printers, and desktop PCs</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div class="sb-card p-6 space-y-3">
                <div class="w-10 h-10 rounded-xl bg-brand-100 dark:bg-brand-900/30 text-brand-600 dark:text-brand-400 flex items-center justify-center">
                    <x-icon name="layout-dashboard" size="md" />
                </div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Owner / Manager Device</h3>
                <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                    Laptop, Desktop PC, or iPad running Chrome/Safari. Use for product catalog management, staff permissions, inventory recipes, live sales audits, and exportable financial reports.
                </p>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 space-y-1 pt-2 border-t border-slate-100 dark:border-slate-700">
                    <p>&bull; <strong>Recommended:</strong> Any modern web browser</p>
                    <p>&bull; <strong>Network:</strong> Any internet connection (Wi-Fi or 4G/5G)</p>
                </div>
            </div>

            <div class="sb-card p-6 space-y-3">
                <div class="w-10 h-10 rounded-xl bg-rose-100 dark:bg-rose-900/30 text-rose-600 dark:text-rose-400 flex items-center justify-center">
                    <x-icon name="chef-hat" size="md" />
                </div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Kitchen Display (KDS)</h3>
                <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                    Dedicated 10-inch or larger Android Tablet, iPad, or Touch Screen mounted on the kitchen or barista counter. Displays real-time tickets, elapsed cook times, and one-tap bump status.
                </p>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 space-y-1 pt-2 border-t border-slate-100 dark:border-slate-700">
                    <p>&bull; <strong>Screen:</strong> Fullscreen browser mode (Kiosk)</p>
                    <p>&bull; <strong>Audio:</strong> Speaker enabled for loud order arrival chime</p>
                </div>
            </div>

            <div class="sb-card p-6 space-y-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                    <x-icon name="printer" size="md" />
                </div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Cashier POS &amp; Thermal Printer</h3>
                <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                    Touch POS terminal or iPad paired with 58mm or 80mm ESC/POS thermal receipt printer (LAN/Wi-Fi/USB/Bluetooth). Instant customer receipts and kitchen order tickets.
                </p>
                <div class="text-[11px] text-slate-500 dark:text-slate-400 space-y-1 pt-2 border-t border-slate-100 dark:border-slate-700">
                    <p>&bull; <strong>Paper Size:</strong> 80mm standard or 58mm compact roll</p>
                    <p>&bull; <strong>Payment:</strong> Front-facing Bakong KHQR standee / display</p>
                </div>
            </div>
        </div>
    </div>

    <!-- EXPANDABLE OPERATIONAL FAQS -->
    <x-card title="Frequently Asked Questions" subtitle="Everything your team needs to know about SABAYRA operations">
        <div class="space-y-3">
            @foreach([
                [1, '1. Do customers need to install an app to view the menu or order?', 'No. SABAYRA uses progressive web technology. When customers point their phone\'s camera at the table QR code, your shop\'s menu opens instantly in mobile Safari, Chrome, or any built-in camera browser. No download, registration, or app store login is ever required.'],
                [2, '2. Can we use SABAYRA without a physical kitchen printer?', 'Yes! You can operate 100% paperless by opening the Kitchen Display System (KDS) on any Android tablet, iPad, or spare laptop in the kitchen. Order cards appear in real time with audio chimes, eliminating paper tickets, lost dockets, and expensive printer paper waste.'],
                [3, '3. Does the system support Bakong KHQR payments in USD and KHR?', 'Yes! SABAYRA is engineered specifically for Cambodia. The POS and checkout calculate the exact amount in both USD ($) and Khmer Riel (៛) using your store\'s live exchange rate (e.g. 4,100 KHR = $1 USD). Customers can scan dynamic KHQR via ABA, Wing, Acleda, Prince, or any Bakong-enabled banking app.'],
                [4, '4. What happens when an ingredient or item runs out of stock?', 'When you link products to recipes in the Inventory section, raw ingredients automatically deplete upon order completion. You can also toggle any item "Unavailable" with one click in the Products catalog or Touch POS. Once marked unavailable, the item instantly disappears or shows "Sold Out" on the live customer menu.'],
                [5, '5. Can multiple staff members use the system at the same time?', 'Yes. Under Staff & Permissions, you can create accounts for Cashiers, Kitchen Chefs, Waiters, and Managers. Each staff role is strictly scoped: kitchen staff only see the KDS, cashiers can only ring up sales and print receipts, while only Owners and Managers can access financial reports and system settings.'],
                [6, '6. Does SABAYRA work offline or during internet interruptions?', 'SABAYRA is a cloud-first multi-tenant platform. For multi-device coordination (e.g. customer phone → cashier POS → kitchen KDS), an internet or local network connection is required. The Touch POS is built with local session recovery, preserving active cart items if the browser page is refreshed or if Wi-Fi momentarily drops.'],
            ] as [$id, $q, $a])
                <div class="border border-slate-200 dark:border-slate-700 rounded-2xl overflow-hidden">
                    <button
                        type="button"
                        @click="activeFaq = activeFaq === {{ $id }} ? null : {{ $id }}"
                        :aria-expanded="(activeFaq === {{ $id }}).toString()"
                        class="w-full flex items-center justify-between gap-3 p-4 bg-slate-50/70 dark:bg-slate-800/60 text-left font-bold text-sm text-slate-900 dark:text-white hover:bg-slate-100/70 dark:hover:bg-slate-800 transition"
                    >
                        <span>{{ $q }}</span>
                        <x-icon name="chevron-down" size="sm" class="text-slate-400 transition-transform duration-200" ::class="{ 'rotate-180': activeFaq === {{ $id }} }" />
                    </button>
                    <div x-show="activeFaq === {{ $id }}" x-cloak class="p-4 bg-white dark:bg-slate-900/40 text-xs text-slate-600 dark:text-slate-300 border-t border-slate-100 dark:border-slate-700 leading-relaxed">
                        {{ $a }}
                    </div>
                </div>
            @endforeach
        </div>
    </x-card>
</div>
</x-business-layout>
