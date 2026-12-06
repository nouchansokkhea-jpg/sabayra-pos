<x-business-layout title="3D Scan Assistant" heading="3D Scan Assistant & Model Assets">
<div class="space-y-6">
    <x-breadcrumbs :items="[
        ['label' => 'Dashboard', 'url' => route('business.dashboard')],
        ['label' => 'AR Table Cards', 'url' => route('business.ar.cards')],
        ['label' => '3D Assets'],
    ]" />

    <x-page-header
        :title="__('3D Scan Assistant & Model Assets')"
        :subtitle="__('Manage verified 3D assets (GLB / GLTF / USDZ) associated with dishes and products for interactive 360° previews.')"
    >
        <x-slot:actions>
            <a href="{{ route('business.ar.cards') }}" class="sb-btn-secondary">
                <x-icon name="arrow-left" size="sm" />
                <span>{{ __('Back to AR Cards') }}</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left: Register 3D Asset -->
        <div class="lg:col-span-1">
            <x-card :title="__('Attach 3D Model')" :subtitle="__('Provide a hosted URL to a standard 3D file (.glb, .gltf, or .usdz). Only real, accessible 3D models will render.')">
                <form method="POST" action="{{ route('business.ar.store-asset') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="ar_title" class="sb-label">{{ __('Asset Name') }} *</label>
                        <input id="ar_title" type="text" name="title" value="{{ old('title') }}" required placeholder="e.g. Signature Beef Lok Lak 3D" class="sb-input">
                        <x-input-error :messages="$errors->get('title')" />
                    </div>

                    <div>
                        <label for="ar_product_id" class="sb-label">{{ __('Attach to Product') }}</label>
                        <select id="ar_product_id" name="product_id" class="sb-select">
                            <option value="">{{ __('-- None / General Asset --') }}</option>
                            @foreach ($products as $p)
                                <option value="{{ $p->id }}" @selected(old('product_id') == $p->id)>{{ $p->name }} (${{ number_format($p->price, 2) }})</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('product_id')" />
                    </div>

                    <div>
                        <label for="ar_format" class="sb-label">{{ __('Format') }}</label>
                        <select id="ar_format" name="format" class="sb-select">
                            <option value="glb" @selected(old('format', 'glb') === 'glb')>GLB (Binary glTF - Web & Android)</option>
                            <option value="gltf" @selected(old('format') === 'gltf')>glTF (JSON text)</option>
                            <option value="usdz" @selected(old('format') === 'usdz')>USDZ (Apple QuickLook)</option>
                        </select>
                        <x-input-error :messages="$errors->get('format')" />
                    </div>

                    <div>
                        <label for="ar_asset_url" class="sb-label">{{ __('3D Asset Hosted URL') }} *</label>
                        <input id="ar_asset_url" type="url" name="asset_url" value="{{ old('asset_url') }}" required placeholder="https://storage.../model.glb" class="sb-input">
                        <x-input-error :messages="$errors->get('asset_url')" />
                    </div>

                    <button type="submit" class="sb-btn-primary w-full justify-center">
                        <x-icon name="upload" size="sm" />
                        <span>{{ __('Save 3D Model Asset') }}</span>
                    </button>
                </form>
            </x-card>
        </div>

        <!-- Right: Registered 3D Assets List -->
        <div class="lg:col-span-2">
            <x-card :title="__('Configured 3D Models')">
                <x-slot:actions>
                    <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                        {{ $assets->count() }} {{ __('Assets') }}
                    </span>
                </x-slot:actions>

                @if ($assets->isEmpty())
                    <x-empty-state
                        icon="layers"
                        :title="__('No 3D assets registered yet.')"
                        :description="__('Upload your GLB or USDZ photogrammetry scans to provide 3D menu previews to your customers.')"
                    />
                @else
                    <div class="space-y-3">
                        @foreach ($assets as $asset)
                            <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-900/40 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-10 h-10 rounded-xl bg-brand-100 dark:bg-brand-950/40 border border-brand-200 dark:border-brand-800 flex items-center justify-center text-brand-700 dark:text-brand-300 font-extrabold text-xs uppercase shrink-0">
                                        {{ $asset->format }}
                                    </div>
                                    <div class="min-w-0">
                                        <h4 class="text-sm font-bold text-slate-900 dark:text-white truncate">{{ $asset->title }}</h4>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 truncate">
                                            {{ $asset->product ? 'Product: ' . $asset->product->name : 'Unassigned Asset' }}
                                        </p>
                                    </div>
                                </div>
                                <a href="{{ $asset->asset_url }}" target="_blank" rel="noopener" class="sb-btn-secondary py-1.5 px-3 text-xs shrink-0">
                                    <x-icon name="external-link" size="xs" />
                                    <span>{{ __('Inspect Asset') }}</span>
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>
    </div>
</div>
</x-business-layout>
