<div class="p-6 space-y-5 animate-fade-in">
    <div class="flex items-center justify-between border-b border-gray-100 pb-3">
        <div>
            <h3 class="text-base font-bold text-gray-900">Organization &amp; Categorization</h3>
            <p class="text-xs text-gray-500">Assign categories and choose cross-sell products without needing Ctrl/Cmd-click.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Categories Checklist -->
        <div x-data="{ catSearch: '' }" class="rounded-xl border border-gray-200 bg-gray-50 p-4 flex flex-col">
            <div class="flex items-center justify-between gap-2 mb-2">
                <label class="text-xs font-bold text-gray-800 uppercase tracking-wide">
                    Categories <span class="text-red-500">*</span>
                </label>
                <span class="rounded-full bg-white border border-gray-200 px-2.5 py-0.5 text-[11px] font-semibold text-gray-700">
                    {{ count($selectedCategories) }} selected
                </span>
            </div>

            <input type="text" x-model="catSearch" placeholder="Filter categories..."
                   class="mb-2.5 block w-full rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs focus:border-blue-500 focus:outline-none">

            <div class="rounded-lg border border-gray-200 bg-white p-2.5 max-h-72 overflow-y-auto space-y-1">
                @forelse ($categories as $category)
                    @php
                        $parentMatches = strtolower($category->name);
                        $childrenNames = strtolower($category->children->pluck('name')->implode(' '));
                    @endphp
                    <div x-show="catSearch === '' || @js($parentMatches).includes(catSearch.toLowerCase()) || @js($childrenNames).includes(catSearch.toLowerCase())">
                        <label class="flex items-center gap-2 rounded-md px-2 py-1.5 hover:bg-gray-50 cursor-pointer">
                            <input wire:model.live="selectedCategories" value="{{ $category->id }}" type="checkbox"
                                   class="h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500 shrink-0">
                            <span class="text-sm font-semibold text-gray-800">{{ $category->name }}</span>
                        </label>
                        @if($category->children->count() > 0)
                            <div class="ml-5 pl-2.5 border-l-2 border-gray-100 space-y-0.5">
                                @foreach($category->children as $child)
                                    <label x-show="catSearch === '' || @js(strtolower($child->name)).includes(catSearch.toLowerCase()) || @js($parentMatches).includes(catSearch.toLowerCase())"
                                           class="flex items-center gap-2 rounded-md px-2 py-1 hover:bg-gray-50 cursor-pointer">
                                        <input wire:model.live="selectedCategories" value="{{ $child->id }}" type="checkbox"
                                               class="h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500 shrink-0">
                                        <span class="text-xs font-medium text-gray-600">{{ $child->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-gray-500 text-center py-4">No categories found.</p>
                @endforelse
            </div>
            @error('selectedCategories') <span class="text-red-600 text-xs mt-1.5 block">{{ $message }}</span> @enderror
        </div>

        <!-- Searchable Related Products Checklist -->
        <div x-data="{ relSearch: '' }" class="rounded-xl border border-gray-200 bg-gray-50 p-4 flex flex-col">
            <div class="flex items-center justify-between gap-2 mb-2">
                <div>
                    <label class="text-xs font-bold text-gray-800 uppercase tracking-wide">Related Products</label>
                    <p class="text-[11px] text-gray-500">Recommended on the product detail page.</p>
                </div>
                <span class="rounded-full bg-white border border-gray-200 px-2.5 py-0.5 text-[11px] font-semibold text-gray-700 shrink-0">
                    {{ count($relatedProducts) }} selected
                </span>
            </div>

            @if(!empty($relatedProducts))
                <div class="flex flex-wrap gap-1.5 mb-2.5">
                    @foreach($relatedProducts as $relId)
                        @if(isset($availableProducts[$relId]))
                            <span class="inline-flex items-center gap-1 rounded-full border border-gray-200 bg-white px-2.5 py-1 text-[11px] font-medium text-gray-700 shadow-2xs">
                                <span class="truncate max-w-[160px]">{{ $availableProducts[$relId] }}</span>
                                <button type="button" wire:click="toggleRelatedProduct('{{ $relId }}')"
                                        class="text-gray-400 hover:text-red-600 font-bold leading-none ml-0.5" title="Remove">
                                    &times;
                                </button>
                            </span>
                        @endif
                    @endforeach
                </div>
            @endif

            <input type="text" x-model="relSearch" placeholder="Search products to link..."
                   class="mb-2.5 block w-full rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs focus:border-blue-500 focus:outline-none">

            <div class="rounded-lg border border-gray-200 bg-white p-2 max-h-72 overflow-y-auto divide-y divide-gray-100">
                @forelse ($availableProducts as $id => $prodName)
                    @php
                        $isSelected = in_array((string) $id, array_map('strval', (array) $relatedProducts), true);
                    @endphp
                    <label x-show="relSearch === '' || @js(strtolower($prodName)).includes(relSearch.toLowerCase())"
                           class="flex items-center justify-between gap-2 px-2 py-2 hover:bg-gray-50 cursor-pointer">
                        <span class="flex items-center gap-2 min-w-0">
                            <input type="checkbox"
                                   @checked($isSelected)
                                   wire:click="toggleRelatedProduct('{{ $id }}')"
                                   class="h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500 shrink-0">
                            <span class="text-xs font-medium text-gray-800 truncate">{{ $prodName }}</span>
                        </span>
                        @if($isSelected)
                            <span class="text-[10px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded px-1.5 py-0.5 shrink-0">Linked</span>
                        @endif
                    </label>
                @empty
                    <p class="text-xs text-gray-500 text-center py-4">No other products available to link.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
