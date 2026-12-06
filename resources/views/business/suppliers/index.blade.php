<x-business-layout title="Suppliers & POs" heading="Suppliers & Purchase Orders">
<div class="space-y-6" x-data="{ addSup: false, addPo: false }" @keydown.escape.window="addSup = false; addPo = false">
    <x-page-header
        title="Vendor Directory & Procurement"
        description="Manage supplier contacts, wholesale costs, and incoming stock purchase orders."
    >
        <x-slot:actions>
            <button type="button" @click="addSup = true" class="sb-btn-secondary">
                <x-icon name="plus" size="sm" />
                <span>Register Supplier</span>
            </button>
            <button type="button" @click="addPo = true" class="sb-btn-primary">
                <x-icon name="truck" size="sm" />
                <span>New Purchase Order</span>
            </button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Suppliers Directory -->
        <x-card :title="'Registered Suppliers (' . $suppliers->count() . ')'">
            @if ($suppliers->isEmpty())
                <x-empty-state
                    icon="users"
                    title="No suppliers registered"
                    description="Register your wholesale vendors so you can raise purchase orders and track unit costs."
                >
                    <button type="button" @click="addSup = true" class="sb-btn-secondary">Register First Supplier</button>
                </x-empty-state>
            @else
                <div class="space-y-3">
                    @foreach ($suppliers as $sup)
                        <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-700/70 text-xs space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-sm text-slate-900 dark:text-white">{{ $sup->name }}</span>
                                <span class="text-slate-500 dark:text-slate-400 font-mono">{{ $sup->phone }}</span>
                            </div>
                            <p class="text-slate-600 dark:text-slate-300">
                                {{ $sup->contact_person ? 'Contact: ' . $sup->contact_person : 'Vendor' }} &middot; {{ $sup->address ?: 'Phnom Penh' }}
                            </p>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>

        <!-- Purchase Orders History -->
        <x-card :title="'Recent Purchase Orders (' . $purchaseOrders->count() . ')'">
            @if ($purchaseOrders->isEmpty())
                <x-empty-state
                    icon="truck"
                    title="No purchase orders created yet"
                    description="Create a purchase order to replenish inventory items and automatically record stock-in receipts."
                >
                    <button type="button" @click="addPo = true" class="sb-btn-primary">Create First PO</button>
                </x-empty-state>
            @else
                <div class="space-y-3">
                    @foreach ($purchaseOrders as $po)
                        <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-700/70 text-xs space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono font-bold text-sm text-slate-900 dark:text-white">{{ $po->po_number }}</span>
                                <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full uppercase {{ $po->status === 'received' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300' : 'bg-amber-50 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300' }}">
                                    {{ $po->status }}
                                </span>
                            </div>
                            <p class="text-slate-600 dark:text-slate-300">
                                Supplier: <strong class="text-slate-900 dark:text-white">{{ $po->supplier ? $po->supplier->name : 'Supplier' }}</strong> &middot;
                                Total: <strong class="font-mono text-emerald-600 dark:text-emerald-400">${{ number_format($po->total_cost, 2) }}</strong>
                            </p>

                            @if ($po->status !== 'received')
                                <form method="POST" action="{{ route('business.suppliers.po.status', $po) }}" class="pt-1">
                                    @csrf
                                    <input type="hidden" name="status" value="received" />
                                    <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-semibold transition">
                                        <x-icon name="check" size="xs" />
                                        <span>Mark Goods Received &amp; Stock In</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>
    </div>

    <!-- Modal: Register Supplier -->
    <div x-show="addSup" x-cloak role="dialog" aria-modal="true" aria-label="Register Supplier"
         class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center bg-slate-950/75 backdrop-blur-xs p-3 sm:p-4">
        <div @click.outside="addSup = false" class="bg-white dark:bg-slate-800 rounded-3xl max-w-sm w-full p-6 border border-slate-200 dark:border-slate-700 shadow-2xl">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-700">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Register Supplier</h3>
                <button type="button" @click="addSup = false" aria-label="Close modal" class="p-1 text-slate-400 hover:text-slate-700 dark:hover:text-white rounded-lg">
                    <x-icon name="x" size="md" />
                </button>
            </div>
            <form method="POST" action="{{ route('business.suppliers.store') }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label for="sup_name" class="sb-label">Company / Vendor Name <span class="text-rose-500">*</span></label>
                    <input id="sup_name" type="text" name="name" required class="sb-input" />
                    <x-input-error :messages="$errors->get('name')" />
                </div>
                <div>
                    <label for="sup_contact" class="sb-label">Contact Person</label>
                    <input id="sup_contact" type="text" name="contact_person" class="sb-input" />
                </div>
                <div>
                    <label for="sup_phone" class="sb-label">Phone</label>
                    <input id="sup_phone" type="tel" name="phone" placeholder="012 888 999" class="sb-input font-mono" />
                </div>
                <div>
                    <label for="sup_addr" class="sb-label">Address</label>
                    <input id="sup_addr" type="text" name="address" placeholder="Phnom Penh..." class="sb-input" />
                </div>
                <div class="pt-3 border-t border-slate-100 dark:border-slate-700 flex justify-end gap-2.5">
                    <button type="button" @click="addSup = false" class="sb-btn-secondary">Cancel</button>
                    <button type="submit" class="sb-btn-primary">Register</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Create Purchase Order -->
    <div x-show="addPo" x-cloak role="dialog" aria-modal="true" aria-label="Create Purchase Order"
         class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center bg-slate-950/75 backdrop-blur-xs p-3 sm:p-4">
        <div @click.outside="addPo = false"
             class="bg-white dark:bg-slate-800 rounded-3xl max-w-lg w-full max-h-[92dvh] overflow-y-auto p-6 border border-slate-200 dark:border-slate-700 shadow-2xl"
             x-data="{
                 poItems: [{ inventory_item_id: '', quantity: 10, unit_cost: 1.00 }],
                 get poTotal() {
                     return this.poItems.reduce((sum, i) => sum + (Number(i.quantity || 0) * Number(i.unit_cost || 0)), 0);
                 }
             }">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-700">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">New Purchase Order</h3>
                <button type="button" @click="addPo = false" aria-label="Close modal" class="p-1 text-slate-400 hover:text-slate-700 dark:hover:text-white rounded-lg">
                    <x-icon name="x" size="md" />
                </button>
            </div>

            @if ($suppliers->isEmpty() || $inventoryItems->isEmpty())
                <div class="py-6 space-y-3 text-xs text-slate-600 dark:text-slate-300">
                    <x-alert type="warning">
                        Please register at least one supplier and one raw inventory item before raising a purchase order.
                    </x-alert>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="addPo = false" class="sb-btn-secondary">Close</button>
                        @if ($suppliers->isEmpty())
                            <button type="button" @click="addPo = false; addSup = true" class="sb-btn-primary">Register Supplier</button>
                        @else
                            <a href="{{ route('business.inventory.index') }}" class="sb-btn-primary">Go to Inventory</a>
                        @endif
                    </div>
                </div>
            @else
                <form method="POST" action="{{ route('business.suppliers.po.store') }}" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label for="po_supplier" class="sb-label">Supplier <span class="text-rose-500">*</span></label>
                        <select id="po_supplier" name="supplier_id" required class="sb-select">
                            <option value="">Select Supplier...</option>
                            @foreach ($suppliers as $sup)
                                <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <span class="sb-label">Line Items</span>
                        <template x-for="(item, idx) in poItems" :key="idx">
                            <div class="grid grid-cols-12 gap-2 mb-2.5 items-end">
                                <div class="col-span-12 sm:col-span-6">
                                    <select :name="'items[' + idx + '][inventory_item_id]'" x-model="item.inventory_item_id" required class="sb-select py-2 text-xs">
                                        <option value="">Select Inventory Item...</option>
                                        @foreach ($inventoryItems as $inv)
                                            <option value="{{ $inv->id }}">{{ $inv->name_en }} ({{ $inv->unit }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-span-5 sm:col-span-2">
                                    <input type="number" step="0.01" min="0.01" :name="'items[' + idx + '][quantity]'" x-model.number="item.quantity" placeholder="Qty" required class="sb-input py-2 text-xs font-mono" />
                                </div>
                                <div class="col-span-5 sm:col-span-3">
                                    <input type="number" step="0.01" min="0" :name="'items[' + idx + '][unit_cost]'" x-model.number="item.unit_cost" placeholder="Cost $" required class="sb-input py-2 text-xs font-mono" />
                                </div>
                                <div class="col-span-2 sm:col-span-1 text-right">
                                    <button type="button" @click="poItems.splice(idx, 1)" x-show="poItems.length > 1" aria-label="Remove line" class="p-2 text-rose-500 hover:bg-rose-50 rounded-lg">
                                        <x-icon name="x" size="sm" />
                                    </button>
                                </div>
                            </div>
                        </template>
                        <button type="button" @click="poItems.push({ inventory_item_id: '', quantity: 10, unit_cost: 1.00 })" class="inline-flex items-center gap-1 text-xs font-semibold text-brand-600 dark:text-brand-400">
                            <x-icon name="plus" size="xs" />
                            <span>Add Line Item</span>
                        </button>
                    </div>

                    <div>
                        <label for="po_notes" class="sb-label">Order Notes (Optional)</label>
                        <input id="po_notes" type="text" name="notes" placeholder="Delivery schedule or invoice ref..." class="sb-input" />
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 flex items-center justify-between text-sm">
                        <span class="font-semibold text-slate-600 dark:text-slate-300">Estimated Total</span>
                        <span class="font-mono font-extrabold text-emerald-600 dark:text-emerald-400" x-text="'$' + poTotal.toFixed(2)"></span>
                    </div>

                    <div class="pt-3 border-t border-slate-100 dark:border-slate-700 flex justify-end gap-2.5">
                        <button type="button" @click="addPo = false" class="sb-btn-secondary">Cancel</button>
                        <button type="submit" class="sb-btn-primary">Submit Purchase Order</button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>
</x-business-layout>
