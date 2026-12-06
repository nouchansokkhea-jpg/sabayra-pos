@props([
    'items' => [],
])

@if (!empty($items))
    <nav aria-label="Breadcrumb" {{ $attributes->merge(['class' => 'flex items-center gap-1.5 text-xs font-medium text-slate-500 dark:text-slate-400 overflow-x-auto no-scrollbar']) }}>
        @foreach ($items as $item)
            @if (!$loop->first)
                <x-icon name="chevron-right" size="xs" class="text-slate-400 dark:text-slate-600 shrink-0" />
            @endif

            @if (!$loop->last && !empty($item['url']))
                <a href="{{ $item['url'] }}" class="hover:text-brand-600 dark:hover:text-brand-400 transition-colors whitespace-nowrap">
                    {{ $item['label'] }}
                </a>
            @else
                <span class="text-slate-700 dark:text-slate-200 font-semibold whitespace-nowrap" @if($loop->last) aria-current="page" @endif>
                    {{ $item['label'] }}
                </span>
            @endif
        @endforeach
    </nav>
@endif
