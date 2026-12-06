@php
    $isSvc = $isServiceMode ?? false;
    $pageLabel = $isSvc ? 'Service Appointments' : 'Reservations Management';
    $itemNoun = $isSvc ? 'Appointment' : 'Reservation';
@endphp

<x-business-layout :title="$isSvc ? 'Service Appointments' : 'Reservations'" :heading="$pageLabel">
<div class="space-y-6" x-data="{ addModal: false }" @keydown.escape.window="addModal = false">
    <x-page-header
        :title="$pageLabel"
        description="Manage scheduled bookings, table assignments, and customer arrival status."
    >
        <x-slot:actions>
            <button type="button" @click="addModal = true" class="sb-btn-primary">
                <x-icon name="plus" size="sm" />
                <span>New {{ $itemNoun }}</span>
            </button>
        </x-slot:actions>
    </x-page-header>

    <!-- Stats & Date Filter Bar -->
    <div class="sb-card p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-3 text-xs font-semibold">
            <span class="px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-900 text-slate-700 dark:text-slate-200 border border-slate-200/70 dark:border-slate-700">
                Today: <strong class="font-mono ml-1 text-slate-900 dark:text-white">{{ $stats['today_total'] }}</strong>
            </span>
            <span class="px-3 py-1.5 rounded-xl bg-amber-50 dark:bg-amber-500/15 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-500/30">
                Pending: <strong class="font-mono ml-1">{{ $stats['pending'] }}</strong>
            </span>
            <span class="px-3 py-1.5 rounded-xl bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30">
                Confirmed: <strong class="font-mono ml-1">{{ $stats['confirmed'] }}</strong>
            </span>
        </div>

        <form method="GET" class="flex flex-wrap items-center gap-2">
            <label for="res_filter_date" class="text-xs font-semibold text-slate-500 dark:text-slate-400">Date:</label>
            <input id="res_filter_date" type="date" name="date" value="{{ $date }}" class="sb-input w-auto py-2 text-xs">
            <button type="submit" class="sb-btn-secondary py-2 px-3.5 text-xs">Apply</button>
        </form>
    </div>

    @if ($reservations->isEmpty())
        <x-empty-state
            icon="calendar-days"
            :title="'No ' . strtolower($itemNoun) . 's scheduled for ' . $date"
            description="Create a booking manually or let customers reserve a slot from your public storefront."
        >
            <button type="button" @click="addModal = true" class="sb-btn-primary">
                <x-icon name="plus" size="sm" />
                <span>Book {{ $itemNoun }}</span>
            </button>
        </x-empty-state>
    @else
        <!-- Mobile Card List -->
        <div class="grid grid-cols-1 gap-3 md:hidden">
            @foreach ($reservations as $res)
                <div class="sb-card p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="font-mono font-bold text-sm text-slate-900 dark:text-white">
                                {{ $res->reservation_time }}{{ $res->end_time ? ' - ' . $res->end_time : '' }}
                            </div>
                            @if($res->booking_code)
                                <span class="text-xs font-mono text-brand-600 dark:text-brand-400 font-semibold">{{ $res->booking_code }}</span>
                            @endif
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase
                            {{ $res->status === 'confirmed' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300' :
                               ($res->status === 'completed' ? 'bg-sky-50 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300' :
                               ($res->status === 'seated' ? 'bg-blue-50 text-blue-700 dark:bg-blue-500/20 dark:text-blue-300' :
                               ($res->status === 'cancelled' ? 'bg-rose-50 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300' : 'bg-amber-50 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300'))) }}">
                            {{ $res->status }}
                        </span>
                    </div>

                    <div class="text-xs space-y-1">
                        <p class="font-semibold text-sm text-slate-900 dark:text-white">{{ $res->customer_name }}</p>
                        <p class="font-mono text-slate-500 dark:text-slate-400">{{ $res->customer_phone }}</p>
                        <p class="text-slate-600 dark:text-slate-300">
                            @if($res->booking_type === 'service')
                                {{ $res->serviceProduct?->name_en ?? 'Service Visit' }}
                                @if($res->price_usd)
                                    <span class="text-emerald-600 dark:text-emerald-400 font-mono font-semibold ml-1">${{ number_format((float) $res->price_usd, 2) }}</span>
                                @endif
                                &middot; {{ $res->staffMember?->user?->name ?? 'Any Staff' }}
                            @else
                                {{ $res->party_size }} guests &middot; {{ $res->table ? 'Table ' . $res->table->table_number : 'Unassigned' }}
                            @endif
                        </p>
                    </div>

                    <div class="flex items-center gap-2 pt-2 border-t border-slate-100 dark:border-slate-700/70">
                        @if ($res->booking_type === 'service' && $res->status !== 'completed')
                            <form method="POST" action="{{ route('business.reservations.update-status', $res) }}" class="flex-1">
                                @csrf
                                <input type="hidden" name="status" value="completed" />
                                <button type="submit" class="w-full py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-semibold transition">Complete</button>
                            </form>
                        @elseif ($res->booking_type !== 'service' && $res->status !== 'seated')
                            <form method="POST" action="{{ route('business.reservations.update-status', $res) }}" class="flex-1">
                                @csrf
                                <input type="hidden" name="status" value="seated" />
                                <button type="submit" class="w-full py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-semibold transition">Seat Guest</button>
                            </form>
                        @endif
                        @if ($res->status !== 'cancelled')
                            <form method="POST" action="{{ route('business.reservations.update-status', $res) }}" class="flex-1"
                                  onsubmit="return confirm(@js('Cancel this ' . strtolower($itemNoun) . ' for ' . $res->customer_name . '?'))">
                                @csrf
                                <input type="hidden" name="status" value="cancelled" />
                                <button type="submit" class="w-full py-2 bg-slate-100 dark:bg-slate-700 hover:bg-rose-50 hover:text-rose-700 text-slate-700 dark:text-slate-200 rounded-xl text-xs font-semibold transition">Cancel</button>
                            </form>
                        @endif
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
                            <th class="sb-th">Time</th>
                            <th class="sb-th">{{ $isSvc ? 'Client Name' : 'Guest Name' }}</th>
                            <th class="sb-th">Phone</th>
                            <th class="sb-th">{{ $isSvc ? 'Service' : 'Party Size' }}</th>
                            <th class="sb-th">{{ $isSvc ? 'Specialist' : 'Assigned Table' }}</th>
                            <th class="sb-th">Status</th>
                            <th class="sb-th text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        @foreach ($reservations as $res)
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-700/30 transition">
                                <td class="sb-td font-mono font-bold text-slate-900 dark:text-white whitespace-nowrap">
                                    {{ $res->reservation_time }}{{ $res->end_time ? ' - ' . $res->end_time : '' }}
                                    @if($res->booking_code)
                                        <div class="text-[11px] text-brand-600 dark:text-brand-400">{{ $res->booking_code }}</div>
                                    @endif
                                </td>
                                <td class="sb-td font-semibold text-slate-900 dark:text-white">{{ $res->customer_name }}</td>
                                <td class="sb-td font-mono text-slate-500 dark:text-slate-400">{{ $res->customer_phone }}</td>
                                <td class="sb-td font-medium text-slate-800 dark:text-slate-200">
                                    @if($res->booking_type === 'service')
                                        {{ $res->serviceProduct?->name_en ?? 'Service Visit' }}
                                        @if($res->price_usd)
                                            <span class="text-emerald-600 dark:text-emerald-400 font-mono font-semibold ml-1">${{ number_format((float) $res->price_usd, 2) }}</span>
                                        @endif
                                    @else
                                        {{ $res->party_size }} guests
                                    @endif
                                </td>
                                <td class="sb-td text-slate-700 dark:text-slate-300">
                                    @if($res->booking_type === 'service')
                                        {{ $res->staffMember?->user?->name ?? 'Any Staff' }}
                                    @else
                                        {{ $res->table ? 'Table ' . $res->table->table_number : 'Unassigned' }}
                                    @endif
                                </td>
                                <td class="sb-td">
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase
                                        {{ $res->status === 'confirmed' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300' :
                                           ($res->status === 'completed' ? 'bg-sky-50 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300' :
                                           ($res->status === 'seated' ? 'bg-blue-50 text-blue-700 dark:bg-blue-500/20 dark:text-blue-300' :
                                           ($res->status === 'cancelled' ? 'bg-rose-50 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300' : 'bg-amber-50 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300'))) }}">
                                        {{ $res->status }}
                                    </span>
                                </td>
                                <td class="sb-td text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        @if ($res->booking_type === 'service' && $res->status !== 'completed')
                                            <form method="POST" action="{{ route('business.reservations.update-status', $res) }}" class="inline">
                                                @csrf
                                                <input type="hidden" name="status" value="completed" />
                                                <button type="submit" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-semibold transition">
                                                    Complete
                                                </button>
                                            </form>
                                        @elseif ($res->booking_type !== 'service' && $res->status !== 'seated')
                                            <form method="POST" action="{{ route('business.reservations.update-status', $res) }}" class="inline">
                                                @csrf
                                                <input type="hidden" name="status" value="seated" />
                                                <button type="submit" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-semibold transition">
                                                    Seat Guest
                                                </button>
                                            </form>
                                        @endif
                                        @if ($res->status !== 'cancelled')
                                            <form method="POST" action="{{ route('business.reservations.update-status', $res) }}" class="inline"
                                                  onsubmit="return confirm(@js('Cancel this booking for ' . $res->customer_name . '?'))">
                                                @csrf
                                                <input type="hidden" name="status" value="cancelled" />
                                                <button type="submit" class="px-3 py-1.5 bg-slate-100 dark:bg-slate-700 hover:bg-rose-50 hover:text-rose-700 text-slate-700 dark:text-slate-200 rounded-xl text-xs font-semibold transition">
                                                    Cancel
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Modal: Add Booking / Reservation -->
    <div x-show="addModal" x-cloak role="dialog" aria-modal="true" aria-label="New {{ $itemNoun }}"
         class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center bg-slate-950/75 backdrop-blur-xs p-3 sm:p-4">
        <div @click.outside="addModal = false" class="bg-white dark:bg-slate-800 rounded-3xl max-w-md w-full max-h-[92dvh] overflow-y-auto p-6 border border-slate-200 dark:border-slate-700 shadow-2xl">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-700">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Book New {{ $itemNoun }}</h3>
                <button type="button" @click="addModal = false" aria-label="Close modal" class="p-1 text-slate-400 hover:text-slate-700 dark:hover:text-white rounded-lg">
                    <x-icon name="x" size="md" />
                </button>
            </div>

            <form method="POST" action="{{ route('business.reservations.store') }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label for="res_name" class="sb-label">{{ $isSvc ? 'Client Name' : 'Guest Name' }} <span class="text-rose-500">*</span></label>
                    <input id="res_name" type="text" name="customer_name" required class="sb-input" />
                    <x-input-error :messages="$errors->get('customer_name')" />
                </div>
                <div>
                    <label for="res_phone" class="sb-label">Phone Number <span class="text-rose-500">*</span></label>
                    <input id="res_phone" type="tel" name="customer_phone" required placeholder="012 345 678" class="sb-input font-mono" />
                    <x-input-error :messages="$errors->get('customer_phone')" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="res_date" class="sb-label">Date <span class="text-rose-500">*</span></label>
                        <input id="res_date" type="date" name="reservation_date" value="{{ $date }}" required class="sb-input" />
                    </div>
                    <div>
                        <label for="res_time" class="sb-label">Time <span class="text-rose-500">*</span></label>
                        <input id="res_time" type="time" name="reservation_time" value="18:30" required class="sb-input" />
                    </div>
                </div>
                @if ($isSvc)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="res_svc" class="sb-label">Service <span class="text-rose-500">*</span></label>
                            <select id="res_svc" name="service_product_id" required class="sb-select">
                                @foreach ($services ?? collect() as $svc)
                                    <option value="{{ $svc->id }}">{{ $svc->name_en }} (${{ number_format((float) $svc->effective_price, 2) }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="res_staff" class="sb-label">Specialist</label>
                            <select id="res_staff" name="staff_member_id" class="sb-select">
                                <option value="">Any Available Staff</option>
                                @foreach ($staffMembers ?? collect() as $staff)
                                    <option value="{{ $staff->id }}">{{ $staff->user?->name ?? 'Staff' }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="res_party" class="sb-label">Party Size</label>
                            <input id="res_party" type="number" name="party_size" value="2" min="1" max="100" required class="sb-input font-mono font-bold" />
                        </div>
                        <div>
                            <label for="res_table" class="sb-label">Table</label>
                            <select id="res_table" name="table_id" class="sb-select">
                                <option value="">Any Available Table</option>
                                @foreach ($tables as $t)
                                    <option value="{{ $t->id }}">Table {{ $t->table_number }} ({{ $t->capacity }} seats)</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                @endif

                <div class="pt-4 border-t border-slate-100 dark:border-slate-700 flex justify-end gap-2.5">
                    <button type="button" @click="addModal = false" class="sb-btn-secondary">Cancel</button>
                    <button type="submit" class="sb-btn-primary">Confirm Booking</button>
                </div>
            </form>
        </div>
    </div>
</div>
</x-business-layout>
