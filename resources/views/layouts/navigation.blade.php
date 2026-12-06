<nav x-data="{ open: false }" class="bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border-b border-slate-200/80 dark:border-slate-800 sticky top-0 z-30">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex items-center">
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                        <img src="{{ asset('images/sabayra-icon.png') }}" alt="SABAYRA" class="w-8 h-8 rounded-lg object-contain" />
                        <span class="text-lg font-black tracking-tight text-slate-900 dark:text-white">SABAYRA</span>
                    </a>
                </div>

                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex h-16">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        {{ __('Dashboard') }}
                    </x-nav-link>
                    @if(Route::has('business.dashboard'))
                        <x-nav-link :href="route('business.dashboard')" :active="request()->routeIs('business.*')">
                            Workspace
                        </x-nav-link>
                    @endif
                </div>
            </div>

            <div class="hidden sm:flex sm:items-center sm:ms-6 gap-2">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button type="button" class="inline-flex items-center gap-2 px-3 py-2 border border-slate-200 dark:border-slate-700 text-sm font-semibold rounded-xl text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 transition">
                            <span class="w-6 h-6 rounded-full bg-brand-500 text-white text-xs font-bold flex items-center justify-center">
                                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                            </span>
                            <span>{{ Auth::user()->name }}</span>
                            <x-icon name="chevron-down" size="xs" class="text-slate-400" />
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            <x-icon name="user-round" size="sm" class="text-slate-400" />
                            <span>{{ __('Profile') }}</span>
                        </x-dropdown-link>
                        <x-dropdown-link :href="route('account.security.index')">
                            <x-icon name="shield-check" size="sm" class="text-slate-400" />
                            <span>Security &amp; 2FA</span>
                        </x-dropdown-link>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault(); this.closest('form').submit();">
                                <x-icon name="log-out" size="sm" class="text-rose-500" />
                                <span class="text-rose-600 dark:text-rose-400">{{ __('Log Out') }}</span>
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <div class="-me-2 flex items-center sm:hidden">
                <button type="button" @click="open = ! open" aria-label="Toggle menu" :aria-expanded="open.toString()"
                        class="inline-flex items-center justify-center p-2 rounded-xl text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                    <x-icon name="menu" size="md" x-show="!open" />
                    <x-icon name="x" size="md" x-show="open" x-cloak />
                </button>
            </div>
        </div>
    </div>

    <div x-show="open" x-cloak class="sm:hidden border-t border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
        <div class="pt-2 pb-3 space-y-1 px-2">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                {{ __('Dashboard') }}
            </x-responsive-nav-link>
            @if(Route::has('business.dashboard'))
                <x-responsive-nav-link :href="route('business.dashboard')" :active="request()->routeIs('business.*')">
                    Workspace
                </x-responsive-nav-link>
            @endif
        </div>

        <div class="pt-4 pb-3 border-t border-slate-200 dark:border-slate-800">
            <div class="px-4">
                <div class="font-semibold text-sm text-slate-900 dark:text-white">{{ Auth::user()->name }}</div>
                <div class="font-medium text-xs text-slate-500 dark:text-slate-400">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1 px-2">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Profile') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('account.security.index')">
                    Security &amp; 2FA
                </x-responsive-nav-link>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault(); this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
