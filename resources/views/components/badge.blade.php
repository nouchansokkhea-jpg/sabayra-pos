@props([
    'color' => 'gray',
    'dot' => false,
])

@php
    $colors = [
        'green'   => 'bg-emerald-50 text-emerald-700 ring-emerald-600/15 dark:bg-emerald-500/10 dark:text-emerald-400 dark:ring-emerald-500/20',
        'emerald' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/15 dark:bg-emerald-500/10 dark:text-emerald-400 dark:ring-emerald-500/20',
        'red'     => 'bg-rose-50 text-rose-700 ring-rose-600/15 dark:bg-rose-500/10 dark:text-rose-400 dark:ring-rose-500/20',
        'rose'    => 'bg-rose-50 text-rose-700 ring-rose-600/15 dark:bg-rose-500/10 dark:text-rose-400 dark:ring-rose-500/20',
        'orange'  => 'bg-brand-50 text-brand-700 ring-brand-600/15 dark:bg-brand-500/10 dark:text-brand-400 dark:ring-brand-500/20',
        'brand'   => 'bg-brand-50 text-brand-700 ring-brand-600/15 dark:bg-brand-500/10 dark:text-brand-400 dark:ring-brand-500/20',
        'amber'   => 'bg-amber-50 text-amber-700 ring-amber-600/15 dark:bg-amber-500/10 dark:text-amber-400 dark:ring-amber-500/20',
        'yellow'  => 'bg-amber-50 text-amber-700 ring-amber-600/15 dark:bg-amber-500/10 dark:text-amber-400 dark:ring-amber-500/20',
        'blue'    => 'bg-blue-50 text-blue-700 ring-blue-600/15 dark:bg-blue-500/10 dark:text-blue-400 dark:ring-blue-500/20',
        'purple'  => 'bg-violet-50 text-violet-700 ring-violet-600/15 dark:bg-violet-500/10 dark:text-violet-400 dark:ring-violet-500/20',
        'gray'    => 'bg-slate-100 text-slate-700 ring-slate-600/10 dark:bg-slate-700/70 dark:text-slate-300 dark:ring-slate-500/20',
        'slate'   => 'bg-slate-100 text-slate-700 ring-slate-600/10 dark:bg-slate-700/70 dark:text-slate-300 dark:ring-slate-500/20',
    ];

    $dotColors = [
        'green' => 'bg-emerald-500',
        'emerald' => 'bg-emerald-500',
        'red' => 'bg-rose-500',
        'rose' => 'bg-rose-500',
        'orange' => 'bg-brand-500',
        'brand' => 'bg-brand-500',
        'amber' => 'bg-amber-500',
        'yellow' => 'bg-amber-500',
        'blue' => 'bg-blue-500',
        'purple' => 'bg-violet-500',
        'gray' => 'bg-slate-400',
        'slate' => 'bg-slate-400',
    ];

    $colorClass = $colors[$color] ?? $colors['gray'];
    $dotClass = $dotColors[$color] ?? $dotColors['gray'];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset ' . $colorClass]) }}>
    @if($dot)
        <span class="h-1.5 w-1.5 rounded-full {{ $dotClass }}" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</span>
