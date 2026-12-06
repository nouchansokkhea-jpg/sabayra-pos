@props([
    'title',
    'value',
    'subtitle' => null,
    'icon' => null,
    'color' => 'orange',
    'trend' => null,
    'trendUp' => null,
    'href' => null,
])

@php
    $colorMap = [
        'orange'  => 'bg-brand-50 text-brand-600 ring-brand-500/15 dark:bg-brand-500/15 dark:text-brand-400',
        'brand'   => 'bg-brand-50 text-brand-600 ring-brand-500/15 dark:bg-brand-500/15 dark:text-brand-400',
        'green'   => 'bg-emerald-50 text-emerald-600 ring-emerald-500/15 dark:bg-emerald-500/15 dark:text-emerald-400',
        'emerald' => 'bg-emerald-50 text-emerald-600 ring-emerald-500/15 dark:bg-emerald-500/15 dark:text-emerald-400',
        'blue'    => 'bg-blue-50 text-blue-600 ring-blue-500/15 dark:bg-blue-500/15 dark:text-blue-400',
        'purple'  => 'bg-violet-50 text-violet-600 ring-violet-500/15 dark:bg-violet-500/15 dark:text-violet-400',
        'amber'   => 'bg-amber-50 text-amber-600 ring-amber-500/15 dark:bg-amber-500/15 dark:text-amber-400',
        'red'     => 'bg-rose-50 text-rose-600 ring-rose-500/15 dark:bg-rose-500/15 dark:text-rose-400',
        'rose'    => 'bg-rose-50 text-rose-600 ring-rose-500/15 dark:bg-rose-500/15 dark:text-rose-400',
        'slate'   => 'bg-slate-100 text-slate-600 ring-slate-500/15 dark:bg-slate-700 dark:text-slate-300',
    ];

    $iconBoxClass = $colorMap[$color] ?? $colorMap['orange'];
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'group relative block rounded-2xl border border-slate-200/80 bg-white p-5 shadow-card transition duration-200 dark:border-slate-800 dark:bg-slate-800/90 ' . ($href ? 'hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-card-hover dark:hover:border-brand-500/40' : '')]) }}>
    <div class="flex items-start justify-between gap-4">
        <div class="min-w-0 flex-1">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 truncate">
                {{ $title }}
            </p>
            <p class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white sm:text-[1.65rem] tabular-nums leading-none">
                {{ $value }}
            </p>
            @if($subtitle || $trend)
                <div class="mt-2.5 flex flex-wrap items-center gap-2">
                    @if($trend)
                        <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $trendUp === true ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400' : ($trendUp === false ? 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-400' : 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300') }}">
                            @if($trendUp === true)
                                <x-icon name="trending-up" size="xs" />
                            @elseif($trendUp === false)
                                <x-icon name="alert-circle" size="xs" />
                            @endif
                            {{ $trend }}
                        </span>
                    @endif
                    @if($subtitle)
                        <span class="text-xs text-slate-500 dark:text-slate-400 leading-snug">{{ $subtitle }}</span>
                    @endif
                </div>
            @endif
        </div>

        @if($icon)
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl ring-1 ring-inset {{ $iconBoxClass }} transition group-hover:scale-105" aria-hidden="true">
                @if(str_contains((string) $icon, '<'))
                    {!! $icon !!}
                @else
                    <x-icon :name="$icon" size="md" />
                @endif
            </div>
        @endif
    </div>
</{{ $tag }}>
