@if ($currentBusiness)
    <div class="relative mt-4" x-data="{ switcherOpen: false }" @keydown.escape.window="switcherOpen = false">
        <button @click="switcherOpen = !switcherOpen"
                :aria-expanded="switcherOpen.toString()"
                type="button"
                class="w-full flex items-center justify-between p-2.5 rounded-xl bg-slate-800/80 hover:bg-slate-800 border border-slate-700/70 text-left transition-all group focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 rounded-lg bg-brand-500 text-white font-bold flex items-center justify-center text-xs shrink-0 shadow-xs">
                    {{ strtoupper(substr($currentBusiness->name, 0, 1)) }}
                </div>
                <div class="min-w-0">
                    @php
                        $switcherCatMeta = app(\App\Services\Business\CategoryExperienceService::class)->meta($currentBusiness);
                    @endphp
                    <p class="text-xs font-bold text-white truncate">{{ $currentBusiness->name }}</p>
                    <p class="text-[11px] text-brand-300/90 font-medium truncate">{{ $switcherCatMeta['display_name'] }}</p>
                </div>
            </div>
            <x-icon name="chevron-down" size="sm" class="text-slate-400 group-hover:text-white shrink-0 ml-1.5 transition-transform duration-150" x-bind:class="switcherOpen ? 'rotate-180' : ''" />
        </button>

        <div x-show="switcherOpen"
             x-transition.opacity.scale.origin.top.duration.150ms
             @click.outside="switcherOpen = false"
             x-cloak
             class="absolute left-0 right-0 w-full mt-1.5 bg-slate-900 border border-slate-700/80 rounded-xl shadow-2xl py-1.5 z-50 max-h-64 overflow-y-auto">
            <p class="px-3 py-1.5 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Switch Business</p>
            @foreach ($userBusinesses as $biz)
                <form method="POST" action="{{ route('business.switch', $biz) }}">
                    @csrf
                    <button type="submit" class="w-full text-left px-3 py-2 text-xs flex items-center justify-between transition hover:bg-slate-800 {{ $biz->id === $currentBusiness->id ? 'text-brand-400 font-semibold bg-slate-800/70' : 'text-slate-200' }}">
                        <span class="truncate">{{ $biz->name }}</span>
                        @if ($biz->id === $currentBusiness->id)
                            <x-icon name="check" size="xs" class="text-brand-400 shrink-0 ml-2" />
                        @endif
                    </button>
                </form>
            @endforeach

            <div class="border-t border-slate-800 mt-1.5 pt-1.5">
                <a href="{{ route('business.create') }}" class="flex items-center gap-2 px-3 py-2 text-xs font-semibold text-brand-400 hover:bg-slate-800 hover:text-brand-300 transition">
                    <x-icon name="plus" size="sm" class="shrink-0" />
                    <span>Add New Business</span>
                </a>
            </div>
        </div>
    </div>
@endif
