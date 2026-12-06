<x-business-layout title="Security Center" heading="Security Center & Audit Log">
    <div class="max-w-6xl mx-auto space-y-6">
        <x-breadcrumbs :items="[
            ['label' => 'Dashboard', 'url' => route('business.dashboard')],
            ['label' => 'Security Center'],
        ]" />

        <x-page-header
            title="Security Center & Audit Log"
            description="Manage Two-Factor Authentication (2FA), active devices, and recent sign-in activity."
        >
            <x-slot:actions>
                <a href="{{ route('business.settings.index') }}" class="sb-btn-secondary">
                    <x-icon name="arrow-left" size="sm" />
                    <span>Open Full Settings Hub</span>
                </a>
            </x-slot:actions>
        </x-page-header>

        <div class="sb-card p-4 flex items-center gap-3 bg-slate-50 dark:bg-slate-800/70">
            <div class="w-9 h-9 rounded-xl bg-brand-100 dark:bg-brand-950/40 text-brand-600 dark:text-brand-400 flex items-center justify-center shrink-0">
                <x-icon name="shield-check" size="sm" />
            </div>
            <p class="text-xs text-slate-600 dark:text-slate-300">
                Account security settings currently apply to <span class="font-bold text-slate-900 dark:text-white">{{ $user->email }}</span>.
            </p>
        </div>

        @include('business.settings.partials.security')
    </div>
</x-business-layout>
