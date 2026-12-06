@props([
    'type' => 'info',
    'title' => null,
    'dismissible' => false,
])

@php
    $styles = match($type) {
        'success' => [
            'wrap' => 'bg-emerald-50 dark:bg-emerald-500/10 border-emerald-200 dark:border-emerald-500/30 text-emerald-900 dark:text-emerald-200',
            'icon' => 'text-emerald-600 dark:text-emerald-400',
            'name' => 'check-circle-2',
            'role' => 'status',
        ],
        'warning' => [
            'wrap' => 'bg-amber-50 dark:bg-amber-500/10 border-amber-200 dark:border-amber-500/30 text-amber-900 dark:text-amber-200',
            'icon' => 'text-amber-600 dark:text-amber-400',
            'name' => 'alert-triangle',
            'role' => 'alert',
        ],
        'danger', 'error' => [
            'wrap' => 'bg-red-50 dark:bg-red-500/10 border-red-200 dark:border-red-500/30 text-red-900 dark:text-red-200',
            'icon' => 'text-red-600 dark:text-red-400',
            'name' => 'alert-circle',
            'role' => 'alert',
        ],
        default => [
            'wrap' => 'bg-blue-50 dark:bg-blue-500/10 border-blue-200 dark:border-blue-500/30 text-blue-900 dark:text-blue-200',
            'icon' => 'text-blue-600 dark:text-blue-400',
            'name' => 'info',
            'role' => 'status',
        ],
    };
@endphp

<div
    x-data="{ visible: true }"
    x-show="visible"
    x-transition.opacity.duration.200ms
    role="{{ $styles['role'] }}"
    {{ $attributes->merge(['class' => 'flex items-start gap-3 p-4 rounded-xl border text-sm ' . $styles['wrap']]) }}
>
    <x-icon :name="$styles['name']" size="md" class="{{ $styles['icon'] }} shrink-0 mt-0.5" />
    <div class="flex-1 min-w-0">
        @if ($title)
            <p class="font-semibold mb-0.5">{{ $title }}</p>
        @endif
        <div class="text-sm leading-relaxed">{{ $slot }}</div>
    </div>
    @if ($dismissible)
        <button
            type="button"
            @click="visible = false"
            aria-label="Dismiss"
            class="p-1 rounded-lg opacity-70 hover:opacity-100 hover:bg-black/5 dark:hover:bg-white/10 transition"
        >
            <x-icon name="x" size="sm" />
        </button>
    @endif
</div>
