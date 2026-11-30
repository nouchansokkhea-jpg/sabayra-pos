@if ($currentBusiness)
    <div class="relative mt-4" x-data="{ switcherOpen: false }">
        <button @click="switcherOpen = !switcherOpen"
                type="button"
                class="w-full flex items-center justify-between p-2.5 rounded-xl bg-gray-800/80 hover:bg-gray-800 border border-gray-700/60 text-left transition group">
            <div class="flex items-center space-x-2.5 min-w-0">
                <div class="w-7 h-7 rounded-lg bg-orange-600 text-white font-bold flex items-center justify-center text-xs shrink-0 shadow-xs">
                    {{ strtoupper(substr($currentBusiness->name, 0, 1)) }}
                </div>
                <div class="min-w-0">
                    @php
                        $switcherCatMeta = app(\App\Services\Business\CategoryExperienceService::class)->meta($currentBusiness);
                    @endphp
                    <p class="text-xs font-bold text-white truncate">{{ $currentBusiness->name }}</p>
                    <p class="text-[10px] text-orange-300/90 font-semibold truncate">{{ $switcherCatMeta['display_name'] }}</p>
                </div>
            </div>
            <svg class="w-4 h-4 text-slate-400 group-hover:text-white shrink-0 ml-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"/>
            </svg>
        </button>

        <div x-show="switcherOpen" @click.away="switcherOpen = false" style="display: none;"
             class="absolute left-0 right-0 w-full mt-1.5 bg-gray-800 border border-gray-700 rounded-xl shadow-xl py-1 z-50 max-h-60 overflow-y-auto">
            <p class="px-3 py-1.5 text-[10px] font-bold text-slate-300 uppercase tracking-wider">Switch Business</p>
            @foreach ($userBusinesses as $biz)
                <form method="POST" action="{{ route('business.switch', $biz) }}">
                    @csrf
                    <button type="submit" class="w-full text-left px-3 py-2 text-xs flex items-center justify-between hover:bg-gray-700/70 {{ $biz->id === $currentBusiness->id ? 'text-orange-400 font-bold bg-gray-750' : 'text-gray-200' }}">
                        <span class="truncate">{{ $biz->name }}</span>
                        @if ($biz->id === $currentBusiness->id)
                            <span class="w-1.5 h-1.5 rounded-full bg-orange-400 shrink-0 ml-2"></span>
                        @endif
                    </button>
                </form>
            @endforeach

            <div class="border-t border-gray-700 mt-1 pt-1">
                <a href="{{ route('business.create') }}" class="flex items-center px-3 py-2 text-xs font-semibold text-orange-400 hover:bg-gray-700/70">
                    <svg class="w-4 h-4 mr-1.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>+ Add New Business</span>
                </a>
            </div>
        </div>
    </div>
@endif
