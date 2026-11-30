@if ($currentBusiness)
    <div class="pt-4 border-t border-gray-800">
        <a href="/{{ $currentBusiness->slug }}" target="_blank"
           class="flex items-center justify-between px-3 py-2 text-xs font-semibold rounded-xl bg-orange-600/15 text-orange-400 hover:bg-orange-600/25 border border-orange-500/30 transition">
            <span class="flex items-center space-x-2 min-w-0">
                <span class="relative flex h-2 w-2 shrink-0">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                </span>
                <span class="truncate">{{ __('app.view_menu') }}</span>
            </span>
            <svg class="w-3.5 h-3.5 ml-1 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
            </svg>
        </a>
    </div>
@endif
