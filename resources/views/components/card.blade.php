@props([
    'title' => null,
    'subtitle' => null,
    'padding' => 'p-5 sm:p-6',
])

<div {{ $attributes->merge(['class' => 'bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700/70 rounded-2xl shadow-card']) }}>
    @if ($title || isset($headerActions))
        <div class="px-5 py-4 sm:px-6 border-b border-slate-100 dark:border-slate-700/70 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="min-w-0">
                @if ($title)
                    <h3 class="text-base font-semibold text-slate-900 dark:text-white truncate">{{ $title }}</h3>
                @endif
                @if ($subtitle)
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($headerActions)
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    {{ $headerActions }}
                </div>
            @endisset
        </div>
    @endif

    <div class="{{ $padding }}">
        {{ $slot }}
    </div>
</div>
