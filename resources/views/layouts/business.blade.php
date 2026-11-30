<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark h-full bg-gray-950 text-gray-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Merchant Workspace' }} - {{ $currentBusiness->name ?? 'SABAYRA' }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}" />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Kantumruy+Pro:wght@400;500;600;700&family=Battambang:wght@400;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans antialiased text-gray-800 dark:text-gray-100 overflow-x-clip"
      x-data="{
          sidebarOpen: false,
          sidebarCollapsed: localStorage.getItem('sabayra_sidebar_collapsed') === 'true',
          toggleDesktopSidebar() {
              this.sidebarCollapsed = !this.sidebarCollapsed;
              localStorage.setItem('sabayra_sidebar_collapsed', this.sidebarCollapsed ? 'true' : 'false');
          }
      }"
      x-effect="document.body.classList.toggle('overflow-hidden', sidebarOpen)"
      @keydown.window.escape="sidebarOpen = false">
    <div class="min-h-full min-w-0 max-w-full">
        <!-- Off-canvas menu for mobile, tablet, or collapsed desktop sidebar -->
        <div x-show="sidebarOpen"
             class="relative z-50"
             :class="sidebarCollapsed ? '' : 'lg:hidden'"
             role="dialog"
             aria-modal="true"
             style="display: none;">
            <div x-show="sidebarOpen"
                 @click="sidebarOpen = false"
                 x-transition:enter="transition-opacity ease-linear duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition-opacity ease-linear duration-300"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 bg-gray-900/80 backdrop-blur-xs"></div>

            <div class="fixed inset-0 flex pointer-events-none">
                <div x-show="sidebarOpen"
                     @click.outside="sidebarOpen = false"
                     x-transition:enter="transition ease-in-out duration-300 transform"
                     x-transition:enter-start="-translate-x-full"
                     x-transition:enter-end="translate-x-0"
                     x-transition:leave="transition ease-in-out duration-300 transform"
                     x-transition:leave-start="translate-x-0"
                     x-transition:leave-end="-translate-x-full"
                     class="relative mr-12 sm:mr-16 flex w-full max-w-xs flex-1 pointer-events-auto">
                    <div class="flex flex-col px-5 sm:px-6 pb-4 overflow-y-auto bg-gray-900 ring-1 ring-white/10 w-full">
                        <div class="flex items-center h-16 shrink-0 justify-between border-b border-gray-800/80">
                            <a href="{{ route('business.dashboard') }}" @click="sidebarOpen = false" class="flex items-center space-x-2.5 min-w-0">
                                <img src="{{ asset('images/sabayra-icon.png') }}" alt="SABAYRA" class="w-8 h-8 rounded-lg object-contain shrink-0" />
                                <div class="min-w-0">
                                    <span class="text-orange-500 text-xl font-black tracking-tight leading-none block">SABAYRA</span>
                                    <span class="text-[9px] text-orange-400 font-mono font-bold">MERCHANT POS</span>
                                </div>
                            </a>
                            <button type="button" @click="sidebarOpen = false" aria-label="Close navigation" class="p-2 -mr-1 text-gray-400 hover:text-white rounded-lg hover:bg-gray-800 transition">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        @include('layouts.partials.business-sidebar-switcher')

                        <nav @click="if ($event.target.closest('a')) sidebarOpen = false" class="flex flex-col flex-1 mt-4">
                            @include('layouts.business-nav-links')
                        </nav>

                        @include('layouts.partials.business-sidebar-footer')
                    </div>
                </div>
            </div>
        </div>

        <!-- Static collapsible sidebar for desktop -->
        <div class="hidden lg:fixed lg:inset-y-0 lg:z-40 lg:flex lg:w-64 lg:flex-col transition-transform duration-200"
             :class="sidebarCollapsed ? 'lg:-translate-x-full' : 'lg:translate-x-0'">
            <div class="flex flex-col px-6 pb-4 overflow-y-auto bg-gray-900 border-r border-gray-800 grow">
                <!-- Platform Brand & Collapse Toggle -->
                <div class="flex items-center h-16 shrink-0 justify-between border-b border-gray-800/80">
                    <a href="{{ route('business.dashboard') }}" class="flex items-center space-x-2.5 min-w-0">
                        <img src="{{ asset('images/sabayra-icon.png') }}" alt="SABAYRA" class="w-8 h-8 rounded-lg object-contain shrink-0" />
                        <div class="min-w-0">
                            <span class="text-orange-500 text-xl font-black tracking-tight leading-none block">SABAYRA</span>
                            <span class="text-[9px] text-orange-400 font-mono font-bold">POS &amp; SAAS</span>
                        </div>
                    </a>
                    <button type="button" @click="toggleDesktopSidebar()" title="Collapse sidebar" aria-label="Collapse sidebar"
                            class="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-gray-800 transition">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/>
                        </svg>
                    </button>
                </div>

                @include('layouts.partials.business-sidebar-switcher')

                <!-- Navigation Links -->
                <nav class="flex flex-col flex-1 mt-4">
                    @include('layouts.business-nav-links')
                </nav>

                @include('layouts.partials.business-sidebar-footer')
            </div>
        </div>

        <!-- Main Content Area -->
        <div class="lg:pl-64 flex flex-col flex-1 min-h-screen min-w-0 max-w-full"
             :class="sidebarCollapsed ? 'lg:pl-0' : 'lg:pl-64'">
            <!-- Top Navigation Bar -->
            <header class="sticky top-0 z-30 flex items-center justify-between gap-2 h-16 px-3 bg-white border-b border-gray-200 dark:bg-gray-800 dark:border-gray-700 sm:px-6 lg:px-8 shadow-xs min-w-0">
                <div class="flex items-center gap-2 sm:gap-3 min-w-0 flex-1">
                    <button type="button"
                            @click="if (window.innerWidth >= 1024 && sidebarCollapsed) { toggleDesktopSidebar(); } else { sidebarOpen = true; }"
                            aria-label="Open navigation menu"
                            :class="sidebarCollapsed ? '' : 'lg:hidden'"
                            class="p-1.5 -ml-1 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100 dark:text-slate-300 dark:hover:text-white dark:hover:bg-slate-700/60 shrink-0 transition">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <h1 class="text-sm sm:text-lg font-bold text-slate-900 dark:text-white truncate min-w-0">
                        {{ $heading ?? 'Dashboard' }}
                    </h1>
                </div>

                <!-- Right Topbar Items -->
                <div class="flex items-center gap-1.5 sm:gap-3 shrink-0">
                    <!-- Staff Role Indicator -->
                    @if ($currentBusiness && Auth::check())
                        @php $userRole = Auth::user()->roleInBusiness($currentBusiness); @endphp
                        <span class="hidden md:inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold {{ ($userRole === 'owner') ? 'bg-amber-500/15 text-amber-400 border border-amber-500/30' : 'bg-slate-100 text-slate-800 dark:bg-slate-700 dark:text-slate-200' }} capitalize">
                            Role: {{ $userRole ? ucfirst($userRole) : 'Member' }}
                        </span>
                    @endif

                    <!-- Language Selector -->
                    <div class="flex items-center text-[11px] sm:text-xs font-bold border border-slate-200 rounded-lg dark:border-slate-700 overflow-hidden shrink-0">
                        <a href="{{ route('locale.switch', 'en') }}" class="px-2 sm:px-2.5 py-1.5 transition {{ app()->getLocale() === 'en' ? 'bg-orange-600 text-white font-bold' : 'text-slate-700 hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-slate-700' }}">EN</a>
                        <a href="{{ route('locale.switch', 'km') }}" class="px-2 sm:px-2.5 py-1.5 transition {{ app()->getLocale() === 'km' ? 'bg-orange-600 text-white font-bold' : 'text-slate-700 hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-slate-700' }}">ខ្មែរ</a>
                    </div>

                    <!-- Super Admin Switcher Link -->
                    @if (Auth::user()?->isSuperAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-1 sm:gap-1.5 px-2 sm:px-3 py-1.5 text-[11px] sm:text-xs font-bold text-white bg-purple-700 hover:bg-purple-800 rounded-lg shadow-sm transition shrink-0">
                            <span class="w-1.5 h-1.5 rounded-full bg-purple-300 animate-pulse"></span>
                            <span class="hidden sm:inline">🛡️ Super Admin</span>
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
                        <div class="relative shrink-0" x-data="{ notifOpen: false }">
                            <button @click="notifOpen = !notifOpen"
                                    type="button"
                                    aria-label="In-app notifications"
                                    class="relative p-2 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700/70 transition">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                </svg>
                                @if ($unreadNotifsCount > 0)
                                    <span class="absolute -top-1 -right-1 min-w-[1.1rem] h-[1.1rem] px-1 rounded-full bg-orange-600 text-white text-[10px] font-black flex items-center justify-center">
                                        {{ $unreadNotifsCount > 9 ? '9+' : $unreadNotifsCount }}
                                    </span>
                                @endif
                            </button>

                            <div x-show="notifOpen" @click.away="notifOpen = false" style="display: none;"
                                 class="fixed inset-x-3 top-[4.25rem] sm:inset-x-auto sm:top-auto sm:absolute sm:right-0 sm:mt-2 sm:w-96 rounded-2xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-xl z-50 overflow-hidden">
                                <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
                                    <div>
                                        <p class="text-xs font-black text-slate-900 dark:text-white">Notifications</p>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $currentBusiness->name }}</p>
                                    </div>
                                    @if ($unreadNotifsCount > 0)
                                        <form method="POST" action="{{ route('business.notifications.read-all') }}">
                                            @csrf
                                            <button type="submit" class="text-[11px] font-bold text-orange-600 dark:text-orange-400 hover:underline">
                                                Mark all read
                                            </button>
                                        </form>
                                    @endif
                                </div>

                                <div class="max-h-80 overflow-y-auto divide-y divide-gray-100 dark:divide-gray-700/60">
                                    @forelse ($businessNotifs as $item)
                                        <div class="p-3.5 text-xs {{ is_null($item->read_at) ? 'bg-orange-50/50 dark:bg-orange-950/15' : '' }}">
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="min-w-0">
                                                    <p class="font-bold text-slate-900 dark:text-white truncate">{{ $item->data['title'] ?? 'Business Alert' }}</p>
                                                    <p class="text-[11px] text-slate-600 dark:text-slate-300 mt-0.5 line-clamp-2">{{ $item->data['message'] ?? '' }}</p>
                                                    <p class="text-[10px] text-slate-400 mt-1">{{ $item->created_at?->diffForHumans() }}</p>
                                                </div>
                                                @if (is_null($item->read_at))
                                                    <form method="POST" action="{{ route('business.notifications.read', $item->id) }}">
                                                        @csrf
                                                        <button type="submit" class="text-[10px] font-bold text-orange-600 dark:text-orange-400 hover:underline shrink-0">
                                                            Read
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>
                                    @empty
                                        <p class="px-4 py-8 text-center text-xs text-slate-500 dark:text-slate-400">
                                            No notifications yet for this workspace.
                                        </p>
                                    @endforelse
                                </div>

                                <div class="px-4 py-2.5 bg-slate-50 dark:bg-gray-900/50 border-t border-gray-100 dark:border-gray-700 flex items-center justify-between">
                                    <a href="{{ route('business.settings.index', ['section' => 'notifications']) }}" class="text-[11px] font-bold text-slate-700 dark:text-slate-200 hover:text-orange-500">
                                        Notification Settings &rarr;
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- User Profile Dropdown -->
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" class="flex items-center space-x-2 text-sm focus:outline-none">
                            <div class="w-8 h-8 rounded-full bg-orange-600 text-white font-black flex items-center justify-center text-xs shadow-xs">
                                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                            </div>
                            <span class="hidden md:inline-block font-bold text-slate-800 dark:text-slate-100">{{ Auth::user()->name }}</span>
                        </button>

                        <div x-show="open" @click.away="open = false" style="display: none;"
                             class="absolute right-0 w-48 mt-2 origin-top-right bg-white border border-gray-200 rounded-xl shadow-lg dark:bg-gray-800 dark:border-gray-700 py-1 z-50">
                            <div class="px-4 py-2 border-b border-gray-100 dark:border-gray-700">
                                <p class="text-xs text-gray-600 dark:text-gray-300 font-medium">Signed in as</p>
                                <p class="text-sm font-bold truncate text-gray-900 dark:text-white">{{ Auth::user()->email }}</p>
                            </div>
                            <a href="{{ route('business.settings.index', ['section' => 'account']) }}" class="block px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-700">
                                Account &amp; Security
                            </a>
                            <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-xs font-medium text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-gray-700">
                                Classic Profile View
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-sm font-bold text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-900/20">
                                    {{ __('app.logout') }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Page Header Slot -->
            @if (isset($header))
                <div class="px-4 sm:px-6 lg:px-8 pt-6">
                    {{ $header }}
                </div>
            @endif

            <!-- Notifications -->
            <div class="px-4 sm:px-6 lg:px-8 mt-4">
                @if (session('success') || session('status'))
                    <div class="p-4 mb-4 text-sm text-emerald-800 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/50 flex items-center">
                        <svg class="w-5 h-5 mr-2 text-emerald-600 dark:text-emerald-400 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                        <span>{{ session('success') ?? session('status') }}</span>
                    </div>
                @endif
                @if (session('error'))
                    <div class="p-4 mb-4 text-sm text-red-800 rounded-xl bg-red-50 dark:bg-red-950/40 dark:text-red-300 border border-red-200 dark:border-red-800/50 flex items-center">
                        <svg class="w-5 h-5 mr-2 text-red-600 dark:text-red-400 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                        </svg>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif
            </div>

            <!-- Page Body -->
            <main class="flex-1 min-w-0 px-4 sm:px-6 lg:px-8 py-6">
                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>
