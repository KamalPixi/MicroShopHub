@php
    $isEdit = ($mode ?? 'add') === 'edit';
    $galleryUploadModel = $isEdit ? 'galleryUploads' : 'images';
@endphp

<div class="p-6 space-y-6 animate-fade-in">
    <div class="flex items-center justify-between border-b border-gray-100 pb-3">
        <div>
            <h3 class="text-base font-bold text-gray-900">Product Media &amp; Sizing</h3>
            <p class="text-xs text-gray-500">Upload a primary thumbnail, product gallery images, optional demo video, and size chart.</p>
        </div>
    </div>

    <!-- Main Thumbnail -->
    <div wire:key="thumb-cropper-wrap" class="rounded-xl border border-gray-200 bg-gray-50 p-5" x-data="imageCropper({ target: 'thumbnail', ratio: 1/1, width: 1000 })">
        <div class="flex flex-col md:flex-row gap-5 items-start md:items-center">
            <div class="w-32 h-32 bg-white border border-gray-300 rounded-xl flex items-center justify-center overflow-hidden shadow-sm relative group shrink-0">
                @if ($thumbnail)
                    <img src="{{ $thumbnail->temporaryUrl() }}" class="w-full h-full object-cover" alt="New thumbnail">
                    <span class="absolute bottom-0 left-0 right-0 bg-green-600 text-white text-[10px] text-center py-0.5 font-semibold">New</span>
                    <button type="button" wire:click="removeThumbnail"
                            class="absolute top-1.5 right-1.5 bg-red-500 text-white rounded-full w-6 h-6 flex items-center justify-center opacity-0 group-hover:opacity-100 transition shadow-md" title="Remove thumbnail">
                        &times;
                    </button>
                @elseif ($isEdit && !empty($existingThumbnail))
                    <img src="{{ $this->resolveMediaUrl($existingThumbnail) }}" class="w-full h-full object-cover" alt="Current thumbnail">
                    <span class="absolute bottom-0 left-0 right-0 bg-black bg-opacity-50 text-white text-[10px] text-center py-0.5 font-semibold">Primary</span>
                    <button type="button" wire:click="removeThumbnail"
                            class="absolute top-1.5 right-1.5 bg-red-500 text-white rounded-full w-6 h-6 flex items-center justify-center opacity-0 group-hover:opacity-100 transition shadow-md" title="Remove thumbnail">
                        &times;
                    </button>
                @else
                    <div class="text-center px-2">
                        <svg class="w-7 h-7 mx-auto text-gray-300 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span class="text-gray-400 text-[11px] font-medium block">No Image</span>
                    </div>
                @endif
            </div>

            <div class="flex-1 min-w-0">
                <label class="block text-sm font-bold text-gray-800 mb-1">Main Thumbnail <span class="text-red-500">*</span></label>
                <p class="text-xs text-gray-500 mb-3">Square 1:1 ratio recommended (1000 &times; 1000 px, JPG/PNG/WebP). You can crop before uploading.</p>

                <div class="flex flex-wrap items-center gap-3">
                    <label class="cursor-pointer inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-xs font-semibold text-gray-800 shadow-2xs hover:bg-gray-100 transition">
                        <svg class="w-4 h-4 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        <span>{{ ($thumbnail || ($isEdit && !empty($existingThumbnail))) ? 'Change Thumbnail' : 'Upload Thumbnail' }}</span>
                        <input type="file" accept="image/*" x-ref="fileInput" @change="fileChosen" class="hidden">
                    </label>
                    <span wire:loading wire:target="thumbnail" class="text-xs font-medium text-blue-600">Uploading thumbnail...</span>
                </div>
                @error('thumbnail') <span class="text-red-600 text-xs mt-1.5 block">{{ $message }}</span> @enderror
            </div>
        </div>

        <!-- Thumbnail Crop Modal -->
        <div x-show="isCropping"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-[100] overflow-y-auto"
             style="display: none;">
            <div class="flex items-center justify-center min-h-screen p-4">
                <div class="fixed inset-0 bg-black bg-opacity-60 transition-opacity" @click="cancelCrop"></div>
                <div class="relative bg-white rounded-2xl shadow-2xl max-w-3xl w-full overflow-hidden transform transition-all">
                    <div class="bg-white px-6 py-4 border-b flex justify-between items-center">
                        <h3 class="text-lg font-bold text-gray-900">Crop Product Thumbnail</h3>
                        <button type="button" @click="cancelCrop" class="text-gray-400 hover:text-gray-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>
                    <div class="p-6 bg-gray-50">
                        <div class="relative w-full aspect-square max-h-[50vh] bg-gray-200 rounded-lg overflow-hidden flex items-center justify-center">
                            <img x-ref="cropImage" class="max-w-full max-h-full block">
                        </div>
                    </div>
                    <div class="bg-white px-6 py-4 border-t flex flex-col sm:flex-row-reverse gap-3">
                        <button type="button" @click="cropAndUpload" :disabled="isUploading" class="inline-flex justify-center items-center px-6 py-2.5 bg-blue-600 text-white font-bold text-sm rounded-xl hover:bg-blue-700 shadow-lg transition disabled:opacity-50">
                            <svg x-show="isUploading" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                            <span x-text="isUploading ? 'Uploading...' : 'Crop & Done'"></span>
                        </button>
                        <button type="button" @click="uploadOriginal" :disabled="isUploading" class="inline-flex justify-center items-center px-6 py-2.5 bg-gray-900 text-white font-bold text-sm rounded-xl hover:bg-black shadow-lg transition disabled:opacity-50">
                            Use Original
                        </button>
                        <button type="button" @click="cancelCrop" :disabled="isUploading" class="inline-flex justify-center items-center px-6 py-2.5 bg-white text-gray-700 border border-gray-300 font-bold text-sm rounded-xl hover:bg-gray-50 transition disabled:opacity-50">
                            Cancel
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Gallery Images -->
    <div wire:key="gallery-cropper-wrap" class="rounded-xl border border-gray-200 bg-gray-50 p-5" x-data="imageCropper({ target: 'tempImage', ratio: 5/4, width: 1000 })">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
            <div>
                <label class="block text-sm font-bold text-gray-800">Gallery Images</label>
                <p class="text-xs text-gray-500">Recommended: <span class="font-semibold text-gray-700">1000 &times; 800 px</span> (5:4 ratio) or square.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <label class="cursor-pointer inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-semibold text-gray-700 shadow-2xs hover:bg-gray-100 transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    <span>Bulk Upload</span>
                    <input wire:model="{{ $galleryUploadModel }}" type="file" multiple accept="image/*" class="hidden">
                </label>
                <label class="cursor-pointer inline-flex items-center gap-1.5 rounded-lg bg-gray-900 px-3 py-2 text-xs font-semibold text-white shadow-2xs hover:bg-black transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>Crop &amp; Add</span>
                    <input type="file" accept="image/*" x-ref="fileInput" @change="fileChosen" class="hidden">
                </label>
            </div>
        </div>

        <div wire:loading wire:target="{{ $galleryUploadModel }},tempImage" class="mb-3 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-medium text-blue-700">
            Uploading gallery image(s)...
        </div>

        @php
            $hasAnyGallery = ($isEdit && (!empty($existingGallery) || !empty($newImages))) || (!$isEdit && !empty($images));
        @endphp

        @if($hasAnyGallery)
            <div class="grid grid-cols-3 sm:grid-cols-6 gap-3">
                @if($isEdit)
                    @foreach ($existingGallery as $index => $imgUrl)
                        <div class="relative group aspect-square bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm">
                            <img src="{{ $this->resolveMediaUrl($imgUrl) }}" class="w-full h-full object-cover opacity-90 group-hover:opacity-100" alt="Saved gallery image">
                            <button type="button" wire:click="deleteExistingImage({{ $index }})"
                                    class="absolute top-1.5 right-1.5 bg-red-500 text-white rounded-full w-6 h-6 flex items-center justify-center opacity-0 group-hover:opacity-100 transition shadow-md" title="Remove image">
                                &times;
                            </button>
                            <span class="absolute bottom-0 left-0 right-0 bg-black bg-opacity-50 text-white text-[10px] text-center py-0.5">Saved</span>
                        </div>
                    @endforeach
                    @foreach ($newImages as $index => $image)
                        <div class="relative group aspect-square bg-white rounded-xl border border-green-400 overflow-hidden shadow-sm">
                            <img src="{{ $image->temporaryUrl() }}" class="w-full h-full object-cover" alt="New gallery image">
                            <button type="button" wire:click="removeNewImage({{ $index }})"
                                    class="absolute top-1.5 right-1.5 bg-red-500 text-white rounded-full w-6 h-6 flex items-center justify-center opacity-0 group-hover:opacity-100 transition shadow-md" title="Remove image">
                                &times;
                            </button>
                            <span class="absolute bottom-0 left-0 right-0 bg-green-600 text-white text-[10px] text-center py-0.5">New</span>
                        </div>
                    @endforeach
                @else
                    @foreach ($images as $index => $image)
                        <div class="relative group aspect-square bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm">
                            <img src="{{ $image->temporaryUrl() }}" class="w-full h-full object-cover" alt="Gallery image">
                            <button type="button" wire:click="removeImage({{ $index }})"
                                    class="absolute top-1.5 right-1.5 bg-red-500 text-white rounded-full w-6 h-6 flex items-center justify-center opacity-0 group-hover:opacity-100 transition shadow-md" title="Remove image">
                                &times;
                            </button>
                        </div>
                    @endforeach
                @endif
            </div>
        @else
            <div class="rounded-lg border border-dashed border-gray-300 bg-white py-6 text-center text-xs text-gray-400">
                No gallery images added yet. Use Bulk Upload or Crop &amp; Add above.
            </div>
        @endif

        @error('tempImage') <span class="text-red-600 text-xs block mt-1.5">{{ $message }}</span> @enderror
        @error('images.*') <span class="text-red-600 text-xs block mt-1.5">{{ $message }}</span> @enderror
        @error('galleryUploads') <span class="text-red-600 text-xs block mt-1.5">{{ $message }}</span> @enderror
        @error('galleryUploads.*') <span class="text-red-600 text-xs block mt-1.5">{{ $message }}</span> @enderror
        @error('newImages.*') <span class="text-red-600 text-xs block mt-1.5">{{ $message }}</span> @enderror

        <!-- Gallery Crop Modal -->
        <div x-show="isCropping"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-[100] overflow-y-auto"
             style="display: none;">
            <div class="flex items-center justify-center min-h-screen p-4">
                <div class="fixed inset-0 bg-black bg-opacity-60 transition-opacity" @click="cancelCrop"></div>
                <div class="relative bg-white rounded-2xl shadow-2xl max-w-4xl w-full overflow-hidden transform transition-all">
                    <div class="bg-white px-6 py-4 border-b flex justify-between items-center">
                        <h3 class="text-lg font-bold text-gray-900">Crop Gallery Image</h3>
                        <button type="button" @click="cancelCrop" class="text-gray-400 hover:text-gray-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>
                    <div class="p-6 bg-gray-50">
                        <div class="relative w-full aspect-video max-h-[60vh] bg-gray-200 rounded-lg overflow-hidden flex items-center justify-center">
                            <img x-ref="cropImage" class="max-w-full max-h-full block">
                        </div>
                    </div>
                    <div class="bg-white px-6 py-4 border-t flex flex-col sm:flex-row-reverse gap-3">
                        <button type="button" @click="cropAndUpload" :disabled="isUploading" class="inline-flex justify-center items-center px-6 py-2.5 bg-blue-600 text-white font-bold text-sm rounded-xl hover:bg-blue-700 shadow-lg transition disabled:opacity-50">
                            <svg x-show="isUploading" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                            <span x-text="isUploading ? 'Uploading...' : 'Crop & Done'"></span>
                        </button>
                        <button type="button" @click="uploadOriginal" :disabled="isUploading" class="inline-flex justify-center items-center px-6 py-2.5 bg-gray-900 text-white font-bold text-sm rounded-xl hover:bg-black shadow-lg transition disabled:opacity-50">
                            Use Original
                        </button>
                        <button type="button" @click="cancelCrop" :disabled="isUploading" class="inline-flex justify-center items-center px-6 py-2.5 bg-white text-gray-700 border border-gray-300 font-bold text-sm rounded-xl hover:bg-gray-50 transition disabled:opacity-50">
                            Cancel
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Video Section -->
    <div class="rounded-xl border border-gray-200 bg-gray-50 p-5" x-data="{ videoTab: @entangle('videoSource') }">
        <h4 class="text-sm font-bold text-gray-800 mb-1 flex items-center gap-2">
            <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            Product Video <span class="text-gray-400 font-normal text-xs">(optional)</span>
        </h4>
        <p class="text-xs text-gray-500 mb-4">Attach a demo or promo video to the product page.</p>

        @if ($isEdit && !empty($existingVideoPath) && empty($removeExistingVideo))
            <div class="mb-4 p-3 bg-white rounded-lg border border-blue-200 flex items-center gap-3">
                <svg class="w-5 h-5 text-blue-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                <div class="flex-1 min-w-0">
                    <p class="text-xs font-semibold text-gray-800 truncate">Current video file</p>
                    <p class="text-xs text-gray-500 truncate">{{ basename($existingVideoPath) }}</p>
                </div>
                <button type="button" wire:click="removeExistingVideo"
                        class="flex-shrink-0 text-xs text-red-600 hover:text-red-800 font-semibold px-2 py-1 rounded border border-red-200 hover:border-red-400 transition">
                    Remove
                </button>
            </div>
        @elseif ($isEdit && !empty($existingVideoUrl) && empty($removeExistingVideo))
            <div class="mb-4 p-3 bg-white rounded-lg border border-blue-200 flex items-center gap-3">
                <svg class="w-5 h-5 text-red-600 flex-shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M21.582 7.186a2.506 2.506 0 00-1.764-1.775C18.254 5 12 5 12 5s-6.254 0-7.818.411A2.506 2.506 0 002.418 7.186C2 8.765 2 12 2 12s0 3.235.418 4.814a2.506 2.506 0 001.764 1.775C5.746 19 12 19 12 19s6.254 0 7.818-.411a2.506 2.506 0 001.764-1.775C22 15.235 22 12 22 12s0-3.235-.418-4.814zM10 15V9l5.197 3L10 15z"/></svg>
                <div class="flex-1 min-w-0">
                    <p class="text-xs font-semibold text-gray-800">Current video URL</p>
                    <p class="text-xs text-blue-600 truncate">{{ $existingVideoUrl }}</p>
                </div>
                <button type="button" wire:click="removeExistingVideo"
                        class="flex-shrink-0 text-xs text-red-600 hover:text-red-800 font-semibold px-2 py-1 rounded border border-red-200 hover:border-red-400 transition">
                    Remove
                </button>
            </div>
        @endif

        <div class="flex rounded-lg border border-gray-200 overflow-hidden mb-4 w-fit bg-white shadow-sm">
            <button type="button"
                    @click="videoTab = 'upload'; $wire.set('videoSource', 'upload')"
                    :class="videoTab === 'upload' ? 'bg-blue-600 text-white' : 'text-gray-600 hover:bg-gray-50'"
                    class="px-4 py-2 text-xs font-semibold transition-colors flex items-center gap-1.5">
                Upload File
            </button>
            <button type="button"
                    @click="videoTab = 'url'; $wire.set('videoSource', 'url')"
                    :class="videoTab === 'url' ? 'bg-blue-600 text-white' : 'text-gray-600 hover:bg-gray-50'"
                    class="px-4 py-2 text-xs font-semibold transition-colors flex items-center gap-1.5">
                YouTube / URL
            </button>
        </div>

        <div x-show="videoTab === 'upload'" x-transition>
            <label class="block text-xs font-medium text-gray-700 mb-1">
                {{ $isEdit ? 'Replace / New Video File' : 'Video File' }} <span class="text-gray-400">(mp4, mov, avi, webm &mdash; max 100 MB)</span>
            </label>
            <input wire:model="videoFile" type="file" accept="video/mp4,video/quicktime,video/x-msvideo,video/webm"
                   class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 transition">
            <span wire:loading wire:target="videoFile" class="text-xs font-medium text-blue-600 mt-1 block">Uploading video...</span>
            @error('videoFile') <span class="text-red-600 text-xs mt-1 block">{{ $message }}</span> @enderror

            @if ($videoFile)
                <div class="mt-3">
                    <p class="text-xs text-gray-500 mb-1">Preview:</p>
                    <video controls class="w-full max-h-48 rounded-lg border border-gray-200 shadow-sm bg-black">
                        <source src="{{ $videoFile->temporaryUrl() }}">
                    </video>
                </div>
            @endif
        </div>

        <div x-show="videoTab === 'url'" x-transition>
            <label class="block text-xs font-medium text-gray-700 mb-1">YouTube or External Video URL</label>
            <input wire:model.blur="videoUrl" type="url"
                   placeholder="https://www.youtube.com/watch?v=..."
                   class="mt-1 block w-full border border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm px-3 py-2 bg-white">
            @error('videoUrl') <span class="text-red-600 text-xs mt-1 block">{{ $message }}</span> @enderror
        </div>
    </div>

    <!-- Measurements / Size Chart Section -->
    <div class="rounded-xl border border-gray-200 bg-gray-50 p-5">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h4 class="text-sm font-bold text-gray-800">Measurements &amp; Size Guide <span class="text-gray-400 font-normal text-xs">(optional)</span></h4>
                <p class="text-xs text-gray-500">Provide dimensions (e.g., Shoulder, Bust, Length, Waist) for each product size.</p>
            </div>
            <label class="relative inline-flex items-center cursor-pointer shrink-0">
                <input type="checkbox" wire:model.live="hasMeasurements" class="sr-only peer">
                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
            </label>
        </div>

        @if ($hasMeasurements)
            <div class="mt-4 pt-4 border-t border-gray-200 space-y-4 animate-fade-in">
                <div class="flex flex-wrap items-center justify-between gap-3 bg-white p-3 rounded-lg border border-gray-200">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="text-xs font-bold text-gray-700 mr-1">Presets:</span>
                        <button type="button" wire:click="applyMeasurementPreset('tops')" class="px-2.5 py-1 text-xs font-medium bg-gray-50 text-gray-700 hover:bg-gray-100 border border-gray-200 rounded-md">Tops</button>
                        <button type="button" wire:click="applyMeasurementPreset('bottoms')" class="px-2.5 py-1 text-xs font-medium bg-gray-50 text-gray-700 hover:bg-gray-100 border border-gray-200 rounded-md">Bottoms</button>
                        <button type="button" wire:click="applyMeasurementPreset('dress')" class="px-2.5 py-1 text-xs font-medium bg-gray-50 text-gray-700 hover:bg-gray-100 border border-gray-200 rounded-md">Dresses</button>
                        <button type="button" wire:click="applyMeasurementPreset('shoes')" class="px-2.5 py-1 text-xs font-medium bg-gray-50 text-gray-700 hover:bg-gray-100 border border-gray-200 rounded-md">Footwear</button>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-semibold text-gray-600">Unit:</span>
                        <div class="inline-flex rounded-lg border border-gray-200 bg-gray-50 p-0.5">
                            <button type="button" wire:click="$set('measurementUnit', 'cm')" class="px-2.5 py-1 text-xs font-medium rounded-md {{ $measurementUnit === 'cm' ? 'bg-blue-600 text-white' : 'text-gray-600' }}">cm</button>
                            <button type="button" wire:click="$set('measurementUnit', 'inch')" class="px-2.5 py-1 text-xs font-medium rounded-md {{ $measurementUnit === 'inch' ? 'bg-blue-600 text-white' : 'text-gray-600' }}">inch</button>
                        </div>
                    </div>
                </div>

                <div class="bg-white p-4 rounded-lg border border-gray-200 space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-bold text-gray-700 uppercase tracking-wider">1. Measurement Columns</label>
                        <button type="button" wire:click="addMeasurementColumn" class="text-xs font-semibold text-blue-600 hover:underline">+ Add Column</button>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($measurementColumns as $colIndex => $colName)
                            <div class="inline-flex items-center bg-gray-50 border border-gray-300 rounded-lg overflow-hidden">
                                <input type="text" wire:model="measurementColumns.{{ $colIndex }}" placeholder="e.g. Bust" class="text-xs border-0 bg-transparent py-1.5 px-2.5 text-gray-800 focus:outline-none w-28 font-medium">
                                <button type="button" wire:click="removeMeasurementColumn({{ $colIndex }})" class="p-1.5 text-gray-400 hover:text-red-600 border-l border-gray-200" title="Remove column">&times;</button>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
                    <div class="p-3 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                        <label class="text-xs font-bold text-gray-700 uppercase tracking-wider">2. Size Values Grid</label>
                        <button type="button" wire:click="addMeasurementRow" class="text-xs font-semibold text-blue-600 hover:underline">+ Add Size Row</button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-gray-100 text-gray-700 font-semibold border-b border-gray-200">
                                <tr>
                                    <th class="py-2 px-3 w-28">Size / Tag</th>
                                    @foreach ($measurementColumns as $colName)
                                        <th class="py-2 px-3 min-w-[90px]">{{ $colName ?: 'Param' }} ({{ $measurementUnit }})</th>
                                    @endforeach
                                    <th class="py-2 px-3 w-10 text-center"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse ($measurementRows as $rowIndex => $row)
                                    <tr>
                                        <td class="p-2">
                                            <input type="text" wire:model="measurementRows.{{ $rowIndex }}.label" placeholder="S / 38" class="w-full text-xs font-bold text-gray-900 border border-gray-300 rounded px-2 py-1 bg-white">
                                        </td>
                                        @foreach ($measurementColumns as $colIndex => $_)
                                            <td class="p-2">
                                                <input type="text" wire:model="measurementRows.{{ $rowIndex }}.values.{{ $colIndex }}" placeholder="0" class="w-full text-xs text-gray-700 border border-gray-200 rounded px-2 py-1 bg-white">
                                            </td>
                                        @endforeach
                                        <td class="p-2 text-center">
                                            <button type="button" wire:click="removeMeasurementRow({{ $rowIndex }})" class="text-gray-400 hover:text-red-600 p-1">&times;</button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ count($measurementColumns) + 2 }}" class="p-4 text-center text-gray-400 text-xs italic">No size rows added yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
