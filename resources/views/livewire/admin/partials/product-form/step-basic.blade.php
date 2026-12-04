<div class="p-6 space-y-5 animate-fade-in">
    <div class="flex items-center justify-between border-b border-gray-100 pb-3">
        <div>
            <h3 class="text-base font-bold text-gray-900">Basic Information</h3>
            <p class="text-xs text-gray-500">Product title, URL slug, SKU identifier, visibility, and description.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="md:col-span-2">
            <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wide mb-1">
                Product Name <span class="text-red-500">*</span>
            </label>
            <input wire:model.blur="name" type="text"
                   class="block w-full border border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm px-3 py-2"
                   placeholder="e.g. Wireless Noise Cancelling Headphones">
            @error('name') <span class="text-red-600 text-xs mt-1 block">{{ $message }}</span> @enderror
        </div>

        <div>
            <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wide mb-1">URL Slug</label>
            <div class="flex shadow-sm rounded-lg">
                <span class="inline-flex items-center px-3 rounded-l-lg border border-r-0 border-gray-300 bg-gray-50 text-gray-500 text-xs font-mono">/product/</span>
                <input wire:model="slug" type="text"
                       class="block w-full border border-gray-300 rounded-none rounded-r-lg focus:border-blue-500 focus:ring-blue-500 text-sm px-3 py-2 font-mono">
            </div>
            @error('slug') <span class="text-red-600 text-xs mt-1 block">{{ $message }}</span> @enderror
        </div>

        <div>
            <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wide mb-1">SKU <span class="text-gray-400 font-normal normal-case">(optional)</span></label>
            <input wire:model.blur="sku" type="text"
                   class="block w-full border border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm px-3 py-2 font-mono"
                   placeholder="e.g. TP-AUD-017">
            @error('sku') <span class="text-red-600 text-xs mt-1 block">{{ $message }}</span> @enderror
        </div>

        <div class="rounded-xl border border-gray-200 bg-gray-50 p-3.5">
            <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wide mb-1.5">Catalog Status</label>
            <select wire:model.live="status"
                    class="block w-full bg-white border border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm px-3 py-2">
                <option value="1">Active — Visible in store</option>
                <option value="0">Draft — Hidden from store</option>
            </select>
        </div>

        <label for="featured" class="rounded-xl border border-gray-200 bg-gray-50 p-3.5 flex items-center justify-between gap-3 cursor-pointer hover:border-gray-300 transition">
            <div>
                <span class="block text-xs font-semibold text-gray-700 uppercase tracking-wide">Featured Product</span>
                <span class="block text-xs text-gray-500 mt-0.5">Highlight in the Featured Products section on the homepage.</span>
            </div>
            <input wire:model.live="featured" type="checkbox" id="featured"
                   class="h-5 w-5 text-blue-600 border-gray-300 rounded focus:ring-blue-500 shrink-0">
        </label>
    </div>

    <div wire:ignore wire:key="product-description-editor">
        <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wide mb-1.5">Product Description</label>
        <div x-data="{
            description: @entangle('description'),
            editorInstance: null,
            init() {
                const mountEditor = () => {
                    if (this.editorInstance || typeof ClassicEditor === 'undefined' || !this.$refs.editor) {
                        if (typeof ClassicEditor === 'undefined') {
                            setTimeout(mountEditor, 100);
                        }
                        return;
                    }
                    ClassicEditor.create(this.$refs.editor)
                        .then(editor => {
                            this.editorInstance = editor;
                            editor.setData(this.description || '');
                            editor.model.document.on('change:data', () => {
                                this.description = editor.getData();
                            });
                        })
                        .catch(error => { console.error(error); });
                };
                mountEditor();
            },
            destroy() {
                if (this.editorInstance) {
                    this.editorInstance.destroy().catch(() => {});
                    this.editorInstance = null;
                }
            }
        }">
            <div x-ref="editor" class="rounded-lg border border-gray-300 overflow-hidden bg-white"></div>
        </div>
    </div>
    @error('description') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
</div>
