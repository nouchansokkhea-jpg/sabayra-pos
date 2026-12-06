<x-business-layout title="AR Table Cards" heading="AR Table Cards & Experiences">
<div class="space-y-6">
    <x-breadcrumbs :items="[
        ['label' => 'Dashboard', 'url' => route('business.dashboard')],
        ['label' => 'QR Studio', 'url' => route('business.qr.index')],
        ['label' => 'AR Table Cards'],
    ]" />

    <x-page-header
        :title="__('AR Table Cards & Experiences')"
        :subtitle="__('Connect physical tabletop QR cards with interactive augmented reality web experiences for your guests.')"
    >
        <x-slot:actions>
            <a href="{{ route('business.ar.scan-assistant') }}" class="sb-btn-secondary">
                <x-icon name="layers" size="sm" />
                <span>{{ __('3D Scan Assistant') }}</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <!-- Overview Banner -->
    <div class="bg-gradient-to-br from-navy-950 via-slate-900 to-indigo-950 rounded-2xl p-6 sm:p-8 text-white shadow-lg border border-slate-800 relative overflow-hidden">
        <div class="absolute right-0 top-0 w-72 h-72 bg-brand-500/15 rounded-full blur-3xl pointer-events-none"></div>
        <div class="max-w-2xl relative z-10 space-y-3">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold bg-brand-500/20 text-brand-200 border border-brand-400/30">
                <x-icon name="sparkles" size="xs" />
                <span>{{ __('Next-Gen Dining Experience') }}</span>
            </div>
            <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight">{{ __('Web-Based Augmented Reality (No App Required)') }}</h2>
            <p class="text-sm text-slate-300 leading-relaxed">
                {{ __('When guests scan your AR Table Card on iOS Safari or Android Chrome, they can view interactive 3D dishes, special recommendations, and chef highlights rendered directly on their dining table.') }}
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Active AR Featured Highlights -->
        <div class="lg:col-span-2 sb-card p-6">
            <div class="flex items-center justify-between gap-3 mb-5">
                <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                    <x-icon name="sparkles" size="sm" class="text-brand-500" />
                    <span>{{ __('Featured Menu Dishes in AR') }}</span>
                </h3>
                <a href="{{ route('business.products.index') }}" class="text-xs font-semibold text-brand-600 dark:text-brand-400 hover:underline">
                    {{ __('Manage Products') }} &rarr;
                </a>
            </div>

            @if ($featuredProducts->isEmpty())
                <x-empty-state
                    icon="sparkles"
                    :title="__('No featured products configured for AR spotlight yet.')"
                    :description="__('Mark products as \"Featured\" in Catalog & Menu to showcase them on tabletop AR cards.')"
                    :actionUrl="route('business.products.index')"
                    :actionLabel="__('Manage Products')"
                />
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @foreach ($featuredProducts as $item)
                        <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-900/40 flex items-center gap-3.5">
                            <div class="w-14 h-14 rounded-xl bg-slate-100 dark:bg-slate-800 overflow-hidden shrink-0 border border-slate-200 dark:border-slate-700">
                                @if ($item->image_url)
                                    <img src="{{ $item->image_url }}" alt="{{ $item->name }}" class="w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-slate-400 text-xs font-bold">3D</div>
                                @endif
                            </div>
                            <div class="flex-1 min-w-0">
                                <h4 class="text-sm font-bold text-slate-900 dark:text-white truncate">{{ $item->name }}</h4>
                                <p class="text-xs text-emerald-600 dark:text-emerald-400 font-bold mt-0.5">${{ number_format($item->price, 2) }}</p>
                                <span class="inline-flex items-center gap-1 text-[11px] text-brand-600 dark:text-brand-400 font-semibold mt-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-brand-500"></span>
                                    {{ __('AR Spotlight Active') }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Table Card Template Preview -->
        <div class="sb-card p-6 flex flex-col justify-between gap-5">
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white mb-1">{{ __('Table Card Design') }}</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mb-5">
                    {{ __('Modern standee template with instant camera detection QR code.') }}
                </p>
                <div class="border-2 border-dashed border-brand-300 dark:border-brand-700/60 rounded-2xl p-6 text-center bg-brand-50/50 dark:bg-slate-900/60">
                    <div class="w-24 h-24 bg-white rounded-xl shadow-md mx-auto mb-3 flex items-center justify-center p-2 border border-slate-100">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&data={{ urlencode(\App\Services\Qr\QrCodeService::getMenuUrl($business) . '?ar=1') }}" alt="AR Preview QR" class="w-full h-full">
                    </div>
                    <h4 class="text-sm font-bold text-slate-900 dark:text-white font-khmer">{{ $business->name }}</h4>
                    <p class="text-xs text-brand-600 dark:text-brand-400 font-bold mt-1">{{ __('Scan to view 3D Menu') }}</p>
                </div>
            </div>

            <button type="button" onclick="window.print()" class="sb-btn-primary w-full justify-center">
                <x-icon name="printer" size="sm" />
                <span>{{ __('Print AR Standee Badges') }}</span>
            </button>
        </div>
    </div>
</div>
</x-business-layout>
