@php
    $isEdit = ($mode ?? 'add') === 'edit';
    $currencySymbol = $this->currencySymbol;
    $existingGalleryCount = $isEdit ? count($existingGallery ?? []) : 0;
    $newImagesCount = $isEdit ? count($newImages ?? []) : count($images ?? []);
    $hasThumb = !empty($thumbnail) || ($isEdit && !empty($existingThumbnail));
    $mediaCount = ($hasThumb ? 1 : 0) + $existingGalleryCount + $newImagesCount;

    $steps = [
        1 => [
            'label' => 'Basic Info',
            'hint' => trim((string) $name) !== '' ? \Illuminate\Support\Str::limit($name, 22) : 'Name, SKU & details',
        ],
        2 => [
            'label' => 'Organization',
            'hint' => count($selectedCategories) . ' cat · ' . count($relatedProducts) . ' related',
        ],
        3 => [
            'label' => 'Media & Sizing',
            'hint' => $mediaCount . ' image(s)' . ($hasMeasurements ? ' · Size guide' : ''),
        ],
        4 => [
            'label' => 'Pricing & Variants',
            'hint' => $has_variations
                ? count($variations) . ' variant(s)'
                : (($price !== null && $price !== '') ? $currencySymbol . number_format((float) $price, 2) : 'Price & stock'),
        ],
    ];
@endphp

<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-center gap-3 min-w-0">
        <a href="{{ route('admin.products.index') }}"
           class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition shrink-0">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Products
        </a>
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-base font-bold text-gray-900 truncate">
                    {{ $isEdit ? ($name ?: 'Edit Product') : 'Add New Product' }}
                </h2>
                @if($isEdit)
                    <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ (int) $status === 1 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-gray-100 text-gray-600 border border-gray-200' }}">
                        {{ (int) $status === 1 ? 'Active' : 'Draft' }}
                    </span>
                    @if($sku)
                        <span class="rounded-md bg-gray-100 px-2 py-0.5 text-[11px] font-mono text-gray-600">{{ $sku }}</span>
                    @endif
                @endif
            </div>
            <p class="text-xs text-gray-500">
                {{ $isEdit ? 'Click any section tab below to jump directly or save changes anytime.' : 'Complete the 4 sections below to publish a product to your catalog.' }}
            </p>
        </div>
    </div>

    <div class="flex items-center gap-2 shrink-0">
        @if($isEdit && !empty($product?->slug))
            <a href="{{ route('store.product.show', $product->slug) }}" target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition">
                <span>View in Store</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
            </a>
            <button type="button" wire:click="submit" wire:loading.attr="disabled"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-green-600 hover:bg-green-700 px-3.5 py-1.5 text-xs font-semibold text-white shadow-sm transition disabled:opacity-50">
                <svg wire:loading.remove wire:target="submit" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <svg wire:loading wire:target="submit" class="animate-spin w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                <span>Save Changes</span>
            </button>
        @else
            <span class="text-xs font-semibold text-gray-600 bg-gray-100 px-3 py-1.5 rounded-full border border-gray-200">
                Step {{ $currentStep }} of {{ $totalSteps }}
            </span>
        @endif
    </div>
</div>

<!-- Clickable Stepper Tabs -->
<div class="mb-5 grid grid-cols-2 md:grid-cols-4 gap-2.5">
    @foreach($steps as $step => $meta)
        @php
            $isActive = $currentStep === $step;
            $isCompleted = $isEdit ? ($currentStep !== $step) : ($currentStep > $step);
            $canJump = $isEdit || $step <= ($maxStepReached ?? $currentStep) || $step === $currentStep + 1;
        @endphp
        <button
            type="button"
            @if($canJump) wire:click="goToStep({{ $step }})" @endif
            class="text-left rounded-xl border p-3 transition flex items-start gap-2.5 {{ $isActive ? 'border-primary bg-white ring-1 ring-primary shadow-sm' : ($canJump ? 'border-gray-200 bg-white hover:border-gray-300 cursor-pointer' : 'border-gray-200 bg-gray-50 opacity-70 cursor-not-allowed') }}"
        >
            <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $isActive ? 'bg-primary text-white' : ($isCompleted ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-gray-100 text-gray-500') }}">
                @if(!$isActive && $currentStep > $step)
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                @else
                    {{ $step }}
                @endif
            </span>
            <span class="min-w-0 flex-1">
                <span class="block text-xs font-bold {{ $isActive ? 'text-gray-900' : 'text-gray-700' }}">{{ $meta['label'] }}</span>
                <span class="block text-[11px] text-gray-500 truncate mt-0.5">{{ $meta['hint'] }}</span>
            </span>
        </button>
    @endforeach
</div>
