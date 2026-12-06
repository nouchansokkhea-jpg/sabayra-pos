<x-business-layout title="Printers" heading="Printer Management">
<div class="space-y-6" x-data="{
    modalOpen: false,
    editMode: false,
    editUrl: '',
    form: {
        id: null,
        name: '',
        printer_type: 'receipt',
        connection_type: 'network',
        printing_purpose: 'both',
        paper_size: '80mm',
        ip_address: '',
        port: 9100,
        branch_id: '',
        is_default: false,
        is_active: true
    },
    openAdd() {
        this.editMode = false;
        this.editUrl = '{{ route('business.printers.store') }}';
        this.form = {
            id: null,
            name: '',
            printer_type: 'receipt',
            connection_type: 'network',
            printing_purpose: 'both',
            paper_size: '80mm',
            ip_address: '',
            port: 9100,
            branch_id: '',
            is_default: false,
            is_active: true
        };
        this.modalOpen = true;
    },
    openEdit(p) {
        this.editMode = true;
        this.editUrl = '/app/printers/' + p.id;
        this.form = {
            id: p.id,
            name: p.name,
            printer_type: p.printer_type || 'receipt',
            connection_type: p.connection_type || 'network',
            printing_purpose: p.printing_purpose || 'both',
            paper_size: p.paper_size || '80mm',
            ip_address: p.ip_address || '',
            port: p.port || 9100,
            branch_id: p.branch_id || '',
            is_default: !!p.is_default,
            is_active: p.is_active !== undefined ? !!p.is_active : true
        };
        this.modalOpen = true;
    }
}" @keydown.escape.window="modalOpen = false">

    <x-page-header
        title="Printers"
        description="Manage thermal receipt printers and kitchen ticket stations for your business."
    >
        <x-slot:actions>
            <button type="button" @click="openAdd()" class="sb-btn-primary">
                <x-icon name="plus" size="sm" />
                <span>Add New Printer</span>
            </button>
        </x-slot:actions>
    </x-page-header>

    <!-- Printers Grid -->
    @if ($printers->isEmpty())
        <x-empty-state
            icon="printer"
            title="No Printers Added"
            description="Add a thermal receipt or kitchen ticket printer to test-print and configure paper widths."
        >
            <button type="button" @click="openAdd()" class="sb-btn-primary">
                <x-icon name="plus" size="sm" />
                <span>Add New Printer</span>
            </button>
        </x-empty-state>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach ($printers as $pr)
                <div class="sb-card p-5 space-y-4 flex flex-col justify-between">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h4 class="text-sm font-bold text-slate-900 dark:text-white flex flex-wrap items-center gap-1.5">
                                    <span class="truncate">{{ $pr->name }}</span>
                                    @if ($pr->is_default)
                                        <span class="text-[10px] bg-brand-50 text-brand-700 border border-brand-200 dark:bg-brand-500/15 dark:text-brand-300 dark:border-brand-500/30 px-2 py-0.5 rounded-md font-mono font-bold">DEFAULT</span>
                                    @endif
                                </h4>
                                <span class="text-xs text-slate-500 dark:text-slate-400 block mt-0.5">
                                    Branch: <strong class="text-slate-700 dark:text-slate-200">{{ $pr->branch ? $pr->branch->name : 'All Outlets' }}</strong>
                                </span>
                            </div>
                            <x-badge :color="$pr->is_active ? 'green' : 'gray'">
                                {{ $pr->is_active ? 'Active' : 'Inactive' }}
                            </x-badge>
                        </div>

                        <div class="mt-3.5 p-3.5 bg-slate-50 dark:bg-slate-900/60 border border-slate-200/70 dark:border-slate-700/60 rounded-xl space-y-1.5 text-xs">
                            <div class="flex justify-between items-center text-slate-500 dark:text-slate-400">
                                <span>Printer Type</span>
                                <span class="font-semibold text-slate-800 dark:text-slate-200 capitalize">{{ $pr->printer_type ?? 'Receipt Printer' }}</span>
                            </div>
                            <div class="flex justify-between items-center text-slate-500 dark:text-slate-400">
                                <span>Purpose</span>
                                <span class="font-semibold text-slate-800 dark:text-slate-200 capitalize">{{ str_replace('_', ' ', $pr->printing_purpose ?? 'Both') }}</span>
                            </div>
                            <div class="flex justify-between items-center text-slate-500 dark:text-slate-400">
                                <span>Connection</span>
                                <span class="font-semibold text-slate-800 dark:text-slate-200 uppercase">{{ $pr->connection_type }}</span>
                            </div>
                            <div class="flex justify-between items-center text-slate-500 dark:text-slate-400">
                                <span>Paper Width</span>
                                <span class="font-mono font-bold text-slate-800 dark:text-slate-200">{{ $pr->paper_size }}</span>
                            </div>
                            @if ($pr->ip_address)
                                <div class="flex justify-between items-center text-slate-500 dark:text-slate-400">
                                    <span>IP Address</span>
                                    <span class="font-mono text-brand-600 dark:text-brand-400 font-semibold">{{ $pr->ip_address }}:{{ $pr->port }}</span>
                                </div>
                            @endif
                        </div>

                        <div class="mt-2.5 text-[11px] text-slate-500 dark:text-slate-400 flex items-center justify-between">
                            <span>
                                @if ($pr->connection_type === 'browser')
                                    <span class="text-emerald-600 dark:text-emerald-400 font-semibold">Ready (Browser Print)</span>
                                @elseif ($pr->connection_type === 'network')
                                    <span class="text-blue-600 dark:text-blue-400 font-semibold">TCP 9100</span>
                                @else
                                    <span class="font-semibold capitalize">{{ $pr->connection_type }}</span>
                                @endif
                            </span>
                            <span>Last used: <strong>{{ $pr->last_used_at ? $pr->last_used_at->diffForHumans() : 'Never' }}</strong></span>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 dark:border-slate-700/70 flex items-center justify-between gap-2 text-xs">
                        <div class="flex items-center gap-2">
                            <a href="{{ route('business.printers.test-print', $pr) }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1 px-3 py-1.5 bg-blue-50 text-blue-700 hover:bg-blue-100 dark:bg-blue-500/15 dark:text-blue-300 rounded-xl font-semibold transition">
                                <x-icon name="printer" size="xs" />
                                <span>Test Print</span>
                            </a>
                            <button type="button" @click='openEdit(@json($pr))'
                                    class="px-3 py-1.5 bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-slate-700 dark:text-slate-200 rounded-xl font-semibold transition">
                                Edit
                            </button>
                        </div>
                        <form method="POST" action="{{ route('business.printers.destroy', $pr) }}"
                              onsubmit="return confirm(@js('Remove printer ' . $pr->name . '?'))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-2.5 py-1.5 text-rose-600 hover:text-rose-700 dark:text-rose-400 font-semibold transition">
                                Remove
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Quick Print — Recent Orders -->
    <div class="sb-card overflow-hidden">
        <div class="p-5 border-b border-slate-100 dark:border-slate-700/70 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h4 class="text-sm font-bold text-slate-900 dark:text-white flex items-center gap-2">
                    <x-icon name="clock" size="sm" class="text-brand-500" />
                    <span>Quick Print — Recent Orders</span>
                </h4>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Quickly print thermal customer receipts or kitchen dockets for today's tickets.</p>
            </div>
            <a href="{{ route('business.orders.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400">
                <span>All Orders</span>
                <x-icon name="arrow-right" size="xs" />
            </a>
        </div>

        @if ($recentOrders->isEmpty())
            <div class="p-10 text-center text-xs text-slate-500 dark:text-slate-400 font-medium">
                No recent orders to print.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs divide-y divide-slate-100 dark:divide-slate-700/60">
                    <thead class="bg-slate-50 dark:bg-slate-900/60 border-b border-slate-200 dark:border-slate-700/70">
                        <tr>
                            <th class="sb-th">Order #</th>
                            <th class="sb-th">Date &amp; Time</th>
                            <th class="sb-th">Type &amp; Table</th>
                            <th class="sb-th">Customer</th>
                            <th class="sb-th">Total Amount</th>
                            <th class="sb-th text-right">Available Print Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        @foreach ($recentOrders as $ord)
                            @php $ordKhr = $ord->total_khr > 0 ? $ord->total_khr : $business->khrEquivalent($ord->total_amount); @endphp
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-700/30 transition">
                                <td class="sb-td font-bold font-mono text-slate-900 dark:text-white">
                                    #{{ $ord->order_number }}
                                </td>
                                <td class="sb-td text-slate-500 dark:text-slate-400 whitespace-nowrap">
                                    {{ $ord->created_at->format('M d, H:i') }}
                                </td>
                                <td class="sb-td">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold {{ $ord->order_type === 'dine_in' ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' }}">
                                        {{ str_replace('_', ' ', $ord->order_type) }}
                                        @if ($ord->table)
                                            ({{ $ord->table->name ?? $ord->table->table_number }})
                                        @endif
                                    </span>
                                </td>
                                <td class="sb-td font-semibold text-slate-700 dark:text-slate-200">
                                    {{ $ord->customer_name ?: 'Guest' }}
                                </td>
                                <td class="sb-td font-mono font-bold text-emerald-600 dark:text-emerald-400 whitespace-nowrap tabular-nums">
                                    ${{ number_format($ord->total_amount, 2) }}
                                    <span class="text-[11px] text-slate-400 block font-normal">{{ number_format($ordKhr) }} ៛</span>
                                </td>
                                <td class="sb-td text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('business.orders.receipt', $ord) }}" target="_blank" rel="noopener noreferrer"
                                           class="px-2.5 py-1.5 bg-brand-50 text-brand-700 hover:bg-brand-100 dark:bg-brand-500/15 dark:text-brand-300 rounded-lg text-xs font-semibold transition inline-flex items-center gap-1"
                                           title="Print Customer Thermal Receipt (80mm)">
                                            <x-icon name="printer" size="xs" />
                                            <span>Receipt</span>
                                        </a>
                                        <a href="{{ route('business.orders.kitchen-ticket', $ord) }}" target="_blank" rel="noopener noreferrer"
                                           class="px-2.5 py-1.5 bg-purple-50 text-purple-700 hover:bg-purple-100 dark:bg-purple-500/15 dark:text-purple-300 rounded-lg text-xs font-semibold transition inline-flex items-center gap-1"
                                           title="Print Kitchen Order Docket without pricing">
                                            <x-icon name="chef-hat" size="xs" />
                                            <span>Kitchen Ticket</span>
                                        </a>
                                        <a href="{{ route('business.orders.receipt', ['order' => $ord, 'reprint' => 1]) }}" target="_blank" rel="noopener noreferrer"
                                           class="px-2.5 py-1.5 bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-700 dark:text-slate-300 rounded-lg text-xs font-semibold transition"
                                           title="Reprint receipt">
                                            <span>Reprint</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- Hardware Note Card -->
    <x-alert type="info" title="Printing Architecture & Hardware Guidelines">
        <strong>Browser Printing Baseline:</strong> SABAYRA supports direct browser-based thermal printing out of the box with auto-formatted 80mm and 58mm layouts. Set your thermal printer as the default device in your browser print dialog and enable <em>Silent / Kiosk Printing</em> where supported.
    </x-alert>

    <!-- Add / Edit Printer Modal -->
    <div x-show="modalOpen" x-cloak role="dialog" aria-modal="true" aria-label="Printer Settings"
         class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center bg-slate-950/75 backdrop-blur-xs p-3 sm:p-4">
        <div @click.outside="modalOpen = false"
             class="bg-white dark:bg-slate-800 rounded-3xl max-w-lg w-full max-h-[92dvh] overflow-y-auto p-6 border border-slate-200 dark:border-slate-700 shadow-2xl space-y-4">

            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-700">
                <h3 class="text-base font-bold text-slate-900 dark:text-white" x-text="editMode ? 'Edit Printer' : 'Add New Printer'"></h3>
                <button type="button" @click="modalOpen = false" aria-label="Close modal" class="p-1 text-slate-400 hover:text-slate-700 dark:hover:text-white rounded-lg">
                    <x-icon name="x" size="md" />
                </button>
            </div>

            <form method="POST" :action="editUrl" class="space-y-4">
                @csrf
                <template x-if="editMode">
                    <input type="hidden" name="_method" value="PUT" />
                </template>

                <div>
                    <label for="pr_name" class="sb-label">Printer Name <span class="text-rose-500">*</span></label>
                    <input id="pr_name" type="text" name="name" x-model="form.name" required placeholder="e.g. Front Counter Receipt Printer" class="sb-input" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="pr_type" class="sb-label">Printer Type <span class="text-rose-500">*</span></label>
                        <select id="pr_type" name="printer_type" x-model="form.printer_type" class="sb-select">
                            <option value="receipt">Receipt Printer</option>
                            <option value="kitchen">Kitchen Printer</option>
                            <option value="general">General Printer</option>
                        </select>
                    </div>
                    <div>
                        <label for="pr_purpose" class="sb-label">Printing Purpose <span class="text-rose-500">*</span></label>
                        <select id="pr_purpose" name="printing_purpose" x-model="form.printing_purpose" class="sb-select">
                            <option value="both">Both (Receipts &amp; Tickets)</option>
                            <option value="customer_receipts">Customer Receipts Only</option>
                            <option value="kitchen_tickets">Kitchen Tickets Only</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="pr_conn" class="sb-label">Connection Type <span class="text-rose-500">*</span></label>
                        <select id="pr_conn" name="connection_type" x-model="form.connection_type" class="sb-select">
                            <option value="network">Wi-Fi / Network (ESC/POS)</option>
                            <option value="usb">USB Direct</option>
                            <option value="bluetooth">Bluetooth</option>
                            <option value="browser">Browser Print Engine</option>
                        </select>
                    </div>
                    <div>
                        <label for="pr_paper" class="sb-label">Paper Width <span class="text-rose-500">*</span></label>
                        <select id="pr_paper" name="paper_size" x-model="form.paper_size" class="sb-select">
                            <option value="80mm">80mm Thermal (Standard)</option>
                            <option value="58mm">58mm Mini Thermal</option>
                            <option value="a4">A4 Full Page</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3" x-show="form.connection_type === 'network'">
                    <div>
                        <label for="pr_ip" class="sb-label">IP Address</label>
                        <input id="pr_ip" type="text" name="ip_address" x-model="form.ip_address" placeholder="192.168.1.200" class="sb-input font-mono" />
                    </div>
                    <div>
                        <label for="pr_port" class="sb-label">Port</label>
                        <input id="pr_port" type="number" name="port" x-model="form.port" placeholder="9100" class="sb-input font-mono" />
                    </div>
                </div>

                <div>
                    <label for="pr_branch" class="sb-label">Branch Outlet Assignment</label>
                    <select id="pr_branch" name="branch_id" x-model="form.branch_id" class="sb-select">
                        <option value="">All Branch Outlets</option>
                        @foreach ($branches as $br)
                            <option value="{{ $br->id }}">{{ $br->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="pt-1 space-y-2.5 text-sm">
                    <label class="flex items-center gap-2.5 cursor-pointer">
                        <input type="checkbox" name="is_default" value="1" x-model="form.is_default" class="rounded border-slate-300 text-brand-500 focus:ring-brand-500" />
                        <span class="font-medium text-slate-800 dark:text-slate-200">Set as Default Business Printer</span>
                    </label>
                    <label class="flex items-center gap-2.5 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="rounded border-slate-300 text-brand-500 focus:ring-brand-500" />
                        <span class="font-medium text-slate-800 dark:text-slate-200">Printer Active</span>
                    </label>
                </div>

                <div class="pt-4 border-t border-slate-100 dark:border-slate-700 flex justify-end gap-2.5">
                    <button type="button" @click="modalOpen = false" class="sb-btn-secondary">Cancel</button>
                    <button type="submit" class="sb-btn-primary">
                        <span x-text="editMode ? 'Save Changes' : 'Register Printer'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
</x-business-layout>
