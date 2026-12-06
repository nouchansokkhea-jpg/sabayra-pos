<x-business-layout title="Happy Hours" heading="Happy Hours Promotions">
<div class="space-y-6" x-data="{ addHappy: false }" @keydown.escape.window="addHappy = false">
    <x-page-header
        title="Scheduled Happy Hour Windows"
        description="Automatically activate time-based discounts during quiet afternoon hours or evening rush."
    >
        <x-slot:actions>
            <button type="button" @click="addHappy = true" class="sb-btn-primary">
                <x-icon name="plus" size="sm" />
                <span>Add Happy Hour</span>
            </button>
        </x-slot:actions>
    </x-page-header>

    @if ($happyHours->isEmpty())
        <x-empty-state
            icon="flame"
            title="No happy hour promotions scheduled"
            description="Boost afternoon or weekday traffic with automatic scheduled percentage discounts."
        >
            <button type="button" @click="addHappy = true" class="sb-btn-primary">
                <x-icon name="plus" size="sm" />
                <span>Create First Window</span>
            </button>
        </x-empty-state>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($happyHours as $hh)
                <div class="sb-card p-5 space-y-3.5">
                    <div class="flex items-start justify-between gap-2">
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white">{{ $hh->name }}</h4>
                        <span class="text-xs font-extrabold text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-500/15 border border-emerald-200 dark:border-emerald-500/30 px-2.5 py-0.5 rounded-full font-mono shrink-0">
                            {{ (float) $hh->discount_percent }}% OFF
                        </span>
                    </div>

                    <div class="text-xs text-slate-500 dark:text-slate-400 space-y-1">
                        <p>Window: <strong class="text-slate-900 dark:text-white font-mono">{{ $hh->start_time }} &ndash; {{ $hh->end_time }}</strong></p>
                        <p>Days: <span class="capitalize text-slate-700 dark:text-slate-200 font-semibold">{{ implode(', ', $hh->days_of_week ?? []) }}</span></p>
                        <p>Status: <span class="font-semibold {{ $hh->is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">{{ $hh->is_active ? 'Active' : 'Paused' }}</span></p>
                    </div>

                    <div class="pt-3 border-t border-slate-100 dark:border-slate-700/70 flex items-center justify-between text-xs">
                        <form method="POST" action="{{ route('business.happy-hours.toggle', $hh) }}">
                            @csrf
                            <button type="submit" class="font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400">
                                {{ $hh->is_active ? 'Deactivate' : 'Activate' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('business.happy-hours.destroy', $hh) }}"
                              onsubmit="return confirm(@js('Delete happy hour ' . $hh->name . '?'))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="font-semibold text-rose-600 hover:text-rose-700 dark:text-rose-400">Delete</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Add Happy Hour Modal -->
    <div x-show="addHappy" x-cloak role="dialog" aria-modal="true" aria-label="New Happy Hour Window"
         class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center bg-slate-950/75 backdrop-blur-xs p-3 sm:p-4">
        <div @click.outside="addHappy = false" class="bg-white dark:bg-slate-800 rounded-3xl max-w-sm w-full max-h-[92dvh] overflow-y-auto p-6 border border-slate-200 dark:border-slate-700 shadow-2xl">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-700">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">New Happy Hour Window</h3>
                <button type="button" @click="addHappy = false" aria-label="Close modal" class="p-1 text-slate-400 hover:text-slate-700 dark:hover:text-white rounded-lg">
                    <x-icon name="x" size="md" />
                </button>
            </div>

            <form method="POST" action="{{ route('business.happy-hours.store') }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label for="hh_name" class="sb-label">Promotion Name <span class="text-rose-500">*</span></label>
                    <input id="hh_name" type="text" name="name" placeholder="e.g. Sunset Cocktails 20% Off" required class="sb-input" />
                    <x-input-error :messages="$errors->get('name')" />
                </div>
                <div>
                    <label for="hh_pct" class="sb-label">Discount Percent (%) <span class="text-rose-500">*</span></label>
                    <input id="hh_pct" type="number" step="1" name="discount_percent" value="20" required class="sb-input font-mono font-bold" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="hh_start" class="sb-label">Start Time <span class="text-rose-500">*</span></label>
                        <input id="hh_start" type="time" name="start_time" value="16:00" required class="sb-input" />
                    </div>
                    <div>
                        <label for="hh_end" class="sb-label">End Time <span class="text-rose-500">*</span></label>
                        <input id="hh_end" type="time" name="end_time" value="19:00" required class="sb-input" />
                    </div>
                </div>
                <div>
                    <span class="sb-label">Days of Week</span>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                        @foreach (['mon' => 'Mon', 'tue' => 'Tue', 'wed' => 'Wed', 'thu' => 'Thu', 'fri' => 'Fri', 'sat' => 'Sat', 'sun' => 'Sun'] as $key => $lbl)
                            <label class="flex items-center gap-1.5 cursor-pointer">
                                <input type="checkbox" name="days_of_week[]" value="{{ $key }}" checked class="rounded border-slate-300 text-brand-500 focus:ring-brand-500" />
                                <span class="text-slate-700 dark:text-slate-200">{{ $lbl }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 dark:border-slate-700 flex justify-end gap-2.5">
                    <button type="button" @click="addHappy = false" class="sb-btn-secondary">Cancel</button>
                    <button type="submit" class="sb-btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>
</x-business-layout>
