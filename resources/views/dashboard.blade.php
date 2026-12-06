<x-app-layout>
    <x-slot name="header">
        <h2 class="font-extrabold text-xl text-slate-900 dark:text-white leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="sb-card p-6 text-slate-900 dark:text-slate-100 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-brand-100 dark:bg-brand-950/40 text-brand-600 dark:text-brand-400 flex items-center justify-center shrink-0">
                    <x-icon name="check-circle-2" size="md" />
                </div>
                <div>
                    <p class="text-sm font-bold">{{ __("You're logged in!") }}</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Select a business workspace or manage your personal security from the navigation bar.') }}</p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
