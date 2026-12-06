<x-business-layout title="QR Studio" heading="QR Code Studio & Branding">
<div class="space-y-6">
    <x-page-header
        :title="__('QR Code Studio & Branding')"
        :description="__('Generate, customize, and print QR codes for your storefront, tables, and branches.')"
    >
        <x-slot:actions>
            <a href="{{ $publicMenuUrl }}" target="_blank" rel="noopener noreferrer" class="sb-btn-secondary">
                <x-icon name="external-link" size="sm" class="text-brand-500" />
                <span>{{ __('Open Storefront') }}</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    @if ($errors->any())
        <x-alert type="danger">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    @php
        $qrColorHex = preg_replace('/[^0-9A-Fa-f]/', '', ltrim((string) ($qrSettings['color'] ?? '#0f172a'), '#')) ?: '0f172a';
        $qrBgHex = preg_replace('/[^0-9A-Fa-f]/', '', ltrim((string) ($qrSettings['background'] ?? '#ffffff'), '#')) ?: 'ffffff';
        $qrFrame = $qrSettings['frame'] ?? 'minimal';
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left: Customizer & Print Specs -->
        <div class="lg:col-span-1 space-y-6">
            <x-card :title="__('Design & Branding')">
                <form method="POST"
                      action="{{ route('business.qr.update-settings') }}"
                      x-data="{
                          color: @js(\App\Models\Business::resolveSafeHexColor((string) old('color', (string) ($qrSettings['color'] ?? '#f97316')), '#f97316')),
                          background: @js(\App\Models\Business::resolveSafeHexColor((string) old('background', (string) ($qrSettings['background'] ?? '#ffffff')), '#ffffff'))
                      }"
                      class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="qr_color" class="sb-label">{{ __('QR Primary Color') }}</label>
                        <div class="flex items-center gap-3">
                            <input id="qr_color" type="color" name="color" x-model="color" value="{{ old('color', $qrSettings['color'] ?? '#f97316') }}" class="h-10 w-14 rounded-xl border border-slate-300 dark:border-slate-600 cursor-pointer">
                            <input type="text" name="color_hex" x-model="color" value="{{ old('color', $qrSettings['color'] ?? '#f97316') }}" readonly class="sb-input font-mono text-xs bg-slate-50 dark:bg-slate-900">
                        </div>
                    </div>

                    <div>
                        <label for="qr_bg" class="sb-label">{{ __('Background Color') }}</label>
                        <div class="flex items-center gap-3">
                            <input id="qr_bg" type="color" name="background" x-model="background" value="{{ old('background', $qrSettings['background'] ?? '#ffffff') }}" class="h-10 w-14 rounded-xl border border-slate-300 dark:border-slate-600 cursor-pointer">
                            <input type="text" name="bg_hex" x-model="background" value="{{ old('background', $qrSettings['background'] ?? '#ffffff') }}" readonly class="sb-input font-mono text-xs bg-slate-50 dark:bg-slate-900">
                        </div>
                    </div>

                    <div>
                        <label for="qr_frame" class="sb-label">{{ __('Frame Layout') }}</label>
                        <select id="qr_frame" name="frame" class="sb-select">
                            <option value="minimal" {{ old('frame', $qrFrame) === 'minimal' ? 'selected' : '' }}>{{ __('Minimal (Just QR)') }}</option>
                            <option value="badge" {{ old('frame', $qrFrame) === 'badge' ? 'selected' : '' }}>{{ __('Scan Me Badge') }}</option>
                            <option value="standee" {{ old('frame', $qrFrame) === 'standee' ? 'selected' : '' }}>{{ __('Acrylic Table Standee') }}</option>
                        </select>
                    </div>

                    <div class="flex items-center justify-between pt-2">
                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">{{ __('Embed Business Logo') }}</span>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="show_logo" value="1" {{ !empty($qrSettings['show_logo']) ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-9 h-5 bg-slate-200 rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brand-500"></div>
                        </label>
                    </div>

                    <button type="submit" class="sb-btn-primary w-full">
                        <x-icon name="check" size="sm" />
                        <span>{{ __('Save QR Styling') }}</span>
                    </button>
                </form>
            </x-card>

            <x-card :title="__('Recommended Print Sizes')">
                <ul class="text-xs text-slate-600 dark:text-slate-300 space-y-2.5">
                    <li class="flex items-center justify-between border-b border-slate-100 dark:border-slate-700/60 pb-2">
                        <span>{{ __('Table Stickers') }}</span>
                        <span class="font-mono font-semibold text-slate-800 dark:text-slate-200">50mm &times; 50mm</span>
                    </li>
                    <li class="flex items-center justify-between border-b border-slate-100 dark:border-slate-700/60 pb-2">
                        <span>{{ __('Acrylic Standee (A6)') }}</span>
                        <span class="font-mono font-semibold text-slate-800 dark:text-slate-200">105mm &times; 148mm</span>
                    </li>
                    <li class="flex items-center justify-between">
                        <span>{{ __('Counter Poster (A4)') }}</span>
                        <span class="font-mono font-semibold text-slate-800 dark:text-slate-200">210mm &times; 297mm</span>
                    </li>
                </ul>
            </x-card>
        </div>

        <!-- Right: Previews & Table QR Codes -->
        <div class="lg:col-span-2 space-y-6">
            <div class="sb-card p-6">
                <div class="flex flex-col sm:flex-row items-center gap-6">
                    <div class="p-4 rounded-2xl border-2 {{ $qrFrame === 'standee' ? 'border-solid border-brand-500 shadow-md' : ($qrFrame === 'badge' ? 'border-solid border-slate-800 shadow-sm' : 'border-dashed border-brand-200 dark:border-slate-700 shadow-inner') }} bg-white flex flex-col items-center shrink-0">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&data={{ urlencode($publicMenuUrl) }}&color={{ $qrColorHex }}&bgcolor={{ $qrBgHex }}" alt="Main Storefront QR" class="w-44 h-44 rounded-lg">
                        <span class="text-[11px] font-bold text-slate-700 uppercase tracking-wider mt-2">
                            {{ $qrFrame === 'badge' ? __('SCAN ME') : ($storefrontConfig['title_en'] ?? 'Storefront') . ' QR' }}
                        </span>
                    </div>
                    <div class="flex-1 space-y-3 text-center sm:text-left min-w-0">
                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-brand-50 text-brand-700 border border-brand-200 dark:bg-brand-500/15 dark:text-brand-300 dark:border-brand-500/30">
                            {{ $categoryMeta['name_en'] ?? 'Public Storefront' }} &middot; {{ ucfirst($storefrontConfig['mode'] ?? 'catalog') }} Mode
                        </div>
                        <h3 class="text-xl font-bold text-slate-900 dark:text-white">{{ $business->name }}</h3>
                        <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                            Customers can scan this QR code to open your {{ strtolower($storefrontConfig['title_en'] ?? 'digital storefront') }}, view prices in USD/KHR, and {{ ($storefrontConfig['mode'] ?? 'menu') === 'booking' ? 'book appointments online' : 'submit pickup or delivery orders' }}.
                        </p>
                        <div class="p-3 bg-slate-50 dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-mono text-slate-600 dark:text-slate-300 break-all">
                            {{ $publicMenuUrl }}
                        </div>
                        <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2.5 pt-1">
                            <a href="https://api.qrserver.com/v1/create-qr-code/?size=800x800&data={{ urlencode($publicMenuUrl) }}&color={{ $qrColorHex }}&bgcolor={{ $qrBgHex }}" download="{{ $business->slug }}-qr.png" target="_blank" rel="noopener noreferrer" class="sb-btn-primary">
                                <x-icon name="download" size="sm" />
                                <span>{{ __('Download High-Res PNG') }}</span>
                            </a>
                            <button type="button" onclick="window.print()" class="sb-btn-secondary">
                                <x-icon name="printer" size="sm" />
                                <span>{{ __('Print Poster') }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            @if ($tablesEnabled ?? true)
                <x-card :title="__('Dine-In Table QR Codes')" :subtitle="__('Unique codes mapped to specific tables for contactless dine-in ordering.')">
                    <x-slot:headerActions>
                        <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200">
                            {{ $tables->count() }} {{ __('Tables') }}
                        </span>
                    </x-slot:headerActions>

                    @if ($tables->isEmpty())
                        <x-empty-state
                            icon="table-2"
                            :title="__('No tables registered for this business yet.')"
                            :description="__('Add tables to generate individualized table QR standees.')"
                        >
                            <a href="{{ route('business.tables.index') }}" class="sb-btn-primary">
                                <x-icon name="plus" size="sm" />
                                <span>{{ __('Add Tables in Operations') }}</span>
                            </a>
                        </x-empty-state>
                    @else
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
                            @foreach ($tables as $table)
                                @php $tableUrl = $publicMenuUrl . '?table=' . urlencode($table->table_number); @endphp
                                <div class="p-3.5 bg-slate-50 dark:bg-slate-900/60 rounded-2xl border border-slate-200 dark:border-slate-700 text-center flex flex-col items-center">
                                    <div class="w-24 h-24 bg-white p-1.5 rounded-xl border border-slate-200 mb-2">
                                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&data={{ urlencode($tableUrl) }}&color={{ $qrColorHex }}&bgcolor={{ $qrBgHex }}" alt="Table {{ $table->table_number }}" class="w-full h-full">
                                    </div>
                                    <span class="text-xs font-bold text-slate-900 dark:text-white">Table {{ $table->table_number }}</span>
                                    <span class="text-[11px] text-slate-400">{{ $table->capacity }} {{ __('Seats') }}</span>
                                    <a href="https://api.qrserver.com/v1/create-qr-code/?size=600x600&data={{ urlencode($tableUrl) }}&color={{ $qrColorHex }}&bgcolor={{ $qrBgHex }}" download="Table-{{ $table->table_number }}-QR.png" target="_blank" rel="noopener noreferrer" class="mt-2 text-xs text-brand-600 dark:text-brand-400 font-semibold hover:underline">
                                        {{ __('Download') }}
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-card>
            @endif
        </div>
    </div>
</div>
</x-business-layout>
