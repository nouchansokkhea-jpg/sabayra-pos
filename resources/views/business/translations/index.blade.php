<x-business-layout title="Translation Manager" heading="Translation Manager (English & Khmer)">
<div class="space-y-6" x-data="{ query: '', missingOnly: false }">
    <x-page-header
        title="Dual English & Khmer Content"
        description="Provide bilingual product names and descriptions so Cambodian guests and tourists can browse effortlessly."
    >
        <x-slot:actions>
            <span class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30">
                {{ $missingKmProductsCount }} Products missing Khmer
            </span>
        </x-slot:actions>
    </x-page-header>

    <!-- Search & Filter Bar -->
    <div class="sb-card p-4 flex flex-col sm:flex-row sm:items-center gap-3">
        <div class="relative flex-1">
            <div class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                <x-icon name="search" size="sm" />
            </div>
            <input type="text" x-model="query" placeholder="Filter items by English or Khmer name..." aria-label="Filter items" class="sb-input pl-10" />
        </div>
        <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
            <input type="checkbox" x-model="missingOnly" class="rounded border-slate-300 text-brand-500 focus:ring-brand-500" />
            <span>Missing Khmer Only</span>
        </label>
    </div>

    @if ($products->isEmpty())
        <x-empty-state
            icon="globe"
            title="No catalog items to translate"
            description="Create products first, then return here to manage bulk English and Khmer translations."
        >
            <a href="{{ route('business.products.create') }}" class="sb-btn-primary">Add First Product</a>
        </x-empty-state>
    @else
        <form method="POST" action="{{ route('business.translations.update') }}">
            @csrf
            @method('PUT')

            <div class="sb-card overflow-hidden">
                <div class="p-4 sm:px-6 border-b border-slate-100 dark:border-slate-700/70 flex flex-wrap items-center justify-between gap-3">
                    <h4 class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Product Names &amp; Descriptions</h4>
                    <button type="submit" class="sb-btn-primary py-2 px-4 text-xs">
                        <x-icon name="check" size="xs" />
                        <span>Save All Translations</span>
                    </button>
                </div>

                <div class="divide-y divide-slate-100 dark:divide-slate-700/70">
                    @foreach ($products as $prod)
                        @php
                            $searchStr = strtolower(($prod->name_en ?? '') . ' ' . ($prod->name_km ?? ''));
                            $isMissingKm = trim((string) $prod->name_km) === '';
                        @endphp
                        <div x-show="(!query || {{ \Illuminate\Support\Js::from($searchStr) }}.includes(query.toLowerCase())) && (!missingOnly || {{ $isMissingKm ? 'true' : 'false' }})"
                             class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="p-4 bg-slate-50 dark:bg-slate-900/60 border border-slate-200/70 dark:border-slate-700/60 rounded-2xl">
                                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">English</span>
                                <p class="text-sm font-bold text-slate-900 dark:text-white mt-1">{{ $prod->name_en }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $prod->description_en ?: 'No description provided' }}</p>
                            </div>

                            <div class="space-y-3">
                                <div>
                                    <label for="tr_km_name_{{ $prod->id }}" class="sb-label">Khmer Name (<span class="font-khmer">ឈ្មោះជាភាសាខ្មែរ</span>)</label>
                                    <input id="tr_km_name_{{ $prod->id }}"
                                           type="text"
                                           name="products[{{ $prod->id }}][name_km]"
                                           value="{{ old("products.{$prod->id}.name_km", $prod->name_km) }}"
                                           placeholder="ឧទាហរណ៍៖ បាយឆាសាច់គោ"
                                           class="sb-input font-khmer" />
                                </div>

                                <div>
                                    <label for="tr_km_desc_{{ $prod->id }}" class="sb-label">Khmer Description (<span class="font-khmer">ការពិពណ៌នា</span>)</label>
                                    <textarea id="tr_km_desc_{{ $prod->id }}"
                                              name="products[{{ $prod->id }}][description_km]"
                                              rows="2"
                                              placeholder="ព័ត៌មានលម្អិតអំពីមុខម្ហូប..."
                                              class="sb-textarea font-khmer">{{ old("products.{$prod->id}.description_km", $prod->description_km) }}</textarea>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="p-4 sm:px-6 border-t border-slate-100 dark:border-slate-700/70 flex justify-end bg-slate-50/70 dark:bg-slate-900/40">
                    <button type="submit" class="sb-btn-primary">
                        <x-icon name="check" size="sm" />
                        <span>Save All Translations</span>
                    </button>
                </div>
            </div>
        </form>
    @endif
</div>
</x-business-layout>
