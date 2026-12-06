<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? config('app.name', 'SABAYRA') }} - Business Platform</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}" />

    <script>
        (function () {
            try {
                var saved = localStorage.getItem('sabayra_theme');
                if (saved === 'dark') {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans antialiased bg-slate-50 text-slate-900 dark:bg-slate-900 dark:text-slate-100 overflow-x-clip {{ app()->getLocale() === 'km' ? 'font-khmer' : '' }}"
      x-data="{
          sidebarOpen: false,
          sidebarCollapsed: localStorage.getItem('sabayra_sidebar_collapsed') === 'true',
          isDark: document.documentElement.classList.contains('dark'),
          quickSearchOpen: false,
          quickSearchQuery: '',
          quickLinks: [
              { label: 'Business Overview', sub: 'KPIs & Revenue Dashboard', url: '{{ route('business.dashboard') }}' },
              { label: 'Touch POS', sub: 'Fast Cashier Terminal', url: '{{ route('business.pos.index') }}' },
              { label: 'Orders Management', sub: 'All dine-in, takeaway & online orders', url: '{{ route('business.orders.index') }}' },
              { label: 'Live Orders', sub: 'Real-time active order feed', url: '{{ route('business.orders.live') }}' },
              { label: 'Products & Catalog', sub: 'Manage items, prices & variants', url: '{{ route('business.products.index') }}' },
              { label: 'Categories', sub: 'Organize catalog groups', url: '{{ route('business.categories.index') }}' },
              { label: 'Inventory & Stock', sub: 'Stock levels & low-stock alerts', url: '{{ route('business.inventory.index') }}' },
              { label: 'Customers', sub: 'CRM profiles & spending history', url: '{{ route('business.customers.index') }}' },
              { label: 'Staff & Permissions', sub: 'Team roles & access control', url: '{{ route('business.staff.index') }}' },
              { label: 'Branch Outlets', sub: 'Locations & store hours', url: '{{ route('business.branches.index') }}' },
              { label: 'Smart Analytics', sub: 'Category share & trends', url: '{{ route('business.analytics.index') }}' },
              { label: 'Reports & Exports', sub: 'Revenue breakdown & CSV export', url: '{{ route('business.reports.index') }}' },
              { label: 'QR Studio', sub: 'Table & storefront QR codes', url: '{{ route('business.qr.index') }}' },
              { label: 'Business Settings', sub: 'KHQR payment, tax, Telegram & profile', url: '{{ route('business.settings.index') }}' },
              { label: 'Security & 2FA', sub: 'Sessions & two-factor protection', url: '{{ route('business.security.index') }}' }
          ],
          get filteredQuickLinks() {
              const q = this.quickSearchQuery.trim().toLowerCase();
              if (!q) return this.quickLinks;
              return this.quickLinks.filter(i => i.label.toLowerCase().includes(q) || i.sub.toLowerCase().includes(q));
          },
          toggleDesktopSidebar() {
              this.sidebarCollapsed = !this.sidebarCollapsed;
              localStorage.setItem('sabayra_sidebar_collapsed', this.sidebarCollapsed ? 'true' : 'false');
          },
          toggleTheme() {
              this.isDark = !this.isDark;
              document.documentElement.classList.toggle('dark', this.isDark);
              try { localStorage.setItem('sabayra_theme', this.isDark ? 'dark' : 'light'); } catch (e) {}
          },
          openQuickSearch() {
              this.quickSearchOpen = true;
              this.quickSearchQuery = '';
              this.$nextTick(() => this.$refs.quickSearchInput?.focus());
          }
      }"
      x-effect="document.body.classList.toggle('overflow-hidden', sidebarOpen || quickSearchOpen)"
      @keydown.window.escape="sidebarOpen = false; quickSearchOpen = false"
      @keydown.window.ctrl.k.prevent="openQuickSearch()"
      @keydown.window.meta.k.prevent="openQuickSearch()">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] focus:px-4 focus:py-2 focus:rounded-xl focus:bg-brand-500 focus:text-white focus:font-semibold focus:shadow-lg">
        Skip to main content
    </a>

    <div class="min-h-full min-w-0 max-w-full">
        <!-- Mobile / Tablet & Collapsed Desktop Sidebar Drawer -->
        <div x-show="sidebarOpen"
             x-cloak
             class="relative z-50"
             :class="sidebarCollapsed ? '' : 'lg:hidden'"
             role="dialog"
             aria-modal="true"
             aria-label="Business navigation">
            <div x-show="sidebarOpen"
                 @click="sidebarOpen = false"
                 x-transition:enter="transition-opacity ease-linear duration-250"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition-opacity ease-linear duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 bg-slate-950/75 backdrop-blur-xs"></div>

            <div class="fixed inset-0 flex pointer-events-none">
                <div x-show="sidebarOpen"
                     @click.outside="sidebarOpen = false"
                     x-transition:enter="transition ease-in-out duration-250 transform"
                     x-transition:enter-start="-translate-x-full"
                     x-transition:enter-end="translate-x-0"
                     x-transition:leave="transition ease-in-out duration-200 transform"
                     x-transition:leave-start="translate-x-0"
                     x-transition:leave-end="-translate-x-full"
                     class="relative mr-12 sm:mr-16 flex w-full max-w-xs flex-1 pointer-events-auto">
                    <div class="flex flex-col px-4 pb-4 overflow-y-auto bg-navy-950 ring-1 ring-white/10 w-full h-full">
                        <div class="flex items-center h-16 shrink-0 justify-between px-1 border-b border-slate-800/80">
                            <a href="{{ route('business.dashboard') }}" @click="sidebarOpen = false" class="flex items-center gap-2.5 min-w-0">
                                <img src="{{ asset('images/sabayra-icon.png') }}" alt="SABAYRA" class="w-8 h-8 rounded-lg object-contain shrink-0" />
                                <div class="min-w-0">
                                    <span class="text-brand-500 text-lg font-black tracking-tight leading-none block">SABAYRA</span>
                                    <span class="text-[10px] text-slate-400 font-medium tracking-wide">Business POS</span>
                                </div>
                            </a>
                            <button type="button" @click="sidebarOpen = false" aria-label="Close navigation menu"
                                    class="p-2 -mr-1 text-slate-400 hover:text-white rounded-xl hover:bg-slate-800 transition">
                                <x-icon name="x" size="md" />
                            </button>
                        </div>

                        @include('layouts.partials.business-sidebar-switcher')

                        <nav aria-label="Main navigation" @click="if ($event.target.closest('a')) sidebarOpen = false" class="flex flex-col flex-1 mt-4 overflow-y-auto no-scrollbar">
                            @include('layouts.business-nav-links')
                        </nav>

                        @include('layouts.partials.business-sidebar-footer')
                    </div>
                </div>
            </div>
        </div>

        <!-- Static Collapsible Desktop Sidebar -->
        <div class="hidden lg:fixed lg:inset-y-0 lg:z-40 lg:flex lg:w-64 lg:flex-col transition-transform duration-200"
             :class="sidebarCollapsed ? 'lg:-translate-x-full' : 'lg:translate-x-0'">
            <div class="flex flex-col px-4 pb-4 overflow-y-auto bg-navy-950 border-r border-slate-800/90 grow">
                <div class="flex items-center h-16 shrink-0 justify-between px-1 border-b border-slate-800/80">
                    <a href="{{ route('business.dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                        <img src="{{ asset('images/sabayra-icon.png') }}" alt="SABAYRA" class="w-8 h-8 rounded-lg object-contain shrink-0" />
                        <div class="min-w-0">
                            <span class="text-brand-500 text-lg font-black tracking-tight leading-none block">SABAYRA</span>
                            <span class="text-[10px] text-slate-400 font-medium tracking-wide">Business POS</span>
                        </div>
                    </a>
                    <button type="button" @click="toggleDesktopSidebar()" title="Collapse sidebar" aria-label="Collapse sidebar"
                            class="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition">
                        <x-icon name="panel-left-close" size="sm" />
                    </button>
                </div>

                @include('layouts.partials.business-sidebar-switcher')

                <nav aria-label="Main navigation" class="flex flex-col flex-1 mt-4 overflow-y-auto no-scrollbar">
                    @include('layouts.business-nav-links')
                </nav>

                @include('layouts.partials.business-sidebar-footer')
            </div>
        </div>

        <!-- Main Workspace Content Wrapper -->
        <div class="lg:pl-64 flex flex-col flex-1 min-h-screen min-w-0 max-w-full transition-all duration-200"
             :class="sidebarCollapsed ? 'lg:pl-0' : 'lg:pl-64'">
            <!-- Top Navigation Bar -->
            <header class="sticky top-0 z-30 flex items-center justify-between gap-2 h-16 px-3 bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border-b border-slate-200/80 dark:border-slate-800 sm:px-6 lg:px-8 shadow-2xs min-w-0">
                <div class="flex items-center gap-2 sm:gap-3 min-w-0 flex-1">
                    <button type="button"
                            @click="if (window.innerWidth >= 1024 && sidebarCollapsed) { toggleDesktopSidebar(); } else { sidebarOpen = true; }"
                            aria-label="Open navigation menu"
                            :class="sidebarCollapsed ? '' : 'lg:hidden'"
                            class="p-2 -ml-1 rounded-xl text-slate-500 hover:text-slate-800 hover:bg-slate-100 dark:text-slate-400 dark:hover:text-white dark:hover:bg-slate-800 shrink-0 transition">
                        <x-icon name="menu" size="md" />
                    </button>
                    <div class="min-w-0 flex items-center gap-3">
                        <h1 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white tracking-tight truncate min-w-0">
                            {{ $heading ?? 'Dashboard' }}
                        </h1>
                        @if ($currentBusiness)
                            @php $fxRate = $currentBusiness->exchange_rate_khr > 0 ? number_format((float) $currentBusiness->exchange_rate_khr, 0) : '4,100'; @endphp
                            <span class="hidden xl:inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-mono font-medium bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300 border border-slate-200/80 dark:border-slate-700 shrink-0" title="Business USD to KHR exchange rate">
                                <span>$1 = {{ $fxRate }} ៛</span>
                            </span>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
                    <!-- Quick Jump Search Trigger -->
                    <button type="button"
                            @click="openQuickSearch()"
                            aria-label="Quick navigation search"
                            title="Quick Jump (Ctrl+K)"
                            class="hidden sm:inline-flex items-center gap-2 px-2.5 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 text-xs text-slate-500 dark:text-slate-300 transition">
                        <x-icon name="search" size="xs" />
                        <span class="hidden md:inline">Jump to...</span>
                        <kbd class="hidden xl:inline-block px-1.5 py-0.5 text-[10px] font-mono bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded">Ctrl K</kbd>
                    </button>

                    <!-- Staff Role Indicator -->
                    @if ($currentBusiness && Auth::check())
                        @php $userRole = Auth::user()->roleInBusiness($currentBusiness); @endphp
                        <span class="hidden md:inline-flex items-center px-2.5 py-1 rounded-xl text-xs font-semibold {{ ($userRole === 'owner') ? 'bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30' : 'bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700' }} capitalize">
                            {{ $userRole ? ucfirst($userRole) : 'Member' }}
                        </span>
                    @endif

                    <!-- Theme Toggle -->
                    <button type="button"
                            @click="toggleTheme()"
                            :aria-label="isDark ? 'Switch to light mode' : 'Switch to dark mode'"
                            :title="isDark ? 'Light mode' : 'Dark mode'"
                            class="p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                        <x-icon name="sun" size="sm" x-show="isDark" x-cloak />
                        <x-icon name="moon" size="sm" x-show="!isDark" />
                    </button>

                    <!-- Language Switcher -->
                    <div class="flex items-center text-xs font-semibold border border-slate-200 dark:border-slate-700 rounded-xl overflow-hidden bg-white dark:bg-slate-800 shrink-0">
                        <a href="{{ route('locale.switch', 'en') }}" class="px-2 sm:px-2.5 py-1.5 transition {{ app()->getLocale() === 'en' ? 'bg-brand-500 text-white' : 'text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-700' }}">EN</a>
                        <a href="{{ route('locale.switch', 'km') }}" class="px-2 sm:px-2.5 py-1.5 font-khmer transition {{ app()->getLocale() === 'km' ? 'bg-brand-500 text-white' : 'text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-700' }}">ខ្មែរ</a>
                    </div>

                    @if (Auth::user()?->isSuperAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 text-xs font-semibold text-purple-700 bg-purple-50 hover:bg-purple-100 border border-purple-200 dark:text-purple-200 dark:bg-purple-950/60 dark:hover:bg-purple-900/70 dark:border-purple-500/40 rounded-xl transition shrink-0">
                            <x-icon name="shield-check" size="xs" class="text-purple-500 dark:text-purple-400 shrink-0" />
                            <span class="hidden sm:inline">Super Admin</span>
                            <span class="sm:hidden">Admin</span>
                        </a>
                    @endif

                    <!-- In-App Notifications Bell -->
                    @if ($currentBusiness && Auth::check() && \Illuminate\Support\Facades\Schema::hasTable('notifications'))
                        @php
                            $businessNotifs = Auth::user()->notifications()
                                ->latest()
                                ->take(35)
                                ->get()
                                ->filter(fn ($n) => ($n->data['business_id'] ?? null) === $currentBusiness->id)
                                ->take(8);
                            $unreadNotifsCount = $businessNotifs->whereNull('read_at')->count();
                        @endphp
                        <div class="relative shrink-0" x-data="{ notifOpen: false }" @keydown.escape.window="notifOpen = false">
                            <button type="button"
                                    @click="notifOpen = !notifOpen"
                                    :aria-expanded="notifOpen.toString()"
                                    aria-label="In-app notifications"
                                    class="relative p-2 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                                <x-icon name="bell" size="sm" />
                                @if ($unreadNotifsCount > 0)
                                    <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 flex items-center justify-center rounded-full bg-brand-500 text-white text-[10px] font-bold shadow-xs">
                                        {{ $unreadNotifsCount > 9 ? '9+' : $unreadNotifsCount }}
                                    </span>
                                @endif
                            </button>

                            <div x-show="notifOpen" x-transition.opacity.scale.origin.top.right.duration.150ms @click.outside="notifOpen = false" x-cloak
                                 class="fixed sm:absolute left-3 right-3 sm:left-auto sm:right-0 top-[4.25rem] sm:top-auto sm:mt-2 sm:w-80 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-2xl overflow-hidden z-50">
                                <div class="px-4 py-3 border-b border-slate-100 dark:border-slate-700 flex items-center justify-between">
                                    <div>
                                        <p class="text-sm font-semibold text-slate-900 dark:text-white">Notifications</p>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $currentBusiness->name }}</p>
                                    </div>
                                    @if ($unreadNotifsCount > 0)
                                        <form method="POST" action="{{ route('business.notifications.read-all') }}">
                                            @csrf
                                            <button type="submit" class="text-xs font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400">Mark all read</button>
                                        </form>
                                    @endif
                                </div>

                                <div class="max-h-72 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-700/70">
                                    @forelse ($businessNotifs as $item)
                                        <div class="px-4 py-3 text-xs {{ is_null($item->read_at) ? 'bg-brand-50/60 dark:bg-brand-500/10' : '' }}">
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="min-w-0 flex-1">
                                                    <p class="font-semibold text-slate-900 dark:text-white truncate">{{ $item->data['title'] ?? 'Business Alert' }}</p>
                                                    <p class="text-xs text-slate-600 dark:text-slate-300 mt-0.5 line-clamp-2">{{ $item->data['message'] ?? '' }}</p>
                                                    <p class="text-[11px] text-slate-400 mt-1">{{ $item->created_at?->diffForHumans() }}</p>
                                                </div>
                                                @if (is_null($item->read_at))
                                                    <form method="POST" action="{{ route('business.notifications.read', $item->id) }}">
                                                        @csrf
                                                        <button type="submit" title="Mark read" class="px-2 py-1 text-[11px] font-semibold rounded-lg bg-white dark:bg-slate-700 border border-slate-200 dark:border-slate-600 text-brand-600 dark:text-brand-300 hover:bg-brand-50 shrink-0">Read</button>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>
                                    @empty
                                        <div class="px-4 py-8 text-center">
                                            <x-icon name="bell" size="lg" class="text-slate-300 dark:text-slate-600 mx-auto mb-2" />
                                            <p class="text-xs text-slate-500 dark:text-slate-400">No notifications yet for this workspace.</p>
                                        </div>
                                    @endforelse
                                </div>

                                <div class="px-4 py-2.5 bg-slate-50 dark:bg-slate-900/50 border-t border-slate-100 dark:border-slate-700 flex justify-between items-center">
                                    <a href="{{ route('business.settings.index', ['section' => 'notifications']) }}" class="text-xs font-semibold text-slate-600 dark:text-slate-300 hover:text-brand-600 dark:hover:text-brand-400 transition">
                                        Notification Settings &rarr;
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Profile Dropdown -->
                    <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false">
                        <button type="button" @click="open = !open" :aria-expanded="open.toString()" class="flex items-center gap-2 p-1 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                            <div class="w-8 h-8 rounded-full bg-brand-500 text-white font-bold flex items-center justify-center text-xs shadow-xs shrink-0">
                                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                            </div>
                            <span class="hidden md:inline-block text-sm font-semibold text-slate-800 dark:text-slate-100 max-w-[140px] truncate">{{ Auth::user()->name }}</span>
                            <x-icon name="chevron-down" size="xs" class="hidden md:inline-block text-slate-400" />
                        </button>

                        <div x-show="open" x-transition.opacity.scale.origin.top.right.duration.150ms @click.outside="open = false" x-cloak
                             class="absolute right-0 w-56 mt-2 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-xl py-1.5 z-50">
                            <div class="px-4 py-2.5 border-b border-slate-100 dark:border-slate-700">
                                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Signed in as</p>
                                <p class="text-sm font-semibold truncate text-slate-900 dark:text-white">{{ Auth::user()->email }}</p>
                            </div>
                            <a href="{{ route('business.security.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-sm font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/60 transition">
                                <x-icon name="shield-check" size="sm" class="text-slate-400" />
                                <span>Security &amp; 2FA</span>
                            </a>
                            <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 px-4 py-2 text-sm font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/60 transition">
                                <x-icon name="user-round" size="sm" class="text-slate-400" />
                                <span>Account Profile</span>
                            </a>
                            <div class="border-t border-slate-100 dark:border-slate-700 my-1"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full flex items-center gap-2.5 text-left px-4 py-2 text-sm font-medium text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition">
                                    <x-icon name="log-out" size="sm" />
                                    <span>{{ __('app.logout') }}</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Page Header Slot -->
            @if (isset($header))
                <div class="bg-white dark:bg-slate-800/80 border-b border-slate-200/80 dark:border-slate-800 px-4 sm:px-6 lg:px-8 py-4">
                    {{ $header }}
                </div>
            @endif

            <!-- Session Flash Banners -->
            <div class="px-4 sm:px-6 lg:px-8 mt-4 space-y-3 empty:hidden">
                @if (session('success') || session('status'))
                    <x-alert type="success" dismissible>{{ session('success') ?? session('status') }}</x-alert>
                @endif
                @if (session('error'))
                    <x-alert type="danger" dismissible>{{ session('error') }}</x-alert>
                @endif
            </div>

            <!-- Main Page Body -->
            <main id="main-content" class="flex-1 min-w-0 px-4 sm:px-6 lg:px-8 py-6">
                {{ $slot }}
            </main>
        </div>
    </div>

    <!-- Quick Jump Command Palette Modal -->
    <div x-show="quickSearchOpen" x-cloak role="dialog" aria-modal="true" aria-label="Quick navigation"
         class="fixed inset-0 z-[80] flex items-start justify-center pt-16 sm:pt-24 px-4">
        <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs" @click="quickSearchOpen = false"></div>
        <div class="relative w-full max-w-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-2xl overflow-hidden">
            <div class="flex items-center gap-3 px-4 py-3 border-b border-slate-100 dark:border-slate-700">
                <x-icon name="search" size="md" class="text-slate-400 shrink-0" />
                <input x-ref="quickSearchInput"
                       x-model="quickSearchQuery"
                       type="text"
                       placeholder="Search modules (e.g. POS, Orders, Products, Settings)..."
                       class="w-full bg-transparent border-0 text-sm text-slate-900 dark:text-white placeholder-slate-400 focus:ring-0 p-0" />
                <button type="button" @click="quickSearchOpen = false" class="text-xs font-mono px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-700 text-slate-500 dark:text-slate-300">ESC</button>
            </div>
            <div class="max-h-80 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-700/60 p-2">
                <template x-for="item in filteredQuickLinks" :key="item.url">
                    <a :href="item.url" class="flex items-center justify-between px-3 py-2.5 rounded-xl hover:bg-brand-50 dark:hover:bg-brand-500/15 transition group">
                        <div class="min-w-0">
                            <p x-text="item.label" class="text-sm font-semibold text-slate-800 dark:text-white group-hover:text-brand-600 dark:group-hover:text-brand-400"></p>
                            <p x-text="item.sub" class="text-xs text-slate-500 dark:text-slate-400 truncate"></p>
                        </div>
                        <x-icon name="arrow-right" size="sm" class="text-slate-300 group-hover:text-brand-500 shrink-0 ml-2" />
                    </a>
                </template>
                <div x-show="filteredQuickLinks.length === 0" class="py-8 text-center text-xs text-slate-500 dark:text-slate-400">
                    No matching modules found.
                </div>
            </div>
        </div>
    </div>

    <x-toast-container />
</body>
</html>
