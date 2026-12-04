<div class="space-y-3" x-data="{ showForm: @js((bool) $editingId) }" x-effect="if ($wire.editingId) showForm = true">
    <div x-show="showForm" x-cloak class="bg-white p-4 rounded-xl border border-gray-200 shadow-xs">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-bold text-gray-800 flex items-center">
                <svg class="w-4 h-4 mr-1.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7h18M3 12h18m-7 5h7"></path>
                </svg>
                {{ $editingId ? 'Edit Category' : 'Add Category' }}
            </h3>
            <button type="button" @click="showForm = false; $wire.resetForm()" class="text-xs text-gray-500 hover:text-gray-800">Close</button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div>
                <label for="name" class="block text-sm font-medium text-gray-700">Name</label>
                <input 
                    wire:model.live="name" 
                    type="text" 
                    id="name" 
                    class="input-field mt-1 block w-full border border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm px-3 py-2" 
                    placeholder="Enter category name"
                >
                @error('name') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="subtitle" class="block text-sm font-medium text-gray-700">Subtitle (optional)</label>
                <input 
                    wire:model="subtitle" 
                    type="text" 
                    id="subtitle" 
                    class="input-field mt-1 block w-full border border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm px-3 py-2" 
                    placeholder="Enter category subtitle"
                >
                @error('subtitle') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="slug" class="block text-sm font-medium text-gray-700">Slug</label>
                <input 
                    wire:model.live="slug" 
                    type="text" 
                    id="slug" 
                    class="input-field mt-1 block w-full border border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm px-3 py-2" 
                    placeholder="Enter slug"
                >
                @error('slug') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="parent_id" class="block text-sm font-medium text-gray-700">Parent Category (optional)</label>
                <select 
                    wire:model="parent_id" 
                    id="parent_id" 
                    class="form-input mt-1 block w-full border border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm px-3 py-2"
                >
                    <option value="">None</option>
                    @foreach ($parentCategories as $parent)
                        @if ($parent->id !== $editingId)
                            <option value="{{ $parent->id }}">{{ $parent->name }}</option>
                        @endif
                    @endforeach
                </select>
                @error('parent_id') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
            </div>

            <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4" x-data="categoryImageCropper()">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Thumbnail (optional)</label>
                    <p class="text-xs text-gray-500 mb-2">
                        Recommended size: <span class="font-medium">400x225px</span> (16:9 ratio)
                    </p>
                    
                    <input 
                        type="file" 
                        accept="image/*"
                        x-ref="fileInput"
                        @change="fileChosen"
                        class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100"
                    >

                    <p x-show="imageError && !dialogOpen" x-text="imageError" class="text-red-600 text-xs" role="alert"></p>
                    @error('thumbnail') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                </div>

                <div class="flex items-start">
                    <div class="pt-5 space-y-3">
                        <div>
                            <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-700 cursor-pointer">
                                <input 
                                    wire:model="is_active" 
                                    type="checkbox" 
                                    class="h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500"
                                >
                                <span class="font-semibold">Active Category</span>
                            </label>
                            <p class="mt-0.5 text-xs text-gray-500">
                                When deactivated, this category is hidden from storefront navigation, search, and category lists.
                            </p>
                            @error('is_active') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-700 cursor-pointer">
                                <input 
                                    wire:model="show_on_homepage" 
                                    type="checkbox" 
                                    class="h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500"
                                >
                                <span>Show on (Shop By Category) List</span>
                            </label>
                            <p class="mt-0.5 text-xs text-gray-500">
                                When enabled, this category appears in the storefront Shop By Category section.
                            </p>
                            @error('show_on_homepage') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                <div class="md:col-span-2">
                    <div class="mt-4 flex gap-4">
                        @if ($existingThumbnail && !$thumbnail)
                            <div>
                                <p class="text-xs text-gray-500 mb-1">Current:</p>
                                <img src="{{ Storage::disk('public')->url($existingThumbnail) }}" class="h-24 w-auto object-cover rounded border">
                            </div>
                        @endif

                        @if ($thumbnail)
                            <div>
                                <p class="text-xs text-green-600 mb-1 font-bold">New (Ready to Save):</p>
                                <img src="{{ $thumbnail->temporaryUrl() }}" class="h-24 w-auto object-cover rounded border border-green-400">
                            </div>
                        @endif
                    </div>
                </div>

                <dialog wire:ignore x-ref="dialog" @cancel.prevent="cancelCrop" aria-labelledby="category-crop-title"
                    class="category-image-dialog rounded-lg bg-white text-gray-900 shadow-xl">
                    <div class="px-4 pt-4">
                        <h3 id="category-crop-title" class="mb-3 text-lg font-semibold">Edit Category Image</h3>
                        <div class="category-image-stage relative w-full overflow-hidden rounded-lg bg-gray-100">
                            <img x-ref="cropImage" class="block max-w-full" alt="Category image preview">
                        </div>
                        <p x-show="imageError" x-text="imageError" class="mt-2 text-xs text-red-600" role="alert"></p>
                    </div>
                    <div class="category-image-actions sticky bottom-0 flex flex-wrap justify-end gap-2 border-t border-gray-200 bg-white px-4 py-3">
                        <button type="button" @click="cancelCrop" :disabled="isUploading"
                            class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 disabled:opacity-50">
                            Cancel
                        </button>
                        <button type="button" @click="uploadOriginal" :disabled="isUploading"
                            class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 disabled:opacity-50">
                            Use Original
                        </button>
                        <button type="button" @click="cropAndUpload" :disabled="!cropReady || isUploading"
                            class="rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50">
                            Crop &amp; Use
                        </button>
                        <span x-show="isUploading" class="self-center text-sm text-gray-600" role="status">Uploading…</span>
                    </div>
                </dialog>
            </div>
            <div class="md:col-span-2 flex flex-wrap gap-2">
                <button 
                    wire:click="save" 
                    wire:loading.attr="disabled" 
                    class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 text-sm flex items-center"
                >
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    {{ $editingId ? 'Update' : 'Save' }}
                </button>
                @if ($editingId)
                    <button 
                        wire:click="resetForm" 
                        class="bg-gray-300 text-gray-800 px-4 py-2 rounded-lg hover:bg-gray-400 text-sm flex items-center"
                    >
                        Cancel
                    </button>
                @endif
            </div>
        </div>
    </div>

    <div class="bg-white p-4 rounded-xl border border-gray-200 table-container">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3 pb-3 border-b border-gray-100">
            <h3 class="text-sm font-bold text-gray-800 flex items-center shrink-0">
                <svg class="w-4 h-4 mr-1.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7h18M3 12h18m-7 5h7"></path>
                </svg>
                Categories List
            </h3>
            <div class="flex flex-wrap items-center gap-2 flex-1 max-w-xl justify-end">
                <input 
                    wire:model.live="search" 
                    type="text" 
                    id="search" 
                    class="input-field flex-1 min-w-[160px] border border-gray-300 rounded-lg focus:border-blue-500 focus:ring-blue-500 text-xs px-2.5 py-1.5" 
                    placeholder="Search categories..."
                >
                <select 
                    wire:model.live="filterStatus" 
                    id="filterStatus" 
                    class="form-input w-36 border border-gray-300 rounded-lg focus:border-blue-500 focus:ring-blue-500 text-xs px-2.5 py-1.5"
                >
                    <option value="">All Statuses</option>
                    <option value="1">Active Only</option>
                    <option value="0">Inactive Only</option>
                </select>
                <button type="button" @click="showForm = !showForm" class="bg-primary text-white px-2.5 py-1.5 rounded-lg text-xs font-semibold shrink-0">
                    <span x-text="showForm ? 'Hide Form' : '+ Add Category'">+ Add Category</span>
                </button>
            </div>
        </div>

        @include('admin.includes.message')

        <div class="overflow-x-auto">
            <table class="table-field w-full text-left text-sm">
                <thead>
                    <tr class="bg-gray-50">
                        <th class="font-medium text-gray-700 p-2">ID</th>
                        <th class="font-medium text-gray-700 p-2">Name</th>
                        <th class="font-medium text-gray-700 p-2">Slug</th>
                        <th class="font-medium text-gray-700 p-2">Parent</th>
                        <th class="font-medium text-gray-700 p-2">Thumbnail</th>
                        <th class="font-medium text-gray-700 p-2">Status</th>
                        <th class="font-medium text-gray-700 p-2">Show on Homepage</th>
                        <th class="font-medium text-gray-700 p-2 text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr class="border-t">
                            <td class="p-2">{{ $category->id }}</td>
                            <td class="p-2">
                                <div class="font-medium text-gray-800">{{ $category->name }}</div>
                                @if($category->subtitle)
                                    <p class="text-[11px] text-gray-500 leading-tight">{{ $category->subtitle }}</p>
                                @endif
                            </td>
                            <td class="p-2">{{ $category->slug }}</td>
                            <td class="p-2">{{ $category->parent ? $category->parent->name : 'None' }}</td>
                            <td class="p-2">
                                @if ($category->thumbnail)
                                    <img src="{{ Storage::disk('public')->url($category->thumbnail) }}" alt="{{ $category->name }}" class="h-8 w-8 object-cover rounded">
                                @else
                                    N/A
                                @endif
                            </td>
                            <td class="p-2">
                                <button 
                                    wire:click="toggleStatus({{ $category->id }})" 
                                    type="button"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold transition cursor-pointer {{ $category->is_active ? 'bg-green-100 text-green-800 hover:bg-green-200' : 'bg-red-100 text-red-800 hover:bg-red-200' }}"
                                    title="Click to {{ $category->is_active ? 'deactivate' : 'activate' }}"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full {{ $category->is_active ? 'bg-green-600' : 'bg-red-600' }}"></span>
                                    {{ $category->is_active ? 'Active' : 'Inactive' }}
                                </button>
                            </td>
                            <td class="p-2">
                                <span class="inline-block text-xs font-medium px-2 py-0.5 rounded-full 
                                    {{ $category->show_on_homepage ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                    {{ $category->show_on_homepage ? 'Yes' : 'No' }}
                                </span>
                            </td>
                            <td class="p-2 text-end space-x-1">
                                <button 
                                    wire:click="edit({{ $category->id }})" 
                                    class="admin-action-btn admin-action-edit" 
                                    title="Edit"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 4H6a2 2 0 00-2 2v12a2 2 0 002 2h12a2 2 0 002-2v-5M18.5 2.5a2.121 2.121 0 113 3L12 15l-4 1 1-4 9.5-9.5z" />
                                    </svg>
                                </button>
                                <button 
                                    wire:click="deleteCategory({{ $category->id }})" 
                                    wire:loading.attr="disabled" 
                                    wire:confirm="Are you sure you want to delete this category?" 
                                    class="admin-action-btn admin-action-delete" 
                                    title="Delete"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3m5 0H6" />
                                    </svg>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-gray-500 py-4">No categories found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-container mt-4">
            {{ $categories->links() }}
        </div>
    </div>

<style>
    .category-image-dialog {
        position: fixed;
        inset: 0;
        width: min(48rem, calc(100% - 2rem));
        max-height: calc(100dvh - 2rem);
        margin: auto;
        padding: 0;
        border: 0;
        overflow: auto;
    }

    .category-image-dialog::backdrop {
        background: rgb(15 23 42 / 65%);
    }

    .category-image-stage {
        height: min(25rem, 50dvh);
    }

    .category-image-actions {
        z-index: 1;
    }
</style>

<script>
    function categoryImageCropper() {
        return {
            cropper: null,
            dialogOpen: false,
            cropReady: false,
            isUploading: false,
            selectedFile: null,
            imageError: '',

            fileChosen(event) {
                const file = event.target.files[0];
                if (!file) return;

                this.selectedFile = file;
                this.imageError = '';
                const reader = new FileReader();

                reader.onload = () => {
                    this.$refs.cropImage.src = reader.result;
                    this.$refs.dialog.showModal();
                    this.dialogOpen = true;

                    if (typeof Cropper !== 'function') {
                        this.imageError = 'Cropping is unavailable. You can still use the original image.';
                        return;
                    }

                    this.cropper = new Cropper(this.$refs.cropImage, {
                        aspectRatio: 16 / 9,
                        viewMode: 1,
                        autoCropArea: 1,
                        ready: () => { this.cropReady = true; },
                    });
                };

                reader.onerror = () => {
                    this.imageError = 'The image could not be opened. Select the file again.';
                    this.$refs.fileInput.value = '';
                };

                reader.readAsDataURL(file);
            },

            cropAndUpload() {
                if (!this.cropReady || this.isUploading) return;

                const canvas = this.cropper.getCroppedCanvas({ width: 800, height: 450 });
                if (!canvas) {
                    this.imageError = 'The crop could not be prepared. Try again or use the original image.';
                    return;
                }

                this.isUploading = true;
                canvas.toBlob((blob) => {
                    if (!blob) {
                        this.isUploading = false;
                        this.imageError = 'The crop could not be prepared. Try again or use the original image.';
                        return;
                    }

                    this.uploadImage(new File([blob], 'category-thumbnail.jpg', { type: 'image/jpeg' }));
                }, 'image/jpeg', 0.8);
            },

            uploadOriginal() {
                if (this.selectedFile && !this.isUploading) {
                    this.uploadImage(this.selectedFile);
                }
            },

            uploadImage(file) {
                this.isUploading = true;
                this.imageError = '';
                this.$wire.upload('thumbnail', file, () => {
                    this.isUploading = false;
                    this.cancelCrop();
                }, () => {
                    this.isUploading = false;
                    this.imageError = 'The image could not be uploaded. Try again.';
                });
            },

            cancelCrop() {
                if (this.isUploading) return;

                this.cropper?.destroy();
                this.cropper = null;
                this.cropReady = false;
                this.selectedFile = null;
                this.imageError = '';
                this.$refs.fileInput.value = '';
                this.$refs.dialog.close();
                this.dialogOpen = false;
                this.$refs.fileInput.focus();
            },
        };
    }
</script>
</div>
