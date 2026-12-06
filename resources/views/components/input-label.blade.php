@props(['value'])

<label {{ $attributes->merge(['class' => 'block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5']) }}>
    {{ $value ?? $slot }}
</label>
