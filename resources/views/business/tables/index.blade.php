<x-business-layout title="Tables & QR" heading="Tables & QR Standees">
<div class="space-y-6">
    <x-page-header
        :title="__('Tables & Smart QR Codes')"
        :description="__('Manage dine-in tables, generate contactless QR standees, and track customer scan activity.')"
    >
        <x-slot:actions>
            <button type="button" onclick="window.print()" class="sb-btn-secondary">
                <x-icon name="printer" size="sm" />
                <span>{{ __('Print QR Standees') }}</span>
            </button>
            <button type="button" @click="$dispatch('open-modal', 'add-table-modal')" class="sb-btn-primary">
                <x-icon name="plus" size="sm" />
                <span>{{ __('Add Table') }}</span>
            </button>
        </x-slot:actions>
    </x-page-header>

    @php
        $qrBaseUrl = \App\Services\Qr\QrCodeService::getBaseUrl();
        $masterMenuUrl = \App\Services\Qr\QrCodeService::getMenuUrl($business);
        $isLocalLoopback = \Illuminate\Support\Str::contains($qrBaseUrl, ['localhost', '127.0.0.1', '::1']);
    @endphp

    @if($isLocalLoopback)
        <x-alert type="warning" title="Why Mobile Phones Cannot Open 127.0.0.1">
            <div class="space-y-1.5 text-xs font-khmer">
                <p>
                    ពេលនេះ QR Code កំពុងផ្ទុកអាសយដ្ឋាន <code class="font-bold font-mono bg-amber-100 dark:bg-amber-900/60 text-rose-700 dark:text-rose-300 px-1.5 py-0.5 rounded">{{ $qrBaseUrl }}</code>។ នៅលើទូរស័ព្ទ <code>127.0.0.1</code> គឺជាម៉ាស៊ីនទូរស័ព្ទខ្លួនឯង មិនមែនម៉ាស៊ីន Server ទេ។
                </p>
                <p class="font-semibold">ដើម្បីឱ្យទូរស័ព្ទលើ Wi-Fi ឬ 5G Scan បាន៖</p>
                <ol class="list-decimal list-inside space-y-1 pl-1">
                    <li>បើក Server: <code class="bg-amber-200/70 dark:bg-amber-900/80 font-mono font-bold px-1.5 py-0.5 rounded">php artisan serve --host=0.0.0.0 --port=8000</code></li>
                    <li>កំណត់ <code class="font-mono font-semibold">QR_BASE_URL=http://YOUR_LAN_IP:8000</code> ក្នុង <code class="font-mono">.env</code> រួច Refresh ទំព័រនេះ។</li>
                </ol>
            </div>
        </x-alert>
    @endif

    <!-- Master Storefront QR Hero Card -->
    <div class="bg-gradient-to-br from-navy-950 via-slate-900 to-slate-800 rounded-3xl shadow-card p-6 sm:p-8 text-white relative overflow-hidden border border-slate-800">
        <div class="relative z-10 flex flex-col md:flex-row items-center justify-between gap-6">
            <div class="space-y-3 max-w-xl text-center md:text-left">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold bg-brand-500/20 text-brand-200 border border-brand-500/35">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>{{ __('Storefront & Takeaway Master QR') }}</span>
                </span>
                <h3 class="text-2xl font-extrabold tracking-tight text-white">
                    {{ $business->name }} Master Menu
                </h3>
                <p class="text-slate-300 text-sm leading-relaxed">
                    {{ __('Place this QR code at your reception counter, flyer, or social media. Customers can browse your catalog, choose takeaway, or order delivery directly.') }}
                </p>
                <div class="flex flex-wrap items-center justify-center md:justify-start gap-3 pt-2">
                    <a href="{{ $masterMenuUrl }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-2 px-4 py-2.5 bg-brand-500 hover:bg-brand-600 text-white rounded-xl text-xs font-semibold shadow-xs transition">
                        <x-icon name="external-link" size="sm" />
                        <span>{{ __('Open Live Menu') }}</span>
                    </a>
                    <span class="text-xs text-slate-200 font-mono bg-black/30 px-3 py-2 rounded-xl border border-white/15 break-all max-w-full">
                        {{ $masterMenuUrl }}
                    </span>
                </div>
            </div>

            <div class="bg-white p-4 rounded-2xl shadow-2xl flex flex-col items-center gap-2.5 shrink-0 border-2 border-brand-500/30">
                <div class="p-2 bg-white rounded-xl" id="qr-master-box">
                    @php
                        try {
                            $masterQrSvg = SimpleSoftwareIO\QrCode\Facades\QrCode::encoding('UTF-8')->size(140)->color(15, 23, 42)->generate($masterMenuUrl);
                        } catch (\Throwable $e) {
                            $masterQrSvg = null;
                        }
                    @endphp
                    @if($masterQrSvg)
                        {!! $masterQrSvg !!}
                    @else
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=140x140&data={{ urlencode($masterMenuUrl) }}" alt="Master Menu QR" class="w-28 h-28 mx-auto">
                    @endif
                </div>
                <span class="text-[11px] font-bold text-slate-800 tracking-wide uppercase">{{ __('Scan for Menu') }}</span>
                <div class="flex items-center gap-2 pt-1 w-full">
                    <a href="{{ route('business.tables.master.download-png') }}"
                       class="flex-1 py-2 px-2.5 bg-navy-950 hover:bg-slate-800 text-white rounded-xl text-[11px] font-semibold transition text-center flex items-center justify-center gap-1">
                        <x-icon name="download" size="xs" class="text-brand-400" />
                        <span>PNG</span>
                    </a>
                    <a href="{{ route('business.tables.master.standee') }}" target="_blank" rel="noopener noreferrer"
                       class="flex-1 py-2 px-2.5 bg-brand-500 hover:bg-brand-600 text-white rounded-xl text-[11px] font-semibold transition text-center flex items-center justify-center gap-1">
                        <x-icon name="printer" size="xs" />
                        <span>Standee (PDF)</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Tables Grid -->
    <div class="sb-card p-5 sm:p-6 space-y-6">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center pb-5 border-b border-slate-100 dark:border-slate-700/70 gap-4">
            <div class="min-w-0">
                <h3 class="text-lg font-bold text-slate-900 dark:text-white">{{ __('Dine-In Tables & Individual QR Codes') }}</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('Each table has a dedicated QR code that automatically links orders to that table.') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                <span class="flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Available
                </span>
                <span class="flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300 border border-amber-200 dark:border-amber-500/30">
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span> Occupied
                </span>
                <span class="flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300 border border-blue-200 dark:border-blue-500/30">
                    <span class="w-2 h-2 rounded-full bg-blue-500"></span> Reserved
                </span>
            </div>
        </div>

        @if($tables->isEmpty())
            <x-empty-state
                icon="table-2"
                :title="__('No tables created yet')"
                :description="__('Add tables for your restaurant or cafe so guests can scan and order right from their seats.')"
            >
                <button type="button" @click="$dispatch('open-modal', 'add-table-modal')" class="sb-btn-primary">
                    <x-icon name="plus" size="sm" />
                    <span>{{ __('Add First Table') }}</span>
                </button>
            </x-empty-state>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
                @foreach($tables as $table)
                    @php
                        $targetUrl = \App\Services\Qr\QrCodeService::getTableUrl($business, $table->table_number);
                    @endphp
                    <div class="bg-slate-50 dark:bg-slate-900/60 hover:bg-white dark:hover:bg-slate-800 rounded-2xl border border-slate-200/80 dark:border-slate-700 hover:border-brand-300 dark:hover:border-brand-500/50 transition-all duration-200 shadow-2xs hover:shadow-card p-5 flex flex-col justify-between">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <span class="text-xs font-bold font-mono text-brand-700 dark:text-brand-300 bg-brand-50 dark:bg-brand-500/15 border border-brand-200/80 dark:border-brand-500/30 px-2.5 py-0.5 rounded-lg">
                                    #{{ $table->table_number }}
                                </span>
                                <h4 class="font-bold text-slate-900 dark:text-white text-base mt-2 truncate">{{ $table->name ?? "Table {$table->table_number}" }}</h4>
                                <p class="text-xs text-slate-500 dark:text-slate-400 flex items-center gap-1 mt-0.5">
                                    <x-icon name="user-round" size="xs" />
                                    <span>{{ $table->capacity }} {{ __('seats') }}</span>
                                </p>
                            </div>

                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold shrink-0
                                {{ $table->status === 'available' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300' :
                                   ($table->status === 'occupied' ? 'bg-amber-50 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300' : 'bg-blue-50 text-blue-700 dark:bg-blue-500/20 dark:text-blue-300') }}">
                                {{ ucfirst($table->status) }}
                            </span>
                        </div>

                        <div class="my-4 py-3 bg-white rounded-xl border border-slate-200/80 flex flex-col items-center justify-center p-3">
                            <div class="p-1 bg-white rounded-lg" id="qr-table-{{ $table->id }}">
                                @php
                                    try {
                                        $tableQrSvg = SimpleSoftwareIO\QrCode\Facades\QrCode::encoding('UTF-8')->size(110)->color(15, 23, 42)->generate($targetUrl);
                                    } catch (\Throwable $e) {
                                        $tableQrSvg = null;
                                    }
                                @endphp
                                @if($tableQrSvg)
                                    {!! $tableQrSvg !!}
                                @else
                                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=110x110&data={{ urlencode($targetUrl) }}" alt="Table QR" class="w-24 h-24 mx-auto">
                                @endif
                            </div>
                            <span class="text-[11px] text-slate-500 font-mono font-semibold mt-1.5 truncate max-w-full">
                                table/{{ $table->table_number }}
                            </span>
                            <div class="flex items-center gap-1.5 mt-2.5 w-full">
                                <a href="{{ route('business.tables.download-png', $table) }}"
                                   class="flex-1 py-1.5 px-2 bg-slate-100 hover:bg-slate-200 text-slate-800 rounded-lg text-[11px] font-semibold transition flex items-center justify-center gap-1 border border-slate-200">
                                    <x-icon name="download" size="xs" />
                                    <span>PNG</span>
                                </a>
                                <a href="{{ route('business.tables.standee', $table) }}" target="_blank" rel="noopener noreferrer"
                                   class="flex-1 py-1.5 px-2 bg-brand-50 hover:bg-brand-100 text-brand-700 rounded-lg text-[11px] font-semibold transition flex items-center justify-center gap-1 border border-brand-200">
                                    <x-icon name="printer" size="xs" />
                                    <span>PDF</span>
                                </a>
                            </div>
                        </div>

                        <div class="space-y-3 pt-2 border-t border-slate-200/70 dark:border-slate-700/70">
                            <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                                <span>{{ __('Scans') }}: <strong class="text-slate-900 dark:text-white font-mono">{{ $table->qrCode?->scan_count ?? 0 }}</strong></span>
                                @if($table->qrCode?->last_scanned_at)
                                    <span class="text-[11px]">{{ $table->qrCode->last_scanned_at->diffForHumans() }}</span>
                                @endif
                            </div>

                            <div class="flex items-center gap-2">
                                <form method="POST" action="{{ route('business.tables.update', $table) }}" class="flex-1">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="capacity" value="{{ $table->capacity }}">
                                    <input type="hidden" name="name" value="{{ $table->name }}">
                                    <select name="status" aria-label="Change table status" onchange="this.form.submit()" class="sb-select py-1.5 text-xs font-semibold">
                                        <option value="available" {{ $table->status === 'available' ? 'selected' : '' }}>Available</option>
                                        <option value="occupied" {{ $table->status === 'occupied' ? 'selected' : '' }}>Occupied</option>
                                        <option value="reserved" {{ $table->status === 'reserved' ? 'selected' : '' }}>Reserved</option>
                                    </select>
                                </form>

                                <form method="POST" action="{{ route('business.tables.destroy', $table) }}"
                                      onsubmit="return confirm(@js('Delete Table ' . $table->table_number . '?'))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-2 rounded-xl text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition" title="{{ __('Delete Table') }}" aria-label="{{ __('Delete Table') }}">
                                        <x-icon name="trash-2" size="sm" />
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

