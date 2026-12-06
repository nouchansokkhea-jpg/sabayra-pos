<x-business-layout title="Storefront Templates" heading="Storefront Templates & Themes">
<div class="space-y-6">
    <x-page-header
        title="Storefront Templates & Themes"
        :description="'Select an industry-tailored layout and color palette for your public storefront (/' . $business->slug . ').'"
    >
        <x-slot:actions>
            <a href="/{{ $business->slug }}" target="_blank" rel="noopener noreferrer" class="sb-btn-secondary">
                <x-icon name="external-link" size="sm" />
                <span>Preview Storefront</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <!-- Template Gallery -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach ($templates as $key => $tmpl)
            @php $isCurrent = $activeTemplate === $key; @endphp
            <div class="sb-card p-6 flex flex-col justify-between transition {{ $isCurrent ? 'border-brand-500 ring-2 ring-brand-500/25' : 'hover:border-brand-300 dark:hover:border-brand-500/50' }}">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <span class="text-[11px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-slate-100 dark:bg-slate-900 text-slate-600 dark:text-slate-300">
                            {{ $tmpl['category'] }}
                        </span>
                        @if ($isCurrent)
                            <span class="text-[11px] font-bold uppercase px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30">
                                Active
                            </span>
                        @endif
                    </div>

                    <h4 class="text-base font-bold text-slate-900 dark:text-white">{{ $tmpl['name'] }}</h4>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-2 leading-relaxed">{{ $tmpl['description'] }}</p>

                    <div class="mt-4 flex items-center gap-2.5">
                        <span class="text-xs font-medium text-slate-400">Palette:</span>
                        <div class="w-5 h-5 rounded-full border border-slate-300 dark:border-slate-600 shadow-xs" style="background-color: {{ $tmpl['primary_color'] }}" title="Primary {{ $tmpl['primary_color'] }}"></div>
                        <div class="w-5 h-5 rounded-full border border-slate-300 dark:border-slate-600 shadow-xs" style="background-color: {{ $tmpl['secondary_color'] }}" title="Secondary {{ $tmpl['secondary_color'] }}"></div>
                    </div>
                </div>

                <div class="mt-6 pt-4 border-t border-slate-100 dark:border-slate-700/70">
                    <form method="POST" action="{{ route('business.storefront.templates.update') }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="template" value="{{ $key }}" />
                        <input type="hidden" name="primary_color" value="{{ $tmpl['primary_color'] }}" />
                        <input type="hidden" name="secondary_color" value="{{ $tmpl['secondary_color'] }}" />

                        <button type="submit"
                                @disabled($isCurrent)
                                class="w-full py-2.5 px-4 rounded-xl text-xs font-semibold transition {{ $isCurrent ? 'bg-slate-100 dark:bg-slate-700 text-slate-400 dark:text-slate-400 cursor-not-allowed' : 'sb-btn-primary' }}">
                            {{ $isCurrent ? 'Currently Active' : 'Apply This Template' }}
                        </button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
</div>
</x-business-layout>
