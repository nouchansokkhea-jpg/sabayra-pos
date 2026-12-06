<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Super Admin' }} - SABAYRA Cambodia</title>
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
          sidebarCollapsed: localStorage.getItem('sabayra_admin_sidebar_collapsed') === 'true',
          isDark: document.documentElement.classList.contains('dark'),
          toggleDesktopSidebar() {
              this.sidebarCollapsed = !this.sidebarCollapsed;
              localStorage.setItem('sabayra_admin_sidebar_collapsed', this.sidebarCollapsed ? 'true' : 'false');
          },
          toggleTheme() {
              this.isDark = !this.isDark;
              document.documentElement.classList.toggle('dark', this.isDark);
              try { localStorage.setItem('sabayra_theme', this.isDark ? 'dark' : 'light'); } catch (e) {}
          }
      }"
      x-effect="document.body.classList.toggle('overflow-hidden', sidebarOpen)"
      @keydown.window.escape="sidebarOpen = false">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] focus:px-4 focus:py-2 focus:rounded-xl focus:bg-brand-500 focus:text-white focus:font-semibold focus:shadow-lg">
        Skip to main content
    </a>

    <div class="min-h-full min-w-0 max-w-full">
        <!-- Off-canvas menu for mobile / tablet / collapsed desktop -->
        <div x-show="sidebarOpen"
             x-cloak
             class="relative z-50"
             :class="sidebarCollapsed ? '' : 'lg:hidden'"
             role="dialog"
             aria-modal="true"
             aria-label="Admin navigation">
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
                    <div class="flex flex-col px-5 pb-4 overflow-y-auto bg-navy-950 ring-1 ring-white/10 w-full">
                        <div class="flex items-center h-16 shrink-0 justify-between border-b border-slate-800/80">
                            <a href="{{ route('admin.dashboard') }}" @click="sidebarOpen = false" class="flex items-center gap-2.5 min-w-0">
                                <img src="{{ asset('images/sabayra-icon.png') }}" alt="SABAYRA" class="w-8 h-8 rounded-lg object-contain shrink-0" />
                                <div class="min-w-0">
                                    <span class="text-brand-500 text-lg font-black tracking-tight leading-none block">SABAYRA</span>
                                    <span class="text-[10px] text-purple-400 font-mono font-bold tracking-wider">SUPER ADMIN</span>
                                </div>
                            </a>
                            <button type="button" @click="sidebarOpen = false" aria-label="Close navigation" class="p-2 -mr-1 text-slate-400 hover:text-white rounded-xl hover:bg-slate-800 transition">
                                <x-icon name="x" size="md" />
                            </button>
                        </div>
                        <nav aria-label="Admin navigation" @click="if ($event.target.closest('a')) sidebarOpen = false" class="flex flex-col flex-1 mt-4">
                            @include('layouts.admin-nav-links')
                        </nav>
                    </div>
                </div>
            </div>
        </div>

        <!-- Static collapsible sidebar for desktop -->
        <div class="hidden lg:fixed lg:inset-y-0 lg:z-40 lg:flex lg:w-64 lg:flex-col transition-transform duration-200"
             :class="sidebarCollapsed ? 'lg:-translate-x-full' : 'lg:translate-x-0'">
            <div class="flex flex-col px-4 pb-4 overflow-y-auto bg-navy-950 border-r border-slate-800/90 grow">
                <div class="flex items-center h-16 shrink-0 justify-between px-1 border-b border-slate-800/80">
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                        <img src="{{ asset('images/sabayra-icon.png') }}" alt="SABAYRA" class="w-8 h-8 rounded-lg object-contain shrink-0" />
                        <div class="min-w-0">
                            <span class="text-brand-500 text-lg font-black tracking-tight leading-none block">SABAYRA</span>
                            <span class="text-[10px] text-purple-400 font-mono font-bold tracking-wider">SUPER ADMIN</span>
                        </div>
                    </a>
                    <button type="button" @click="toggleDesktopSidebar()" title="Collapse sidebar" aria-label="Collapse sidebar"
                            class="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition">
                        <x-icon name="panel-left-close" size="sm" />
                    </button>
                </div>
                <nav aria-label="Admin navigation" class="flex flex-col flex-1 mt-4">
                    @include('layouts.admin-nav-links')
                </nav>
            </div>
        </div>

        <!-- Main Content Area -->
        <div class="lg:pl-64 flex flex-col flex-1 min-h-screen min-w-0 max-w-full transition-all duration-200"
             :class="sidebarCollapsed ? 'lg:pl-0' : 'lg:pl-64'">
            <!-- Top Navigation Bar -->
            <header class="sticky top-0 z-30 flex items-center justify-between gap-2 h-16 px-3 sm:px-6 lg:px-8 bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border-b border-slate-200/80 dark:border-slate-800 shadow-2xs min-w-0">
                <div class="flex items-center gap-2 sm:gap-3 min-w-0 flex-1">
                    <button type="button"
                            @click="if (window.innerWidth >= 1024 && sidebarCollapsed) { toggleDesktopSidebar(); } else { sidebarOpen = true; }"
                            aria-label="Open navigation menu"
                            :class="sidebarCollapsed ? '' : 'lg:hidden'"
                            class="p-2 -ml-1 rounded-xl text-slate-500 hover:text-slate-800 hover:bg-slate-100 dark:text-slate-400 dark:hover:text-white dark:hover:bg-slate-800 shrink-0 transition">
                        <x-icon name="menu" size="md" />
                    </button>
                    <h1 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white tracking-tight truncate min-w-0">
                        {{ $heading ?? 'Super Admin Overview' }}
                    </h1>
                </div>

                <!-- Right Topbar Items -->
                <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
                    <!-- Theme Toggle -->
                    <button type="button"
                            @click="toggleTheme()"
                            :aria-label="isDark ? 'Switch to light mode' : 'Switch to dark mode'"
                            :title="isDark ? 'Light mode' : 'Dark mode'"
                            class="p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                        <x-icon name="sun" size="sm" x-show="isDark" x-cloak />
                        <x-icon name="moon" size="sm" x-show="!isDark" />
                    </button>

                    <!-- Language Selector -->
                    <div class="flex items-center text-xs font-semibold border border-slate-200 dark:border-slate-700 rounded-xl overflow-hidden bg-white dark:bg-slate-800 shrink-0">
                        <a href="{{ route('locale.switch', 'en') }}" class="px-2.5 py-1.5 transition {{ app()->getLocale() === 'en' ? 'bg-brand-500 text-white' : 'text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-700' }}">EN</a>
                        <a href="{{ route('locale.switch', 'km') }}" class="px-2.5 py-1.5 font-khmer transition {{ app()->getLocale() === 'km' ? 'bg-brand-500 text-white' : 'text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-700' }}">ខ្មែរ</a>
                    </div>

                    <!-- Jump to Business App Workspace -->
                    <a href="{{ Route::has('business.dashboard') ? route('business.dashboard') : url('/app') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700 rounded-xl transition shrink-0">
                        <x-icon name="store" size="sm" class="text-brand-500 shrink-0" />
                        <span class="hidden sm:inline">Merchant App</span>
                        <span class="sm:hidden">App</span>
                    </a>

                    <!-- Profile Menu Dropdown -->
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
                            <a href="{{ route('account.security.index') }}" class="flex items-center gap-2.5 px-4 py-2.5 text-sm font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/60 transition">
                                <x-icon name="shield-check" size="sm" class="text-slate-400" />
                                <span>Account Security &amp; 2FA</span>
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full flex items-center gap-2.5 text-left px-4 py-2.5 text-sm font-medium text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition">
                                    <x-icon name="log-out" size="sm" />
                                    <span>{{ __('app.logout') }}</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Notification Messages -->
            <div class="px-4 sm:px-6 lg:px-8 mt-4 space-y-3 empty:hidden">
                @if (session('success'))
                    <x-alert type="success" dismissible>{{ session('success') }}</x-alert>
                @endif
                @if (session('error'))
                    <x-alert type="danger" dismissible>{{ session('error') }}</x-alert>
                @endif
            </div>

            <!-- Page Content Body -->
            <main id="main-content" class="flex-1 min-w-0 px-4 sm:px-6 lg:px-8 py-6">
                {{ $slot }}
            </main>
        </div>
    </div>

    <x-toast-container />
</body>
</html>
