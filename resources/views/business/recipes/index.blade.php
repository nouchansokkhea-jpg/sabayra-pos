<x-business-layout title="Recipes & Ingredients" heading="Recipes & Ingredient Yields">
<div class="space-y-6" x-data="{ addModal: false }" @keydown.escape.window="addModal = false">
    <x-page-header
        title="Recipe Formulas & Auto-Stock Deduction"
        description="Link menu dishes to raw inventory items so ingredients deduct automatically as orders complete."
    >
        <x-slot:actions>
            <button type="button" @click="addModal = true" class="sb-btn-primary">
                <x-icon name="plus" size="sm" />
                <span>Create Recipe Formula</span>
            </button>
        </x-slot:actions>
    </x-page-header>

    @if ($recipes->isEmpty())
        <x-empty-state
            icon="layers"
            title="No recipes linked yet"
            description="Create a bill-of-materials formula linking menu dishes to raw stock items for automatic usage tracking."
        >
            <button type="button" @click="addModal = true" class="sb-btn-primary">
                <x-icon name="plus" size="sm" />
                <span>Create First Recipe</span>
            </button>
        </x-empty-state>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($recipes as $rec)
                <div class="sb-card p-5 space-y-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white truncate">{{ $rec->product ? $rec->product->name_en : 'Product' }}</h4>
                        <span class="text-[11px] font-mono font-semibold px-2.5 py-0.5 rounded-full bg-slate-100 dark:bg-slate-900 text-slate-600 dark:text-slate-300 shrink-0">
                            Yield: {{ (int) $rec->yield_quantity }} portion
                        </span>
                    </div>

                    <div class="text-xs space-y-1.5 pt-2.5 border-t border-slate-100 dark:border-slate-700/70">
                        <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider block">Ingredients Deducted</span>
                        @foreach ($rec->items as $it)
                            <div class="flex items-center justify-between text-slate-700 dark:text-slate-200">
                                <span>{{ $it->inventoryItem ? $it->inventoryItem->name_en : 'Ingredient' }}</span>
                                <span class="font-mono font-bold">{{ (float) $it->quantity }} {{ $it->unit }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="pt-3 border-t border-slate-100 dark:border-slate-700/70 flex justify-end">
                        <form method="POST" action="{{ route('business.recipes.destroy', $rec) }}"
                              onsubmit="return confirm(@js('Remove this ingredient deduction formula?'))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center gap-1 text-xs font-semibold text-rose-600 hover:text-rose-700 dark:text-rose-400">
                                <x-icon name="trash-2" size="xs" />
                                <span>Delete Formula</span>
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Add Recipe Modal -->
    <div x-show="addModal" x-cloak role="dialog" aria-modal="true" aria-label="Create Recipe Formula"
         class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center bg-slate-950/75 backdrop-blur-xs p-3 sm:p-4">
        <div @click.outside="addModal = false" class="bg-white dark:bg-slate-800 rounded-3xl max-w-lg w-full max-h-[92dvh] overflow-y-auto p-6 border border-slate-200 dark:border-slate-700 shadow-2xl">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-700">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Create Recipe Formula</h3>
                <button type="button" @click="addModal = false" aria-label="Close modal" class="p-1 text-slate-400 hover:text-slate-700 dark:hover:text-white">
                    <x-icon name="x" size="md" />
                </button>
            </div>

            <form method="POST" action="{{ route('business.recipes.store') }}" class="mt-4 space-y-4" x-data="{
                items: [{ inventory_item_id: '', quantity: '1', unit: 'g' }]
            }">
                @csrf
                <div>
                    <label for="rec_prod" class="sb-label">Select Menu Product <span class="text-rose-500">*</span></label>
                    <select id="rec_prod" name="product_id" required class="sb-select">
                        @foreach ($products as $p)
                            <option value="{{ $p->id }}">{{ $p->name_en }} ({{ $p->category ? $p->category->name_en : 'General' }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="rec_yield" class="sb-label">Portion Yield <span class="text-rose-500">*</span></label>
                    <input id="rec_yield" type="number" step="0.1" min="0.1" name="yield_quantity" value="1.0" required class="sb-input font-mono font-bold" />
                </div>

                <div class="pt-1 space-y-2">
                    <span class="sb-label">Ingredients Formula</span>
                    <template x-for="(it, idx) in items" :key="idx">
                        <div class="flex items-center gap-2">
                            <select :name="'items[' + idx + '][inventory_item_id]'" x-model="it.inventory_item_id" required class="sb-select py-2 text-xs flex-1">
                                <option value="">Select Raw Item</option>
                                @foreach ($inventoryItems as $inv)
                                    <option value="{{ $inv->id }}">{{ $inv->name_en }} ({{ $inv->unit }})</option>
                                @endforeach
                            </select>
                            <input type="number" step="0.001" min="0.001" :name="'items[' + idx + '][quantity]'" x-model="it.quantity" placeholder="Qty" required class="sb-input py-2 text-xs w-24 font-mono font-bold" />
                            <input type="text" :name="'items[' + idx + '][unit]'" x-model="it.unit" placeholder="Unit" required class="sb-input py-2 text-xs w-20" />
                            <button type="button" @click="items.splice(idx, 1)" x-show="items.length > 1" aria-label="Remove ingredient" class="text-rose-500 hover:text-rose-700 p-1">
                                <x-icon name="trash-2" size="xs" />
                            </button>
                        </div>
                    </template>
                    <button type="button" @click="items.push({ inventory_item_id: '', quantity: '1', unit: 'g' })" class="text-xs font-semibold text-brand-600 dark:text-brand-400 hover:underline inline-flex items-center gap-1 pt-1">
                        <x-icon name="plus" size="xs" />
                        <span>Add Another Ingredient</span>
                    </button>
                </div>

                <div class="pt-4 border-t border-slate-100 dark:border-slate-700 flex justify-end gap-2.5">
                    <button type="button" @click="addModal = false" class="sb-btn-secondary">Cancel</button>
                    <button type="submit" class="sb-btn-primary">Save Recipe</button>
                </div>
            </form>
        </div>
    </div>
</div>
</x-business-layout>
