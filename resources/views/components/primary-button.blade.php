<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 rounded-xl border border-transparent bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition duration-150 ease-in-out hover:bg-brand-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 active:scale-98 active:bg-brand-700 disabled:pointer-events-none disabled:opacity-50 dark:focus-visible:ring-offset-slate-900']) }}>
    {{ $slot }}
</button>
