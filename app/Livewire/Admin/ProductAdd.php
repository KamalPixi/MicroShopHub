<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\ManagesProductForm;
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Str;
use App\Models\Category;
use App\Models\Attribute;
use App\Models\Product;
use App\Models\ProductVariation;

class ProductAdd extends Component
{
    use WithFileUploads;
    use ManagesProductForm;

    // Wizard State
    public $currentStep = 1;
    public $maxStepReached = 1;
    public $totalSteps = 4;

    // Step 1: Basic Info
    public $name = '';
    public $slug = '';
    public $sku = '';
    public $description = '';
    public $status = 1;
    public $featured = false;

    // Step 2: Organization
    public $selectedCategories = [];
    public $relatedProducts = [];
    
    // Step 3: Media
    public $thumbnail;
    public $images = [];
    public $tempImage;
    public $videoFile;       // Uploaded video file (Livewire temp)
    public $videoUrl = '';   // YouTube / external video URL
    public $videoSource = 'upload'; // 'upload' | 'url' (tab toggle)

    // Step 3: Measurements / Size Chart
    public $hasMeasurements = false;
    public $measurementUnit = 'cm';
    public $measurementColumns = ['Chest / Bust', 'Shoulder', 'Length', 'Sleeve'];
    public $measurementRows = [
        ['label' => 'S',   'values' => ['96', '42', '68', '20']],
        ['label' => 'M',   'values' => ['102', '44', '70', '21']],
        ['label' => 'L',   'values' => ['108', '46', '72', '22']],
        ['label' => 'XL',  'values' => ['114', '48', '74', '23']],
        ['label' => 'XXL', 'values' => ['120', '50', '76', '24']],
    ];

    // Step 4: Inventory & Variations
    public $price;
    public $stock;
    public $has_attributes = false; // Controls visibility of Attribute Section
    public $has_variations = false; // Controls visibility of Variation Table
    public $selectedAttributes = [];
    public $attributeValues = [];
    public $variations = [];
    
    // Data Sources
    public $categories = [];
    public $productAttributes = [];
    public $availableProducts = [];
    
    // Attribute Management
    public $newAttribute = ['name' => '', 'values' => ['']];

    public function mount()
    {
        $this->categories = Category::whereNull('parent_id')->with('children')->get();
        $this->productAttributes = Attribute::with('values')->get();
        $this->availableProducts = Product::pluck('name', 'id')->toArray();
    }

    public function nextStep()
    {
        $this->validateStep();
        if ($this->currentStep < $this->totalSteps) {
            $this->currentStep++;
            $this->maxStepReached = max($this->maxStepReached, $this->currentStep);
        }
    }

    public function goToStep(int $step): void
    {
        if ($step < 1 || $step > $this->totalSteps || $step === $this->currentStep) {
            return;
        }

        if ($step > $this->currentStep) {
            $this->validateStep();
            $this->maxStepReached = max($this->maxStepReached, $step);
        }

        $this->currentStep = $step;
    }

    public function previousStep()
    {
        if ($this->currentStep > 1) {
            $this->currentStep--;
        }
    }

    public function validateStep()
    {
        if ($this->currentStep == 1) {
            $this->sku = trim((string)$this->sku) !== '' ? trim((string)$this->sku) : null;
            $this->validate([
                'name' => 'required|string|max:255',
                'slug' => 'required|string|unique:products,slug',
                'sku' => 'nullable|string|max:100|unique:products,sku',
                'description' => 'nullable|string',
                'status' => 'required|integer|in:0,1',
            ]);
        }
        elseif ($this->currentStep == 2) {
            $this->validate([
                'selectedCategories' => 'required|array|min:1',
            ]);
        }
        elseif ($this->currentStep == 3) {
            $this->validate([
                'thumbnail' => 'nullable|image|max:25600',
                'images.*' => 'image|max:25600',
                'videoFile' => 'nullable|mimes:mp4,mov,avi,webm|max:102400',
                'videoUrl'  => 'nullable|url',
            ]);
        }
        elseif ($this->currentStep == 4) {
            // Logic Fix: Only require variations IF has_variations is checked
            if ($this->has_variations) {
                $this->validate([
                    'variations' => 'required|array|min:1',
                    'variations.*.sku' => 'required|string|distinct',
                    'variations.*.price' => 'required|numeric|min:0',
                    'variations.*.stock' => 'required|integer|min:0',
                ]);
            } else {
                // Simple Product (even with attributes) needs base price/stock
                $this->validate([
                    'price' => 'required|numeric|min:0',
                    'stock' => 'required|integer|min:0',
                ]);
            }
        }
    }

    // --- Logic Handlers ---

    public function updatedSku($value)
    {
        $this->sku = trim((string)$value) !== '' ? trim((string)$value) : null;
        if ($this->sku) {
            $this->validateOnly('sku', [
                'sku' => 'nullable|string|max:100|unique:products,sku',
            ]);
        }
    }

    public function updatedName($value)
    {
        $this->slug = Str::slug($value);
    }

    public function updatedTempImage()
    {
        if ($this->tempImage) {
            $this->images[] = $this->tempImage;
            $this->tempImage = null; 
        }
    }

    public function removeThumbnail()
    {
        $this->thumbnail = null;
    }

    public function removeImage($index)
    {
        unset($this->images[$index]);
        $this->images = array_values($this->images); 
    }

