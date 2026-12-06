<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="min-h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Setup Your Business - SABAYRA Cambodia</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Noto+Sans+Khmer:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
        (() => {
            try {
                const stored = localStorage.getItem('sabayra_theme');
                const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (stored === 'dark' || (!stored && prefersDark)) {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $catalogData = $categoryCatalog ?? [];
    $catalogJs = \Illuminate\Support\Js::from($catalogData);
    $initialCategory = old('business_type', array_key_first($businessTypes ?? ['restaurant' => []]) ?: 'restaurant');
@endphp
<body class="min-h-full font-sans antialiased bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 py-8 px-4 sm:px-6 lg:px-8">
    <div class="w-full max-w-5xl mx-auto sb-card p-6 sm:p-10 shadow-xl">
        <div class="text-center mb-8 flex flex-col items-center">
            <img src="{{ asset('images/sabayra-icon.png') }}" alt="SABAYRA" class="w-14 h-14 rounded-2xl object-contain shadow-lg shadow-brand-500/20 mb-3" />
            <span class="text-brand-600 dark:text-brand-400 text-3xl font-black tracking-tight">SABAYRA</span>
            <h1 class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">Setup Your Business Workspace</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 max-w-xl">
                One platform — automatically tailored dashboard, POS, inventory, and storefront for your exact industry.
            </p>
        </div>

        @if ($errors->any())
            <x-alert type="danger" class="mb-6">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <form method="POST" action="{{ route('business.store') }}" class="space-y-7"
              x-data="{
                name: @js(old('name', '')),
                slug: @js(old('slug', '')),
                manuallyEdited: {{ old('slug') ? 'true' : 'false' }},
                catalog: {{ $catalogJs }},
                selectedCategory: '{{ $initialCategory }}',
                get currentCategory() {
                    return this.catalog[this.selectedCategory] || {};
                },
                slugify(val) {
                    if (!val) return '';
                    return val.toLowerCase()
                              .trim()
                              .replace(/[\s_]+/g, '-')
                              .replace(/[^\p{L}\p{M}\p{N}\-]+/gu, '')
                              .replace(/^-+|-+$/g, '');
                }
              }">
            @csrf

            <!-- Step 1: Visual 12-Category Experience Selector -->
            <div class="space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                    <span class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider font-khmer">
                        1. Choose Business Category / ជ្រើសរើសប្រភេទអាជីវកម្ម *
                    </span>
                    <span class="text-[11px] font-semibold text-brand-600 dark:text-brand-400">
                        Can be changed later anytime without losing data
                    </span>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2.5">
                    @foreach ($businessTypes as $key => $type)
                        @php $catMeta = $catalogData[$key] ?? []; @endphp
                        <button type="button"
                                @click="selectedCategory = '{{ $key }}'"
                                :class="selectedCategory === '{{ $key }}'
                                    ? 'border-brand-500 bg-brand-50/80 dark:bg-brand-950/35 ring-2 ring-brand-500/30 shadow-xs'
                                    : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900/40 hover:border-brand-300'"
                                class="text-left p-3 rounded-xl border transition flex flex-col justify-between gap-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-extrabold text-slate-900 dark:text-white leading-tight">{{ $type['name_en'] }}</span>
                                <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $catMeta['primary_color'] ?? '#f97316' }}"></span>
                            </div>
                            <span class="font-khmer text-[11px] text-slate-500 dark:text-slate-400 leading-tight">{{ $type['name_km'] }}</span>
                            @if (!empty($catMeta['pos_mode']))
                                <span class="inline-flex w-fit px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-bold text-slate-600 dark:text-slate-300 capitalize">
                                    {{ str_replace('_', ' ', $catMeta['pos_mode']) }}
                                </span>
                            @endif
                        </button>
                    @endforeach
                </div>
                <input type="hidden" name="business_type" :value="selectedCategory">

                <!-- Live Tailored Workspace Preview Panel -->
                <div class="p-4 sm:p-5 rounded-2xl bg-navy-950 text-white border border-slate-800 shadow-md space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div>
                            <p class="text-[10px] uppercase tracking-widest font-bold text-brand-400">Tailored SABAYRA Experience Preview</p>
                            <h2 class="text-base font-black text-white mt-0.5 font-khmer">
                                <span x-text="currentCategory.name_en || selectedCategory"></span>
                                <span class="text-slate-400 font-normal mx-1">&middot;</span>
                                <span class="text-brand-300 font-bold" x-text="currentCategory.name_km || ''"></span>
                            </h2>
                            <p class="text-xs text-slate-300 mt-0.5" x-text="currentCategory.description_en || ''"></p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0 flex-wrap">
                            <span class="px-2.5 py-1 rounded-lg bg-slate-800 border border-slate-700 text-[11px] font-bold capitalize"
                                  x-text="'POS: ' + (currentCategory.pos_mode || 'standard').replace('_', ' ')"></span>
                            <span class="px-2.5 py-1 rounded-lg bg-slate-800 border border-slate-700 text-[11px] font-bold capitalize"
                                  x-text="'Public: ' + (currentCategory.storefront_mode || 'catalog') + ' Mode'"></span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-800 text-xs">
                        <div>
                            <span class="text-[10px] uppercase tracking-wider font-bold text-slate-400 block mb-1.5">Included Navigation &amp; Modules</span>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="mod in (currentCategory.active_modules || [])" :key="mod">
                                    <span class="px-2 py-0.5 rounded-md bg-brand-500/20 text-brand-200 border border-brand-500/30 text-[11px] font-semibold capitalize"
                                          x-text="mod.replace(/_/g, ' ')"></span>
                                </template>
                            </div>
                        </div>
                        <div>
                            <span class="text-[10px] uppercase tracking-wider font-bold text-slate-400 block mb-1.5">Smart Dashboard KPIs</span>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="kpi in (currentCategory.kpis || [])" :key="kpi">
                                    <span class="px-2 py-0.5 rounded-md bg-slate-800 text-slate-200 border border-slate-700 text-[11px] font-semibold capitalize"
                                          x-text="kpi.replace(/_/g, ' ')"></span>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Optional Module Picker for Custom ('other') Businesses -->
                <div x-show="selectedCategory === 'other'" x-cloak
                     class="p-4 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 space-y-3">
                    <div>
                        <p class="text-xs font-extrabold text-slate-900 dark:text-white">Customize Modules for Your Business</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Pick only the workflows you need right now (you can adjust anytime in Settings).</p>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                        @foreach (($configurableModules ?? []) as $modKey)
                            <label class="flex items-center gap-2 p-2 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 cursor-pointer">
                                <input type="checkbox" name="custom_modules[{{ $modKey }}]" value="1"
                                       {{ in_array($modKey, ['pos', 'inventory'], true) ? 'checked' : '' }}
                                       class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                                <span class="font-semibold text-slate-800 dark:text-slate-200 capitalize text-[11px]">{{ str_replace('_', ' ', $modKey) }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Step 2: Business Identity & Defaults -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 pt-4 border-t border-slate-200 dark:border-slate-700">
                <div class="sm:col-span-2">
                    <label for="onboard_name" class="sb-label font-khmer">
                        2. Business Name / ឈ្មោះអាជីវកម្ម *
                    </label>
                    <input id="onboard_name" type="text" name="name" x-model="name"
                           @input="if (!manuallyEdited) { slug = slugify(name); }"
                           required
                           placeholder="e.g. ផ្ទះបាយខ្មែរ រំដួល, Brown Coffee BKK, Phnom Penh Mart..."
                           class="sb-input font-khmer">
                    <p class="font-khmer text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                        គាំទ្រទាំងភាសាខ្មែរ និងអង់គ្លេស (Supports Khmer &amp; English)
                    </p>
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>

                <div>
                    <label for="onboard_slug" class="sb-label font-khmer">
                        Public Storefront Slug / តំណភ្ជាប់ (URL)
                    </label>
                    <div class="flex rounded-xl shadow-xs">
                        <span class="inline-flex items-center px-3 rounded-l-xl border border-r-0 border-slate-200 bg-slate-50 text-slate-500 text-xs dark:bg-slate-800 dark:border-slate-700 dark:text-slate-400">/</span>
                        <input id="onboard_slug" type="text" name="slug" x-model="slug"
                               @input="manuallyEdited = true; slug = $event.target.value.toLowerCase().replace(/[\s_]+/g, '-').replace(/[^\p{L}\p{M}\p{N}\-]+/gu, '');"
                               placeholder="your-business-slug"
                               class="sb-input rounded-l-none font-mono text-xs">
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1.5 flex items-center gap-1">
                        <span>Link:</span>
                        <span class="font-mono text-brand-600 dark:text-brand-400 font-bold" x-text="'/' + (slug || slugify(name) || 'your-business')"></span>
                    </p>
                    <x-input-error :messages="$errors->get('slug')" class="mt-1" />
                </div>

                <div>
                    <label for="onboard_phone" class="sb-label">Phone Number</label>
                    <input id="onboard_phone" type="text" name="phone" value="{{ old('phone') }}" placeholder="e.g. +855 23 999 111" class="sb-input">
                    <x-input-error :messages="$errors->get('phone')" class="mt-1" />
                </div>

                <div>
                    <label for="onboard_telegram" class="sb-label">Telegram Username</label>
                    <input id="onboard_telegram" type="text" name="telegram_handle" value="{{ old('telegram_handle') }}" placeholder="@yourbusiness" class="sb-input">
                    <x-input-error :messages="$errors->get('telegram_handle')" class="mt-1" />
                </div>

                <div>
                    <label for="onboard_currency" class="sb-label">Default Currency</label>
                    <select id="onboard_currency" name="default_currency" class="sb-select">
                        <option value="USD" {{ old('default_currency', 'USD') === 'USD' ? 'selected' : '' }}>USD ($) - US Dollar</option>
                        <option value="KHR" {{ old('default_currency') === 'KHR' ? 'selected' : '' }}>KHR (៛) - Khmer Riel</option>
                    </select>
                </div>

                <div>
                    <label for="onboard_rate" class="sb-label">Exchange Rate (1 USD to KHR)</label>
                    <input id="onboard_rate" type="number" step="1" name="exchange_rate_khr" value="{{ old('exchange_rate_khr', 4100) }}" required class="sb-input">
                    <x-input-error :messages="$errors->get('exchange_rate_khr')" class="mt-1" />
                </div>

                <div class="sm:col-span-2">
                    <label for="onboard_address" class="sb-label">Address</label>
                    <input id="onboard_address" type="text" name="address" value="{{ old('address') }}" placeholder="Street number, Sangkat, Khan, City..." class="sb-input">
                    <x-input-error :messages="$errors->get('address')" class="mt-1" />
                </div>
            </div>

            <div class="pt-4 flex items-center justify-between border-t border-slate-200 dark:border-slate-700">
                <button type="submit" form="logout-form" class="sb-btn-ghost text-xs text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200">
                    Log Out
                </button>

                <button type="submit" class="sb-btn-primary px-6 py-3">
                    <span>Create Business &amp; Continue</span>
                    <x-icon name="arrow-right" size="sm" />
                </button>
            </div>
        </form>

        <form id="logout-form" method="POST" action="{{ route('logout') }}" class="hidden">
            @csrf
        </form>
    </div>
</body>
</html>
