<x-business-layout title="Bulk Product Import" heading="Bulk Product Import">
<div class="max-w-3xl space-y-6">
    <x-page-header
        title="Bulk Product Import"
        description="Upload hundreds of menu items, barcoded retail SKUs, or groceries at once using a CSV spreadsheet."
    >
        <x-slot:actions>
            <a href="{{ route('business.products.index') }}" class="sb-btn-secondary">
                <x-icon name="arrow-left" size="sm" />
                <span>Back to Products</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <!-- Step 1: Download Template -->
    <x-card title="Step 1: Download Official CSV Template" subtitle="Contains formatted headers for bilingual names, categories, prices, SKUs, and barcodes.">
        <x-slot:headerActions>
            <a href="{{ route('business.products.import.template') }}" class="sb-btn-secondary">
                <x-icon name="download" size="sm" />
                <span>Download CSV Template</span>
            </a>
        </x-slot:headerActions>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs text-slate-600 dark:text-slate-300">
            <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/70 dark:border-slate-700/60">
                <p class="font-semibold text-slate-900 dark:text-white mb-0.5">Bilingual Support</p>
                <p>Keep UTF-8 encoding so Khmer names display properly.</p>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/70 dark:border-slate-700/60">
                <p class="font-semibold text-slate-900 dark:text-white mb-0.5">Auto-Match Categories</p>
                <p>Categories matching existing names are linked automatically.</p>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/70 dark:border-slate-700/60">
                <p class="font-semibold text-slate-900 dark:text-white mb-0.5">Barcode Ready</p>
                <p>Include EAN/UPC columns for instant POS scanner lookup.</p>
            </div>
        </div>
    </x-card>

    <!-- Step 2: Upload CSV -->
    <x-card title="Step 2: Upload Your Filled CSV File" subtitle="Maximum file size 5 MB (.csv)">
        <form method="POST" action="{{ route('business.products.import.store') }}" enctype="multipart/form-data"
              x-data="{
                  fileName: '',
                  fileSize: '',
                  dragging: false,
                  handleFiles(files) {
                      if (!files || !files.length) return;
                      const f = files[0];
                      this.fileName = f.name;
                      this.fileSize = (f.size / 1024).toFixed(1) + ' KB';
                  }
              }">
            @csrf

            <div @dragover.prevent="dragging = true"
                 @dragleave.prevent="dragging = false"
                 @drop.prevent="dragging = false; if ($event.dataTransfer.files.length) { $refs.csvInput.files = $event.dataTransfer.files; handleFiles($event.dataTransfer.files); }"
                 :class="dragging ? 'border-brand-500 bg-brand-50/70 dark:bg-brand-500/10' : 'border-slate-300 dark:border-slate-700 bg-slate-50/60 dark:bg-slate-900/40'"
                 class="p-8 border-2 border-dashed rounded-2xl text-center transition-colors">
                <div class="w-12 h-12 rounded-2xl bg-brand-500/10 text-brand-500 flex items-center justify-center mx-auto mb-3">
                    <x-icon name="file-spreadsheet" size="lg" />
                </div>

                <div class="flex flex-wrap items-center justify-center gap-1 text-sm text-slate-600 dark:text-slate-300">
                    <label for="csv_file" class="relative cursor-pointer rounded-md font-semibold text-brand-600 hover:text-brand-500 focus-within:outline-none">
                        <span>Choose a CSV file</span>
                        <input id="csv_file" x-ref="csvInput" name="csv_file" type="file" accept=".csv,text/csv" class="sr-only" required
                               @change="handleFiles($event.target.files)">
                    </label>
                    <span>or drag and drop it here</span>
                </div>
                <p class="text-xs text-slate-400 mt-1">Up to 5 MB &middot; thousands of catalog rows supported</p>

                <template x-if="fileName">
                    <div class="mt-4 inline-flex items-center gap-2.5 px-4 py-2 rounded-xl bg-white dark:bg-slate-800 border border-emerald-200 dark:border-emerald-700/60 text-xs font-semibold text-slate-800 dark:text-white shadow-2xs">
                        <x-icon name="check-circle-2" size="sm" class="text-emerald-500 shrink-0" />
                        <span x-text="fileName"></span>
                        <span class="text-slate-400 font-mono" x-text="'(' + fileSize + ')'"></span>
                    </div>
                </template>
            </div>
            <x-input-error :messages="$errors->get('csv_file')" />

            <div class="mt-6 flex justify-end">
                <button type="submit" class="sb-btn-primary">
                    <x-icon name="upload" size="sm" />
                    <span>Validate &amp; Start Bulk Import</span>
                </button>
            </div>
        </form>
    </x-card>
</div>
</x-business-layout>
