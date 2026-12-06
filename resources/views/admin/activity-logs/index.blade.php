<x-admin-layout title="Activity Logs - Super Admin" heading="Audit & System Activity Logs">

<div class="space-y-6">
    <!-- Filter Tabs & Search -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700/60 rounded-2xl p-4 shadow-xs">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.activity-logs.index', ['tab' => 'activity', 'search' => $search]) }}"
               class="px-4 py-2 rounded-xl text-xs font-bold transition {{ $tab === 'activity' ? 'bg-slate-900 text-white dark:bg-orange-600' : 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200 hover:bg-gray-200' }}">
                Model Activity ({{ $logs->total() }})
            </a>
            <a href="{{ route('admin.activity-logs.index', ['tab' => 'security', 'search' => $search]) }}"
               class="px-4 py-2 rounded-xl text-xs font-bold transition {{ $tab === 'security' ? 'bg-slate-900 text-white dark:bg-orange-600' : 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200 hover:bg-gray-200' }}">
                Security Audit Trail ({{ $securityCount }})
            </a>
            @if ($failedAuthCount24h > 0)
                <span class="px-3 py-1 rounded-full text-[11px] font-bold bg-rose-500/15 text-rose-600 dark:text-rose-300 border border-rose-500/30">
                    {{ $failedAuthCount24h }} failed auth events (24h)
                </span>
            @endif
        </div>

        <form method="GET" action="{{ route('admin.activity-logs.index') }}" class="flex items-center gap-2">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <input type="text" name="search" value="{{ $search }}" placeholder="Search event, IP, user..."
                   class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 py-1.5 text-xs text-gray-900 dark:text-white focus:border-orange-500 focus:ring-orange-500">
            <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold transition">
                Filter
            </button>
        </form>
    </div>

    @if ($tab === 'security')
        <div class="overflow-hidden bg-white border border-gray-100 rounded-2xl shadow-xs dark:bg-gray-800 dark:border-gray-700/60">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-750">
                        <tr class="text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                            <th class="px-6 py-3.5">Timestamp</th>
                            <th class="px-6 py-3.5">Event</th>
                            <th class="px-6 py-3.5">Actor</th>
                            <th class="px-6 py-3.5">Tenant</th>
                            <th class="px-6 py-3.5">Source IP / Device</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 text-xs">
                        @forelse ($securityLogs as $secLog)
                            @php $meta = $securityActivity->describeEvent($secLog->event_type); @endphp
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-750/50 transition">
                                <td class="px-6 py-4 text-gray-500 dark:text-gray-400 whitespace-nowrap font-mono">
                                    {{ $secLog->created_at?->format('Y-m-d H:i:s') }}
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-bold {{ $meta['badge_class'] }}">
                                        {{ $meta['label'] }}
                                    </span>
                                    <span class="block text-[10px] font-mono text-gray-400 mt-1">{{ $secLog->event_type }}</span>
                                </td>
                                <td class="px-6 py-4 text-gray-700 dark:text-gray-200">
                                    {{ $secLog->user?->name ?? 'System / Anonymous' }}
                                    @if ($secLog->user?->email)
                                        <span class="block text-[11px] text-gray-400 font-mono">{{ $secLog->user->email }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-gray-600 dark:text-gray-300">
                                    {{ $secLog->business?->name ?? 'Platform' }}
                                </td>
                                <td class="px-6 py-4 font-mono text-[11px] text-gray-500 dark:text-gray-400">
                                    {{ $secLog->ip_address ?? 'N/A' }}
                                    @if (! empty($secLog->metadata['device_label']))
                                        <span class="block font-sans text-gray-400">{{ $secLog->metadata['device_label'] }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-gray-400">No security audit events recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($securityLogs->hasPages())
                <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
                    {{ $securityLogs->links() }}
                </div>
            @endif
        </div>
    @else
        <div class="overflow-hidden bg-white border border-gray-100 rounded-2xl shadow-xs dark:bg-gray-800 dark:border-gray-700/60">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-750">
                        <tr class="text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                            <th class="px-6 py-3.5">Timestamp</th>
                            <th class="px-6 py-3.5">Log / Area</th>
                            <th class="px-6 py-3.5">Action / Description</th>
                            <th class="px-6 py-3.5">Causer</th>
                            <th class="px-6 py-3.5">Target / Subject</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 text-xs">
                        @forelse ($logs as $log)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-750/50 transition">
                                <td class="px-6 py-4 text-gray-400 whitespace-nowrap">
                                    {{ $log->created_at->format('Y-m-d H:i:s') }}
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-2 py-0.5 rounded text-[11px] font-mono bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300">
                                        {{ $log->log_name ?? 'default' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 font-medium text-gray-900 dark:text-white">
                                    {{ $log->description }}
                                </td>
                                <td class="px-6 py-4 text-gray-600 dark:text-gray-300">
                                    {{ $log->causer->name ?? 'System / Anonymous' }}
                                </td>
                                <td class="px-6 py-4 text-gray-500 font-mono text-[11px]">
                                    {{ class_basename($log->subject_type ?? 'None') }} #{{ substr($log->subject_id ?? '', 0, 8) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-gray-400">No activity logs recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
                    {{ $logs->links() }}
                </div>
            @endif
        </div>
    @endif
</div>
</x-admin-layout>
