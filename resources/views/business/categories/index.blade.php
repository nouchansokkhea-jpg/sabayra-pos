<x-business-layout title="Categories" heading="Catalog Categories">
<div class="space-y-6">

    <x-page-header
        title="Catalog Categories"
        description="Organize your digital menu, POS buttons, and retail aisles into structured groups.">
        <x-slot:breadcrumbs>
            <x-breadcrumbs :items="[
                ['label' => 'Dashboard', 'url' => route('business.dashboard')],
                ['label' => 'Categories'],
            ]" />
        </x-slot:breadcrumbs>
        <x-slot:actions>
            <a href="{{ route('business.categories.create') }}"
               class="inline-flex items-center justify-center gap-2 px-4 py-2.5 min-h-[40px] bg-brand-500 hover:bg-brand-600 text-white font-semibold text-xs sm:text-sm rounded-xl shadow-xs transition">
                <x-icon name="plus" size="sm" />
                <span>Add Category</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    @if ($categories->isEmpty())
        <x-empty-state
            icon="tags"
            title="No categories created yet"
            description="Create your first category to group products on your public storefront and Touch POS.">
            <x-slot:actions>
                <a href="{{ route('business.categories.create') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 bg-brand-500 hover:bg-brand-600 text-white font-semibold text-xs sm:text-sm rounded-xl shadow-xs transition">
                    <x-icon name="plus" size="sm" />
                    <span>Create First Category</span>
                </a>
            </x-slot:actions>
        </x-empty-state>
    @else
        <!-- Mobile Card List (< 768px) -->
        <div class="md:hidden space-y-3">
            @foreach ($categories as $cat)
                <div class="p-4 bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700/70 rounded-2xl shadow-card space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            @if ($cat->image_url)
                                <img src="{{ $cat->image_url }}" alt="{{ $cat->name_en }}" class="w-11 h-11 rounded-xl object-cover shrink-0 border border-slate-200 dark:border-slate-700">
                            @else
                                <div class="w-11 h-11 rounded-xl bg-brand-500/10 text-brand-600 dark:text-brand-400 font-bold flex items-center justify-center shrink-0">
                                    {{ strtoupper(substr($cat->name_en, 0, 1)) }}
                                </div>
                            @endif
                            <div class="min-w-0">
                                <h3 class="font-bold text-sm text-slate-900 dark:text-white truncate">{{ $cat->name_en }}</h3>
                                @if ($cat->name_km)
                                    <p class="text-xs text-slate-500 dark:text-slate-400 font-khmer truncate">{{ $cat->name_km }}</p>
                                @endif
                                <p class="text-[11px] font-mono text-slate-400 mt-0.5 truncate">{{ $cat->slug }}</p>
                            </div>
                        </div>
                        <x-badge :color="$cat->is_active ? 'green' : 'gray'">
                            {{ $cat->is_active ? 'Active' : 'Hidden' }}
                        </x-badge>
                    </div>

                    <div class="flex items-center justify-between pt-3 border-t border-slate-100 dark:border-slate-700/60 text-xs">
                        <div class="flex items-center gap-3 text-slate-500 dark:text-slate-400">
                            <span><strong class="text-slate-800 dark:text-slate-200">{{ $cat->products_count }}</strong> items</span>
                            <span>Order: <strong class="text-slate-800 dark:text-slate-200">{{ $cat->sort_order }}</strong></span>
                        </div>
                        <div class="flex items-center gap-3">
                            <a href="{{ route('business.categories.edit', $cat) }}" class="font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400">Edit</a>
                            <form method="POST" action="{{ route('business.categories.toggle-status', $cat) }}" class="inline">
                                @csrf
                                <button type="submit" class="font-semibold {{ $cat->is_active ? 'text-amber-600 hover:text-amber-700 dark:text-amber-400' : 'text-emerald-600 hover:text-emerald-700 dark:text-emerald-400' }}">
                                    {{ $cat->is_active ? 'Hide' : 'Show' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('business.categories.destroy', $cat) }}" class="inline"
                                  onsubmit="return confirm(@js('Are you sure you want to delete this category? Associated items may become uncategorized.'))">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="font-semibold text-rose-600 hover:text-rose-700 dark:text-rose-400">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Desktop Data Table -->
        <div class="hidden md:block sb-table-wrap">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 dark:divide-slate-700/70">
                    <thead class="bg-slate-50 dark:bg-slate-900/60">
                        <tr>
                            <th class="sb-th text-left">Category</th>
                            <th class="sb-th text-left">Slug</th>
                            <th class="sb-th text-center">Products</th>
                            <th class="sb-th text-center">Sort Order</th>
                            <th class="sb-th text-left">Status</th>
                            <th class="sb-th text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60 text-sm">
                        @foreach ($categories as $cat)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-700/30 transition">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        @if ($cat->image_url)
                                            <img src="{{ $cat->image_url }}" alt="{{ $cat->name_en }}" class="w-10 h-10 rounded-xl object-cover shrink-0 border border-slate-200 dark:border-slate-700">
                                        @else
                                            <div class="w-10 h-10 rounded-xl bg-brand-500/10 text-brand-600 dark:text-brand-400 font-bold flex items-center justify-center shrink-0">
                                                {{ strtoupper(substr($cat->name_en, 0, 1)) }}
                                            </div>
                                        @endif
                                        <div>
                                            <p class="font-semibold text-slate-900 dark:text-white">{{ $cat->name_en }}</p>
                                            <p class="text-xs text-slate-500 dark:text-slate-400 font-khmer">{{ $cat->name_km ?? '—' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 font-mono text-xs text-slate-500 dark:text-slate-400">{{ $cat->slug }}</td>
                                <td class="px-6 py-4 text-center font-semibold text-slate-700 dark:text-slate-200 tabular-nums">{{ $cat->products_count }}</td>
                                <td class="px-6 py-4 text-center font-mono text-xs text-slate-500 dark:text-slate-400 tabular-nums">{{ $cat->sort_order }}</td>
                                <td class="px-6 py-4">
                                    <x-badge :color="$cat->is_active ? 'green' : 'gray'">
                                        {{ $cat->is_active ? 'Active' : 'Hidden' }}
                                    </x-badge>
                                </td>
                                <td class="px-6 py-4 text-right space-x-3 text-xs whitespace-nowrap">
                                    <a href="{{ route('business.categories.edit', $cat) }}" class="font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400">Edit</a>

                                    <form method="POST" action="{{ route('business.categories.toggle-status', $cat) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="font-semibold {{ $cat->is_active ? 'text-amber-600 hover:text-amber-700 dark:text-amber-400' : 'text-emerald-600 hover:text-emerald-700 dark:text-emerald-400' }}">
                                            {{ $cat->is_active ? 'Hide' : 'Show' }}
                                        </button>
                                    </form>

                                    <form method="POST" action="{{ route('business.categories.destroy', $cat) }}" class="inline"
                                          onsubmit="return confirm(@js('Are you sure you want to delete this category? Associated items may become uncategorized.'))">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="font-semibold text-rose-600 hover:text-rose-700 dark:text-rose-400">
                                            Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if (method_exists($categories, 'hasPages') && $categories->hasPages())
            <div class="pt-2">
                {{ $categories->links() }}
            </div>
        @endif
    @endif

</div>
</x-business-layout>
