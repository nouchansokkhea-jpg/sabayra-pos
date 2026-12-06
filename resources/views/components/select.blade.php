@props(['disabled' => false, 'error' => false])

<select @disabled($disabled) {{ $attributes->merge(['class' => 'w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-2xs transition duration-150 focus:outline-none focus:ring-2 dark:bg-slate-900/90 dark:text-slate-100 disabled:opacity-60 disabled:bg-slate-50 dark:disabled:bg-slate-800 ' . ($error ? 'border-rose-500 focus:border-rose-500 focus:ring-rose-500/20 dark:border-rose-500' : 'border-slate-200 focus:border-brand-500 focus:ring-brand-500/20 dark:border-slate-700 dark:focus:border-brand-500')]) }}>
    {{ $slot }}
</select>
