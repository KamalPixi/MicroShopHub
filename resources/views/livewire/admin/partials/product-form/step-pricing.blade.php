@php
    $isEdit = ($mode ?? 'add') === 'edit';
    $currencySymbol = $this->currencySymbol;
    $showAttributeBuilder = $isEdit ? $has_variations : ($has_attributes ?? false);
@endphp

<div class="p-6 space-y-6 animate-fade-in">
    <div class="flex items-center justify-between border-b border-gray-100 pb-3">
        <div>
            <h3 class="text-base font-bold text-gray-900">Pricing, Stock &amp; Variants</h3>
            <p class="text-xs text-gray-500">Set base price and stock, or configure attribute combinations with per-variant pricing.</p>
        </div>
    </div>

    <!-- Product Type Switcher -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <button type="button"
                @if($isEdit) wire:click="$set('has_variations', false)" @else wire:click="$set('has_variations', false)" @endif
                class="text-left rounded-xl border p-4 transition {{ !$has_variations ? 'border-primary bg-white ring-1 ring-primary shadow-sm' : 'border-gray-200 bg-gray-50 hover:border-gray-300' }}">
            <div class="flex items-center justify-between">
                <span class="text-sm font-bold text-gray-900">Simple Product</span>
                <span class="h-4 w-4 rounded-full border-2 flex items-center justify-center {{ !$has_variations ? 'border-primary' : 'border-gray-300' }}">
                    @if(!$has_variations)<span class="h-2 w-2 rounded-full bg-primary"></span>@endif
                </span>
            </div>
            <p class="text-xs text-gray-500 mt-1">Single price and stock count for the whole product.</p>
        </button>

        <button type="button"
                wire:click="
                    @if(!$isEdit) $set('has_attributes', true); @endif
                    $set('has_variations', true);
                "
                class="text-left rounded-xl border p-4 transition {{ $has_variations ? 'border-primary bg-white ring-1 ring-primary shadow-sm' : 'border-gray-200 bg-gray-50 hover:border-gray-300' }}">
            <div class="flex items-center justify-between">
                <span class="text-sm font-bold text-gray-900">Variable Product (Options)</span>
                <span class="h-4 w-4 rounded-full border-2 flex items-center justify-center {{ $has_variations ? 'border-primary' : 'border-gray-300' }}">
                    @if($has_variations)<span class="h-2 w-2 rounded-full bg-primary"></span>@endif
                </span>
            </div>
            <p class="text-xs text-gray-500 mt-1">Separate SKU, price, and stock per Size, Color, Storage, etc.</p>
        </button>
    </div>

    @if(!$isEdit && !$has_variations)
        <label class="flex items-center justify-between rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 cursor-pointer">
            <div>
                <span class="text-xs font-bold text-gray-800">Attach Informational Attributes (Optional)</span>
                <span class="block text-[11px] text-gray-500">Show specs like Material or Color without creating separate variant SKUs.</span>
            </div>
            <input wire:model.live="has_attributes" type="checkbox" class="h-4 w-4 text-blue-600 border-gray-300 rounded">
        </label>
    @endif

    @if(!$has_variations)
        <div class="rounded-xl border border-gray-200 bg-gray-50 p-5 grid grid-cols-1 sm:grid-cols-2 gap-5 animate-fade-in">
            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">
                    Regular Price ({{ $currencySymbol }}) <span class="text-red-500">*</span>
                </label>
                <div class="flex rounded-lg shadow-2xs">
                    <span class="inline-flex items-center px-3 rounded-l-lg border border-r-0 border-gray-300 bg-white text-gray-500 text-sm font-semibold">{{ $currencySymbol }}</span>
                    <input wire:model="price" type="number" step="0.01" min="0"
                           class="block w-full border border-gray-300 rounded-r-lg text-sm px-3 py-2 font-mono bg-white"
                           placeholder="0.00">
                </div>
                @error('price') <span class="text-red-600 text-xs mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">
                    Stock Quantity <span class="text-red-500">*</span>
                </label>
                <input wire:model="stock" type="number" min="0"
                       class="block w-full border border-gray-300 rounded-lg shadow-2xs text-sm px-3 py-2 font-mono bg-white"
                       placeholder="0">
                @error('stock') <span class="text-red-600 text-xs mt-1 block">{{ $message }}</span> @enderror
            </div>
        </div>
    @endif

    @if($showAttributeBuilder)
        <div class="rounded-xl border border-gray-200 bg-gray-50 p-5 space-y-5" x-data="{ isNewAttribute: false }">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h4 class="text-sm font-bold text-gray-800">1. Choose Attributes &amp; Values</h4>
                    <p class="text-xs text-gray-500">Click attributes and option chips to toggle them on or off.</p>
                </div>
                <button type="button" @click="isNewAttribute = !isNewAttribute"
                        class="inline-flex items-center gap-1 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-100 transition">
                    <span x-show="!isNewAttribute">+ Create New Attribute</span>
                    <span x-show="isNewAttribute">Back to Attributes</span>
                </button>
            </div>

            <!-- Inline Create New Attribute -->
            <div x-show="isNewAttribute" x-cloak class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm space-y-4">
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Attribute Name</label>
                    <input wire:model="newAttribute.name" type="text"
                           class="block w-full border border-gray-300 rounded-lg text-sm px-3 py-2"
                           placeholder="e.g. Storage, Color, Size">
                    @error('newAttribute.name') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Values</label>
                    <div class="space-y-2">
                        @foreach($newAttribute['values'] as $index => $val)
                            <div class="flex items-center gap-2">
                                <input wire:model="newAttribute.values.{{ $index }}" type="text"
                                       class="block w-full border border-gray-300 rounded-lg text-sm px-3 py-2"
                                       placeholder="e.g. 256GB">
                                @if(count($newAttribute['values']) > 1)
                                    <button type="button" wire:click="removeAttributeValueField({{ $index }})"
                                            class="text-red-500 hover:text-red-700 px-2 py-1 text-sm font-bold">&times;</button>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    @error('newAttribute.values.*') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                    <button type="button" wire:click="addAttributeValueField" class="mt-2 text-xs font-semibold text-blue-600 hover:underline">+ Add Another Value</button>
                </div>
                <div class="flex justify-end">
                    <button type="button" wire:click="saveNewAttribute" @click="isNewAttribute = false"
                            class="bg-primary text-white text-xs font-bold px-4 py-2 rounded-lg hover:opacity-90 transition">
                        Save &amp; Select Attribute
                    </button>
                </div>
            </div>

            <!-- Clickable Attribute Chips -->
            <div x-show="!isNewAttribute" class="space-y-4">
                <div class="flex flex-wrap gap-2">
                    @forelse ($productAttributes as $attribute)
                        @php $isAttrSelected = in_array((int) $attribute->id, array_map('intval', (array) $selectedAttributes), true); @endphp
                        <button type="button"
                                wire:click="toggleAttributeSelection({{ $attribute->id }})"
                                class="inline-flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-semibold transition {{ $isAttrSelected ? 'bg-primary text-white border-primary shadow-sm' : 'bg-white text-gray-700 border-gray-300 hover:border-gray-400' }}">
                            <span>{{ $attribute->name }}</span>
                            <span class="text-[10px] opacity-75">({{ $attribute->values->count() }})</span>
                        </button>
                    @empty
                        <p class="text-xs text-gray-500">No attributes yet. Click "+ Create New Attribute" above to add one.</p>
                    @endforelse
                </div>
                @error('selectedAttributes') <span class="text-red-600 text-xs block">{{ $message }}</span> @enderror

                @if(count($selectedAttributes) > 0)
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-4 border-t border-gray-200">
                        @foreach ($selectedAttributes as $attrId)
                            @php
                                $attr = $productAttributes->find($attrId);
                                $chosenValues = array_map('strval', (array) ($attributeValues[$attrId] ?? []));
                            @endphp
                            @if($attr)
                                <div class="rounded-lg border border-gray-200 bg-white p-3.5">
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-xs font-bold text-gray-800">{{ $attr->name }}</span>
                                        <span class="text-[11px] text-gray-500">{{ count($chosenValues) }} chosen</span>
                                    </div>
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($attr->values as $value)
                                            @php $isValSelected = in_array((string) $value->id, $chosenValues, true); @endphp
                                            <button type="button"
                                                    wire:click="toggleAttributeValue({{ $attr->id }}, {{ $value->id }})"
                                                    class="rounded-md border px-2.5 py-1 text-xs font-medium transition {{ $isValSelected ? 'bg-gray-900 text-white border-gray-900' : 'bg-gray-50 text-gray-700 border-gray-200 hover:border-gray-300' }}">
                                                {{ $value->value }}
                                            </button>
                                        @endforeach
                                    </div>
                                    @error("attributeValues.{$attrId}") <span class="text-red-600 text-xs mt-1.5 block">{{ $message }}</span> @enderror
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endif

                @if($has_variations && count($selectedAttributes) > 0)
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2">
                        <p class="text-xs text-gray-500">Existing variant prices &amp; stock are preserved when regenerating.</p>
                        <button type="button" wire:click="generateVariations"
                                class="bg-gray-900 text-white px-4 py-2 rounded-lg text-xs font-bold hover:bg-black transition shadow-sm">
                            {{ empty($variations) ? 'Generate Variations Table' : 'Sync / Regenerate Variations' }}
                        </button>
                    </div>
                @endif
            </div>
        </div>
    @endif

    @if($has_variations)
        @error('variations') <span class="text-red-600 text-xs block">{{ $message }}</span> @enderror

        @if (!empty($variations))
            <div class="rounded-xl border border-gray-200 bg-white overflow-hidden shadow-sm">
                <!-- Bulk Fill Controls -->
                <div class="p-3.5 bg-gray-50 border-b border-gray-200 flex flex-wrap items-center justify-between gap-3">
                    <span class="text-xs font-bold text-gray-800 uppercase tracking-wide">
                        2. Variations ({{ count($variations) }})
                    </span>
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="inline-flex items-center rounded-lg border border-gray-300 bg-white overflow-hidden">
                            <span class="px-2 text-xs text-gray-500 bg-gray-50 border-r border-gray-200 py-1.5">{{ $currencySymbol }}</span>
                            <input type="number" step="0.01" min="0" wire:model="bulkVariationPrice" placeholder="Price all" class="w-24 text-xs px-2 py-1.5 border-0 focus:outline-none font-mono">
                            <button type="button" wire:click="applyBulkVariationPrice" class="px-2.5 py-1.5 text-xs font-semibold bg-gray-100 hover:bg-gray-200 text-gray-800 border-l border-gray-200">Apply</button>
                        </div>
                        <div class="inline-flex items-center rounded-lg border border-gray-300 bg-white overflow-hidden">
                            <input type="number" min="0" wire:model="bulkVariationStock" placeholder="Stock all" class="w-24 text-xs px-2 py-1.5 border-0 focus:outline-none font-mono">
                            <button type="button" wire:click="applyBulkVariationStock" class="px-2.5 py-1.5 text-xs font-semibold bg-gray-100 hover:bg-gray-200 text-gray-800 border-l border-gray-200">Apply</button>
                        </div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-50 text-gray-700 uppercase text-xs font-bold border-b border-gray-200">
                            <tr>
                                <th class="p-3">Variation</th>
                                <th class="p-3">SKU</th>
                                <th class="p-3 w-36">Price ({{ $currencySymbol }})</th>
                                <th class="p-3 w-28">Stock</th>
                                <th class="p-3 w-12 text-center"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @foreach ($variations as $index => $var)
                                <tr class="hover:bg-gray-50">
                                    <td class="p-3">
                                        <div class="flex flex-wrap gap-1">
                                            @foreach ($var['attribute_values'] as $attrId => $valId)
                                                @php
                                                    $attr = $productAttributes->find($attrId);
                                                    $val = $attr ? $attr->values->find($valId) : null;
                                                @endphp
                                                @if($attr && $val)
                                                    <span class="inline-block bg-gray-100 border border-gray-200 rounded px-2 py-0.5 text-xs text-gray-700">
                                                        {{ $attr->name }}: <b>{{ $val->value }}</b>
                                                    </span>
                                                @endif
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="p-3">
                                        <input wire:model="variations.{{ $index }}.sku" type="text" class="block w-full border border-gray-300 rounded-lg text-xs px-2.5 py-1.5 font-mono">
                                        @error("variations.{$index}.sku") <span class="text-red-600 text-[10px] block mt-0.5">{{ $message }}</span> @enderror
                                    </td>
                                    <td class="p-3">
                                        <input wire:model="variations.{{ $index }}.price" type="number" step="0.01" min="0" class="block w-full border border-gray-300 rounded-lg text-xs px-2.5 py-1.5 font-mono">
                                        @error("variations.{$index}.price") <span class="text-red-600 text-[10px] block mt-0.5">{{ $message }}</span> @enderror
                                    </td>
                                    <td class="p-3">
                                        <input wire:model="variations.{{ $index }}.stock" type="number" min="0" class="block w-full border border-gray-300 rounded-lg text-xs px-2.5 py-1.5 font-mono">
                                        @error("variations.{$index}.stock") <span class="text-red-600 text-[10px] block mt-0.5">{{ $message }}</span> @enderror
                                    </td>
                                    <td class="p-3 text-center">
                                        <button type="button" wire:click="removeVariation({{ $index }})"
                                                class="text-gray-400 hover:text-red-600 font-bold text-sm px-1.5 py-0.5 rounded hover:bg-red-50 transition" title="Remove variation">
                                            &times;
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endif
</div>
