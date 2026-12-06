<x-business-layout title="Sentiment Radar" heading="Customer Sentiment Radar">
<div class="space-y-6">

    <div class="p-5 bg-gradient-to-r from-navy-950 via-slate-900 to-cyan-950/60 border border-cyan-500/30 rounded-2xl shadow-xs text-white">
        <div class="flex items-center space-x-3">
            <div class="w-11 h-11 rounded-xl bg-cyan-500/20 border border-cyan-400/30 text-cyan-300 flex items-center justify-center shrink-0">
                <x-icon name="activity" size="lg" />
            </div>
            <div>
                <h3 class="text-base font-black text-white">Verified Customer Sentiment Radar</h3>
                <p class="text-xs text-slate-300 mt-1">Real guest review analytics detecting service velocity, food taste compliments, and recurring operational complaints.</p>
            </div>
        </div>
    </div>

    @if ($sentiment['has_data'])
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

            <!-- Compliments -->
            <div class="sb-card p-6 border-emerald-200 dark:border-emerald-900/40">
                <h4 class="text-xs font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-wider mb-4 flex items-center gap-1.5">
                    <x-icon name="check-circle-2" size="sm" />
                    <span>Common Guest Compliments</span>
                </h4>
                <ul class="space-y-2 text-xs text-slate-700 dark:text-slate-200">
                    @forelse ($sentiment['common_compliments'] as $comp)
                        <li class="p-2.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 flex items-center gap-2">
                            <x-icon name="check" size="xs" class="text-emerald-500" />
                            <span>{{ $comp }}</span>
                        </li>
                    @empty
                        <li class="text-slate-400">No recurring compliments logged yet.</li>
                    @endforelse
                </ul>
            </div>

            <!-- Complaints / Areas to Monitor -->
            <div class="sb-card p-6 border-rose-200 dark:border-rose-900/40">
                <h4 class="text-xs font-bold text-rose-600 dark:text-rose-400 uppercase tracking-wider mb-4 flex items-center gap-1.5">
                    <x-icon name="alert-triangle" size="sm" />
                    <span>Areas to Monitor & Improve</span>
                </h4>
                <ul class="space-y-2 text-xs text-slate-700 dark:text-slate-200">
                    @forelse ($sentiment['common_complaints'] as $comp)
                        <li class="p-2.5 rounded-xl bg-rose-50 dark:bg-rose-950/30 flex items-center gap-2">
                            <x-icon name="alert-circle" size="xs" class="text-rose-500" />
                            <span>{{ $comp }}</span>
                        </li>
                    @empty
                        <li class="text-slate-400">Zero recurring complaints detected across verified guest reviews!</li>
                    @endforelse
                </ul>
            </div>

        </div>
    @else
        <x-empty-state
            icon="message-square"
            title="No Customer Reviews Logged Yet"
            description="SABAYRA never fabricates customer opinions. Once diners scan your QR menu and submit star ratings, verified sentiment metrics will display here." />
    @endif

</div>
</x-business-layout>
