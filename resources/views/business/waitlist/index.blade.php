<x-business-layout title="Customer Waitlist" heading="Customer Waitlist Queue">
<div class="space-y-6" x-data="{ addQueue: false }" @keydown.escape.window="addQueue = false">
    <x-page-header
        title="Live Walk-In Waitlist"
        description="Manage waiting guests during peak dining hours and assign tables cleanly."
    >
        <x-slot:actions>
            <button type="button" @click="addQueue = true" class="sb-btn-primary">
                <x-icon name="plus" size="sm" />
                <span>Add to Waitlist</span>
            </button>
        </x-slot:actions>
    </x-page-header>

    @if ($activeWaitlist->isEmpty())
        <x-empty-state
            icon="clock"
            title="No customers currently waiting"
            description="Add walk-in parties to issue a queue ticket and track estimated wait times."
        >
            <button type="button" @click="addQueue = true" class="sb-btn-primary">
                <x-icon name="plus" size="sm" />
                <span>Add to Waitlist</span>
            </button>
        </x-empty-state>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($activeWaitlist as $wait)
                <div class="sb-card p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-lg font-extrabold text-brand-600 dark:text-brand-400 font-mono">{{ $wait->queue_number }}</span>
                        <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full {{ $wait->status === 'notified' ? 'bg-blue-50 text-blue-700 dark:bg-blue-500/20 dark:text-blue-300' : 'bg-amber-50 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300' }}">
                            {{ strtoupper($wait->status) }}
                        </span>
                    </div>

                    <div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white">{{ $wait->customer_name }}</h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $wait->party_size }} Guests &middot; Est. {{ $wait->estimated_wait_minutes }} min wait</p>
                        <p class="text-xs font-mono text-slate-500 dark:text-slate-400 mt-1">{{ $wait->customer_phone }}</p>
                    </div>

                    <div class="pt-3 border-t border-slate-100 dark:border-slate-700/70 flex items-center gap-2">
                        <form method="POST" action="{{ route('business.waitlist.update-status', $wait) }}" class="flex-1">
                            @csrf
                            <input type="hidden" name="status" value="seated" />
                            <button type="submit" class="w-full py-2 px-3 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-semibold transition inline-flex items-center justify-center gap-1.5">
                                <x-icon name="check" size="xs" />
                                <span>Seat Party</span>
                            </button>
                        </form>
                        <form method="POST" action="{{ route('business.waitlist.update-status', $wait) }}"
                              onsubmit="return confirm(@js('Remove ' . $wait->customer_name . ' from the queue?'))">
                            @csrf
                            <input type="hidden" name="status" value="cancelled" />
                            <button type="submit" class="py-2 px-3 bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 rounded-xl text-xs font-semibold hover:bg-rose-50 hover:text-rose-700 transition">
                                Cancel
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Modal: Add Party to Waitlist -->
    <div x-show="addQueue" x-cloak role="dialog" aria-modal="true" aria-label="Add Party to Waitlist"
         class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center bg-slate-950/75 backdrop-blur-xs p-4">
        <div @click.outside="addQueue = false" class="bg-white dark:bg-slate-800 rounded-3xl max-w-sm w-full p-6 border border-slate-200 dark:border-slate-700 shadow-2xl">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-700">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Add Party to Waitlist</h3>
                <button type="button" @click="addQueue = false" aria-label="Close modal" class="p-1 text-slate-400 hover:text-slate-700 dark:hover:text-white rounded-lg">
                    <x-icon name="x" size="md" />
                </button>
            </div>

            <form method="POST" action="{{ route('business.waitlist.store') }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label for="wl_name" class="sb-label">Customer Name <span class="text-rose-500">*</span></label>
                    <input id="wl_name" type="text" name="customer_name" required class="sb-input" />
                    <x-input-error :messages="$errors->get('customer_name')" />
                </div>
                <div>
                    <label for="wl_phone" class="sb-label">Phone Number <span class="text-rose-500">*</span></label>
                    <input id="wl_phone" type="tel" name="customer_phone" required placeholder="012 345 678" class="sb-input font-mono" />
                    <x-input-error :messages="$errors->get('customer_phone')" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="wl_size" class="sb-label">Party Size</label>
                        <input id="wl_size" type="number" name="party_size" value="2" min="1" max="50" required class="sb-input font-mono font-bold" />
                    </div>
                    <div>
                        <label for="wl_wait" class="sb-label">Est. Wait (min)</label>
                        <input id="wl_wait" type="number" name="estimated_wait_minutes" value="15" min="1" max="180" class="sb-input font-mono font-bold" />
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 dark:border-slate-700 flex justify-end gap-2.5">
                    <button type="button" @click="addQueue = false" class="sb-btn-secondary">Cancel</button>
                    <button type="submit" class="sb-btn-primary">Generate Ticket</button>
                </div>
            </form>
        </div>
    </div>
</div>
</x-business-layout>
