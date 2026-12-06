@php
    $itemLabel = $terminology['item_singular'] ?? 'Product';
    $defaultType = old('product_type', $defaultProductType ?? 'food');
    $showBarcode = (bool) ($features['barcode'] ?? false);
    $showBrand = (bool) ($features['brands'] ?? false);
    $showExpiry = (bool) ($features['expiry_tracking'] ?? false);
    $showDuration = (bool) ($features['service_bookings'] ?? false);
    $showMatrix = (bool) ($features['variant_matrix'] ?? false);
@endphp

<x-business-layout :title="'Add ' . $itemLabel" :heading="'Add New ' . $itemLabel . ' · ' . ($categoryMeta['name_en'] ?? 'Business')">
<div class="max-w-4xl space-y-6">
    <x-breadcrumbs :items="[
        ['label' => 'Dashboard', 'url' => route('business.dashboard')],
        ['label' => $terminology['catalog'] ?? 'Products', 'url' => route('business.products.index')],
        ['label' => 'Add ' . $itemLabel],
    ]" />

    <div class="sb-card p-6 sm:p-8"
         x-data="{
             trackInventory: {{ old('track_inventory', ($showBarcode || $showExpiry) ? 'true' : 'false') ? 'true' : 'false' }},
             productType: '{{ $defaultType }}',
             imagePreview: @js(old('primary_image_url', '')),
             selectedFileName: '',
             basePrice: {{ (float) old('base_price', 0) }},
             discountPrice: {{ old('discount_price') !== null && old('discount_price') !== '' ? (float) old('discount_price') : 'null' }},
             costPrice: {{ (float) old('cost_price', 0) }},
             variants: [],
             clearImage() {
                 this.imagePreview = '';
                 this.selectedFileName = '';
                 if (this.$refs.imageFileInput) this.$refs.imageFileInput.value = '';
                 if (this.$refs.imageUrlInput) this.$refs.imageUrlInput.value = '';
             },
             get marginPercent() {
                 const sell = (this.discountPrice && this.discountPrice > 0 && this.discountPrice < this.basePrice) ? this.discountPrice : this.basePrice;
                 if (!sell || sell <= 0 || !this.costPrice || this.costPrice <= 0) return null;
                 return Math.round(((sell - this.costPrice) / sell) * 100);
             }
         }">
        <form method="POST" action="{{ route('business.products.store') }}" enctype="multipart/form-data" class="space-y-8">
            @csrf

            <!-- Section 1: Basic Info -->
            <div>
                <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-4 pb-2.5 border-b border-slate-100 dark:border-slate-700/70">1. {{ $itemLabel }} Identity</h3>
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="prod_name_en" class="sb-label">{{ $itemLabel }} Name (English) <span class="text-rose-500">*</span></label>
                        <input id="prod_name_en" type="text" name="name_en" value="{{ old('name_en') }}" required autofocus
                               placeholder="e.g. Traditional Fish Amok, Iced Latte, Haircut, Cotton Tee..."
                               class="sb-input">
                        <x-input-error :messages="$errors->get('name_en')" />
                    </div>

                    <div>
                        <label for="prod_name_km" class="sb-label">{{ $itemLabel }} Name (Khmer) - <span class="font-khmer">ឈ្មោះជាភាសាខ្មែរ</span></label>
                        <input id="prod_name_km" type="text" name="name_km" value="{{ old('name_km') }}"
                               placeholder="ឧ. អាម៉ុកត្រីបុរាណ, កាហ្វេទឹកកក..."
                               class="sb-input font-khmer">
                        <x-input-error :messages="$errors->get('name_km')" />
                    </div>

                    <div>
                        <label for="prod_category" class="sb-label">Category <span class="text-rose-500">*</span></label>
                        <select id="prod_category" name="category_id" required class="sb-select">
                            <option value="">Select Category</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id') === $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name_en }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('category_id')" />
                    </div>

                    <div>
                        <label for="prod_type" class="sb-label">Item Type <span class="text-rose-500">*</span></label>
                        <select id="prod_type" name="product_type" x-model="productType" required class="sb-select">
                            <option value="food" {{ $defaultType === 'food' ? 'selected' : '' }}>Food &amp; Dining</option>
                            <option value="beverage" {{ $defaultType === 'beverage' ? 'selected' : '' }}>Beverage &amp; Drinks</option>
                            <option value="retail" {{ $defaultType === 'retail' ? 'selected' : '' }}>Retail Product</option>
                            <option value="service" {{ $defaultType === 'service' ? 'selected' : '' }}>Service / Appointment</option>
                            <option value="standard" {{ $defaultType === 'standard' ? 'selected' : '' }}>General Standard Item</option>
                        </select>
                        <x-input-error :messages="$errors->get('product_type')" />
                    </div>

                    <div>
                        <label for="prod_sku" class="sb-label">SKU / Item Code</label>
                        <input id="prod_sku" type="text" name="sku" value="{{ old('sku') }}" placeholder="e.g. SKU-001"
                               class="sb-input font-mono">
                        <x-input-error :messages="$errors->get('sku')" />
                    </div>

                    @if ($showBarcode)
                        <div>
                            <label for="prod_barcode" class="sb-label">Barcode (EAN / UPC)</label>
                            <input id="prod_barcode" type="text" name="barcode" value="{{ old('barcode') }}" placeholder="Scan or enter barcode..."
                                   class="sb-input font-mono">
                            <x-input-error :messages="$errors->get('barcode')" />
                        </div>
                    @endif

                    @if ($showBrand)
                        <div>
                            <label for="prod_brand" class="sb-label">Brand / Manufacturer</label>
                            <input id="prod_brand" type="text" name="brand" value="{{ old('brand') }}" placeholder="e.g. Nike, L'Oreal, Coca-Cola..."
                                   class="sb-input">
                            <x-input-error :messages="$errors->get('brand')" />
                        </div>
                    @endif

                    @if ($showExpiry)
                        <div>
                            <label for="prod_batch" class="sb-label">Batch / Lot Number</label>
                            <input id="prod_batch" type="text" name="batch_number" value="{{ old('batch_number') }}" placeholder="e.g. LOT-2026-11"
                                   class="sb-input font-mono">
                            <x-input-error :messages="$errors->get('batch_number')" />
                        </div>

                        <div>
                            <label for="prod_expiry" class="sb-label">Expiry Date</label>
                            <input id="prod_expiry" type="date" name="expiry_date" value="{{ old('expiry_date') }}"
                                   class="sb-input">
                            <x-input-error :messages="$errors->get('expiry_date')" />
                        </div>
                    @endif

                    @if ($showDuration)
                        <div>
                            <label for="prod_duration" class="sb-label">Service Duration (Minutes)</label>
                            <input id="prod_duration" type="number" min="5" max="1440" step="5" name="duration_minutes" value="{{ old('duration_minutes', 60) }}"
                                   class="sb-input">
                            <x-input-error :messages="$errors->get('duration_minutes')" />
                        </div>
                    @endif

                    <div class="sm:col-span-2 p-4 rounded-2xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-700/70 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="prod_image" class="sb-label">Upload Image File (Optional)</label>
                                <input id="prod_image" x-ref="imageFileInput" type="file" name="image" accept="image/png,image/jpeg,image/webp,image/gif"
                                       @change="if ($event.target.files[0]) { selectedFileName = $event.target.files[0].name; imagePreview = URL.createObjectURL($event.target.files[0]); }"
                                       class="block w-full text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-brand-500 file:text-white hover:file:bg-brand-600 cursor-pointer">
                                <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">JPG, PNG, WEBP, or GIF (max 5 MB).</p>
                                <x-input-error :messages="$errors->get('image')" />
                            </div>

                            <div>
                                <label for="prod_image_url" class="sb-label">Or Paste Image URL</label>
                                <input id="prod_image_url" x-ref="imageUrlInput" type="text" inputmode="url" name="primary_image_url" value="{{ old('primary_image_url') }}"
                                       @input="imagePreview = $event.target.value; selectedFileName = ''"
                                       placeholder="https://... or paste browser image (data:image/...)"
                                       class="sb-input">
                                <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">Supports image URLs (https://...) or copied image data.</p>
                                <x-input-error :messages="$errors->get('primary_image_url')" />
                            </div>
                        </div>

                        <template x-if="imagePreview">
                            <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                                <div class="flex items-center gap-3 min-w-0">
                                    <img :src="imagePreview" alt="Item preview" class="w-16 h-16 rounded-xl object-cover shrink-0 border border-slate-200 dark:border-slate-700">
                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold text-slate-800 dark:text-white truncate" x-text="selectedFileName || 'Image preview ready'"></p>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Displayed on storefront &amp; Touch POS</p>
                                    </div>
                                </div>
                                <button type="button" @click="clearImage()" class="text-xs font-semibold text-rose-600 hover:text-rose-700 px-2.5 py-1 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-950/30 transition shrink-0">
                                    Clear
                                </button>
                            </div>
                        </template>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="prod_desc_en" class="sb-label">Description (English)</label>
                        <textarea id="prod_desc_en" name="description_en" rows="2" placeholder="Tell customers about this product's ingredients, taste, or materials..."
                                  class="sb-textarea">{{ old('description_en') }}</textarea>
                        <x-input-error :messages="$errors->get('description_en')" />
                    </div>

                    <div class="sm:col-span-2">
                        <label for="prod_desc_km" class="sb-label">Description (Khmer) - <span class="font-khmer">ការពិពណ៌នាជាភាសាខ្មែរ</span></label>
                        <textarea id="prod_desc_km" name="description_km" rows="2" placeholder="ពណ៌នាអំពីរសជាតិ គ្រឿងផ្សំ ឬលក្ខណៈពិសេស..."
                                  class="sb-textarea font-khmer">{{ old('description_km') }}</textarea>
                        <x-input-error :messages="$errors->get('description_km')" />
                    </div>
                </div>
            </div>

            <!-- Section 2: Pricing & Finance -->
            <div>
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4 pb-2.5 border-b border-slate-100 dark:border-slate-700/70">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">2. Pricing</h3>
                    <span x-show="marginPercent !== null" x-cloak class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30">
                        Est. Margin: <span x-text="marginPercent + '%'"></span>
                    </span>
                </div>
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                    <div>
                        <label for="prod_base_price" class="sb-label">Base Selling Price (USD) <span class="text-rose-500">*</span></label>
                        <input id="prod_base_price" type="number" step="0.01" min="0" name="base_price" value="{{ old('base_price', '0.00') }}" x-model.number="basePrice" required
                               class="sb-input font-mono">
                        <x-input-error :messages="$errors->get('base_price')" />
                    </div>

                    <div>
                        <label for="prod_discount_price" class="sb-label">Discount Price (Optional)</label>
                        <input id="prod_discount_price" type="number" step="0.01" min="0" name="discount_price" value="{{ old('discount_price') }}" x-model.number="discountPrice"
                               placeholder="Special promotional price"
                               class="sb-input font-mono">
                        <x-input-error :messages="$errors->get('discount_price')" />
                    </div>

                    <div>
                        <label for="prod_cost_price" class="sb-label">Cost Price (COGS)</label>
                        <input id="prod_cost_price" type="number" step="0.01" min="0" name="cost_price" value="{{ old('cost_price', '0.00') }}" x-model.number="costPrice"
                               class="sb-input font-mono">
                        <x-input-error :messages="$errors->get('cost_price')" />
                    </div>
                </div>
            </div>

            <!-- Section 3: Inventory Control -->
            <div>
                <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-4 pb-2.5 border-b border-slate-100 dark:border-slate-700/70">3. Stock &amp; Inventory</h3>
                <div class="space-y-4">
                    <label class="flex items-center gap-2.5 text-sm cursor-pointer">
                        <input type="checkbox" name="track_inventory" value="1" x-model="trackInventory" class="rounded border-slate-300 text-brand-500 focus:ring-brand-500">
                        <span class="font-medium text-slate-800 dark:text-slate-200">Track finished item inventory for this product</span>
                    </label>

                    <div x-show="trackInventory" x-transition x-cloak class="grid grid-cols-1 sm:grid-cols-3 gap-5 pt-2">
                        <div>
                            <label for="prod_stock_qty" class="sb-label">Current Stock</label>
                            <input id="prod_stock_qty" type="number" step="0.01" name="stock_quantity" value="{{ old('stock_quantity', '0.00') }}"
                                   class="sb-input font-mono">
                            <x-input-error :messages="$errors->get('stock_quantity')" />
                        </div>

                        <div>
                            <label for="prod_low_stock" class="sb-label">Low Stock Threshold</label>
                            <input id="prod_low_stock" type="number" step="0.01" name="low_stock_threshold" value="{{ old('low_stock_threshold', '5.00') }}"
                                   class="sb-input font-mono">
                            <x-input-error :messages="$errors->get('low_stock_threshold')" />
                        </div>

                        <div>
                            <label for="prod_unit" class="sb-label">Unit</label>
                            <input id="prod_unit" type="text" name="unit" value="{{ old('unit', 'item') }}" placeholder="item, plate, cup, kg..."
                                   class="sb-input">
                            <x-input-error :messages="$errors->get('unit')" />
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section 4: Variants & Matrix -->
            <div>
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4 pb-2.5 border-b border-slate-100 dark:border-slate-700/70">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                        {{ $showMatrix ? '4. Size, Color / Shade & Variant Stock Matrix' : '4. Product Variants (Sizes / Options)' }}
                    </h3>
                    <button type="button" @click="variants.push({ name_en: '', name_km: '', size: '', color: '', shade: '', barcode: '', stock_quantity: '0', price_adjustment: '0.00' })"
                            class="inline-flex items-center gap-1 text-xs font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400 px-3 py-1.5 rounded-xl bg-brand-50 dark:bg-brand-500/15 hover:bg-brand-100 transition">
                        <x-icon name="plus" size="xs" />
                        <span>Add Variant Option</span>
                    </button>
                </div>

                <template x-for="(variant, index) in variants" :key="index">
                    <div class="grid grid-cols-1 sm:grid-cols-6 gap-3 mb-3 p-3.5 bg-slate-50 dark:bg-slate-900/50 rounded-2xl border border-slate-200/80 dark:border-slate-700">
                        <div class="sm:col-span-2">
                            <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1">Option Name (EN) *</label>
                            <input type="text" :name="'variants[' + index + '][name_en]'" x-model="variant.name_en" required
                                   placeholder="{{ $showMatrix ? 'Label e.g. M / Ivory' : 'e.g. Regular, Large, XL' }}"
                                   class="sb-input py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1 font-khmer">ឈ្មោះខ្មែរ</label>
                            <input type="text" :name="'variants[' + index + '][name_km]'" x-model="variant.name_km"
                                   placeholder="ឈ្មោះខ្មែរ (ឧ. ធំ)"
                                   class="sb-input py-2 text-xs font-khmer">
                        </div>
                        @if ($showMatrix)
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1">Size</label>
                                <input type="text" :name="'variants[' + index + '][size]'" x-model="variant.size"
                                       placeholder="S / M / L"
                                       class="sb-input py-2 text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1">Color / Shade</label>
                                <input type="text" :name="'variants[' + index + '][color]'" x-model="variant.color"
                                       placeholder="Color / Shade"
                                       class="sb-input py-2 text-xs">
                            </div>
                        @endif
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1">Price Adj (+/- $)</label>
                            <input type="number" step="0.01" :name="'variants[' + index + '][price_adjustment]'" x-model="variant.price_adjustment" required
                                   placeholder="0.00"
                                   class="sb-input py-2 text-xs font-mono">
                        </div>
                        @if ($showMatrix || $showBarcode)
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1">Stock Qty</label>
                                <input type="number" step="1" :name="'variants[' + index + '][stock_quantity]'" x-model="variant.stock_quantity"
                                       placeholder="0"
                                       class="sb-input py-2 text-xs font-mono">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1">Variant Barcode</label>
                                <input type="text" :name="'variants[' + index + '][barcode]'" x-model="variant.barcode"
                                       placeholder="Scan barcode"
                                       class="sb-input py-2 text-xs font-mono">
                            </div>
                        @endif
                        <div class="flex items-end justify-end pb-1">
                            <button type="button" @click="variants.splice(index, 1)" class="inline-flex items-center gap-1 text-xs font-semibold text-rose-600 hover:text-rose-700 px-2 py-1 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-950/30 transition">
                                <x-icon name="trash-2" size="xs" />
                                <span>Remove</span>
                            </button>
                        </div>
                    </div>
                </template>
                <p x-show="variants.length === 0" class="text-xs text-slate-500 dark:text-slate-400">No variants configured. Click "Add Variant Option" if this item has sizes, colors, shades, or options.</p>
            </div>

            <!-- Section 5: Available Add-ons -->
            @if ($addons->count() > 0)
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-4 pb-2.5 border-b border-slate-100 dark:border-slate-700/70">5. Available Add-ons</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                        @foreach ($addons as $addon)
                            <label class="flex items-center gap-3 text-xs p-3 border border-slate-200 dark:border-slate-700 rounded-xl bg-slate-50/70 dark:bg-slate-900/50 cursor-pointer hover:border-brand-300 transition">
                                <input type="checkbox" name="addons[]" value="{{ $addon->id }}" class="rounded border-slate-300 text-brand-500 focus:ring-brand-500">
                                <div>
                                    <p class="font-semibold text-slate-900 dark:text-white">{{ $addon->name_en }}</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 font-mono">+${{ number_format($addon->price, 2) }}</p>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Visibility & Status -->
            <div class="pt-4 border-t border-slate-100 dark:border-slate-700/70 flex flex-wrap items-center gap-6 text-sm">
                <label class="flex items-center gap-2.5 cursor-pointer">
                    <input type="checkbox" name="is_available" value="1" checked class="rounded border-slate-300 text-brand-500 focus:ring-brand-500">
                    <span class="font-medium text-slate-800 dark:text-slate-200">Available to Order</span>
                </label>

                <label class="flex items-center gap-2.5 cursor-pointer">
                    <input type="checkbox" name="is_featured" value="1" class="rounded border-slate-300 text-brand-500 focus:ring-brand-500">
                    <span class="font-semibold text-brand-600 dark:text-brand-400">Show in Featured Section</span>
                </label>
            </div>

            <div class="flex items-center justify-end gap-3 pt-5 border-t border-slate-100 dark:border-slate-700/70">
                <a href="{{ route('business.products.index') }}" class="sb-btn-secondary">Cancel</a>
                <button type="submit" class="sb-btn-primary">
                    <x-icon name="check" size="sm" />
                    <span>Create Product</span>
                </button>
            </div>
        </form>
    </div>
</div>
</x-business-layout>
