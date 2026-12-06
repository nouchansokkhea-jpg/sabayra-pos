<x-business-layout title="Settings & Security" heading="Settings & Security">
@php
    $navItems = [];
    if ($canManageBusinessSettings) {
        $navItems[] = [
            'id' => 'general',
            'label' => 'General Settings',
            'subtitle' => 'Storefront, slug & theme',
            'badge' => null,
            'group' => 'Workspace Settings',
            'icon' => 'sliders',
        ];
        $navItems[] = [
            'id' => 'business',
            'label' => 'Business Information',
            'subtitle' => 'Profile, logo, hours & social',
            'badge' => null,
            'group' => 'Workspace Settings',
            'icon' => 'store',
        ];
        $navItems[] = [
            'id' => 'experience',
            'label' => 'Category & Modules',
            'subtitle' => 'Industry workflow & features',
            'badge' => $categoryMeta['name_en'] ?? ucfirst(str_replace('_', ' ', (string) $business->business_type)),
            'group' => 'Workspace Settings',
            'icon' => 'layers',
        ];
        $navItems[] = [
            'id' => 'payment',
            'label' => 'Payment & Tax',
            'subtitle' => 'Currency, Bakong KHQR & VAT',
            'badge' => $business->default_currency,
            'group' => 'Workspace Settings',
            'icon' => 'credit-card',
        ];
        $navItems[] = [
            'id' => 'notifications',
            'label' => 'Notifications',
            'subtitle' => 'Telegram & alert channels',
            'badge' => ($telegramConnection?->is_active) ? 'Connected' : 'Not Linked',
            'badgeColor' => ($telegramConnection?->is_active)
                ? 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30'
                : 'bg-slate-100 dark:bg-slate-900 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700',
            'group' => 'Workspace Settings',
            'icon' => 'bell',
        ];
    }

    $navItems[] = [
        'id' => 'security',
        'label' => 'Security',
        'subtitle' => '2FA, login activity & sessions',
        'badge' => $twoFactorEnabled ? '2FA On' : ($twoFactorPendingSetup ? 'Setup' : '2FA Off'),
        'badgeColor' => $twoFactorEnabled ? 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30' : 'bg-amber-500/15 text-amber-400 border-amber-500/30',
        'group' => 'Personal & Security',
        'icon' => 'shield-check',
    ];
    $navItems[] = [
        'id' => 'account',
        'label' => 'Account Settings',
        'subtitle' => 'Profile, language & password',
        'badge' => strtoupper($user->preferred_locale ?? app()->getLocale()),
        'group' => 'Personal & Security',
        'icon' => 'user-round',
    ];
@endphp

