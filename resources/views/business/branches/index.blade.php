<x-business-layout title="Branches" heading="Business Branches">
<div class="space-y-6">
    <x-page-header
        title="Branch Outlets"
        description="Manage multiple locations, stores, or physical restaurant outlets under this workspace."
    />

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Branches List -->
        <div class="lg:col-span-2 space-y-4">
            @forelse ($branches as $branch)
                <div class="sb-card p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-start gap-3.5 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-brand-50 dark:bg-brand-500/15 text-brand-600 dark:text-brand-400 flex items-center justify-center shrink-0">
                            <x-icon name="store" size="md" />
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-bold text-slate-900 dark:text-white">{{ $branch->name }}</h3>
                                @if ($branch->is_main)
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-brand-50 text-brand-700 border border-brand-200 dark:bg-brand-500/15 dark:text-brand-300 dark:border-brand-500/30">
                                        Primary Branch
                                    </span>
                                @endif
                                <x-badge :color="$branch->is_active ? 'green' : 'gray'">
                                    {{ $branch->is_active ? 'Active' : 'Inactive' }}
                                </x-badge>
                            </div>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 flex items-center gap-1.5">
                                <x-icon name="map-pin" size="xs" class="shrink-0" />
                                <span>{{ $branch->address ?? 'No address provided' }}</span>
                            </p>
                            <p class="text-xs text-slate-400 mt-0.5 flex items-center gap-1.5 font-mono">
                                <x-icon name="phone" size="xs" class="shrink-0" />
                                <span>{{ $branch->phone ?? 'N/A' }}</span>
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        @if (!$branch->is_main)
                            <form method="POST" action="{{ route('business.branches.destroy', $branch) }}"
                                  onsubmit="return confirm(@js('Remove branch ' . $branch->name . '?'))">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center gap-1 text-xs font-semibold text-rose-600 hover:text-rose-700 dark:text-rose-400 px-3 py-1.5 rounded-xl hover:bg-rose-50 dark:hover:bg-rose-950/30 transition">
                                    <x-icon name="trash-2" size="xs" />
                                    <span>Delete</span>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <x-empty-state
                    icon="store"
                    title="No branches created yet"
                    description="Add your primary outlet or additional store locations on the right."
                />
            @endforelse
        </div>

        <!-- Add Branch Form -->
        <x-card title="Add New Branch" subtitle="Register an outlet or pickup location" class="h-fit">
            <form method="POST" action="{{ route('business.branches.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="br_name" class="sb-label">Branch Name <span class="text-rose-500">*</span></label>
                    <input id="br_name" type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. BKK1 Outlet, Siem Reap Branch..."
                           class="sb-input">
                    <x-input-error :messages="$errors->get('name')" />
                </div>

                <div>
                    <label for="br_phone" class="sb-label">Phone</label>
                    <input id="br_phone" type="tel" name="phone" value="{{ old('phone') }}" placeholder="+855 ..."
                           class="sb-input font-mono">
                    <x-input-error :messages="$errors->get('phone')" />
                </div>

                <div>
                    <label for="br_addr" class="sb-label">Address</label>
                    <textarea id="br_addr" name="address" rows="2" placeholder="Street, Khan, City..."
                              class="sb-textarea">{{ old('address') }}</textarea>
                    <x-input-error :messages="$errors->get('address')" />
                </div>

                <label class="flex items-center gap-2.5 text-sm cursor-pointer">
                    <input type="checkbox" name="is_main" value="1" class="rounded border-slate-300 text-brand-500 focus:ring-brand-500">
                    <span class="font-medium text-slate-800 dark:text-slate-200">Set as Primary Branch</span>
                </label>

                <button type="submit" class="sb-btn-primary w-full">
                    <x-icon name="plus" size="sm" />
                    <span>Create Branch</span>
                </button>
            </form>
        </x-card>
    </div>
</div>
</x-business-layout>
