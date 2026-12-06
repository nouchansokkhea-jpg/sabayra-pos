@if ($currentBusiness)
    <div class="pt-3 mt-2 border-t border-slate-800/80 shrink-0">
        <a href="/{{ $currentBusiness->slug }}" target="_blank" rel="noopener noreferrer"
           class="flex items-center justify-between px-3 py-2.5 text-xs font-semibold rounded-xl bg-brand-500/15 text-brand-300 hover:bg-brand-500/25 hover:text-white border border-brand-500/30 transition-all group">
            <span class="flex items-center gap-2.5 min-w-0">
                <span class="relative flex h-2 w-2 shrink-0">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                </span>
                <span class="truncate">{{ __('app.view_menu') }}</span>
            </span>
            <x-icon name="external-link" size="xs" class="ml-1.5 shrink-0 text-brand-400 group-hover:translate-x-0.5 group-hover:-translate-y-0.5 transition-transform" />
        </a>
    </div>
@endif