<div class="max-w-7xl mx-auto space-y-6"
     x-data="{
         activeSection: '{{ $activeSection }}',
         switchSection(sectionId) {
             this.activeSection = sectionId;
             const url = new URL(window.location.href);
             url.searchParams.set('section', sectionId);
             window.history.replaceState({}, '', url.toString());
         }
     }">

    <!-- Top Workspace & Protection Summary Bar -->
    <div class="bg-navy-950 text-white rounded-2xl p-5 sm:p-6 border border-slate-800 shadow-lg flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="flex items-start sm:items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-brand-500 to-amber-500 flex items-center justify-center font-black text-lg text-white shrink-0 shadow-md shadow-brand-500/25">
                {{ mb_strtoupper(mb_substr($business->name, 0, 1)) }}
            </div>
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-base sm:text-lg font-black tracking-tight text-white font-khmer">{{ $business->name }}</h2>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $business->status === 'active' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-amber-500/20 text-amber-300 border border-amber-500/30' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $business->status === 'active' ? 'bg-emerald-400 animate-pulse' : 'bg-amber-400' }}"></span>
                        {{ $business->status === 'active' ? 'Storefront Live' : 'Draft Mode' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $twoFactorEnabled ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-amber-500/20 text-amber-300 border border-amber-500/30' }}">
                        <x-icon :name="$twoFactorEnabled ? 'shield-check' : 'alert-triangle'" size="xs" />
                        <span>{{ $twoFactorEnabled ? '2FA Enabled' : '2FA Disabled' }}</span>
                    </span>
                </div>
                <p class="text-xs text-slate-300">
                    Manage your SABAYRA storefront configuration, Telegram alerts, Two-Factor Authentication, login activity, active sessions, and account preferences.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            @if ($business->slug)
                <a href="/{{ $business->slug }}" target="_blank"
                   class="inline-flex items-center gap-2 px-4 py-2 text-xs font-bold text-slate-900 bg-white hover:bg-brand-50 rounded-xl transition shadow-xs">
                    <x-icon name="external-link" size="sm" class="text-brand-600" />
                    <span>Preview Storefront</span>
                </a>
            @endif
        </div>
    </div>

    <!-- Mobile / Tablet Horizontal Scrollable Tabs -->
    <div class="lg:hidden -mx-1 px-1 overflow-x-auto pb-1">
        <div class="inline-flex gap-2 min-w-full">
            @foreach ($navItems as $item)
                <button type="button"
                        @click="switchSection('{{ $item['id'] }}')"
                        :class="activeSection === '{{ $item['id'] }}'
                            ? 'bg-brand-600 text-white border-brand-600 shadow-sm'
                            : 'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700 hover:border-brand-400'"
                        class="flex items-center gap-2 px-3.5 py-2 rounded-xl border text-xs font-bold whitespace-nowrap transition">
                    <x-icon :name="$item['icon']" size="sm" />
                    <span>{{ $item['label'] }}</span>
                </button>
            @endforeach
        </div>
    </div>

    <!-- Validation Error Summary (visible across tabs) -->
    @if ($errors->any() || $errors->updatePassword->any())
        <x-alert type="danger">
            <p class="font-bold mb-1">Please review the highlighted fields before saving:</p>
            <ul class="list-disc list-inside space-y-0.5 text-xs">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
                @foreach ($errors->updatePassword->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    <!-- Main 2-Column SaaS Settings Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- Desktop Sidebar Navigation -->
        <aside class="hidden lg:block lg:col-span-3 sb-card p-3 lg:sticky lg:top-20 lg:max-h-[calc(100vh-6rem)] lg:overflow-y-auto space-y-4">
            @php $groupedNav = collect($navItems)->groupBy('group'); @endphp
            @foreach ($groupedNav as $groupTitle => $items)
                <div class="space-y-1">
                    <p class="px-3 pt-1 pb-1 text-[10px] font-black uppercase tracking-wider text-slate-400">
                        {{ $groupTitle }}
                    </p>
                    @foreach ($items as $item)
                        <button type="button"
                                @click="switchSection('{{ $item['id'] }}')"
                                :class="activeSection === '{{ $item['id'] }}'
                                    ? 'bg-brand-600 text-white shadow-sm'
                                    : 'text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700/60'"
                                class="w-full text-left flex items-center justify-between gap-2.5 px-3 py-2.5 rounded-xl transition group">
                            <div class="flex items-start gap-2.5 min-w-0">
                                <x-icon :name="$item['icon']" size="sm" class="mt-0.5"
                                        ::class="activeSection === '{{ $item['id'] }}' ? 'text-white' : 'text-slate-400 group-hover:text-brand-500'" />
                                <div class="min-w-0">
                                    <span class="block text-xs font-bold truncate">{{ $item['label'] }}</span>
                                    <span class="block text-[10px] truncate"
                                          :class="activeSection === '{{ $item['id'] }}' ? 'text-brand-100' : 'text-slate-500 dark:text-slate-400'">
                                        {{ $item['subtitle'] }}
                                    </span>
                                </div>
                            </div>
                            @if (!empty($item['badge']))
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 border"
                                      :class="activeSection === '{{ $item['id'] }}'
                                          ? 'bg-white/20 text-white border-white/30'
                                          : '{{ $item['badgeColor'] ?? 'bg-slate-100 dark:bg-slate-900 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700' }}'">
                                    {{ $item['badge'] }}
                                </span>
                            @endif
                        </button>
                    @endforeach
                </div>
            @endforeach
        </aside>

        <!-- Settings Active Panel -->
        <div class="lg:col-span-9 space-y-6">
            @if ($canManageBusinessSettings)
                <div x-show="activeSection === 'general'" x-cloak>
                    @include('business.settings.partials.general')
                </div>

                <div x-show="activeSection === 'business'" x-cloak>
                    @include('business.settings.partials.business-info')
                </div>

                <div x-show="activeSection === 'experience'" x-cloak>
                    @include('business.settings.partials.category-experience')
                </div>

                <div x-show="activeSection === 'payment'" x-cloak>
                    @include('business.settings.partials.payment-tax')
                </div>

                <div x-show="activeSection === 'notifications'" x-cloak>
                    @include('business.settings.partials.notifications')
                </div>
            @endif

            <div x-show="activeSection === 'security'" x-cloak>
                @include('business.settings.partials.security')
            </div>

            <div x-show="activeSection === 'account'" x-cloak>
                @include('business.settings.partials.account')
            </div>
        </div>
    </div>
</div>
</x-business-layout>
