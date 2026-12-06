@props([
    'title',
    'description' => null,
    'subtitle' => null,
    'badge' => null,
])

@php
    $resolvedDescription = $description ?? $subtitle;
@endphp

<div {{ $attributes->merge(['class' => 'mb-6']) }}>
    @isset($breadcrumbs)
        <div class="mb-2">
            {{ $breadcrumbs }}
        </div>
    @endisset

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-white truncate">
                    {{ $title }}
                </h1>
                @if ($badge)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-brand-500/10 text-brand-600 dark:bg-brand-500/20 dark:text-brand-400 border border-brand-500/20">
                        {{ $badge }}
                    </span>
                @endif
            </div>
            @if ($resolvedDescription)
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400 max-w-3xl">
                    {{ $resolvedDescription }}
                </p>
            @endif
        </div>

        @isset($actions)
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                {{ $actions }}
            </div>
        @endisset
    </div>
</div>
