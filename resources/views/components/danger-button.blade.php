<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 rounded-xl border border-transparent bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition duration-150 ease-in-out hover:bg-rose-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 focus-visible:ring-offset-2 active:scale-98 active:bg-rose-700 disabled:pointer-events-none disabled:opacity-50 dark:focus-visible:ring-offset-slate-900']) }}>
    {{ $slot }}
</button>
