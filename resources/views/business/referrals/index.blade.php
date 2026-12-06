<x-business-layout title="Referral Program" heading="Customer Referral Program">
<div class="space-y-6" x-data="{ addRef: false }" @keydown.escape.window="addRef = false">
    <x-page-header
        title="Word-of-Mouth Advocate Codes"
        description="Reward loyal customers who refer their friends and colleagues to your business."
    >
        <x-slot:actions>
            <button type="button" @click="addRef = true" class="sb-btn-primary">
                <x-icon name="plus" size="sm" />
                <span>Generate Referral Code</span>
            </button>
        </x-slot:actions>
    </x-page-header>

    <!-- Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="sb-card p-5 flex items-center justify-between gap-4">
            <div>
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Registered Advocates</span>
                <p class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1 tabular-nums">{{ $stats['total_advocates'] }}</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-slate-100 dark:bg-slate-700/70 text-slate-600 dark:text-slate-200 flex items-center justify-center shrink-0">
                <x-icon name="users" size="md" />
            </div>
        </div>
        <div class="sb-card p-5 flex items-center justify-between gap-4">
            <div>
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Referrals Completed</span>
                <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ $stats['total_referrals_completed'] }}</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                <x-icon name="gift" size="md" />
            </div>
        </div>
    </div>

    @if ($referrals->isEmpty())
        <x-empty-state
            icon="gift"
            title="No active referral codes created"
            description="Create a referral advocate code for top fans or influencers to track new guest redemptions."
        >
            <button type="button" @click="addRef = true" class="sb-btn-primary">
                <x-icon name="plus" size="sm" />
                <span>Generate First Code</span>
            </button>
        </x-empty-state>
    @else
        <!-- Mobile Card List -->
        <div class="grid grid-cols-1 gap-3 md:hidden">
            @foreach ($referrals as $r)
                <div class="sb-card p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-sm text-slate-900 dark:text-white">{{ $r->referrer_name }}</span>
                        <span class="font-mono font-extrabold text-xs text-brand-600 dark:text-brand-400 bg-brand-50 dark:bg-brand-500/15 px-2.5 py-1 rounded-lg border border-brand-200 dark:border-brand-500/30">{{ $r->referral_code }}</span>
                    </div>
                    <p class="text-xs text-slate-600 dark:text-slate-300">{{ $r->reward_description }}</p>
                    <div class="flex items-center justify-between pt-2 border-t border-slate-100 dark:border-slate-700/70 text-xs">
                        <span class="font-semibold text-slate-700 dark:text-slate-200">{{ $r->times_used }} times redeemed</span>
                        <form method="POST" action="{{ route('business.referrals.destroy', $r) }}"
                              onsubmit="return confirm(@js('Delete code ' . $r->referral_code . '?'))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="font-semibold text-rose-600 dark:text-rose-400">Delete</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Desktop Table -->
        <div class="hidden md:block sb-table-wrap">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-900/60 border-b border-slate-200 dark:border-slate-700/70">
                        <tr>
                            <th class="sb-th">Advocate Name</th>
                            <th class="sb-th">Referral Code</th>
                            <th class="sb-th">Reward</th>
                            <th class="sb-th">Times Redeemed</th>
                            <th class="sb-th text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        @foreach ($referrals as $r)
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-700/30 transition">
                                <td class="sb-td font-semibold text-slate-900 dark:text-white">{{ $r->referrer_name }}</td>
                                <td class="sb-td font-mono font-bold text-brand-600 dark:text-brand-400 whitespace-nowrap">{{ $r->referral_code }}</td>
                                <td class="sb-td text-slate-700 dark:text-slate-300">{{ $r->reward_description }}</td>
                                <td class="sb-td font-semibold whitespace-nowrap">{{ $r->times_used }} times</td>
                                <td class="sb-td text-right whitespace-nowrap">
                                    <form method="POST" action="{{ route('business.referrals.destroy', $r) }}" class="inline"
                                          onsubmit="return confirm(@js('Delete code ' . $r->referral_code . '?'))">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:text-rose-700 dark:text-rose-400 font-semibold">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Modal -->
    <div x-show="addRef" x-cloak role="dialog" aria-modal="true" aria-label="Create Referral Code"
         class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center bg-slate-950/75 backdrop-blur-xs p-3 sm:p-4">
        <div @click.outside="addRef = false" class="bg-white dark:bg-slate-800 rounded-3xl max-w-sm w-full max-h-[92dvh] overflow-y-auto p-6 border border-slate-200 dark:border-slate-700 shadow-2xl">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-700">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Create Referral Code</h3>
                <button type="button" @click="addRef = false" aria-label="Close modal" class="p-1 text-slate-400 hover:text-slate-700 dark:hover:text-white rounded-lg">
                    <x-icon name="x" size="md" />
                </button>
            </div>

            <form method="POST" action="{{ route('business.referrals.store') }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label for="ref_name" class="sb-label">Advocate / Customer Name <span class="text-rose-500">*</span></label>
                    <input id="ref_name" type="text" name="referrer_name" required placeholder="e.g. Sreysros Meng" class="sb-input" />
                    <x-input-error :messages="$errors->get('referrer_name')" />
                </div>
                <div>
                    <label for="ref_phone" class="sb-label">Phone Number</label>
                    <input id="ref_phone" type="tel" name="referrer_phone" placeholder="012 555 777" class="sb-input font-mono" />
                </div>
                <div>
                    <label for="ref_reward" class="sb-label">Advocate Reward Description <span class="text-rose-500">*</span></label>
                    <input id="ref_reward" type="text" name="reward_description" value="$2 Off for Both Diner & Advocate" required class="sb-input" />
                </div>

                <div class="pt-3 border-t border-slate-100 dark:border-slate-700 flex justify-end gap-2.5">
                    <button type="button" @click="addRef = false" class="sb-btn-secondary">Cancel</button>
                    <button type="submit" class="sb-btn-primary">Generate</button>
                </div>
            </form>
        </div>
    </div>
</div>
</x-business-layout>
