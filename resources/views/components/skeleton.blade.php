@props([
    'variant' => 'card',
    'rows' => 3,
])

@if ($variant === 'table')
    <div aria-hidden="true" {{ $attributes->merge(['class' => 'bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700/70 rounded-2xl p-5 space-y-4']) }}>
        <div class="flex items-center justify-between gap-4">
            <div class="sb-skeleton h-4 w-36 rounded-md"></div>
            <div class="sb-skeleton h-8 w-24 rounded-xl"></div>
        </div>
        @for ($i = 0; $i < $rows; $i++)
            <div class="grid grid-cols-4 gap-4 py-2 border-t border-slate-100 dark:border-slate-700/60">
                <div class="sb-skeleton h-4 rounded-md"></div>
                <div class="sb-skeleton h-4 rounded-md"></div>
                <div class="sb-skeleton h-4 rounded-md"></div>
                <div class="sb-skeleton h-4 w-2/3 ml-auto rounded-md"></div>
            </div>
        @endfor
    </div>
@elseif ($variant === 'line')
    <div aria-hidden="true" {{ $attributes->merge(['class' => 'space-y-2.5']) }}>
        @for ($i = 0; $i < $rows; $i++)
            <div class="sb-skeleton h-4 rounded-md {{ $i === $rows - 1 ? 'w-3/4' : 'w-full' }}"></div>
        @endfor
    </div>
@else
    <div aria-hidden="true" {{ $attributes->merge(['class' => 'bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700/70 rounded-2xl p-5 space-y-3']) }}>
        <div class="flex items-center justify-between">
            <div class="sb-skeleton h-3.5 w-24 rounded-md"></div>
            <div class="sb-skeleton h-9 w-9 rounded-xl"></div>
        </div>
        <div class="sb-skeleton h-7 w-32 rounded-lg"></div>
        <div class="sb-skeleton h-3 w-20 rounded-md"></div>
    </div>
@endif
