<x-business-layout title="Edit Category" :heading="'Edit Category: ' . $category->name_en">
<div class="max-w-2xl mx-auto space-y-6">

    <x-breadcrumbs :items="[
        ['label' => 'Dashboard', 'url' => route('business.dashboard')],
        ['label' => 'Categories', 'url' => route('business.categories.index')],
        ['label' => $category->name_en],
    ]" />

    <div class="p-6 sm:p-8 bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700/70 rounded-2xl shadow-card"
         x-data="{ imagePreview: @js(old('image_url', $category->image_url ?? '')), pickedFile: '' }">
        <form method="POST" action="{{ route('business.categories.update', $category) }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <div>
                <x-input-label for="cat_name_en">Category Name (English) <span class="text-rose-500">*</span></x-input-label>
                <x-text-input id="cat_name_en" type="text" name="name_en" :value="old('name_en', $category->name_en)" required
                              :error="$errors->has('name_en')" />
                <x-input-error :messages="$errors->get('name_en')" />
            </div>

            <div>
                <x-input-label for="cat_name_km">Category Name (Khmer) - <span class="font-khmer">ឈ្មោះជាភាសាខ្មែរ</span></x-input-label>
                <x-text-input id="cat_name_km" type="text" name="name_km" :value="old('name_km', $category->name_km)"
                              :error="$errors->has('name_km')"
                              class="font-khmer" />
                <x-input-error :messages="$errors->get('name_km')" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="cat_slug">Slug <span class="text-rose-500">*</span></x-input-label>
                    <x-text-input id="cat_slug" type="text" name="slug" :value="old('slug', $category->slug)" required
                                  :error="$errors->has('slug')"
                                  class="font-mono" />
                    <x-input-error :messages="$errors->get('slug')" />
                </div>

                <div>
                    <x-input-label for="cat_sort_order">Sort Order</x-input-label>
                    <x-text-input id="cat_sort_order" type="number" name="sort_order" :value="old('sort_order', $category->sort_order)"
                                  :error="$errors->has('sort_order')" />
                    <x-input-error :messages="$errors->get('sort_order')" />
                </div>
            </div>

            <div class="space-y-4 pt-2 border-t border-slate-100 dark:border-slate-700/70">
                <div>
                    <x-input-label for="cat_image">Upload New Category Image (optional)</x-input-label>
                    <input id="cat_image" type="file" name="image" accept="image/png,image/jpeg,image/webp,image/gif"
                           @change="if ($event.target.files[0]) { pickedFile = $event.target.files[0].name; imagePreview = URL.createObjectURL($event.target.files[0]); }"
                           class="block w-full text-xs text-slate-600 dark:text-slate-300 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 dark:file:bg-brand-500/20 dark:file:text-brand-300 transition">
                    <p class="text-[11px] text-slate-400 mt-1">Uploading a new file replaces the current image (PNG, JPG, WebP, GIF up to 4MB).</p>
                    <x-input-error :messages="$errors->get('image')" />
                </div>

                <div>
                    <x-input-label for="cat_image_url">Or Image URL</x-input-label>
                    <x-text-input id="cat_image_url" type="text" inputmode="url" name="image_url" :value="old('image_url', $category->image_url)"
                                  :error="$errors->has('image_url')"
                                  @input="imagePreview = $event.target.value"
                                  placeholder="https://... or paste browser image (data:image/...)" />
                    <x-input-error :messages="$errors->get('image_url')" />
                </div>

                <template x-if="imagePreview">
                    <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700">
                        <div class="flex items-center gap-3 min-w-0">
                            <img :src="imagePreview" alt="Category preview" class="w-14 h-14 rounded-xl object-cover shrink-0 border border-slate-200 dark:border-slate-700">
                            <div class="min-w-0">
                                <span class="text-xs font-semibold text-slate-700 dark:text-slate-200 block">Current category image preview</span>
                                <span x-show="pickedFile" x-text="pickedFile" class="text-[11px] text-slate-400 truncate block"></span>
                            </div>
                        </div>
                        <button type="button"
                                @click="imagePreview = ''; pickedFile = ''; const f = document.getElementById('cat_image'); if (f) f.value = ''; const u = document.getElementById('cat_image_url'); if (u) u.value = '';"
                                class="text-xs font-semibold text-rose-600 hover:text-rose-700 dark:text-rose-400 px-2.5 py-1 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-950/30 transition shrink-0">
                            Clear
                        </button>
                    </div>
                </template>
            </div>

            <div class="pt-2">
                <label class="inline-flex items-center gap-2.5 text-sm cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" {{ $category->is_active ? 'checked' : '' }} class="rounded border-slate-300 text-brand-500 focus:ring-brand-500">
                    <span class="font-medium text-slate-700 dark:text-slate-200">Active (Visible on public storefront and Touch POS)</span>
                </label>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-700/70">
                <a href="{{ route('business.categories.index') }}" class="px-4 py-2.5 text-sm font-semibold text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white transition">Cancel</a>
                <x-primary-button type="submit">Update Category</x-primary-button>
            </div>
        </form>
    </div>

</div>
</x-business-layout>