    // Toggle Handlers
    public function updatedHasAttributes()
    {
        if (!$this->has_attributes) {
            $this->selectedAttributes = [];
            $this->attributeValues = [];
            $this->has_variations = false; // Disable variations if attributes are off
            $this->variations = [];
        }
    }

    public function updatedHasVariations()
    {
        if (!$this->has_variations) {
            $this->variations = [];
            // We do NOT clear price/stock here, so user can revert to simple product easily
        } else {
            $this->price = null;
            $this->stock = null;
        }
    }

    public function generateVariations()
    {
        if (!$this->has_variations) return;
        $this->validate(['selectedAttributes' => 'required|array|min:1']);

        $built = $this->buildVariationsFromCombinations($this->productAttributes, true, false);
        if (! empty($built)) {
            $this->variations = $built;
        }
    }

    public function submit()
    {
        // 1. Sanitize SKU
        $this->sku = trim((string)$this->sku) !== '' ? trim((string)$this->sku) : null;

        // 2. Validate Step 1 (Basic Info & unique SKU)
        try {
            $this->validate([
                'name' => 'required|string|max:255',
                'slug' => 'required|string|unique:products,slug',
                'sku' => 'nullable|string|max:100|unique:products,sku',
                'status' => 'required|integer|in:0,1',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->currentStep = 1;
            throw $e;
        }

        // 3. Validate Step 2 (Categories)
        try {
            $this->validate([
                'selectedCategories' => 'required|array|min:1',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->currentStep = 2;
            throw $e;
        }

        // 4. Validate Step 3 (Media & Video)
        try {
            $this->validate([
                'thumbnail' => 'nullable|image|max:25600',
                'images.*' => 'image|max:25600',
                'videoFile' => 'nullable|mimes:mp4,mov,avi,webm|max:102400',
                'videoUrl'  => 'nullable|url',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->currentStep = 3;
            throw $e;
        }

        // 5. Validate Step 4 (Pricing / Variations)
        if ($this->has_variations) {
            $this->validate([
                'variations' => 'required|array|min:1',
                'variations.*.sku' => 'required|string|distinct',
                'variations.*.price' => 'required|numeric|min:0',
                'variations.*.stock' => 'required|integer|min:0',
            ]);
        } else {
            $this->validate([
                'price' => 'required|numeric|min:0',
                'stock' => 'required|integer|min:0',
            ]);
        }
        
        // SEO Friendly & Collision-Free Filenames
        $disk = 'media';
        $thumbnailPath = null;
        if ($this->thumbnail) {
            $name = $this->generateMediaFilename('thumbnail', $this->thumbnail);
            $thumbnailPath = $this->thumbnail->storeAs('images/products', $name, $disk);
        }

        $galleryPaths = [];
        foreach ($this->images as $index => $image) {
            $name = $this->generateMediaFilename('gallery', $image, $index + 1);
            $galleryPaths[] = $image->storeAs('images/products', $name, $disk);
        }

        // Video: prefer uploaded file; fall back to URL
        $videoPath = null;
        $videoUrl   = null;
        if ($this->videoSource === 'upload' && $this->videoFile) {
            $name      = $this->generateMediaFilename('video', $this->videoFile);
            $videoPath = $this->videoFile->storeAs('videos/products', $name, $disk);
        } elseif ($this->videoSource === 'url' && $this->videoUrl) {
            $videoUrl = $this->videoUrl;
        }

        $product = Product::create([
            'name' => $this->name,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'description' => $this->description,
            'price' => $this->has_variations ? null : $this->price,
            'stock' => $this->has_variations ? null : $this->stock,
            'has_variations' => $this->has_variations,
            'featured' => $this->featured,
            'status' => $this->status,
            'thumbnail' => $thumbnailPath,
            'images' => $galleryPaths,
            'video_path' => $videoPath,
            'video_url'  => $videoUrl,
            'measurements' => $this->buildMeasurementsPayload(),
        ]);

        $product->categories()->sync($this->selectedCategories);
        $product->relatedProducts()->sync($this->relatedProducts);
        
        // Save Attributes (Sync regardless of variations)
        // Format: [attr_id => ['value_id' => null]] or handling multiple values logic if needed.
        // Usually product_attributes pivot needs adjustment if a product has multiple values for one attribute but is NOT a variation.
        // For simplicity here, we attach the selected values.
        
        // Note: Standard pivot usually holds one value per attribute for Simple Products.
        // If your DB design allows multiple, iterate. Assuming standard pivot here:
        $syncData = [];
        foreach ($this->attributeValues as $attrId => $valIds) {
            foreach ($valIds as $valId) {
                // We append to sync data. 
                // Note: belongsToMany->sync() expects unique keys usually. 
                // If your pivot table has an ID, use attach() instead loop.
                // For safety in this specific snippet, we'll assume the primary value or handle strictly.
                // If Pivot is (product_id, attribute_id, value_id), we can't use standard sync easily with dupes.
                // We will use attach to be safe.
                $product->attributes()->attach($attrId, ['value_id' => $valId]);
            }
        }

        if ($this->has_variations) {
            foreach ($this->variations as $var) {
                $variation = ProductVariation::create([
                    'product_id' => $product->id,
                    'sku' => $var['sku'],
                    'price' => $var['price'],
                    'stock' => $var['stock'],
                ]);
                $variation->values()->sync(array_values($var['attribute_values']));
            }
        }

        session()->flash('message', 'Product created successfully!');
        return redirect()->route('admin.products.index');
    }

    public function render()
    {
        return view('livewire.admin.product-add');
    }
}
