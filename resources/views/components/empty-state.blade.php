@props([
    'icon' => 'package',
    'title' => 'Nothing here yet',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center text-center px-6 py-12 bg-white dark:bg-slate-800 border border-dashed border-slate-300 dark:border-slate-700 rounded-2xl']) }}>
    <div class="w-14 h-14 rounded-2xl bg-brand-500/10 dark:bg-brand-500/15 text-brand-600 dark:text-brand-400 flex items-center justify-center mb-4">
        <x-icon :name="$icon" size="xl" />
    </div>
    <h3 class="text-base font-semibold text-slate-900 dark:text-white">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1.5 text-sm text-slate-500 dark:text-slate-400 max-w-md leading-relaxed">{{ $description }}</p>
    @endif
    @if (trim($slot) !== '' || isset($actions))
        <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
            {{ $actions ?? $slot }}
        </div>
    @endif
</div>
