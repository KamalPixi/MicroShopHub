<div>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>
    <script src="https://cdn.ckeditor.com/ckeditor5/41.1.0/classic/ckeditor.js"></script>
    <style>.ck-editor__editable { min-height: 150px; }</style>

    @include('livewire.admin.partials.product-form.header-stepper', ['mode' => 'edit'])

    <div class="mb-4">
        @include('admin.includes.message')
        @include('admin.includes.errors')
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <form wire:submit.prevent="submit">
            @if($currentStep === 1)
                @include('livewire.admin.partials.product-form.step-basic', ['mode' => 'edit'])
            @elseif($currentStep === 2)
                @include('livewire.admin.partials.product-form.step-organization', ['mode' => 'edit'])
            @elseif($currentStep === 3)
                @include('livewire.admin.partials.product-form.step-media', ['mode' => 'edit'])
            @elseif($currentStep === 4)
                @include('livewire.admin.partials.product-form.step-pricing', ['mode' => 'edit'])
            @endif

            <div class="bg-gray-50 px-6 py-4 border-t border-gray-200 flex justify-between items-center">
                <div>
                    @if($currentStep > 1)
                        <button type="button" wire:click="previousStep"
                                class="px-4 py-2 border border-gray-300 shadow-2xs text-xs font-semibold rounded-lg text-gray-700 bg-white hover:bg-gray-100 transition">
                            &larr; Back
                        </button>
                    @endif
                </div>
                <div class="flex items-center gap-2">
                    @if($currentStep < $totalSteps)
                        <button type="button" wire:click="nextStep" wire:loading.attr="disabled"
                                class="px-5 py-2 border border-transparent text-xs font-semibold rounded-lg text-white bg-blue-600 hover:bg-blue-700 shadow-sm transition flex items-center gap-1.5 disabled:opacity-50">
                            <span>Next Step</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </button>
                    @else
                        <button type="submit" wire:loading.attr="disabled"
                                class="px-6 py-2 border border-transparent text-xs font-semibold rounded-lg text-white bg-green-600 hover:bg-green-700 shadow-sm transition flex items-center gap-1.5 disabled:opacity-50">
                            <svg wire:loading.remove wire:target="submit" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <svg wire:loading wire:target="submit" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                            <span>Update Product</span>
                        </button>
                    @endif
                </div>
            </div>
        </form>
    </div>

    @include('livewire.admin.partials.product-form.cropper-script')
</div>