<!-- Modal: Add New Table -->
<x-modal name="add-table-modal" :show="false" focusable>
    <form method="POST" action="{{ route('business.tables.store') }}" class="p-6">
        @csrf
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 dark:border-slate-700">
            <h3 class="text-lg font-bold text-slate-900 dark:text-white">{{ __('Create New Table & Auto-Generate QR') }}</h3>
            <button type="button" @click="$dispatch('close')" aria-label="Close modal" class="text-slate-400 hover:text-slate-600 dark:hover:text-white p-1 rounded-lg">
                <x-icon name="x" size="md" />
            </button>
        </div>

        <div class="space-y-4 py-4">
            <div>
                <x-input-label for="table_number" :value="__('Table Number / Code *')" />
                <x-text-input id="table_number" name="table_number" type="text" class="mt-1 block w-full font-mono font-bold" placeholder="e.g. 01, VIP-1, T-12" required />
                <x-input-error :messages="$errors->get('table_number')" />
            </div>

            <div>
                <x-input-label for="name" :value="__('Display Name / Label (Optional)')" />
                <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" placeholder="e.g. Balcony Garden View" />
                <x-input-error :messages="$errors->get('name')" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="capacity" :value="__('Seat Capacity *')" />
                    <x-text-input id="capacity" name="capacity" type="number" min="1" value="4" class="mt-1 block w-full font-mono font-bold" required />
                    <x-input-error :messages="$errors->get('capacity')" />
                </div>

                @if($branches->isNotEmpty())
                    <div>
                        <x-input-label for="branch_id" :value="__('Branch')" />
                        <x-select id="branch_id" name="branch_id" class="mt-1">
                            <option value="">Main Branch</option>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                            @endforeach
                        </x-select>
                    </div>
                @endif
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-700">
            <button type="button" @click="$dispatch('close')" class="sb-btn-secondary">
                {{ __('Cancel') }}
            </button>
            <button type="submit" class="sb-btn-primary">
                {{ __('Create Table') }}
            </button>
        </div>
    </form>
</x-modal>
</x-business-layout>
