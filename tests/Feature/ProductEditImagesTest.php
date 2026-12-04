<?php

namespace Tests\Feature;

use App\Livewire\Admin\ProductAdd;
use App\Livewire\Admin\ProductEdit;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ProductEditImagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_cropped_and_bulk_gallery_uploads_are_saved_together(): void
    {
        $product = $this->productWithImages();
        $edit = $this->editMedia($product);

        $edit->upload('tempImage', [UploadedFile::fake()->image('cropped.jpg')])
            ->assertHasNoErrors()
            ->assertSet('tempImage', null)
            ->upload('galleryUploads', [UploadedFile::fake()->image('bulk.jpg')], true)
            ->assertHasNoErrors()
            ->upload('tempImage', [UploadedFile::fake()->image('original.png')])
            ->assertHasNoErrors()
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.products.index'));

        $gallery = $product->fresh()->images;
        $this->assertCount(4, $gallery);
        $this->assertSame('images/products/existing-gallery.jpg', $gallery[0]);
        Storage::disk('media')->assertExists($gallery);
    }

    public function test_discarding_or_replacing_a_thumbnail_preserves_the_saved_file_until_submit(): void
    {
        $product = $this->productWithImages();
        $original = $product->thumbnail;
        $edit = $this->editMedia($product);

        $edit->upload('thumbnail', [UploadedFile::fake()->image('first.jpg')])
            ->assertHasNoErrors()
            ->call('removeThumbnail')
            ->assertSet('thumbnail', null)
            ->assertSet('existingThumbnail', $original)
            ->upload('thumbnail', [UploadedFile::fake()->image('replacement.jpg')])
            ->assertHasNoErrors();

        Storage::disk('media')->assertExists($original);
        $edit->call('submit')->assertHasNoErrors()->assertRedirect(route('admin.products.index'));

        $replacement = $product->fresh()->thumbnail;
        $this->assertNotSame($original, $replacement);
        Storage::disk('media')->assertExists($replacement);
        Storage::disk('media')->assertMissing($original);
    }

    public function test_removing_a_saved_image_clears_its_database_path_and_file(): void
    {
        $product = $this->productWithImages();
        $this->editMedia($product)->call('removeThumbnail')->call('deleteExistingImage', 0)
            ->call('submit')->assertHasNoErrors()->assertRedirect(route('admin.products.index'));

        $this->assertNull($product->fresh()->thumbnail);
        $this->assertSame([], $product->fresh()->images);
        Storage::disk('media')->assertMissing([$product->thumbnail, ...$product->images]);
    }

    public function test_new_product_uploads_use_the_public_disk_with_a_private_default(): void
    {
        config(['filesystems.default' => 'local', 'livewire.temporary_file_upload.disk' => 'local']);
        $disk = Storage::fake('media');
        $category = Category::create(['name' => 'Category', 'slug' => 'category']);

        Livewire::test(ProductAdd::class)
            ->set('name', 'New product')
            ->set('slug', 'new-product')
            ->set('selectedCategories', [$category->id])
            ->set('price', 10)
            ->set('stock', 1)
            ->upload('thumbnail', [UploadedFile::fake()->image('cover.jpg')])
            ->upload('tempImage', [UploadedFile::fake()->image('gallery.jpg')])
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.products.index'));

        $product = Product::where('slug', 'new-product')->firstOrFail();
        $this->assertCount(1, $product->images);
        $disk->assertExists([$product->thumbnail, ...$product->images]);
    }

    private function productWithImages(): Product
    {
        config(['filesystems.default' => 'local', 'livewire.temporary_file_upload.disk' => 'local']);
        $disk = Storage::fake('media');
        $thumbnail = 'images/products/existing-thumbnail.jpg';
        $gallery = 'images/products/existing-gallery.jpg';
        $disk->put($thumbnail, 'thumbnail');
        $disk->put($gallery, 'gallery');
        $category = Category::create(['name' => 'Category', 'slug' => 'category']);
        $product = Product::create([
            'name' => 'Test Product',
            'slug' => 'test-product',
            'thumbnail' => $thumbnail,
            'images' => [$gallery],
            'price' => 20,
            'stock' => 5,
        ]);
        $product->categories()->attach($category);

        return $product;
    }

    private function editMedia(Product $product)
    {
        return Livewire::test(ProductEdit::class, ['id' => $product->id])
            ->call('nextStep')
            ->call('nextStep')
            ->assertSet('currentStep', 3);
    }
}
